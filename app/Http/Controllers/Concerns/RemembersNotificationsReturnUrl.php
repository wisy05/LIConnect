<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * "Back" on a notifications page leads to the page the user was on before
 * opening notifications. Moving between notification pages keeps that page,
 * so going back never loops between them. Without one, it leads to the
 * user's dashboard.
 */
trait RemembersNotificationsReturnUrl
{
    protected function notificationsBackUrl(Request $request): string
    {
        $key = 'notifications.return_to';
        $previous = url()->previous();
        $segments = explode('/', trim((string) parse_url($previous, PHP_URL_PATH), '/'));
        $isSameSite = str_starts_with($previous, $request->getSchemeAndHttpHost().'/');

        if ($isSameSite && $previous !== $request->fullUrl() && ! in_array('notifications', $segments, true)) {
            $request->session()->put($key, $previous);
        }

        return $request->session()->get($key, route($request->user()->role->portal().'.dashboard'));
    }
}
