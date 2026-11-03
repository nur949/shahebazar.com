<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Emails form submissions to the sales inbox set in the admin panel. */
class Notifier
{
    public static function send(string $subject, array $fields, ?string $replyTo = null): void
    {
        $to = setting('order_email') ?: setting('email');
        if (! $to) {
            return;
        }
        $body = collect($fields)->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v, $k) => $k.": ".$v)->implode("\n\n");
        $body .= "\n\nReceived: ".now()->timezone('Asia/Dhaka')->format('d M Y, h:i A').' (Dhaka time)';

        try {
            $subject = Sanitizer::headerSafe(mb_substr($subject, 0, 150));
            $replyTo = $replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : null;
            Mail::raw($body, function ($m) use ($to, $subject, $replyTo) {
                $m->to($to)->subject($subject);
                if ($replyTo) {
                    $m->replyTo($replyTo);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('Form notification email failed: '.$e->getMessage());
        }
    }
}
