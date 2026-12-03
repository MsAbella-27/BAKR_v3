<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * BAKR's friendly error answers (2026-12-03). Pages live in resources/views/errors/ (404, 405, 413, 419, 429 on the
 * shared card errors/page; 500 and 503 standalone, like errors/database). This class holds what both the pages and
 * the JSON answers need: the plain message per status, the Retry-After seconds and a safe "Try again" address.
 * Messages never say whether a record exists or whose it is (ProviderScope's 404 design) and never carry the
 * exception's own text.
 */
class ErrorPages
{
    /** status => the readable "message" fetch() / XHR callers get (student-ai.js, bakr-scholar-requirements.js). */
    public const MESSAGES = [
        404 => "We couldn't find that. It may have moved, or it isn't available to your account.",
        405 => "That action can't be done this way. Go back and try again.",
        413 => 'The file is too large. Choose a smaller file and try again.',
        419 => 'Your session expired. Reload the page and try again.',
        429 => 'Too many tries. Wait a minute, then try again.',
        500 => 'Something went wrong on our side. Please try again.',
        503 => 'BAKR is being updated. Please try again in a few minutes.',
    ];

    /**
     * Swaps the technical "message" of a JSON error answer ("No query results for model …", "CSRF token mismatch.",
     * "Too Many Attempts.") for the plain one above; other keys and the headers stay. Called from bootstrap/app.php
     * (Exceptions::respond). The database-off 503 keeps its own message (DatabaseStatus).
     */
    public static function json(Response $response, Throwable $e, Request $request): Response
    {
        $status = $response->getStatusCode();

        if (! $response instanceof JsonResponse || ! isset(self::MESSAGES[$status]) || DatabaseStatus::isUnavailable($e)) {
            return $response;
        }
        if ($status >= 500 && config('app.debug')) {
            return $response;   // local debugging keeps the real reason
        }

        $data = $response->getData(true);
        $data = (is_array($data) ? $data : []);
        $data['message'] = self::message($status, self::retryAfter($e));

        return $response->setData($data);
    }

    /** The plain message for $status ("Wait N seconds" when the Retry-After is known for 429). */
    public static function message(int $status, ?int $retryAfter = null): string
    {
        if ($status === 429 && $retryAfter) {
            return 'Too many tries. Wait '.self::seconds($retryAfter).', then try again.';
        }

        return self::MESSAGES[$status] ?? self::MESSAGES[500];
    }

    /** "1 second" / "45 seconds". */
    public static function seconds(int $seconds): string
    {
        return $seconds.' '.($seconds === 1 ? 'second' : 'seconds');
    }

    /** The Retry-After seconds an HTTP exception carries (throttle, maintenance), or null. */
    public static function retryAfter(?Throwable $e): ?int
    {
        if (! $e instanceof HttpExceptionInterface) {
            return null;
        }
        $value = $e->getHeaders()['Retry-After'] ?? null;

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /**
     * Where "Try again" leads: the same address for a page that was opened (GET), else the page the visitor came
     * from when it is on this site (the form they sent), else the homepage. Needs no session.
     */
    public static function retryUrl(Request $request): string
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return $request->fullUrl();
        }

        return self::backUrl($request);
    }

    /** The previous page on this site (Referer of the same host), else the homepage. */
    public static function backUrl(Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');
        $host = parse_url($referer, PHP_URL_HOST);
        $scheme = parse_url($referer, PHP_URL_SCHEME);

        if ($referer !== '' && in_array($scheme, ['http', 'https'], true) && $host === $request->getHost()) {
            return $referer;
        }

        return url('/');
    }
}
