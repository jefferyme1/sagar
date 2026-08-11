# PharmaWholesale MVC Conversion Conventions

You are converting flat legacy PHP scripts into a proper MVC structure.
Follow this EXACTLY — a working reference module (Contracts) already
exists at:
- `mvc/app/Controllers/ContractController.php`
- `mvc/app/Models/Contract.php`
- `mvc/app/Views/contracts/index.php`, `add.php`, `edit.php`, `view.php`

Read those four files first. Copy their structure/idioms precisely for
your assigned module(s).

## Directory layout

```
mvc/app/Controllers/<Name>Controller.php   -- one per module
mvc/app/Models/<Name>.php                  -- one per module (DB access)
mvc/app/Views/<module_snake_case>/*.php    -- one view file per action
```

## Legacy source location (READ-ONLY reference)

`/root/.openclaw/workspace/projects/pharma-wholesale/pharma-wholesale/*.php`

Each legacy file (e.g. `suppliers.php`, `supplier_add.php`) already
contains all the business logic and HTML. Your job is to **split** it:
- The PHP logic before `include 'includes/header.php';` becomes the
  Controller action method.
- The HTML between `include 'includes/header.php';` and
  `include 'includes/footer.php';` becomes the View file (unchanged
  markup — do not redesign anything).
- Any local `function ukDateXxx(...)` or badge-map arrays defined in
  the legacy file should move to the TOP of the View file (as plain
  PHP, wrapped in `<?php ... ?>`) exactly like `ukDateCon()` does in
  `contracts/index.php`. Do NOT redeclare a function name twice across
  different views — legacy files each had differently-suffixed helper
  names (`ukDateSup`, `ukDateCon`, etc.) specifically to avoid
  collisions; keep those suffixes.

## Controller base class (`App\Core\Controller`)

Already implemented at `mvc/app/Core/Controller.php`. Every Controller
you write must `extends \App\Core\Controller`. Available protected
methods:
- `$this->requireLogin()`
- `$this->requireRole($rolesArray)`
- `$this->hasAccess($moduleSlug, $action='view')`
- `$this->requireAccess($moduleSlug, $action='view')`  — use this to
  replace legacy `requireAccess('slug','action');` calls exactly
  (same slug/action strings as the legacy file used).
- `$this->csrfToken()`, `$this->csrfField()`, `$this->verifyCsrf()`
- `$this->redirect($routeName, $queryArray=[])` — routeName is the
  legacy filename WITHOUT `.php`, e.g. `$this->redirect('suppliers')`
  or `$this->redirect('supplier_view', ['id'=>$id])`. This replaces
  legacy `header('Location: suppliers.php'); exit;`.
- `$this->logActivity($action, $module, $description, $options=[])`
  — same signature/semantics as legacy `logActivity()`.
- `$this->render($view, $dataArray)` — renders with header/footer
  layout. `$view` is `"modulefolder/actionname"` e.g. `"suppliers/index"`.
- `$this->renderBare($view, $dataArray)` — renders WITHOUT
  header/footer (only used by login; you won't need this).

All data your Controller action wants the View to see MUST be passed
explicitly in the `$dataArray` passed to `render()` — views do NOT
have access to controller instance state otherwise. Look at
`DashboardController::indexAction()` for a large real example.

## Model base class (`App\Core\Model`)

Every Model `extends \App\Core\Model` and gets `$this->db` (a PDO
instance) for free via the constructor. Put all SQL queries for a
module in its Model. Simple modules (e.g. those with no dedicated
list/filter complexity) MAY skip a Model and query `Database::connection()`
directly in the Controller if that matches the legacy file's
simplicity — but prefer a Model when the legacy file has a list with
filters/pagination, matching the `Contract` model's `paginate()` shape.

## Views — helper functions available globally (no imports needed)

These are defined once in `mvc/app/Helpers/functions.php` and are
available in every View/Controller without any `use` statement:
- `e($str)` — htmlspecialchars wrapper (same as legacy)
- `flash($key='flash_success')` — echoes a flash message
- `csrfField()` / `csrfToken()` — same as legacy
- `hasAccess($moduleSlug, $action='view')` — same as legacy
- `paginate($total, $perPage, $page, $baseUrl)` — returns array with
  `total`, `per_page`, `current`, `total_pages`, `offset` (same as
  legacy `paginate()`)
- `nextInvoiceNumber()`, `nextPONumber()`, `nextDeliveryNumber()`,
  `nextContractNumber()` — same as legacy
- `getUnreadNotificationCount()`, `getLicenceExpiryWarnings()`,
  `generateSystemNotifications()` — same as legacy
- `db()` — returns the shared PDO (rarely needed directly in a View;
  prefer passing data from the Controller instead)

Views must NOT call `require_once 'config.php'`, must NOT call
`requireLogin()`/`requireAccess()` directly (that's the Controller's
job before `render()` is called), and must NOT
`include 'includes/header.php'` or `include 'includes/footer.php'`
— the layout wrapping happens automatically in `Controller::render()`.

Links inside Views keep using the exact same `href="suppliers.php"`,
`href="supplier_view.php?id=..."` style as the legacy templates — do
NOT change these to routed URLs; `.htaccess` (already written) rewrites
`name.php` to the front controller transparently, so legacy-style links
keep working unchanged.

## Route wiring — already done, do not edit `routes.php`

`mvc/app/routes.php` already maps every legacy filename to the
Controller class + action method you need to create. Just check that
file to see the exact class name and method name expected for each
route, and CREATE those classes with matching action method names of
the form `<action>Action()` (e.g. `indexAction`, `addAction`,
`editAction`, `viewAction`, `saveAction`, `settingsAction`,
`stockLevelsAction`, etc. — check `routes.php` for the exact method
name string, e.g. `'stockLevels'` means method `stockLevelsAction()`).

## Verification (REQUIRED before you finish)

1. Run `php -l` on every file you create/edit — zero syntax errors.
2. The project has a working local dev server + MySQL database you can
   test against:
   - DB: MySQL/MariaDB running on localhost, database `pharma_test`,
     user `root`, no password (already imported with the full schema
     + seed data from `mvc/install.sql`).
   - `mvc/app/config.php` is already pointed at `pharma_test` for
     local testing (do NOT change it back to the production
     credentials — that's handled separately before packaging).
   - Start test server (if not already running):
     `cd /root/.openclaw/workspace/projects/pharma-wholesale/mvc && php -S 127.0.0.1:8100 dev-router.php`
     (background it, e.g. with `> /tmp/x.log 2>&1 &`)
   - Log in via curl to get a session cookie, then hit your routes:
     ```
     curl -s -c /tmp/ck.txt -o /dev/null http://127.0.0.1:8100/login.php
     curl -s -b /tmp/ck.txt -c /tmp/ck.txt -d "email=admin@pharma.com&password=Admin@1234" \
       -o /dev/null http://127.0.0.1:8100/login.php
     curl -s -b /tmp/ck.txt -o /tmp/out.html -w "%{http_code}\n" http://127.0.0.1:8100/YOURROUTE.php
     grep -i "fatal error\|<b>Warning</b>\|Uncaught" /tmp/out.html
     ```
   - Every route you implement (list, add form, edit form, view page)
     must return HTTP 200 with no PHP fatal errors/warnings printed in
     the HTML body. For add/edit forms, a GET request rendering the
     empty/prefilled form is sufficient verification (do not need to
     submit POST unless you want extra confidence).
3. Report back: which routes you verified, and any legacy quirks you
   intentionally preserved or had to adapt.

## Do NOT

- Do not redesign HTML/CSS/JS — pixel-identical port of the legacy
  markup is the goal.
- Do not invent new features or fix unrelated legacy bugs.
- Do not touch files outside your assigned module(s).
- Do not touch `mvc/app/routes.php`, `mvc/.htaccess`, `mvc/index.php`,
  `mvc/app/Core/*`, `mvc/app/Helpers/*`, `mvc/app/Views/layout/*`,
  or any other module's Controller/Model/View files.
- Do not restart or kill the shared PHP dev server process if another
  agent may still be using it — you may start your own on a different
  port (e.g. 8101, 8102) if port 8100 is busy.
