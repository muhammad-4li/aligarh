<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the landlord webhook that creates and updates schools.
 *
 * The caller (Invoice Ninja) must send the shared secret in the X-Aligarh-Webhook-Secret
 * header; set the same value in LANDLORD_WEBHOOK_SECRET. With no secret configured the
 * webhook is closed, so a missing setting can never leave it open.
 */
class VerifyLandlordWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.landlord_webhook.secret');
        $given = (string) $request->header('X-Aligarh-Webhook-Secret', '');

        if ($secret === '' || ! hash_equals($secret, $given)) {
            return response()->json(['message' => 'Unauthorized webhook call.'], 401);
        }

        return $next($request);
    }
}
