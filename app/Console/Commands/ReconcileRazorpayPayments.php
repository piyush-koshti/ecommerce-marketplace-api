<?php

namespace App\Console\Commands;

use App\Models\PaymentIntent;
use App\Services\Payments\RazorpayPayments;
use Illuminate\Console\Command;
use Throwable;

class ReconcileRazorpayPayments extends Command
{
    protected $signature = 'payments:reconcile-razorpay {--attempt= : Limit to this local attempt UUID}';

    protected $description = 'Reconcile unresolved Razorpay Test Mode payments and release expired stock reservations';

    public function handle(RazorpayPayments $payments): int
    {
        $failed = false;
        PaymentIntent::where('provider', 'razorpay')->where('environment', 'test')
            ->where(fn ($query) => $query->whereNull('captured_at')
                ->orWhereHas('order', fn ($order) => $order->where('status', 'pending_payment')->where('payment_status', 'pending')))
            ->when($this->option('attempt'), fn ($query, $attempt) => $query->where('attempt_id', $attempt))
            ->chunkById(50, function ($intents) use ($payments, &$failed) {
                foreach ($intents as $intent) {
                    try {
                        $payments->releaseExpired($intent);
                        $payments->reconcile($intent);
                    } catch (Throwable) {
                        $this->error('Payment attempt '.$intent->attempt_id.' requires reconciliation.');
                        $failed = true;
                    }
                }
            });

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
