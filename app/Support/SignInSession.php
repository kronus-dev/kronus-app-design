<?php

namespace App\Support;

/**
 * Simulated sign-in: any mobile number lets the foreman in. Only a session flag
 * is kept; who the user is still comes from CurrentUser (config) until real
 * authentication replaces both.
 */
class SignInSession
{
    public const SIGNED_IN = 'kronos.signed_in';

    public const PHONE = 'kronos.phone';

    /** Set on sign-in so the next screen plays the "Olá" greeting fade-out. */
    public const INTRO = 'kronos.intro';

    public function check(): bool
    {
        return (bool) session(self::SIGNED_IN, false);
    }

    public function phone(): ?string
    {
        return session(self::PHONE);
    }

    public function signIn(string $phone): void
    {
        session()->regenerate();
        session()->put([self::SIGNED_IN => true, self::PHONE => $phone, self::INTRO => true]);
    }

    /** True once, on the first screen after signing in (then cleared). */
    public function takeIntro(): bool
    {
        return (bool) session()->pull(self::INTRO, false);
    }

    public function signOut(): void
    {
        session()->forget([self::SIGNED_IN, self::PHONE, 'url.intended']);
        session()->regenerate();
    }

    /** "912345678" → "912 345 678"; other lengths are returned as typed. */
    public static function formatPhone(?string $phone): ?string
    {
        if ($phone !== null && preg_match('/^\d{9}$/', $phone)) {
            return implode(' ', str_split($phone, 3));
        }

        return $phone;
    }
}
