<?php

namespace App\Services;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Http;

/**
 * Sends one transactional email through Mailjet's HTTPS API.
 *
 * The free Render web service blocks outbound SMTP ports, so the app posts to
 * the API over 443 instead. When the two settings are missing the caller falls
 * back to Laravel's normal mail transport.
 */
class ApiMailer
{
    public static function configured(): bool
    {
        return filled(config('services.mailjet.key')) && filled(config('services.mailjet.secret'));
    }

    public function send(string $toEmail, ?string $toName, MailMessage $message): void
    {
        $actionUrl = $message->actionUrl ?? '';
        $actionText = $message->actionText ?? '';

        $lines = array_merge(
            array_values($message->introLines),
            array_values($message->outroLines),
        );

        $text = ($message->greeting ? $message->greeting."\n\n" : '')
            .implode("\n", array_map(static fn ($line) => strip_tags((string) $line), $lines))
            .($actionUrl !== '' ? "\n\n".$actionText.": ".$actionUrl : '');

        $paragraphs = '';
        foreach ($lines as $line) {
            $paragraphs .= '<p style="margin:0 0 12px;font-size:16px;line-height:1.7;color:#2A332E">'.e(strip_tags((string) $line)).'</p>';
        }

        $button = $actionUrl !== ''
            ? '<p style="margin:22px 0"><a href="'.e($actionUrl).'" style="display:inline-block;padding:12px 22px;border-radius:10px;background:#B4703A;color:#F6F1E7;text-decoration:none;font-size:16px">'.e($actionText).'</a></p>'
            : '';

        $html = '<div dir="rtl" style="background:#F6F1E7;padding:28px;font-family:Tahoma,Arial,sans-serif">'
            .'<div style="max-width:560px;margin:0 auto;background:#FFFFFF;border-radius:14px;padding:26px">'
            .'<div style="font-size:20px;font-weight:bold;color:#14201C;margin-bottom:16px">تركيبة</div>'
            .($message->greeting ? '<p style="margin:0 0 14px;font-size:17px;color:#14201C">'.e(strip_tags($message->greeting)).'</p>' : '')
            .$paragraphs
            .$button
            .'<p style="margin:20px 0 0;font-size:12px;color:#6B7A72">تركيبة · مجتمع صنّاع العطور</p>'
            .'</div></div>';

        Http::withBasicAuth((string) config('services.mailjet.key'), (string) config('services.mailjet.secret'))
            ->timeout(20)
            ->acceptJson()
            ->post('https://api.mailjet.com/v3.1/send', [
                'Messages' => [[
                    'From' => [
                        'Email' => (string) config('mail.from.address'),
                        'Name' => (string) config('mail.from.name'),
                    ],
                    'To' => [[
                        'Email' => $toEmail,
                        'Name' => (string) ($toName ?? ''),
                    ]],
                    'Subject' => (string) ($message->subject ?? ''),
                    'TextPart' => $text,
                    'HTMLPart' => $html,
                ]],
            ])
            ->throw();
    }
}
