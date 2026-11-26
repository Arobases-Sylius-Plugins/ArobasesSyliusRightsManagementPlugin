<?php

declare(strict_types=1);

namespace Arobases\SyliusRightsManagementPlugin\Access\Checker;

use Arobases\SyliusRightsManagementPlugin\Entity\AdminUserInterface;
use Arobases\SyliusRightsManagementPlugin\Entity\Right;
use Arobases\SyliusRightsManagementPlugin\Entity\Role;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The route name is matched against the patterns of the role rights: the whole route collection
 * is never loaded (RouterInterface::getRouteCollection() reloads every routing file, it is not cached).
 */
class AdminUserAccessChecker implements AdminUserAccessCheckerInterface
{
    /** @var \WeakMap<Role, array<string, bool>> */
    private \WeakMap $decisionsByRole;

    /**
     * The router is not used anymore, the argument is kept for backward compatibility.
     *
     * @phpstan-ignore constructor.unusedParameter
     */
    public function __construct(RouterInterface $router)
    {
        $this->decisionsByRole = new \WeakMap();
    }

    public function isUserGranted(UserInterface $adminUser, string $routeName): bool
    {
        if (!$adminUser instanceof AdminUserInterface) {
            return false;
        }

        $role = $adminUser->getRole();
        if (null === $role) {
            return false;
        }

        // Cached per role and per request: the admin menu calls this checker for every menu item
        $decisions = $this->decisionsByRole[$role] ?? [];
        if (!isset($decisions[$routeName])) {
            $decisions[$routeName] = $this->isRoleGranted($role, $routeName);
            $this->decisionsByRole[$role] = $decisions;
        }

        return $decisions[$routeName];
    }

    private function isRoleGranted(Role $role, string $routeName): bool
    {
        /** @var Right $right */
        foreach ($role->getRights() as $right) {
            if ($this->isRightGranted($right, $routeName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A right grants the routes matching one of its routes, except the ones matching one of its excluded routes.
     */
    private function isRightGranted(Right $right, string $routeName): bool
    {
        return $this->matchesAny($right->getRoutes() ?? [], $routeName) &&
            !$this->matchesAny($right->getExcludedRoutes() ?? [], $routeName);
    }

    private function matchesAny(array $patterns, string $routeName): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($this->toRegex($pattern), $routeName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * "sylius_admin_product_*" matches the route names starting with "sylius_admin_product".
     */
    private function toRegex(string $pattern): string
    {
        if (strpos($pattern, '*')) {
            $pattern = substr($pattern, 0, -2);
        }

        return '/^' . $pattern . '/';
    }
}
