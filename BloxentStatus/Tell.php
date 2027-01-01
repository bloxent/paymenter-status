<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;
use Throwable;

/** Says to the team that something stopped or works again. Customers hear of it only from the team. */
class Tell
{
    public static function team(Part $part, string $now, ?string $why = null): void
    {
        $text = match ($now) {
            'down' => "$part->name does not work", 'up' => "$part->name works again", default => "$part->name needs somebody",
        }.($why ? ": $why." : '.');
        $to = array_values(array_filter(preg_split('/[\s,;]+/', (string) config('bxstatus.mail')), fn (string $one): bool => filter_var($one, FILTER_VALIDATE_EMAIL) !== false));
        // A dead mail server must not stop the next look.
        try {
            if ($to && ! config('settings.mail_disable')) {
                Mail::raw("$text\n\n".now()->isoFormat('LLL')."\n".route('bxstatus.page'), fn (Message $mail) => $mail->to($to)->subject($text));
            }
        } catch (Throwable $e) {
            report($e);
        }
        try {
            $hook = (string) config('bxstatus.hook');
            // "text" and "content": most programs for teams read one of them.
            $hook === '' || Http::connectTimeout(3)->timeout(5)->withoutRedirecting()->asJson()->post($hook, ['text' => $text, 'content' => $text, 'part' => $part->name, 'state' => $now, 'why' => $why, 'at' => now()->toIso8601String(), 'url' => route('bxstatus.page')])->throw();
        } catch (Throwable $e) {
            // Its address may hold a secret, so it does not go into the log.
            report(new \Exception('Status: nobody took the message of "'.$text.'" ('.class_basename($e).').'));
        }
    }
}
