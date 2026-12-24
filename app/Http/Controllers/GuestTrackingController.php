<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\GuestTrackingRequest;
use App\Models\Order;
use App\Notifications\EmailOtpNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

class GuestTrackingController extends Controller
{
    public function send(GuestTrackingRequest $request): RedirectResponse
    {
        $email = strtolower($request->validated('email'));
        $number = strtoupper($request->validated('order_number'));
        $key = 'tracking:'.hash('sha256', $number.'|'.$email.'|'.$request->session()->getId());
        $request->session()->put('tracking.challenge', $key);
        $code = (string) random_int(100000, 999999);
        $hash = Hash::make($code);
        $order = Order::whereNull('user_id')->where('order_number', $number)->first();
        if ($order && hash_equals(strtolower((string) $order->guest_email), $email)
            && in_array(config('mail.default'), ['smtp', 'ses', 'postmark', 'resend', 'mailgun', 'array'], true)
            && Cache::add('tracking-send:'.hash('sha256', $email), true, 60)) {
            Cache::put($key, ['id' => $order->id, 'hash' => $hash, 'attempts' => 0, 'expires' => now()->addMinutes(10)->timestamp], 600);
            Notification::route('mail', $order->guest_email)->notify(new EmailOtpNotification($code));
        }

        return to_route('tracking.form');
    }

    public function verify(Request $request): RedirectResponse
    {
        $code = $request->input('code');
        abort_unless(is_string($code), 422);
        $key = $request->session()->get('tracking.challenge');
        abort_unless(is_string($key), 403);
        $id = Cache::lock($key.':verify', 10)->get(function () use ($key, $code): ?int {
            $challenge = Cache::get($key);
            if (! is_int($challenge['expires'] ?? null) || $challenge['expires'] <= now()->timestamp) {
                return null;
            }
            if (preg_match('/^[0-9]{6}$/D', $code) && Hash::check($code, $challenge['hash'])) {
                Cache::forget($key);

                return $challenge['id'];
            }
            if (++$challenge['attempts'] >= 5) {
                Cache::forget($key);
            } else {
                Cache::put($key, $challenge, max(1, $challenge['expires'] - now()->timestamp));
            }

            return null;
        });
        if (! $id) {
            return to_route('tracking.form')->withErrors(['code' => 'Invalid or expired code.']);
        }
        $request->session()->forget('tracking.challenge');
        $request->session()->put('tracking.order', $id);

        return redirect(URL::temporarySignedRoute('tracking.show', now()->addMinutes(15), ['order' => $id], false));
    }

    public function show(Request $request, int $order): Response
    {
        abort_unless($request->session()->get('tracking.order') === $order, 403);
        $record = Order::whereNull('user_id')->whereNotNull('guest_email')->with(['sellerOrders.shipments.items', 'histories:id,order_id,seller_order_id,to_status,created_at'])->findOrFail($order);

        return response()->view('storefront.account.tracking', ['record' => $record])
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
