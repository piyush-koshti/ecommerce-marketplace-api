<?php

namespace App\Services\Payments;

use App\Models\PaymentIntent;

interface PaymentGateway
{
    public function createOrder(PaymentIntent $intent): array;

    public function findOrder(PaymentIntent $intent): ?array;

    public function payments(string $orderId): array;

    public function payment(string $paymentId): array;
}
