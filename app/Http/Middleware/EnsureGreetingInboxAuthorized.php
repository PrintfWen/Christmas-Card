<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGreetingInboxAuthorized
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $configuredUser = (string) env('GREETING_INBOX_USER', '');
        $configuredPassword = (string) env('GREETING_INBOX_PASSWORD', '');

        if ($configuredUser === '' || $configuredPassword === '') {
            abort(503, 'Greeting inbox credentials are not configured.');
        }

        $providedUser = (string) $request->getUser();
        $providedPassword = (string) $request->getPassword();

        if ($providedUser === '' && $request->headers->has('Authorization')) {
            $authorization = (string) $request->header('Authorization');

            if (str_starts_with($authorization, 'Basic ')) {
                $decoded = base64_decode(substr($authorization, 6), true);

                if ($decoded !== false) {
                    [$providedUser, $providedPassword] = array_pad(explode(':', $decoded, 2), 2, '');
                }
            }
        }

        if (
            ! hash_equals($configuredUser, $providedUser)
            || ! hash_equals($configuredPassword, $providedPassword)
        ) {
            return response('Unauthorized', 401, [
                'WWW-Authenticate' => 'Basic realm="Greeting Inbox", charset="UTF-8"',
            ]);
        }

        return $next($request);
    }
}
