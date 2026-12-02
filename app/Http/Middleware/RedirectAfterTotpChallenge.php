<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Inertia\Inertia;

/**
 * Lattice submits the TOTP challenge as an Inertia request. The OIDC package
 * returns 204 after a successful code challenge, which authenticates the user
 * but leaves the browser on the challenge URL. Turn only that success response
 * into the normal intended redirect; validation errors and failed challenges
 * keep their existing responses.
 */
class RedirectAfterTotpChallenge
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $request->route()?->getName() === 'identity.two-factor.login.store'
            && $request->isMethod('POST')
            && Auth::guard('identity')->check()
            && ($response->getStatusCode() === Response::HTTP_NO_CONTENT || $response instanceof \Illuminate\Http\RedirectResponse)
        ) {
            $intended = $response instanceof \Illuminate\Http\RedirectResponse
                ? $response->getTargetUrl()
                : $request->session()->pull('url.intended');
            $intendedPath = is_string($intended) ? parse_url($intended, PHP_URL_PATH) : null;
            $currentPath = '/'.trim($request->path(), '/');
            $destination = is_string($intended)
                && $intended !== ''
                && $intendedPath !== $currentPath
                ? $intended
                : route('portal');

            // An Inertia form may keep the submitted URL when a redirect is
            // followed as an XHR. Force a full navigation after MFA succeeds.
            return $request->header('X-Inertia')
                ? Inertia::location($destination)
                : redirect()->to($destination, Response::HTTP_SEE_OTHER);
        }

        return $response;
    }
}
