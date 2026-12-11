---
paths:
  - 'tests/**'
  - 'database/factories/**'
---

# Tests

## Pest Testing Conventions
Write tests using Pest syntax (test(), expect(), beforeEach()). Feature tests already receive RefreshDatabase from `tests/Pest.php`; do not redeclare it. Use the role and permissions that exercise the behavior, including guests and non-superadmin users for authorization tests.

Run the narrowest affected tests through `./dev test --compact <path>` and use an isolated database. SQLite `:memory:` is the default. Engine-specific or concurrent database tests may use an explicitly isolated temporary database, never the user's working database. Do not create factories in Tinker or ad-hoc CLI scripts.

Test behavior changes and their important failure modes. Copy, styling, layout, and documentation-only changes need no new tests. Read the testing-best-practices skill before adding tests.
