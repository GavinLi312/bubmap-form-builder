<?php

namespace Bubmap\FormBuilder\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Checks a Turnstile token with Cloudflare.
 *
 * A form opts in from its settings, so only the forms that need it pay for a
 * network round trip on submit. The check fails closed: without a secret key,
 * without a token, or when Cloudflare cannot be reached, the answer is refused
 * rather than stored unverified. Cloudflare tokens are single-use, so a
 * visitor whose answer failed validation has to solve the widget again.
 */
class TurnstileVerifier
{
    public function verify(mixed $token, ?string $remoteIp = null): bool
    {
        $secret = trim((string) config('services.turnstile.secret'));

        if ($secret === '' || ! is_string($token) || trim($token) === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.turnstile.timeout', 5))
                ->post((string) config('services.turnstile.verify_url'), array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ], static fn (mixed $value): bool => $value !== null && $value !== ''));

            return $response->successful() && $response->json('success') === true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
