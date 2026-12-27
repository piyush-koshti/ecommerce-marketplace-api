<?php

namespace App\Services;

use Symfony\Component\Mime\Email;

interface CampaignProvider
{
    public function ready(): bool;

    public function capture(Email $message, ?string $key): void;

    public function authenticate(string $body, string $signature): bool;
}
