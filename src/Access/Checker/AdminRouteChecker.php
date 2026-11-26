<?php

declare(strict_types=1);

namespace Arobases\SyliusRightsManagementPlugin\Access\Checker;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;

/**
 * A route is an admin route when its name contains "admin" or when its path is under the admin path
 * ("/admin/" by default), e.g. the export, import or scheduler routes added by third-party bundles.
 */
class AdminRouteChecker implements AdminRouteCheckerInterface
{
    /** Two-factor authentication routes, under the admin path but reached before being logged in */
    private const LOGIN_ROUTES = ['2fa_login', '2fa_login_check'];

    private ?RequestStack $requestStack;

    private ?RouterInterface $router;

    private string $adminPathPrefix;

    public function __construct(?RequestStack $requestStack = null, ?RouterInterface $router = null, string $adminPathName = 'admin')
    {
        $this->requestStack = $requestStack;
        $this->router = $router;
        $this->adminPathPrefix = '/' . trim($adminPathName, '/') . '/';
    }

    public function isAdminRoute(string $routeName): bool
    {
        if (strpos($routeName, 'admin') !== false) {
            return true;
        }

        if (in_array($routeName, self::LOGIN_ROUTES, true)) {
            return false;
        }

        $path = $this->getPath($routeName);

        return null !== $path && str_starts_with($path, $this->adminPathPrefix);
    }

    private function getPath(string $routeName): ?string
    {
        // Route of the current request: its path is known, the route collection is not loaded
        $request = $this->requestStack?->getMainRequest();
        if (null !== $request && $routeName === $request->attributes->get('_route')) {
            return $request->getPathInfo();
        }

        // Any other route (not used by the plugin itself): getRouteCollection() reloads every routing file
        return $this->router?->getRouteCollection()->get($routeName)?->getPath();
    }
}
