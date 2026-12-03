<?php

namespace App\Support;

use Illuminate\Http\Request;
use Throwable;

/**
 * Each role's own portal in one place (2026-12-03): its home route, the button label on error pages, its sign-out
 * route and its login. Used by the error pages (403, 404, 405, 413, 419, 429), the "already signed in" redirect in
 * bootstrap/app.php and the installed app's start (/app). Add a role here, never in a view.
 */
class PortalHome
{
    /** role => [home route, "go home" button label, sign-out route, login route, "signed in with …" label]. */
    public const ROLES = [
        'student' => ['student.dashboard', 'Go to my student dashboard', 'student.logout', 'student.login', 'a student account'],
        'scholar' => ['scholar.overview', 'Go to my scholar portal', 'scholar.logout', 'scholar.login', 'a scholar account'],
        'provider' => ['provider.dashboard', 'Go to my provider dashboard', 'provider.logout', 'provider.login', 'a scholarship provider account'],
        'admin' => ['admin.overview', 'Go to the admin portal', 'admin.logout', 'admin.login', 'the administrator account'],
    ];

    /** The portal home route name for $role, or null for a guest / unknown role. */
    public static function route(?string $role): ?string
    {
        return self::ROLES[$role][0] ?? null;
    }

    /** The "Go to my … dashboard" button label for $role, or null. */
    public static function label(?string $role): ?string
    {
        return self::ROLES[$role][1] ?? null;
    }

    /** The sign-out route name for $role, or null. */
    public static function logoutRoute(?string $role): ?string
    {
        return self::ROLES[$role][2] ?? null;
    }

    /** "a student account", "the administrator account"… for $role, or null. */
    public static function accountLabel(?string $role): ?string
    {
        return self::ROLES[$role][4] ?? null;
    }

    /** The portal home URL for $role, or the public homepage. */
    public static function url(?string $role): string
    {
        $route = self::route($role);

        return $route ? route($route) : url('/');
    }

    /**
     * The signed-in user's role, or null. Never throws: error pages call it while the session or the database
     * may be what failed, and then simply show "Back to home".
     */
    public static function currentRole(): ?string
    {
        try {
            $role = auth()->user()?->role;

            return isset(self::ROLES[$role]) ? $role : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The login route for the portal a request was in (student/*, scholar*, provider*, admin*, including the login
     * pages themselves), or null for public pages. Used to send a signed-out visitor back to the right login.
     */
    public static function loginRouteFor(Request $request): ?string
    {
        return match (true) {
            $request->is('student', 'student/*', 'studentLogin', 'studentRegister') => 'student.login',
            $request->is('scholar', 'scholar/*', 'scholarLogin') => 'scholar.login',
            $request->is('provider', 'provider/*', 'providerLogin') => 'provider.login',
            $request->is('admin', 'admin/*', 'adminLogin') => 'admin.login',
            default => null,
        };
    }
}
