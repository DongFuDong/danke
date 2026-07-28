<?php

declare(strict_types=1);

namespace App\Modules\System\Application\Services;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

final class AdminRouteAccessRegistrar
{
    /**
     * @var array<int, string>
     */
    private const PUBLIC_ADMIN_URIS = [
        'api/admin/auth/login',
        'api/admin/health',
    ];

    /**
     * @var array<int, string>
     */
    private const AUTH_ONLY_ADMIN_URIS = [
        'api/admin/me',
        'api/admin/permissions/catalog',
    ];

    /**
     * Keep every admin API behind the unified backend access layer, including
     * routes registered by module service providers outside routes/admin.php.
     */
    public static function register(): void
    {
        app()->booted(static function (): void {
            foreach (RouteFacade::getRoutes() as $route) {
                if (! $route instanceof Route) {
                    continue;
                }

                $uri = $route->uri();

                if (! str_starts_with($uri, 'api/admin') || in_array($uri, self::PUBLIC_ADMIN_URIS, true)) {
                    continue;
                }

                self::appendMiddlewareOnce($route, 'admin.auth');

                if (! in_array($uri, self::AUTH_ONLY_ADMIN_URIS, true)) {
                    self::appendMiddlewareOnce($route, 'admin.data_scope');
                }
            }
        });
    }

    private static function appendMiddlewareOnce(Route $route, string $middleware): void
    {
        if (in_array($middleware, $route->gatherMiddleware(), true)) {
            return;
        }

        $route->middleware($middleware);
        $route->flushController();
    }
}
