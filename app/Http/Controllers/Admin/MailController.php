<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mailbox;
use App\Support\MailboxClient;
use App\Support\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MailController extends Controller
{
    private const PER_PAGE = 25;

    private const FOLDER_NAV = [
        'inbox' => ['label' => 'Inbox', 'icon' => 'inbox'],
        'sent' => ['label' => 'Sent', 'icon' => 'send'],
        'spam' => ['label' => 'Spam', 'icon' => 'alert'],
        'trash' => ['label' => 'Trash', 'icon' => 'trash'],
    ];

    public function home()
    {
        $mailbox = Mailbox::orderBy('id')->first();

        return $mailbox
            ? redirect()->route('admin.mail.folder', $mailbox)
            : redirect()->route('admin.mail.accounts');
    }

    public function folder(Request $request, Mailbox $mailbox, string $folder = 'inbox')
    {
        $data = $request->validate(['q' => 'nullable|string|max:120']);
        $page = max(1, $request->integer('page', 1));
        $error = null;
        $result = ['total' => 0, 'items' => []];

        try {
            $result = $this->client($mailbox)->list($folder, $page, self::PER_PAGE, $data['q'] ?? null);
        } catch (RuntimeException $e) {
            Log::warning($e->getMessage());
            $error = "Could not reach {$mailbox->address}. Check its password in Mail accounts.";
        }

        $messages = new LengthAwarePaginator($result['items'], $result['total'], self::PER_PAGE, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('admin.mail.index', [
            'messages' => $messages,
            'error' => $error,
        ] + $this->frame($mailbox, $folder));
    }

    public function show(Request $request, Mailbox $mailbox, string $folder, int $uid)
    {
        $message = $this->fetch($mailbox, $folder, $uid);
        Cache::forget("mail.unread.{$mailbox->id}");

        $showImages = $request->boolean('images');

        return view('admin.mail.show', [
            'message' => $message,
            'document' => $message['html'] !== null ? $this->document($message['html'], $showImages) : null,
            'hasImages' => $message['html'] !== null && stripos($message['html'], '<img') !== false,
            'showImages' => $showImages,
        ] + $this->frame($mailbox, $folder));
    }

    public function attachment(Mailbox $mailbox, string $folder, int $uid, string $part)
    {
        $file = null;
        $this->act(function () use ($mailbox, $folder, $uid, $part, &$file) {
            $file = $this->client($mailbox)->attachment($folder, $uid, $part);
        });
        abort_unless($file, 404);

        // Always a download: attachments come from strangers and must never render on the admin origin.
        $name = preg_replace('/[\x00-\x1f\/\\\\]+/', '_', $file['filename']);

        return response($file['content'], 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $name, Str::ascii($name)),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function compose(Request $request, Mailbox $mailbox)
    {
        $data = $request->validate([
            'folder' => 'nullable|in:'.implode(',', array_keys(MailboxClient::FOLDERS)),
            'uid' => 'nullable|integer|min:1',
            'mode' => 'nullable|in:reply,forward',
        ]);

        $draft = ['to' => '', 'cc' => '', 'subject' => '', 'body' => "\n".$this->signature(), 'in_reply_to' => '', 'references' => ''];
        if (! empty($data['uid']) && ! empty($data['folder'])) {
            $draft = $this->draftFrom(
                $this->fetch($mailbox, $data['folder'], (int) $data['uid']),
                $data['mode'] ?? 'reply',
            );
        }

        return view('admin.mail.compose', [
            'draft' => $draft,
            'heading' => match ($data['mode'] ?? null) {
                'forward' => 'Forward mail',
                'reply' => 'Reply',
                default => 'Write mail',
            },
        ] + $this->frame($mailbox, ''));
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'mailbox_id' => 'required|exists:mailboxes,id',
            'to' => 'required|string|max:2000',
            'cc' => 'nullable|string|max:2000',
            'subject' => 'required|string|max:200',
            'body' => 'required|string|max:100000',
            'in_reply_to' => ['nullable', 'string', 'max:500', 'regex:/^<[^\s<>]+>$/D'],
            'references' => ['nullable', 'string', 'max:2000', 'regex:/^(<[^\s<>]+>\s?)*$/D'],
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt,zip',
        ]);

        $to = $this->splitAddresses($data['to']);
        $cc = $this->splitAddresses($data['cc'] ?? '');
        Validator::make(compact('to', 'cc'), [
            'to' => 'required|array|max:20',
            'to.*' => 'email:rfc',
            'cc' => 'array|max:20',
            'cc.*' => 'email:rfc',
        ], ['to.*.email' => 'Check the To address: :input', 'cc.*.email' => 'Check the Cc address: :input'])->validate();

        $mailbox = Mailbox::findOrFail($data['mailbox_id']);

        try {
            $saved = $this->client($mailbox)->send(
                $to, $cc, Sanitizer::headerSafe($data['subject']), $data['body'],
                $request->file('attachments', []), $data['in_reply_to'] ?? null, $data['references'] ?? null,
            );
        } catch (TransportExceptionInterface $e) {
            Log::warning('Mail send failed for '.$mailbox->address.': '.$e->getMessage());

            return back()->withInput()->with('error', 'The mail was not sent. The mail server refused it, so please try again.');
        }

        return redirect()->route('admin.mail.folder', [$mailbox, 'sent'])->with(
            $saved ? 'success' : 'error',
            $saved ? 'Mail sent.' : 'Mail sent, but the copy could not be saved in Sent.',
        );
    }

    public function move(Request $request, Mailbox $mailbox, string $folder, int $uid)
    {
        $data = $request->validate(['target' => 'required|in:inbox,trash']);
        abort_if($data['target'] === $folder, 422);

        $this->act(fn () => $this->client($mailbox)->move($folder, $uid, $data['target']));

        return redirect()->route('admin.mail.folder', [$mailbox, $folder])
            ->with('success', $data['target'] === 'trash' ? 'Moved to Trash.' : 'Moved to Inbox.');
    }

    public function destroy(Mailbox $mailbox, int $uid)
    {
        $this->act(fn () => $this->client($mailbox)->delete('trash', $uid));

        return redirect()->route('admin.mail.folder', [$mailbox, 'trash'])->with('success', 'Mail deleted for good.');
    }

    public function accounts(Request $request)
    {
        $this->superAdminOnly($request);

        return view('admin.mail.accounts', ['mailboxes' => Mailbox::orderBy('id')->get()]);
    }

    public function storeAccount(Request $request)
    {
        $this->superAdminOnly($request);

        $data = $request->validate([
            'address' => 'required|email:rfc|max:160|unique:mailboxes,address',
            'name' => 'required|string|max:120',
            'password' => 'required|string|max:200',
        ]);

        $mailbox = new Mailbox($data);
        if (! $this->canLogin($mailbox)) {
            return back()->withInput($request->except('password'))
                ->with('error', "Could not sign in to {$data['address']}. Create it in cPanel first, then check the password.");
        }
        $mailbox->save();

        return back()->with('success', 'Mail account added.');
    }

    public function updateAccount(Request $request, Mailbox $mailbox)
    {
        $this->superAdminOnly($request);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'password' => 'nullable|string|max:200',
        ]);

        $mailbox->name = $data['name'];
        if (! empty($data['password'])) {
            $mailbox->password = $data['password'];
            if (! $this->canLogin($mailbox)) {
                return back()->with('error', "That password does not sign in to {$mailbox->address}. Nothing was changed.");
            }
        }
        $mailbox->save();
        Cache::forget("mail.unread.{$mailbox->id}");

        return back()->with('success', 'Mail account updated.');
    }

    public function destroyAccount(Request $request, Mailbox $mailbox)
    {
        $this->superAdminOnly($request);

        $mailbox->delete();
        Cache::forget("mail.unread.{$mailbox->id}");

        return back()->with('success', "{$mailbox->address} removed from the admin. The mailbox itself stays in cPanel.");
    }

    /** Mailbox passwords are secrets, which only super admins handle (same rule as secret settings). */
    private function superAdminOnly(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 403);
    }

    private function client(Mailbox $mailbox): MailboxClient
    {
        return app(MailboxClient::class, ['mailbox' => $mailbox]);
    }

    private function canLogin(Mailbox $mailbox): bool
    {
        try {
            $this->client($mailbox)->unreadCount();

            return true;
        } catch (RuntimeException $e) {
            Log::warning($e->getMessage());

            return false;
        }
    }

    private function fetch(Mailbox $mailbox, string $folder, int $uid): array
    {
        $message = null;
        $this->act(function () use ($mailbox, $folder, $uid, &$message) {
            $message = $this->client($mailbox)->read($folder, $uid);
        });
        abort_unless($message, 404);

        return $message;
    }

    private function act(callable $action): void
    {
        try {
            $action();
        } catch (RuntimeException $e) {
            Log::warning($e->getMessage());
            abort(503, 'The mail server could not be reached.');
        }
    }

    /** Mailbox tabs and folder links shared by the list and reading screens. */
    private function frame(Mailbox $mailbox, string $folder): array
    {
        $mailboxes = Mailbox::orderBy('id')->get();

        return [
            'mailbox' => $mailbox,
            'folder' => $folder,
            'folders' => self::FOLDER_NAV,
            'mailboxes' => $mailboxes,
            'unread' => $mailboxes->mapWithKeys(fn (Mailbox $m) => [$m->id => $this->cachedUnread($m)]),
        ];
    }

    private function cachedUnread(Mailbox $mailbox): ?int
    {
        return Cache::remember("mail.unread.{$mailbox->id}", 60, function () use ($mailbox) {
            try {
                return $this->client($mailbox)->unreadCount();
            } catch (RuntimeException) {
                return null;
            }
        });
    }

    /**
     * The sanitized mail for a sandboxed srcdoc frame. The frame's own CSP stops remote images
     * and CSS from loading until staff ask for them, so opening a mail cannot confirm it was read.
     */
    private function document(string $html, bool $showImages): string
    {
        $imageSources = $showImages ? 'data: https:' : 'data:';

        return '<!DOCTYPE html><html><head><meta charset="utf-8">'
            .'<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src '.$imageSources.'">'
            .'<base target="_blank">'
            // System fonts only: this CSP blocks web fonts, and a name like Inter would then pick up whatever copy the PC has installed, which can render as symbols.
            .'<style>body{margin:0;font:15px/1.6 "Segoe UI",Roboto,Arial,"Nirmala UI","Noto Sans Bengali",sans-serif;color:#1e293b;overflow-wrap:anywhere}img{max-width:100%;height:auto}table{max-width:100%}</style>'
            .'</head><body>'.Sanitizer::mail($html).'</body></html>';
    }

    private function draftFrom(array $message, string $mode): array
    {
        $original = $message['text'] ?? html_entity_decode(strip_tags(
            preg_replace('/<br\s*\/?>|<\/(p|div|tr)>/i', "\n", (string) $message['html']),
        ), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $sender = $message['from'][0]['email'] ?? '';
        $when = $message['date'] ? dhaka_time($message['date']) : '';
        $subject = $message['subject'];

        if ($mode === 'forward') {
            return [
                'to' => '', 'cc' => '', 'in_reply_to' => '', 'references' => '',
                'subject' => preg_match('/^fwd?:/i', $subject) ? $subject : 'Fwd: '.$subject,
                'body' => "\n".$this->signature()."\n\n---------- Forwarded mail ----------\nFrom: {$sender}\nDate: {$when}\nSubject: {$subject}\n\n".trim($original),
            ];
        }

        return [
            'to' => $message['reply_to'][0]['email'] ?? $sender,
            'cc' => '',
            'subject' => preg_match('/^re:/i', $subject) ? $subject : 'Re: '.$subject,
            'body' => "\n".$this->signature()."\n\nOn {$when}, {$sender} wrote:\n".preg_replace('/^/m', '> ', trim($original)),
            'in_reply_to' => $message['message_id'] ?? '',
            'references' => $message['references'] ?? '',
        ];
    }

    /** Editable in the message box before sending. */
    private function signature(): string
    {
        return collect([
            "\n-- ",
            setting('site_name', config('app.name')),
            setting('hotline') ? 'Hotline: '.setting('hotline') : null,
            parse_url(config('app.url'), PHP_URL_HOST),
        ])->filter()->implode("\n");
    }

    /** @return array<int, string> */
    private function splitAddresses(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $value))));
    }
}
