# CHANGELOG

## 2.3.1

### Performance

* The route collection (`RouterInterface::getRouteCollection()`) is no longer loaded on every request. The router does
  not cache it: each call reloads every routing file and loader, which cost about 50 to 80 ms per request, shop and API
  included.
  * `AdminUserAccessChecker` matches the route name against the role rights instead of listing all the routes.
  * `AdminRouteChecker` reads the path of the current request instead of looking the route up.

### Security

* Every route under the admin path (`/%sylius_admin.path_name%/`, `/admin/` by default) is now checked, even when its
  name does not contain `admin`: exports and imports, scheduled tasks, refunds... added by third-party bundles were
  reachable by any back-office account. The two-factor authentication routes (`2fa_login`, `2fa_login_check`) stay
  reachable.

  **Upgrade:** a role must now have a right covering these routes. Add them to your rights configuration
  (`arobases_sylius_rights_management.groups.*.rights.*.routes`) if some administrators use them.

### Backward compatibility

* `AdminRouteChecker::__construct()` takes three optional arguments: the request stack, the router and the admin path
  name. Without them, it behaves as before (route name only).
* The `RouterInterface` argument of `AdminUserAccessChecker::__construct()` is kept but no longer used.
* The decisions of both checkers are unchanged for the other routes.
