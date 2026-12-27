<?php

namespace App\Services;

use Illuminate\Mail\Transport\ArrayTransport;
use Symfony\Component\Mime\Email;

class SimulatedCampaignProvider implements CampaignProvider
{
    public function ready(): bool
    {
        $settings = config('marketplace.campaign_provider');
        foreach (['sender', 'recipient'] as $field) {
            $address = $settings[$field] ?? null;
            if (! is_string($address) || ! filter_var($address, FILTER_VALIDATE_EMAIL) || ! str_ends_with($address, '.test')) {
                return false;
            }
        }

        return $settings['driver'] === 'simulation' && in_array($settings['recipient'], $settings['allowlist'], true);
    }

    public function capture(Email $message, ?string $key): void
    {
        abort_unless($this->ready(), 503);
        $message->from(config('marketplace.campaign_provider.sender'))->to(config('marketplace.campaign_provider.recipient'));
        if ($key !== null) {
            $message->getHeaders()->addTextHeader('Idempotency-Key', $key);
        }
        $transport = new ArrayTransport;
        $transport->send($message);
        abort_unless($transport->messages()->count() === 1, 500);
    }

    public function authenticate(string $body, string $signature): bool
    {
        $secret = config('marketplace.campaign_provider.event_secret');

        return $this->ready() && is_string($secret) && strlen($secret) >= 32
            && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }
}
