<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class NoticeEmail
{
    public const SECURITY = [
        'verification' => 'Verify your email using :link',
        'reset' => 'Reset your password using :link',
    ];

    /**
     * @param  array<string,string>  $values
     * @return array{revision:int,name:?string,subject:string,html:?string}
     */
    public static function render(object $template, array $values, string $fallback = 'Order update'): array
    {
        $subject = trim(strtr($template->subject ?? '', $values));
        if ($subject === '' || mb_strlen($subject) > 160 || preg_match('/[\x00-\x1f\x7f]/', $subject)) {
            $subject = $fallback;
        }
        $html = $template->html_body;
        if ($html && ! preg_match('/[<>{}\x00]/', preg_replace('~</?(?:p|strong|em)>|<br>~', '', $html))) {
            $html = strtr($html, array_map('e', $values));
        } else {
            $html = null;
        }

        return ['revision' => $template->id, 'name' => $template->template_name, 'subject' => $subject, 'html' => $html];
    }

    public static function resetUrl(User $user, #[\SensitiveParameter] string $token): string
    {
        return route('storefront.auth', [
            'page' => 'reset-password',
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]);
    }

    public static function securityLink(User $user, string $topic, #[\SensitiveParameter] string $url): bool
    {
        $template = DB::table('notice_templates')->where('channel', 'email')->where('topic', $topic)->latest('id')->first();
        if (! $template?->active || ! isset(self::SECURITY[$topic]) || str_contains($template->subject ?? '', ':link')) {
            return false;
        }

        $reset = $topic === 'reset';
        $minutes = $reset ? config('auth.passwords.'.config('auth.defaults.passwords').'.expire') : 60;
        $footer = "This link expires in {$minutes} minutes. Ignore this message if you did not request it.";
        $values = [':link' => $url];
        $content = self::render($template, $values, $reset ? 'Reset your password' : 'Verify your email address');
        $plain = strtr($template->body, $values)."\n\n".$footer;
        $sent = Mail::raw($plain, function (Message $message) use ($user, $content, $footer): void {
            $message->to($user->email)->subject($content['subject']);
            if ($content['html']) {
                $message->getSymfonyMessage()->html($content['html'].'<p>'.e($footer).'</p>');
            }
        });

        if (! $sent) {
            throw new \RuntimeException('Security email was not accepted.');
        }

        return true;
    }
}
