---
paths:
  - 'app/Http/**'
  - 'app/Support/SidebarCache.php'
  - 'routes/**'
  - 'app/Models/Menu.php'
  - 'app/Models/SubMenu.php'
---

# Http

## Role and Permission Authorization
Do not use Laravel Policies or Gates. Enforce authorization via SuperAdminMiddleware on route groups and explicit helper methods on the User model (isSuperAdmin(), hasMenuAccess(), hasSubMenuAccess()).

## Dynamic Menu Access Enforcement via SuperAdminMiddleware
SuperAdminMiddleware acts as the single, lightweight authorization guard for all internal application routes:
1. **Super Admin Root Bypass:** Users with isSuperAdmin() === true bypass all checks and have universal access.
2. **Utility Routes Exemption:** Essential utility routes (logout, system.under-development, wilayah.dropdown.*, storage.*) are accessible to all authenticated active users.
3. **Automatic Route-to-Menu Mapping:** Operational routes are matched to active Menu or SubMenu entities via SidebarCache::findByRoute($request). Resolution MUST strictly prioritize exact route matches before evaluating prefix/wildcard patterns (`.*`). This prevents broader parent routes (e.g. `dashboard`) from intercepting more specific child routes (e.g. `dashboard.admin`).
4. **HTTP Method to CRUD Action:** Automatically resolve the required action:
   - GET / HEAD -> can_view (routes ending in .create require can_create; routes ending in .edit require can_edit).
   - Routes ending in .toggle-status -> can_edit, including POST requests.
   - Other POST requests -> can_create.
   - PUT / PATCH -> can_edit.
   - DELETE -> can_delete.
5. **Smart Redirection & Error Handling:**
   - For API / JSON requests: abort with 403 JSON response.
   - For in-app navigation with valid previous session: redirect()->back()->with('error', 'Akses ditolak...').
   - For direct URL access without referer: redirect to user's first allowed menu via SidebarCache::getFirstAllowedUrl($user).
   - For test / CLI direct requests without permissions: abort(403).

## Menu Active State Disambiguation (Menu::isRouteActive)
When checking active state on menus with `isRouteActive()`, exact route matches must take precedence. Wildcard prefix checks (`.*`) must cross-reference `SidebarCache::findByRoute(request())` to ensure a sibling menu with a more specific route name is not falsely marked as active.

## Dynamic Post-Login Landing Page
In LoginController, non-superadmin users are redirected dynamically:
- If the user is an Admin Sekolah (`$user->isAdmin()`) and has access to the admin dashboard -> redirect to route('dashboard.admin').
- If the user has access to the Dashboard menu -> redirect to route('dashboard').
- If the user does not have Dashboard access -> redirect to their first allowed menu via SidebarCache::getFirstAllowedUrl($user).
- If the user has no menu permissions assigned -> immediately logout and reject with a descriptive Indonesian validation error.

## Menu, Sub-Menu & Route Definition Protocol
Reuse existing or already-approved Menu names, Sub-Menu names, Route names, and URL paths. If a new user-facing name or route is not provided by the task or established implementation, confirm:
1. Whether the target menu/sub-menu is already provided/seeded or needs new database records.
2. The exact human-readable label/title desired.
3. The exact route name and URL path agreed upon.
*Rationale: Route name changes cause cascading renames across controllers, form requests, views, test suites, and database records.*

## Route-to-File & Directory Namespace Alignment
Route names group features; controller namespaces, Form Requests, and views follow their own established naming conventions. Do not turn every route segment into a controller subdirectory.
1. **Controller:** `master.data-jurusan.*` uses `App\Http\Controllers\Master\JurusanController`.
2. **Form Requests:** The same feature uses `App\Http\Requests\Master\StoreJurusanRequest` and `UpdateJurusanRequest`.
3. **Blade Views:** `master.data-jurusan.index` uses `resources/views/master/data-jurusan/index.blade.php`.
4. **Scaffolding:** Check sibling implementations and apply these mappings separately. Preserve existing class names, route names, and resource parameter names.

