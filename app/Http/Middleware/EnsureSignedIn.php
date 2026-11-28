<?php

namespace App\Http\Middleware;

use App\Support\SignInSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends anyone who has not entered their mobile number to the sign-in screen.
 */
class EnsureSignedIn
{
    public function __construct(private SignInSession $signIn) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->signIn->check()) {
            return redirect()->guest(route('signin'));
        }

        return $next($request);
    }
}
