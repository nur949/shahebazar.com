<?php

namespace App\Support;

use App\Models\Mailbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Message;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use IMAP\Connection;
use RuntimeException;

/**
 * Reads a cPanel mailbox over IMAP and sends through its SMTP login.
 *
 * shortcut: needs PHP's imap extension, which left core in PHP 8.4; install the PECL build before moving this site to 8.4.
 */
class MailboxClient
{
    /** The mail server is this host. Its default certificate names the provider, so it cannot match on loopback. */
    protected const HOST = '127.0.0.1';

    protected const IMAP_ROOT = '{'.self::HOST.':993/imap/ssl/novalidate-cert}';

    public const FOLDERS = [
        'inbox' => 'INBOX',
        'sent' => 'INBOX.Sent',
        'spam' => 'INBOX.spam',
        'trash' => 'INBOX.Trash',
    ];

    /** @var Connection|null */
    protected $stream = null;

    public function __construct(protected Mailbox $mailbox) {}

    public function __destruct()
    {
        if ($this->stream) {
            @imap_close($this->stream);
        }
        // Left unread, these are raised as notices at shutdown.
        if (function_exists('imap_errors')) {
            imap_errors();
            imap_alerts();
        }
    }

    public function unreadCount(): int
    {
        $status = imap_status($this->open('inbox'), self::IMAP_ROOT.'INBOX', SA_UNSEEN);

        return (int) ($status->unseen ?? 0);
    }

    /** @return array{total: int, items: array<int, array<string, mixed>>} */
    public function list(string $folder, int $page, int $perPage, ?string $search = null): array
    {
        $stream = $this->open($folder);
        $uids = imap_sort($stream, SORTARRIVAL, true, SE_UID, $this->criteria($search), 'UTF-8') ?: [];
        $pageUids = array_slice($uids, ($page - 1) * $perPage, $perPage);

        if (! $pageUids) {
            return ['total' => count($uids), 'items' => []];
        }

        $overview = collect(imap_fetch_overview($stream, implode(',', $pageUids), FT_UID) ?: [])->keyBy('uid');

        $items = collect($pageUids)->map(fn ($uid) => $overview->get($uid))->filter()->map(fn ($row) => [
            'uid' => (int) $row->uid,
            'from' => $this->displayName($row->from ?? ''),
            'to' => $this->displayName($row->to ?? ''),
            'subject' => $this->decodeHeader($row->subject ?? ''),
            'date' => isset($row->udate) ? Carbon::createFromTimestamp($row->udate) : null,
            'seen' => (bool) ($row->seen ?? false),
        ])->values()->all();

        return ['total' => count($uids), 'items' => $items];
    }

    /** @return array<string, mixed>|null */
    public function read(string $folder, int $uid): ?array
    {
        $stream = $this->open($folder);
        if (! imap_msgno($stream, $uid)) {
            return null;
        }

        $headers = imap_rfc822_parse_headers(imap_fetchheader($stream, $uid, FT_UID));
        $parts = $this->parts(imap_fetchstructure($stream, $uid, FT_UID));

        $text = null;
        $html = null;
        foreach ($parts as $part) {
            if ($part['filename'] === null && $part['subtype'] === 'PLAIN' && $text === null) {
                $text = $this->body($stream, $uid, $part);
            } elseif ($part['filename'] === null && $part['subtype'] === 'HTML' && $html === null) {
                $html = $this->body($stream, $uid, $part);
            }
        }

        imap_setflag_full($stream, (string) $uid, '\\Seen', ST_UID);

        return [
            'uid' => $uid,
            'subject' => $this->decodeHeader($headers->subject ?? ''),
            'from' => $this->addresses($headers->from ?? []),
            'reply_to' => $this->addresses($headers->reply_to ?? []),
            'to' => $this->addresses($headers->to ?? []),
            'cc' => $this->addresses($headers->cc ?? []),
            'date' => isset($headers->date) ? rescue(fn () => Carbon::parse($headers->date), null, false) : null,
            'message_id' => $headers->message_id ?? null,
            'references' => $headers->references ?? null,
            'text' => $text,
            'html' => $html,
            'attachments' => array_values(array_filter($parts, fn ($p) => $p['filename'] !== null)),
        ];
    }

    /** @return array{filename: string, content: string}|null */
    public function attachment(string $folder, int $uid, string $number): ?array
    {
        $stream = $this->open($folder);
        if (! imap_msgno($stream, $uid)) {
            return null;
        }

        foreach ($this->parts(imap_fetchstructure($stream, $uid, FT_UID)) as $part) {
            if ($part['number'] === $number && $part['filename'] !== null) {
                return ['filename' => $part['filename'], 'content' => $this->rawBody($stream, $uid, $part)];
            }
        }

        return null;
    }

    public function move(string $folder, int $uid, string $target): void
    {
        $stream = $this->open($folder);
        $this->ensureFolder($stream, $target);

        if (! imap_mail_move($stream, (string) $uid, self::FOLDERS[$target], CP_UID)) {
            throw new RuntimeException('The message could not be moved.');
        }
        imap_expunge($stream);
    }

    public function delete(string $folder, int $uid): void
    {
        $stream = $this->open($folder);
        imap_delete($stream, (string) $uid, FT_UID);
        imap_expunge($stream);
    }

    /**
     * @param  array<int, string>  $to
     * @param  array<int, string>  $cc
     * @param  array<int, UploadedFile>  $attachments
     * @return bool Whether a copy reached the Sent folder.
     */
    public function send(array $to, array $cc, string $subject, string $body, array $attachments = [], ?string $inReplyTo = null, ?string $references = null): bool
    {
        $mailer = Mail::build([
            'transport' => 'smtp',
            'scheme' => 'smtps',
            'host' => self::HOST,
            'port' => 465,
            'username' => $this->mailbox->address,
            'password' => $this->mailbox->password,
            'verify_peer' => false,
            'timeout' => 20,
        ]);

        $sent = $mailer->raw($body, function (Message $message) use ($to, $cc, $subject, $attachments, $inReplyTo, $references) {
            $message->from($this->mailbox->address, $this->mailbox->name)->to($to)->subject($subject);
            if ($cc) {
                $message->cc($cc);
            }
            foreach ($attachments as $file) {
                $message->attach($file->getRealPath(), ['as' => $file->getClientOriginalName(), 'mime' => $file->getMimeType()]);
            }
            if ($inReplyTo) {
                $message->getHeaders()->addTextHeader('In-Reply-To', $inReplyTo);
                $message->getHeaders()->addTextHeader('References', trim($references.' '.$inReplyTo));
            }
        });

        // The mail already left, so a failed copy must not read as a failed send.
        try {
            $stream = $this->open('sent');

            return imap_append($stream, self::IMAP_ROOT.self::FOLDERS['sent'], $sent->toString(), '\\Seen');
        } catch (RuntimeException $e) {
            Log::warning('Could not save sent mail: '.$e->getMessage());

            return false;
        }
    }

    /** @return Connection */
    protected function open(string $folder)
    {
        imap_timeout(IMAP_OPENTIMEOUT, 10);
        imap_timeout(IMAP_READTIMEOUT, 30);

        $path = self::IMAP_ROOT.self::FOLDERS[$folder];
        $this->stream = @imap_open($path, $this->mailbox->address, $this->mailbox->password, 0, 1);

        if (! $this->stream && $folder !== 'inbox') {
            // cPanel creates Sent, Trash and spam on first use.
            $this->ensureFolder($this->open('inbox'), $folder);
            @imap_close($this->stream);
            $this->stream = @imap_open($path, $this->mailbox->address, $this->mailbox->password, 0, 1);
        }

        if (! $this->stream) {
            throw new RuntimeException('Could not open '.$this->mailbox->address.': '.imap_last_error());
        }

        return $this->stream;
    }

    protected function ensureFolder($stream, string $folder): void
    {
        $path = self::IMAP_ROOT.self::FOLDERS[$folder];
        if (! imap_list($stream, self::IMAP_ROOT, self::FOLDERS[$folder])) {
            @imap_createmailbox($stream, $path);
            @imap_subscribe($stream, $path);
        }
    }

    protected function criteria(?string $search): string
    {
        $search = trim(str_replace(["\r", "\n"], ' ', (string) $search));

        return $search === '' ? 'ALL' : 'TEXT "'.addcslashes($search, '"\\').'"';
    }

    /** Flattens the MIME tree into the parts we can show or download. */
    protected function parts(object $part, string $number = ''): array
    {
        if (! empty($part->parts) && $part->type !== TYPEMESSAGE) {
            $found = [];
            foreach ($part->parts as $i => $child) {
                $found = array_merge($found, $this->parts($child, ltrim($number.'.'.($i + 1), '.')));
            }

            return $found;
        }

        return [[
            'number' => $number === '' ? '1' : $number,
            'subtype' => strtoupper($part->subtype ?? ''),
            'encoding' => $part->encoding ?? 0,
            'charset' => $this->parameter($part, 'charset'),
            'filename' => $this->filename($part) ?? (($part->type ?? 0) === TYPETEXT ? null : 'attachment-'.($number ?: '1')),
            'size' => $part->bytes ?? 0,
        ]];
    }

    protected function parameter(object $part, string $name): ?string
    {
        foreach (array_merge($part->dparameters ?? [], $part->parameters ?? []) as $param) {
            if (strtolower($param->attribute) === $name) {
                return $param->value;
            }
        }

        return null;
    }

    protected function filename(object $part): ?string
    {
        $extended = '';
        foreach (array_merge($part->dparameters ?? [], $part->parameters ?? []) as $param) {
            if (str_starts_with(strtolower($param->attribute), 'filename*')) {
                $extended .= $param->value;
            }
        }
        if ($extended !== '') {
            $value = str_contains($extended, "''") ? explode("''", $extended, 2)[1] : $extended;

            return mb_scrub(rawurldecode($value), 'UTF-8');
        }

        $name = $this->parameter($part, 'filename') ?? $this->parameter($part, 'name');

        return $name === null ? null : $this->decodeHeader($name);
    }

    protected function rawBody($stream, int $uid, array $part): string
    {
        $body = imap_fetchbody($stream, $uid, $part['number'], FT_UID | FT_PEEK) ?: '';

        return match ($part['encoding']) {
            ENCBASE64 => base64_decode($body),
            ENCQUOTEDPRINTABLE => quoted_printable_decode($body),
            default => $body,
        };
    }

    protected function body($stream, int $uid, array $part): string
    {
        return $this->toUtf8($this->rawBody($stream, $uid, $part), $part['charset']);
    }

    protected function addresses(array $list): array
    {
        return array_values(array_filter(array_map(function ($a) {
            if (empty($a->mailbox) || empty($a->host)) {
                return null;
            }

            return ['name' => $this->decodeHeader($a->personal ?? ''), 'email' => $a->mailbox.'@'.$a->host];
        }, $list)));
    }

    /** "Rahima Akter <r@example.com>" reads as "Rahima Akter" in a list; a bare address stays as it is. */
    protected function displayName(?string $value): string
    {
        $decoded = $this->decodeHeader($value);
        $name = trim((string) preg_replace('/\s*<[^>]*>/', '', $decoded), " \t\"'");

        return $name !== '' ? $name : trim($decoded, '<> ');
    }

    protected function decodeHeader(?string $value): string
    {
        $out = '';
        foreach (imap_mime_header_decode((string) $value) ?: [] as $piece) {
            $out .= $this->toUtf8($piece->text, $piece->charset);
        }

        return $out;
    }

    protected function toUtf8(string $text, ?string $charset): string
    {
        $charset = strtoupper((string) $charset);
        if ($charset !== '' && ! in_array($charset, ['DEFAULT', 'UTF-8', 'US-ASCII'], true)) {
            $converted = @iconv($charset, 'UTF-8//IGNORE', $text);
            $text = $converted === false ? $text : $converted;
        }

        return mb_scrub($text, 'UTF-8');
    }
}
