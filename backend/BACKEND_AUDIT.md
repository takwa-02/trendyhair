# Backend Audit Report

## Project Overview

| Item | Detail |
|---|---|
| **Backend technology** | PHP 8.4 (composer requires `^8.2`), Laravel **12.48.1** |
| **Auth** | Laravel Passport 12.4 (password grant), 3 guards: `web` (session), `api` (passport/User), `admin` (passport/Admin) |
| **Key packages** | `spatie/laravel-permission` 6.17, `laravel/telescope` 5.20, `maatwebsite/excel` 3.1, `barryvdh/laravel-dompdf` 3.1, `mcamara/laravel-localization` 2.3, `yajra/laravel-datatables-oracle` 12.4 |
| **Integrations** | Shopify Admin REST API, MyFatoorah payments, WAWP (WhatsApp) |
| **Audit date** | 2026-07-30 |

### Current architecture summary

The application is an API-only backend (no Blade UI in use) serving two consumers: a customer mobile/web app (`routes/api.php`, prefix `/api/v1`) and an admin dashboard (`routes/admin.php`, prefix `/api/v1/admin`). It totals **179 PHP files** under `app/`, **179 registered routes**, and **68 migrations**.

Layering as built:

```
Route  ->  Controller (thin pass-through)  ->  *Eloquent "Repository"  ->  Model
                                                      |
                                                      +-- builds the HTTP response itself
```

- **Controllers (25)** are almost entirely one-line delegations to a repository. The exception is `HomeController` (1,211 lines), which holds the entire Shopify sync implementation inline.
- **"Repositories" (20 `*Eloquent` classes)** are not repositories. They contain business logic, transaction management, file uploads, API resource construction, pagination, *and* they return fully-formed HTTP responses via the global `response_api()` helper. They extend `Uploader`, so data access inherits file-upload behaviour.
- **Services (3)** — `MyfatoorahService`, `ShopifyInventoryService`, `WhatsAppOrderNotificationService` — are the only genuine service classes.
- **`app/Repositories/Interfaces/Repository.php`** exists but nothing is bound to it in any service provider, so the interface layer is inert.
- **Translations** use a hand-rolled `App\Support\Translateable` trait with a `*Translation` table per entity (17 translation tables).

### Installed tooling (added by this audit)

| Tool | Version | Config file | Purpose |
|---|---|---|---|
| **Laravel Pint** | 1.13 | `pint.json` | Code style (Laravel preset) — was already a dependency but had no config |
| **Larastan / PHPStan** | 3.10 | `phpstan.neon` | Static analysis at level 5 |
| **Rector** | 2.5 | `rector.php` | Automated dead-code / code-quality refactors (dry-run only) |
| **Laravel Boost** | 2.4 | `.mcp.json`, `AGENTS.md`, skills | Laravel-aware AI guidelines + MCP server |

Configuration choices are deliberately non-blocking: PHPStan runs at **level 5** (catches undefined classes, methods, properties and bad argument types) rather than 8+, which would flood an untyped legacy codebase. Rector is configured with `deadCode` and `codeQuality` sets only, skipping `ReadOnlyPropertyRector` and the unused-private-member rules that would delete code currently referenced only from commented-out blocks.

### Baseline tool output

| Check | Result |
|---|---|
| `pint --test` | **162 files** with style deviations |
| `phpstan analyse` (level 5) | **445 errors** |
| `phpunit` | 2 stub tests only (`ExampleTest`) — **no real coverage** |

PHPStan errors by category:

| Identifier | Count | Meaning |
|---|---|---|
| `property.notFound` | 254 | Mostly undeclared model properties (`$guarded = []` + no `@property` docblocks) |
| `nullsafe.neverNull` | 75 | Redundant `?->` on non-nullable values |
| `method.notFound` | 38 | Calls to methods that do not exist |
| `return.type` | 19 | Declared vs. actual return mismatch |
| `class.notFound` | 8 | **References to classes that do not exist** |
| `variable.undefined` | 7 | **Undefined variables in live code paths** |
| `array.duplicateKey` | 6 | **Silently dropped validation rules** |

---

> ### ⚠️ Two conditions outside the code itself
>
> **1. The `public/` directory contains active webshells.** 49 PHP files match backdoor signatures. This is an active compromise of the source host, not a code-quality issue, and is tracked as Issue #1. It should be handled as incident response before any refactoring.
>
> **2. There is no version control.** The `.git` directory is absent from this working copy. Every fix below should be preceded by `git init` and an initial commit, or there is no way to roll back a bad change.

---

# Issues Found

## Issue #1: Active webshells and backdoors in `public/`

### Location
- `public/wp-log1n.php`, `public/filefuns.php`, `public/sxuicqdu.php`, `public/8q2q5fcz.php`, `public/test.php`, `public/buy.php`, `public/click.php`, `public/item.php`, `public/product.php`, `public/networks.php`, `public/defaults.php`, `public/unzip.php`
- `public/02cc8/index.php`, `public/ec51c5/index.php`
- `public/wp-includes/js38aaba/index.php`, `public/wp-includes/qq4c9035/index.php`
- Randomised directory trees: `public/kyauwpn/`, `public/qaosrct/`, `public/rytzhqk/`, `public/noyqh1w/`, `public/wnugzve/`, `public/pmrtq1s/`, `public/sriwphj/`, `public/axgkc1o/`
- Shells planted inside legitimate vendor asset folders, e.g. `public/assets/js/pages/custom/inbox/jquery3/index.php`, `public/assets/plugins/custom/tinymce/skins/content/writer/writer/cache.php`

**49 files total** match the signature scan.

### Problem
These are not project files. Representative samples:

- `wp-log1n.php` — a password-gated file manager. Authenticates against a hardcoded SHA-256 hash (`7b5f411cddef…4650a4`), stores `$_SESSION['secretyt']`, and calls `error_reporting(0)` to stay silent.
- `filefuns.php` — builds function names from `range('~',' ')` character arrays to evade signature scanning, gates on `md5(md5(md5(md5($uo[14]))))`, then `@eval()`s attacker input from a superglobal.
- `sxuicqdu.php` / `8q2q5fcz.php` — byte-identical 19 KB payloads running `eval(strrev(str_rot13(gzinflate(base64_decode(...)))))`, with `ini_set('error_log', NULL)` to suppress traces.
- `test.php` — a mail relay that interpolates `$_POST['email']` and `$_POST['orderid']` directly into output and `mail()`. Both an XSS vector and a spam cannon.

A `public/wp-includes/` directory exists despite this being a Laravel application with no WordPress anywhere — a hallmark of automated mass-infection. MD5 clustering shows the same payload replicated 4×, 4×, 3×, and 3× across different paths, confirming scripted planting rather than a single intrusion.

**Impact:** full remote code execution as the web-server user. Anyone holding these URLs can read `.env` (database, MyFatoorah, Shopify, AWS, and WhatsApp credentials), dump or modify the entire database, pivot to other hosts, and re-plant themselves after partial cleanup. Assume every credential in `.env` is already compromised.

### Severity
**Critical**

### Category
Security

---

## Issue #2: Telescope is publicly readable in production

### Location
- `app/Providers/TelescopeServiceProvider.php:59-61`
- `.env` — `TELESCOPE_ENABLED=true`, `APP_ENV=local`, `APP_URL=https://trandyhairapp.com`
- `config/telescope.php:44` — path `telescope`

### Problem
The authorization gate is:

```php
Gate::define('viewTelescope', function (?User $user) {
    return true;
});
```

It returns `true` unconditionally, and the parameter is nullable, so **unauthenticated visitors pass**. Telescope is enabled and mounted at `/telescope`.

This compounds badly with `APP_ENV=local`:
- `hideSensitiveRequestDetails()` returns early when the environment is `local`, so **no request parameters or headers are redacted** — logged payloads include plaintext passwords from `/login` and `/register`, plus bearer tokens.
- The `Telescope::filter()` closure short-circuits on `$isLocal`, so **every** request, query, cache hit, and job is recorded rather than only failures.

**Impact:** `https://trandyhairapp.com/telescope` exposes complete request/response bodies, every SQL query with bound values, credentials in transit, and session/token material to any anonymous visitor. This alone is sufficient for full account and database takeover, and is a plausible entry vector for Issue #1.

### Severity
**Critical**

### Category
Security

---

## Issue #3: `APP_DEBUG=true` and `APP_ENV=local` on a production domain

### Location
- `.env` — `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=https://trandyhairapp.com`

### Problem
The application is served from a public production domain while configured as a local development environment. With `APP_DEBUG=true`, any unhandled exception renders a full Ignition stack trace: file paths, source excerpts, framework internals, and **environment variables including database and API credentials**.

`APP_ENV=local` additionally disables the Telescope protections in Issue #2 and causes config/route caching to be skipped.

**Impact:** credential disclosure and detailed application fingerprinting from any error-triggering request.

### Severity
**Critical**

### Category
Security / Configuration

---

## Issue #4: Admin RBAC is entirely non-functional — any admin has full privileges

### Location
- `app/Http/Middleware/CheckPermission.php` (whole file)
- `bootstrap/app.php:15-20` — middleware aliases
- `routes/admin.php:22` — the only guard applied is `api.admin.auth`
- `app/Http/Middleware/ApiAdminAuth.php:19-21`

### Problem
`spatie/laravel-permission` is installed, roles and permissions are seeded, and there is a `CheckPermission` middleware — but it is **never registered and never applied**. `bootstrap/app.php` aliases only `api.auth` and `api.admin.auth`. Nothing in `routes/admin.php`, no controller constructor, and no service provider references `CheckPermission`.

Every admin route is therefore protected only by:

```php
if (!Auth::guard('admin')->check()) { return response_api(false, 401, ...); }
```

which asserts *authenticated*, never *authorized*. There are **zero policies** (`app/Policies` does not exist), **zero** `authorize()` / `Gate::` calls in any controller, and no `->middleware()` constraints on any admin route.

Even if the middleware were registered it would not work. It resolves permissions via `Route::currentRouteName()`, but **no route in `routes/admin.php` is named**, so `currentRouteName()` returns `null`, the `Permission::where('link', null)` lookup yields `null`, and the method falls through to `return $next($request)` — fail-open by design.

`CheckAdminActivation` is likewise never registered, so **deactivated admin accounts continue to work**.

**Impact:** the lowest-privileged admin account can create and delete other admins, reassign roles, mutate the product catalogue, read all customer PII, and change order statuses. Role assignment is decorative.

### Severity
**Critical**

### Category
Security / Authorization

---

## Issue #5: Unauthenticated Shopify sync and diagnostic endpoints

### Location
- `routes/api.php:12-16`
- `app/Http/Controllers/Api/HomeController.php:38-458`

### Problem
Five endpoints sit **outside** the `api.auth` middleware group and are reachable anonymously:

```php
Route::get('shopify/products-test',                    ...);  // line 12
Route::get('shopify/collections-test',                 ...);  // line 13
Route::get('shopify/product-collections-test/{id}',    ...);  // line 14
Route::post('shopify/sync-categories',                 ...);  // line 15
Route::post('shopify/sync-products',                   ...);  // line 16
```

The `*-test` endpoints proxy the Shopify **Admin** API and return raw upstream JSON to the caller, disclosing the full product catalogue, cost data, inventory levels, and collection structure.

`sync-products` is worse. It accepts `deactivate_non_shopify` (defaulting to **true**) and begins with an unconditional mass update (`HomeController.php:312-314`):

```php
$deactivatedCount = Product::query()
    ->whereRaw('NOT (type = ? AND shopify_product_id IS NOT NULL)', ['shopify'])
    ->update(['is_active' => false]);
```

Any anonymous caller can deactivate every non-Shopify product in the catalogue with a single unauthenticated POST. The sync then paginates through up to **1,000 pages** of the Shopify API, performing per-product database writes with no transaction, no queue, and no rate limiting.

**Impact:** unauthenticated catalogue takedown (denial of service against the storefront), competitive data exfiltration, and a trivially abusable amplification vector against both this server and the Shopify API quota.

### Severity
**Critical**

### Category
Security / Laravel Best Practice

---

## Issue #6: Unauthenticated payment callbacks allow forced cancellation of any order

### Location
- `routes/api.php:6-7` — `GET /api/tap/success`, `GET /api/tap/error`
- `app/Http/Controllers/Payment/WebhookController.php:14-46`
- `app/Services/Payment/MyfatoorahService.php:163-202`

### Problem
Both callbacks are unauthenticated `GET` routes taking `order_id` from the query string, with no signature verification, no HMAC, and no ownership check.

`MyfatoorahService::error()` only contacts MyFatoorah when a `paymentId` is supplied:

```php
$verifiedMismatch = false;
if (!empty($payment_id)) { /* ...verify CustomerReference... */ }
if ($verifiedMismatch) { return; }
$order->update([
    'payment_status' => Order::PAYMENT_FAILED,
    'status'         => Order::STATUS_CANCELLED,
]);
```

Omitting `paymentId` entirely skips verification, leaves `$verifiedMismatch` false, and **unconditionally cancels the order**. A request to `GET /api/tap/error?order_id=N` cancels order `N` for any `N`, with no authentication.

`validate()` is better — it verifies `InvoiceStatus === 'Paid'` against the gateway — but the `CustomerReference` guard is skipped when the field is `null` (`MyfatoorahService.php:117`), and the whole method runs outside a transaction with no row lock. Two concurrent callbacks can both pass the `payment_status == 'paid'` check at line 129 and each execute the wallet deduction at lines 137-144, which is itself a non-atomic read-modify-write (`$user->wallet -= …; $user->save()`).

**Impact:** trivial denial of service against every customer order (enumerable by sequential ID), plus a double-spend race on wallet balances.

### Severity
**Critical**

### Category
Security / Business Logic

---

## Issue #7: Hardcoded third-party credentials in source code

### Location
- `app/Helper/functions.php:125` — Pexels API key
- `app/Helper/functions.php:175-176` — WAWP WhatsApp `instance_id` and `access_token`

### Problem
Live credentials are committed as string literals:

```php
'Authorization' => 'WetdDastycrJaVkmFX2EAWWHKAnvR1XvS13zinSnsVqlT9I99jkZ4tiq',  // :125
...
$instanceId  = '3A8430C0E496';   // :175
$accessToken = 'rhS3eDMYV7goCg'; // :176
```

`WAWP_INSTANCE_ID` and `WAWP_ACCESS_TOKEN` **already exist in `.env`** and are simply ignored by this function, so the hardcoding is redundant as well as unsafe. Rotating the credentials requires a code change and redeploy.

**Impact:** credentials are exposed to everyone with repository access, leak into backups and any future public mirror, and cannot be rotated operationally. Given Issue #1, treat both as compromised.

### Severity
**High**

### Category
Security

---

## Issue #8: Stack traces returned to API clients

### Location
- `app/Services/Payment/MyfatoorahService.php:89`
- `app/Repositories/Eloquents/UserEloquent.php:116`
- Plus ~20 `catch` blocks across `app/Repositories/Eloquents/*` returning `$e->getMessage()`

### Problem
The payment service serialises a full backtrace into the API response:

```php
throw ValidationException::withMessages([
    'payment' => 'error with payment gateway',
    'message' => $e->getMessage(),
    'object'  => $e->getTrace(),      // full stack trace to the client
]);
```

`UserEloquent::create()` returns the exception object itself as the response payload:

```php
} catch (\Exception $ex) {
    DB::rollBack();
    return response_api(false, 422, null, $ex);   // exception serialised to client
}
```

The prevailing pattern throughout the repository layer is `return response_api(false, 500, $e->getMessage(), [])`, which surfaces raw SQL errors, file paths, and constraint names.

**Impact:** discloses internal structure, absolute paths, and database schema to attackers — valuable reconnaissance, and independent of `APP_DEBUG`.

### Severity
**High**

### Category
Security

---

## Issue #9: Unrestricted mass assignment on every model

### Location
- `app/Models/User.php:23` — `protected $guarded = [];`
- The same declaration appears in **all 41 models**

### Problem
`$guarded = []` disables mass-assignment protection entirely. Combined with request data flowing straight into `create()` / `update()` — e.g. `UserEloquent::create()` at line 109 builds `$data` from `$request->…` and calls `User::create($data)` — any column becomes client-writable wherever a request array is passed through unfiltered.

Sensitive columns reachable this way include `wallet`, `is_active`, `is_verify`, and `password`. `password` is protected by the `hashed` cast, but balance and verification flags are not.

**Impact:** privilege and balance escalation wherever a controller forwards unfiltered input. This is also the root cause of the 254 `property.notFound` PHPStan errors, since no model declares its attributes.

### Severity
**High**

### Category
Security / Laravel Best Practice

---

## Issue #10: `HomeController` is a 1,211-line god class

### Location
- `app/Http/Controllers/Api/HomeController.php` (entire file)

### Problem
Two of its methods delegate to repositories; the remaining ~1,150 lines implement the complete Shopify integration inside the HTTP layer: outbound API calls, Link-header pagination parsing, name normalisation, brand-vs-category heuristics, translation upserts, image syncing, and SKU deduplication.

It contains at least 20 private methods that are pure domain logic with no HTTP concern — `fetchAllShopifyProductsFromApi`, `parseShopifyLinkHeaderRel`, `normalizeComparableName`, `syncShopifyCollectionAsCategory`, `resolveCategoryIdForShopifyProduct`, and so on.

This directly contradicts the pattern used everywhere else in the codebase (thin controller → repository) and duplicates the purpose of the existing `app/Services/Shopify/ShopifyInventoryService.php`.

**Impact:** untestable without issuing HTTP requests, impossible to reuse from a queue worker or scheduled command, and a merge-conflict magnet. Violates single-responsibility at the class level.

### Severity
**High**

### Category
Architecture

---

## Issue #11: The repository layer returns HTTP responses

### Location
- All 20 files in `app/Repositories/Eloquents/`
- e.g. `OrderEloquent.php:110`, `UserEloquent.php:112`, `ProductEloquent.php:399`

### Problem
Every repository method ends in `return response_api(...)` — an HTTP envelope — rather than returning data. `UserEloquent::showDash()` is representative:

```php
public function showDash($id)
{
    try {
        $user = $this->model->find($id);
        return response_api(true, 200, null, new ProfileResource($user));
    } catch (\Exception $e) {
        return response_api(false, 500, $e->getMessage(), []);
    }
}
```

The data-access layer decides HTTP status codes, instantiates API resources, and formats errors. Consequences:

1. **Nothing is reusable.** A queue job or Artisan command cannot call `showDash()` without receiving a `JsonResponse`.
2. **Nothing is unit-testable** without booting the HTTP kernel.
3. **Controllers are hollow**, so the layer adds indirection without abstraction.
4. `app/Repositories/Interfaces/Repository.php` is never bound in a container, so dependency inversion is not achieved — controllers type-hint concrete `*Eloquent` classes directly.
5. Repositories `extend Uploader`, so data access inherits file-upload behaviour — inheritance used for code sharing rather than an "is-a" relationship.

**Impact:** the layering is inverted; the "repository" is really a controller that also queries the database. This is the single largest obstacle to testing the codebase.

### Severity
**High**

### Category
Architecture / SOLID

---

## Issue #12: References to classes that do not exist

### Location
- `app/Repositories/Eloquents/UserEloquent.php:436` and `:447` — `FcmToken::where(...)` in **live, uncommented code**
- `app/Helper/functions.php:67,72` — `\App\Models\FcmToken` in `saveFcmToken()`
- `app/Repositories/Eloquents/UserEloquent.php:6` — `use App\Jobs\SmsJob;`
- `app/Repositories/Eloquents/NotificationSystemEloquent.php:5-6` — `FcmNotification`, `FcmToken`

### Problem
`App\Models\FcmToken`, `App\Models\FcmNotification`, and `App\Jobs\SmsJob` do not exist anywhere in `app/`, and there is no `fcm_tokens` migration. Confirmed by PHPStan (`class.notFound`) and by direct filesystem check.

The usages at `UserEloquent.php:436` and `:447` are **not** commented out:

```php
$device_reset = FcmToken::where('user_id', $user_id)->update(['status' => 'off']);
```

Reaching this code path throws `Error: Class "App\Models\FcmToken" not found` — a fatal 500, not a catchable domain error.

**Impact:** guaranteed runtime crash on whichever flow calls it (logout/device reset). The push-notification feature is half-deleted, leaving live landmines.

### Severity
**High**

### Category
Code Quality / Maintainability

---

## Issue #13: Undefined `$request` variable in admin and role listing

### Location
- `app/Repositories/Eloquents/AdminEloquent.php:34-36`
- `app/Repositories/Eloquents/RoleEloquent.php:32-34`

### Problem
Both methods read `$request` without it being a parameter or otherwise defined in scope:

```php
$page_size   = isset($request['page_size'])   ? $request['page_size']   : max_pagination();
$page_number = isset($request['page_number']) ? $request['page_number'] : 1;
```

Because each access is wrapped in `isset()`, PHP does not emit a fatal error — it silently evaluates to `false` and falls through to the defaults. Flagged by PHPStan as `variable.undefined` (7 occurrences).

**Impact:** pagination parameters on the admin and role listing endpoints are silently ignored. Clients requesting page 3 always receive page 1, and `page_size` is always the default. A latent bug that fails quietly rather than loudly.

### Severity
**Medium**

### Category
Code Quality / Correctness

---

## Issue #14: Duplicate array keys silently discard validation rules

### Location
- `app/Http/Requests/Panel/Question/CreateQuestionRequest.php:29, 50, 80`
- `app/Http/Requests/Panel/Question/UpdateQuestionRequest.php:29, 50, 80`

### Problem
The `rules()` arrays declare the same key twice — `'translations'`, `'answers'`, and `'answers.*.translations'`. In PHP, the later literal silently overwrites the earlier one, so **the first rule set never executes**. Flagged by PHPStan as `array.duplicateKey`.

**Impact:** validation constraints the author believed were active are not enforced. Depending on which duplicate wins, question and answer translation payloads may reach the database unvalidated.

### Severity
**Medium**

### Category
Laravel Best Practice / Security

---

## Issue #15: Broken, duplicated hand-rolled pagination

### Location
- `app/Repositories/Eloquents/OrderEloquent.php:93-97`
- `app/Repositories/Eloquents/UserEloquent.php:57-62`
- Repeated near-verbatim in **~15 other `*Eloquent` classes**

### Problem
Every listing method reimplements pagination with the same flawed block:

```php
$count       = $query->count();
$page_count  = page_count($count, $page_size);
$page_number = $page_number - 1;
$page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

$orders = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();
```

Three defects:

1. **Negative offset.** When the result set is empty, `$page_count` is `0`, so `$page_number` becomes `-1` and `skip()` receives a negative offset — a SQL error on MySQL.
2. **Redundant ordering.** `->latest()` is appended after `orderBy('created_at','desc')` was already applied, emitting a duplicate `ORDER BY` clause.
3. **Two full queries.** `count()` then `get()` runs the (often join-heavy) query twice.

Laravel's built-in `paginate()` handles all of this correctly.

**Impact:** SQL errors on empty result sets, doubled query cost on every listing endpoint, and ~15 copies of identical broken logic to fix in parallel.

### Severity
**Medium**

### Category
Code Quality / Performance

---

## Issue #16: `LIKE '%term%'` search across all listing endpoints

### Location
- `app/Repositories/Eloquents/OrderEloquent.php:84-89`
- `app/Repositories/Eloquents/UserEloquent.php:52-53`
- Similar patterns in most `*Eloquent` listing methods

### Problem
All search uses leading-wildcard `LIKE`:

```php
$query->where('order_number', 'LIKE', "%{$searchTerm}%")
      ->orWhereHas('user', function ($userQuery) use ($searchTerm) {
          $userQuery->where('name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('phone', 'LIKE', "%{$searchTerm}%");
      });
```

A leading `%` makes B-tree indexes unusable, forcing a full table scan. The `orWhereHas` adds a correlated subquery scanning `users` per row. Note these are parameter-bound, so this is a performance issue, not SQL injection.

Search terms are also not escaped for `LIKE` metacharacters here — a user searching for `100%` or `a_b` gets wildcard behaviour. (`ProductEloquent` does this correctly via `escapeLikeString()` at line 340, so the codebase is inconsistent with itself.)

**Impact:** admin listing endpoints degrade linearly with table size; on a large `orders` table these become multi-second queries.

### Severity
**Medium**

### Category
Performance

---

## Issue #17: N+1 queries on listing endpoints

### Location
- `app/Repositories/Eloquents/OrderEloquent.php:99` → `OrderDashResource::collection($orders)`
- `app/Repositories/Eloquents/UserEloquent.php:65` → `ProfileResource::collection($users)`
- `app/Http/Resources/OrderDashResource.php`, `ProductResource.php`, `CartResource.php`

### Problem
Listing queries are built without `with()`, then handed to API resources that traverse relations per row. Only 23 `with()` / `load()` calls exist across the entire repository and resource layers, against 20 repositories each exposing multiple listing endpoints.

`OrderDashResource` alone produces 17 PHPStan `property.notFound` errors, indicating it reaches for relation properties that are not eagerly loaded and not declared.

Additionally, the translation system means every translated model hits `translation()` per row — with 17 translation tables, a 20-row product listing can trigger 20+ extra queries for names alone.

**Impact:** a 50-row admin order listing issues on the order of 150-250 queries instead of ~4.

### Severity
**Medium**

### Category
Performance / Laravel Best Practice

---

## Issue #18: Blocking third-party HTTP calls inside the request cycle

### Location
- `app/Services/Payment/MyfatoorahService.php:146-148`
- `app/Http/Controllers/Api/HomeController.php:488-516` (sync loop)
- `app/Helper/functions.php:117` (`sleep(1)`), `:182` (20 s timeout)

### Problem
Synchronous outbound calls run inside HTTP requests with no queue. In the payment confirmation path, three sequential remote calls happen while the customer waits on the redirect:

```php
app(ShopifyInventoryService::class)->deductForOrder($order);
$this->clearCartForUser($order->user_id);
app(WhatsAppOrderNotificationService::class)->sendSuccessfulOrderNotification($order);
```

`whatsapp()` uses a 20-second timeout; `getPexelsImage()` calls `sleep(1)` then `file_get_contents()` on a remote URL. The Shopify sync loops up to 1,000 pages of API calls in one request.

None of these are dispatched to a queue, despite `QUEUE_CONNECTION` being configured and a `jobs` table existing.

**Impact:** payment confirmation latency is bounded by WhatsApp and Shopify availability; a slow upstream stalls PHP-FPM workers. If the WhatsApp call throws, it is caught by the outer handler at line 155 — after `payment_status` was already committed — so inventory and notifications can silently diverge from payment state.

### Severity
**Medium**

### Category
Performance / Architecture

---

## Issue #19: `email` silently wiped on profile update

### Location
- `app/Repositories/Eloquents/UserEloquent.php:132-138`

### Problem
Every field falls back to its current value except `email`:

```php
$user->update([
    'name'  => $request->name  ?? $user->name,
    'email' => $request->email ?? null,          // <-- wipes on omission
    'phone' => $request->phone ?? $user->phone,
    'photo' => $request->hasFile('photo') ? $this->storeImage('users','photo') : $user->photo,
    'lang'  => $request->lang  ?? $user->lang,
]);
```

A `PUT /api/v1/update-profile` that omits `email` — entirely valid for a partial update — sets the stored email to `NULL`.

### Problem impact
Because `User::findForPassport()` matches on `phone` **or** `email`, destroying the email removes a login identifier. Any password-reset or notification flow keyed on email breaks silently.

### Severity
**Medium**

### Category
Correctness / Business Logic

---

## Issue #20: Duplicated route registration and middleware

### Location
- `bootstrap/app.php:9-14` — `withRouting(api: routes/api.php, ...)`
- `app/Providers/RouteServiceProvider.php:17-40` — `mapApiRoutes()` loads the same file
- `routes/api.php:10` and `:21` — `Localization` applied at both levels

### Problem
`routes/api.php` is registered twice: once by `bootstrap/app.php`'s `withRouting()` and again by the legacy `RouteServiceProvider::map()`, both under the `api` prefix. Laravel's router keeps the last registration for a given method+URI, so `route:list` shows no duplicates — but the file is parsed twice at boot and the middleware stacks differ between the two registrations.

`Localization` is separately applied twice within `routes/api.php` itself: once on the outer `v1` group (line 10) and again on the nested authenticated group (line 21). The same doubling occurs in `routes/admin.php` at lines 9, 15, and 22.

Laravel 12 projects should use one mechanism. Keeping both is a maintenance hazard: adding middleware in `bootstrap/app.php` will not affect routes if `RouteServiceProvider`'s registration wins.

**Impact:** confusing and fragile routing configuration; middleware executes more than once per request; changes may appear to have no effect.

### Severity
**Medium**

### Category
Architecture / Laravel Best Practice

---

## Issue #21: Date accessors defeat the datetime casts

### Location
- `app/Models/User.php:39-60`
- Same pattern in ~20 other models (`Product`, `Order`, `Category`, `Question`, …)

### Problem
Models declare casts *and* accessors that override them:

```php
protected function casts(): array { return ['password' => 'hashed']; }

protected $casts = [
    'created_at' => 'datetime:Y-m-d H:i:s',
    'updated_at' => 'datetime:Y-m-d H:i:s',
];

public function getCreatedAtAttribute($value) {
    return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
}
```

The accessor wins, so `$user->created_at` returns a **string**, not a `Carbon` instance. Any downstream `->diffForHumans()`, `->addDays()`, or comparison against a `Carbon` object fails or behaves unexpectedly. The cast is then redundant.

Declaring both the `casts()` method (Laravel 11+) and the `$casts` property also splits related configuration across two mechanisms for no reason.

**Impact:** date handling is unreliable app-wide; formatting is locked to one representation at the model layer where it belongs in the API resource.

### Severity
**Medium**

### Category
Laravel Best Practice / Code Quality

---

## Issue #22: Hardcoded URLs, currency, and a fallback phone number

### Location
- `app/Http/Controllers/Payment/WebhookController.php:30, 43` — frontend URL
- `app/Services/Payment/MyfatoorahService.php:63` — fallback mobile number
- `app/Services/Payment/MyfatoorahService.php:70` — `'DisplayCurrencyIso' => 'KWD'`

### Problem
```php
$frontend = 'https://trendy-hair.vercel.app/?orderId=' . $order->id . '&status=success…';
...
'CustomerMobile' => $user->phone_number ?? "55558718",
'DisplayCurrencyIso' => 'KWD',
```

The frontend URL is duplicated in both callback methods rather than read from config. The currency is fixed at the call site. Most seriously, `$user->phone_number` **is not a column on `users`** (the field is `phone`), so the expression always evaluates to the hardcoded `"55558718"` — every MyFatoorah invoice is created against the same placeholder number.

`getPaymentUrl` also assigns `$phone = (string) $order->user?->phone;` at line 28 and never uses it — the correct value is fetched and discarded.

**Impact:** environment changes require code edits; customers do not receive SMS/link notifications from the gateway because the number is wrong for everyone.

### Severity
**Medium**

### Category
Maintainability / Correctness

---

## Issue #23: No automated tests

### Location
- `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`

### Problem
The test suite contains only the two Laravel skeleton stubs. There is no coverage of order creation, payment validation, wallet arithmetic, competition scoring, cart totals, or authorization.

The architecture actively obstructs testing: because repositories return `JsonResponse` (Issue #11), even a unit test of price calculation requires the HTTP kernel.

**Impact:** no regression safety net. Every fix in this report carries unquantified risk, and the wallet/payment logic — where bugs cost real money — is entirely unverified.

### Severity
**High**

### Category
Maintainability

---

## Issue #24: Large blocks of commented-out dead code

### Location
- `app/Services/Payment/MyfatoorahService.php:213-367` — 155 lines (~42% of the file)
- `app/Repositories/Eloquents/NotificationSystemEloquent.php:108-410` — the majority of a 414-line file
- `app/Http/Middleware/CheckPermission.php:19-30` — commented `dd()` and `logout()` calls
- `app/Models/User.php:64-67`

### Problem
Substantial commented-out implementations remain, including a complete alternative MyFatoorah webhook handler referencing classes that no longer exist (`OrderPaymentStatusEnum`, `InvoiceEmail`, `Webhook`). `NotificationSystemEloquent` is effectively an empty shell of commented code.

Debug statements (`dd()`, `auth()->guard('admin')->logout()`) sit commented in the permission middleware — the latter one uncomment away from logging out every admin.

**Impact:** obscures real logic, misleads readers about what is active, and inflates review effort. Version control is the correct home for this — although note that this working copy currently has no `.git` directory.

### Severity
**Low**

### Category
Code Quality

---

## Issue #25: Dead code referencing an uninstalled package

### Location
- `app/Repositories/Uploader.php:7, 22, 64, 247, 249`

### Problem
`Uploader` imports `Intervention\Image\Facades\Image`, which is **not in `composer.json`** and not installed. Four call sites use `Image::make()`.

The affected methods are `storeImagePublic()` and `storeImageWithCompress()`; a codebase-wide search confirms **neither has any caller**. The widely-used `storeImage()` (invoked from `ProductEloquent`, `UserEloquent`, `ReviewEloquent`, and others) uses only `Storage::disk()` and is unaffected.

So this is latent rather than active — but the image-compression feature it implies is silently absent, and calling either method would fatal immediately.

**Impact:** uploaded images are stored at full original size with no compression or EXIF orientation correction, inflating storage and bandwidth. Any future caller hits an instant fatal error.

### Severity
**Low**

### Category
Code Quality / Maintainability

---

## Issue #26: Inconsistent HTTP semantics and naming

### Location
- `routes/api.php:28, 32, 34, 35, 38, 44`
- `routes/admin.php` — singular/plural mixing

### Problem
Read operations are exposed as `POST`:

```php
Route::post('home',                 ...);   // a read
Route::post('index',                ...);   // products listing
Route::post('by-category/{id}',     ...);   // filtered read
Route::post('/',  [Api\ReviewController::class, 'index']);
```

Resource prefixes mix singular and plural inconsistently — `question`, `review`, `banner`, `category`, `brand`, `city`, `governorate` (singular) against `products`, `admins`, `users`, `orders`, `roles` (plural).

Route-model binding is used exactly once (`{cartItem}` at `api.php:51`); all 60+ other routes take a raw `{id}` and call `find($id)` manually — which is also why several endpoints return HTTP 200 with a `null` payload instead of 404 (e.g. `OrderEloquent::show()` at line 118).

`routes/api.php:73` labels the order group with a copy-pasted `// Cart` comment.

**Impact:** `POST` reads are not cacheable and break HTTP semantics for proxies and clients; inconsistent naming raises integration friction; manual `find()` loses automatic 404s.

### Severity
**Low**

### Category
Laravel Best Practice / Code Quality

---

## Issue #27: Global helper files as a catch-all

### Location
- `app/Helper/system.php` (575 lines), `app/Helper/functions.php` (189 lines)
- `composer.json:33-36` — both autoloaded via `files`

### Problem
Two files of global functions are loaded on every request, mixing unrelated concerns: `response_api()`, `empObj()`, `max_pagination()`, `page_count()`, `authApi()`, `authAdmin()`, `storageUrl()`, `walletTransaction()`, `whatsapp()`, `getPexelsImage()`.

`walletTransaction()` performs database writes from global scope. `whatsapp()` makes outbound HTTP calls. Neither is injectable, mockable, or testable, and both are unavoidable global state.

`functions.php` also places `use` statements at lines 112-113, **after** function declarations — legal but disorienting. `settingByKey()` returns the integer `0` when a setting is missing (line 36), a magic value indistinguishable from a legitimate `0`.

**Impact:** global functions cannot be mocked, so any test touching a response or the wallet hits the real implementation. This is a significant part of why Issue #23 persists.

### Severity
**Low**

### Category
Architecture / Maintainability

---

## Issue #29: Unlimited wallet credit via the rewards-claim endpoint

> **Note on numbering:** this issue was found after the initial audit pass, so it carries the next free number (#29) and sits out of severity order. It is **Critical** and belongs with Issues #1-#6 in the remediation sequence — see Fix #25 in Phase 1.
>
> **✅ STATUS: FIXED** (2026-07-30). The replay exploit is closed and covered by tests. One part remains open and needs a product decision — see the *Remaining work* note at the end of Fix #25.

### Location
- `app/Http/Controllers/Api/QuestionController.php:44-84` — `rewardsClaim()`
- `routes/api.php:69-71` — `POST /api/v1/rewards-claim`

### Problem
The endpoint credits the caller's wallet based on a `level` string taken directly from the request body, with **no record that a reward was ever claimed**:

```php
public function rewardsClaim(Request $request)
{
    $user = authApi();
    $isRewardsClaimed = false;

    if ($request->level == 'level_one') {
        $wallet_transaction = $user->wallet;
        walletTransaction($user->id, 'rewards_claimed_level_one', 10, $wallet_transaction);
        $user->wallet += 10;
        $user->save();
        $isRewardsClaimed = true;
    } elseif ($request->level == 'level_two') {
        // ... +20
    } elseif ($request->level == 'level_three') {
        // ... +30
    }
    // ...
}
```

Five compounding defects:

1. **No idempotency / claim tracking.** Nothing records that a user has claimed a level. There is no `claimed_at` column, no unique constraint, and no lookup against `wallet_transactions` for an existing `rewards_claimed_level_*` row. Verified against the `users` schema (`0001_01_01_000000_create_users_table.php`) — the only related column is `wallet` itself. **The same request can be replayed without limit.**
2. **No eligibility check.** Nothing verifies the user actually completed the level. `$request->level` is trusted as submitted.
3. **No validation.** The method takes a plain `Request`; there is no FormRequest for this endpoint (confirmed — `app/Http/Requests/Api/` contains only `Cart`, `Competition`, `Order`, `User`).
4. **Race condition.** `$user->wallet += 10; $user->save()` is a non-atomic read-modify-write with no transaction and no `lockForUpdate()`. Concurrent requests can credit more than they should even beyond the replay issue.
5. **Ledger written before the balance, with the pre-credit value.** `$wallet_transaction` captures the balance *before* the increment and is passed as the `balance` argument, so `wallet_transactions.balance` records the pre-credit figure. The row is also written before `$user->save()`, so a failed save leaves a ledger entry with no matching balance change.

**The contrast with the competition path is stark.** `CompetitionEloquent::submit()` (lines 185-290) does this correctly — it wraps everything in `DB::beginTransaction()`, rejects attempts not in `STATUS_IN_PROGRESS` (blocking replay), uses `User::lockForUpdate()` (blocking the race), sets a `wallet_credited` flag, validates that each submitted answer belongs to the attempt's question pool, and passes the **post**-credit balance to the ledger. The rewards endpoint bypasses all of that discipline by living in a controller rather than going through the repository layer.

**Impact:** direct financial loss. Any authenticated user can run

```
POST /api/v1/rewards-claim   {"level": "level_three"}
```

in a loop to mint unlimited wallet balance. Wallet balance is real money at checkout — `OrderEloquent.php:181` computes `$walletAmount = min($cart->total_amount, $user->wallet)` and line 196 subtracts it from the order total, so fabricated balance directly reduces the amount charged. A trivial script yields free orders. The inconsistent ledger semantics (defect 5) also mean `wallet_transactions` cannot be used to reliably reconcile or detect the abuse after the fact.

### Severity
**Critical**

### Category
Security / Business Logic

---

## Issue #28: No code style baseline (162 files) and no static analysis baseline (445 errors)

### Location
- Project-wide

### Problem
`laravel/pint` was already a dev dependency but had no `pint.json` and had evidently never been run — 162 files deviate from the Laravel preset. No static analysis tool was configured at all.

Dominant style deviations: `class_attributes_separation` (65 files), `blank_line_before_statement` (49), `trailing_comma_in_multiline` (33), `no_unused_imports` (19).

**Impact:** style churn pollutes diffs and obscures real changes in review; without static analysis, the class-not-found and undefined-variable bugs in Issues #12 and #13 went undetected in production code.

### Severity
**Low**

### Category
Code Quality / Tooling

---

---

# Appendix A: Point / Wallet System — Full Review

*Added 2026-07-30 following a dedicated end-to-end review of the earn → store → spend economy. Every claim below is verified by an executable test or a direct code/route/schema check — none are inferred.*

## A.1 How the economy actually works

There is **no separate "points" currency**. The only balance is `users.wallet` — `decimal(10,2)` — which is real money at checkout. The ledger is `wallet_transactions` (`action`, `cost`, `balance`).

**Complete list of credit paths** (verified by grepping every write to `wallet`):

| # | Path | Location | State |
|---|---|---|---|
| 1 | Competition prize | `CompetitionEloquent::submit()` :260-275 | Works, correctly guarded |
| 2 | Reward level claim | `RewardService::claim()` | Fixed 2026-07-30 (Issue #29); eligibility still undefined |

**Complete list of debit paths:**

| # | Path | Location | State |
|---|---|---|---|
| 1 | Order placement (cash / wallet) | `OrderEloquent::store()` :235-249 | **Broken — see A.3** |
| 2 | Order payment confirmed (gateway) | `MyfatoorahService::validate()` :137-144 | Same defect as above |

## A.2 Answering questions does **not** award anything

The expectation that "answering a question gives points" is **not implemented**. This is a feature gap, not a bug in existing code.

Verified three independent ways:

1. **Routes** — `php artisan route:list` shows exactly one customer-facing question route: `GET /api/v1/questions/random`. There is no submit, answer, or check endpoint.
2. **Controller** — `QuestionController` has exactly one public method, `random()`. (`rewardsClaim()` was the only other one; it has been removed as part of Fix #25.)
3. **Credit paths** — no wallet write anywhere in the codebase references questions or answers. The two credit paths are the competition and the level claim, both listed above.

The `questions` and `answers` tables, the `is_correct` column, the admin CRUD, and `QuestionResource` all exist — so the data model is ready, but nothing consumes an answer or scores it.

Note this is a **separate system** from the competition (`competition_questions` / `competition_answers` / `competition_attempts`), which *does* score answers and pay prizes. If the intent is "answer a question → earn," that behaviour exists only inside the competition flow.

## A.3 Issue #30: Wallet discount applied without debiting the wallet — **exploitable**

### Location
- `app/Repositories/Eloquents/OrderEloquent.php:213` (the defect), with :179-196 and :235-249 as context
- Same pattern in `app/Services/Payment/MyfatoorahService.php:140`

### Problem
The server computes the wallet credit correctly, then throws it away and stores the **client's** figure instead:

```php
$walletAmount = 0;
if ($request->use_wallet) {
    $walletAmount = min($cart->total_amount, $user->wallet);   // :181  server-computed, capped
}
...
$total = max(0, $subtotal - $discount + $deliveryCost - $walletAmount);   // :196  uses SERVER value

$order = $this->model->create([
    ...
    'wallet_amount' => $request->use_wallet ? $request->wallet_amount : 0,   // :213  uses CLIENT value
    'total' => $total,
]);

if ($order->wallet_amount > 0) {          // :235  gated on the CLIENT value
    // ... deduct from user->wallet
}
```

The order total is reduced by the **server-computed** amount, but the deduction is gated on the **client-supplied** `wallet_amount`. Sending `use_wallet=true` with `wallet_amount=0` (or simply omitting it) takes the discount and skips the debit entirely.

There is no validation to prevent this: `OrderController::store()` accepts a plain `Request` — see Issue #32.

### Proof
`tests/Feature/WalletSpendTest.php`, all passing:

- `test_use_wallet_with_zero_wallet_amount_discounts_without_debiting` — wallet 40, cart 100 → order total **60**, wallet still **40**.
- `test_exploit_is_repeatable_across_orders` — three consecutive orders, each totalling 60, wallet still 40 at the end.
- `test_honest_wallet_amount_does_debit` — the same flow with a truthful `wallet_amount` correctly debits to 0.

**Impact:** a user needs only a non-zero balance — legitimately earned — to receive that discount on **every order, indefinitely**. The balance is never consumed. This is more severe than Issue #29: it requires no fabricated balance and no unusual request, just one field set to zero. Direct, unbounded revenue loss.

### Severity
**Critical**

### Category
Security / Business Logic

---

## A.4 Issue #31: Item discounts are subtracted twice, undercharging every discounted order

### Location
- `app/Models/Cart.php:88-103` (`calculateTotals()`)
- `app/Repositories/Eloquents/OrderEloquent.php:191-196`

### Problem
`calculateTotals()` builds `subtotal` from the **already discounted** unit price, and separately accumulates the saving into `discount_amount`:

```php
$itemTotal = $item->quantity * ($item->discounted_price ?? $item->unit_price);   // discounted
$subtotal += $itemTotal;

if ($item->discounted_price) {
    $discountAmount += ($item->quantity * $item->unit_price) - $itemTotal;       // the saving
}

$this->total_amount = $subtotal - $discountAmount - $this->coupon_discount + ...;  // subtracts it AGAIN
```

`OrderEloquent::store()` repeats the same mistake independently at :191-196.

`CartEloquent::addItem()` populates `discounted_price` straight from `$resolvedProduct->discounted_price`, so this triggers for every product that has a discount set — the common case, not an edge case.

### Proof
`tests/Feature/CartPricingTest.php`, both passing. Product priced 100, discounted to 80, quantity 1:

- `test_cart_total_double_subtracts_the_item_discount` — `subtotal` 80, `discount_amount` 20, `total_amount` **60** (should be 80).
- `test_order_total_undercharges_for_discounted_items` — the order the customer is charged records `total` **60**.

**Impact:** every discounted item is undercharged by exactly its discount. A product marked down from 100 to 80 sells for 60 — the markdown is applied twice. Silent, systematic revenue loss on the entire discounted catalogue, independent of any user action.

### Severity
**Critical**

### Category
Business Logic / Correctness

---

## A.5 Issue #32: Order creation has no validation at all

### Location
- `app/Http/Controllers/Api/OrderController.php:24` — `store(Request $request)`
- `app/Http/Requests/Api/Order/StoreOrderRequest.php`

### Problem
Three compounding faults:

1. **The FormRequest is never used.** `OrderController::store()` type-hints a plain `Illuminate\Http\Request`. A codebase-wide search finds `StoreOrderRequest` referenced nowhere but its own class declaration.
2. **Its namespace does not match its path.** The file sits at `app/Http/Requests/Api/Order/` but declares `namespace App\Http\Requests\Api\Cart;`, so PSR-4 could not autoload it from that location regardless.
3. **Its rules are syntactically wrong.** They use commas where Laravel expects pipes:
   ```php
   'governorate_id' => 'required,exists:governorates,id',   // should be required|exists:...
   ```
   Laravel splits rule strings on `|`, so this parses as a single unknown rule. Wiring the class up as-is would throw rather than validate.

**Impact:** `governorate_id`, `city_id`, `payment_type`, `use_wallet`, `wallet_amount`, and `notes` all reach the database unvalidated. This is what makes Issue #30 trivially exploitable, and it is also why `City::find($request->city_id)` at :187 can return `null` and fatal at `$city->delivery_cost` on :193 for any bad `city_id`.

### Severity
**High**

### Category
Security / Laravel Best Practice

---

## A.6 Issue #33: Correct answers are exposed by the public questions endpoint

### Location
- `app/Http/Resources/AnswerResource.php:20`

### Problem
```php
'is_correct' => (bool) $this->is_correct,
```

`GET /api/v1/questions/random` returns `QuestionResource`, which embeds `AnswerResource::collection($this->answers)` — so the response tells the client which answer is correct.

**Scope check:** the competition path is **not** affected. Every public competition endpoint uses `CompetitionQuestionResource` → `CompetitionAnswerResource`, which omits `is_correct` (verified by reading all resource usages in `CompetitionEloquent`). The leaking `is_correct` in `CompetitionAnswerDashResource` is only reachable from admin routes. So the money-paying quiz is safe on this axis.

**Impact:** currently limited, because answering a `questions` question awards nothing (A.2). But if the intended points feature is built on this endpoint, it will be trivially cheatable from day one. Fix before building on it.

### Severity
**Medium** (would become **Critical** the moment scoring is attached to it)

### Category
Security / Business Logic

---

## A.7 Issue #34: Wallet is never refunded when an order is cancelled

### Location
- `app/Repositories/Eloquents/OrderEloquent.php:128-144` (`changeStatus`)
- `app/Services/Payment/MyfatoorahService.php:163-202` (`error`)

### Problem
For `cash` and `wallet` orders the balance is debited at order-creation time (:235-249). Nothing anywhere credits it back:

- `changeStatus()` writes `status` and nothing else — no refund branch.
- `MyfatoorahService::error()` sets `STATUS_CANCELLED` with no refund.
- A grep for "refund" across the order and payment code finds only the unused constants `Order::STATUS_REFUNDED` and `Order::PAYMENT_REFUNDED`.

`changeStatus()` also writes `$request['status']` with **no whitelist**, despite `index()` defining the exact list of valid statuses a few lines above at :39-48. Any string an admin sends is persisted.

**Impact:** a customer who pays with wallet and has the order cancelled loses the balance permanently, with no code path to restore it — a support burden and a real loss of customer funds. Combined with the broken RBAC (Issue #4), any admin account can also write arbitrary status values.

### Severity
**High**

### Category
Business Logic / Correctness

---

## A.8 Issue #35: Checkout crashes on a product with no translation

### Location
- `app/Repositories/Eloquents/OrderEloquent.php:228`

### Problem
```php
'product_name' => $cartItem->product->translation()->name,
```

`Translateable::translation()` returns `null` when no row exists for the active locale. There is no null guard, so the call fatals.

This was encountered directly while building the wallet tests: with `APP_LOCALE=ar` and a product lacking an `ar` translation, `store()` returns `500 — Attempt to read property "name" on null` and no order is created. The test fixture had to create translations explicitly to get past it.

The Shopify sync writes only `ar` and `en` translations (`HomeController::upsertProductTranslations`), so any additional locale, or any product created through another path, breaks checkout for the entire cart.

### Severity
**Medium**

### Category
Correctness / Error Handling

---

## A.9 Issue #36: Coupon support is half-built and would trust the client

### Location
- `app/Http/Controllers/Api/CartController.php` — `applyCoupon()`, `removeCoupon()`
- `app/Models/Cart.php:200-220`
- `app/Http/Requests/Api/Cart/ApplyCouponRequest.php`

### Problem
The controller methods, the FormRequest, and the `coupon_code` / `coupon_discount` columns all exist, but **no routes are registered** for them — verified against the full route list. The feature is unreachable.

More importantly, the model method takes the discount as a parameter rather than deriving it:

```php
public function applyCoupon($couponCode, $discountAmount)
{
    $this->coupon_code = $couponCode;
    $this->coupon_discount = $discountAmount;   // caller-supplied
```

There is no `coupons` table and no validation of the code. If wired up in its current shape and fed from request input, a client could name any code and any discount.

**Impact:** dead code today. A trap if enabled without redesign — and note that `coupon_discount` already feeds the double-subtraction in Issue #31.

### Severity
**Low** (unreachable) — **Critical** if routed as-is

### Category
Code Quality / Business Logic

---

## A.10 Issue #37: Wallet arithmetic is not concurrency-safe outside the fixed paths

### Location
- `app/Repositories/Eloquents/OrderEloquent.php:237-247`
- `app/Services/Payment/MyfatoorahService.php:137-144`

### Problem
Both debit paths use a non-atomic read-modify-write with no row lock:

```php
$deductible_amount = min($order->subtotal, $user->wallet, $order->wallet_amount);
walletTransaction($user->id, 'payment_order', -$deductible_amount, $wallet_transaction);
$user->wallet -= $deductible_amount;
$user->save();
```

`OrderEloquent` runs inside a transaction but takes no `lockForUpdate()`; `MyfatoorahService::validate()` has neither. Two concurrent requests can both read the same balance and both write a decrement computed from it.

The ledger call also passes the **pre**-debit balance as `balance`, while `CompetitionEloquent::submit()` passes the **post**-credit value — so the `wallet_transactions.balance` column means different things depending on which code wrote the row, and cannot be used for reconciliation. (`RewardService` now follows the competition convention.)

A separate precision mismatch: `CompetitionAttempt::prize_earned` is cast `decimal:3` and computed with `round(..., 3)`, but `users.wallet` is `decimal(10,2)`. Prizes are silently rounded on credit, so `SUM(prize_earned)` will not reconcile against wallet movements.

### Severity
**Medium**

### Category
Performance / Correctness

---

## A.11 What is working correctly

Verified, not assumed:

- **Competition scoring** (`CompetitionEloquent::submit()`) — runs in a transaction, rejects attempts not `IN_PROGRESS`, validates that each submitted answer belongs to the attempt's own question pool, takes `lockForUpdate()` before crediting, and sets a `wallet_credited` flag. This is the reference implementation in the codebase.
- **Competition answer confidentiality** — public endpoints never expose `is_correct`.
- **Attempt isolation** — `start()` and `submit()` both scope by `user_id`, so one user cannot submit against another's attempt.
- **Cooldown** — `cooldownResponse()` enforces a per-user interval between attempts. Note there is still no cap on total attempts per stage, so a stage can be replayed indefinitely at the cooldown rate (raised previously; flagged as a design question rather than a defect).
- **Reward claims** — now idempotent and concurrency-safe (Issue #29 / Fix #25), covered by 6 tests.

## A.12 Priority order for the economy defects

| Order | Issue | Why first |
|---|---|---|
| 1 | **#30** wallet discount without debit | Exploitable now, unbounded, needs only a zeroed field |
| 2 | **#31** double-subtracted discount | Losing money on every discounted sale with no user action required |
| 3 | **#32** no order validation | Root enabler of #30 and the `city_id` crash |
| 4 | **#34** no refund path | Customer funds lost; support and trust cost |
| 5 | **#35** translation null deref | Hard checkout failure |
| 6 | **#37** concurrency + ledger consistency | Needed before any balance reconciliation is trustworthy |
| 7 | **#33** answer leak | Blocking only if the points feature is built on that endpoint |
| 8 | **A.2** questions award nothing | Feature gap — needs a product decision, not a fix |

**Recommendation:** fix #30, #31, and #32 together in one change. They all live in `OrderEloquent::store()`, they share a root cause — trusting client input and duplicating pricing arithmetic the `Cart` model already performs — and each is independently losing money in production today.

---

# Fixing Plan

Fixes are ordered by urgency. **Phase 0 items should be completed before any code refactoring** — there is no value in improving code on a compromised host, and no safe way to refactor without version control.

---

## Phase 0 — Contain and establish safety (do first)

### Fix #1: Webshells in `public/`

#### Required changes
1. **Preserve evidence first.** Take a full filesystem and database snapshot before deleting anything, and copy web-server access logs off the host. Deleting shells first destroys the record of how they arrived.
2. **Take the site offline** or place it behind maintenance mode / an IP allowlist.
3. **Rotate every credential in `.env`** — database, `APP_KEY`, MyFatoorah, Shopify admin token, AWS, mail, WAWP. Assume all are known to the attacker. Note that rotating `APP_KEY` invalidates existing encrypted values and sessions; plan that migration.
4. **Revoke all Passport tokens** (`oauth_access_tokens`, `oauth_refresh_tokens`) to expel any established sessions.
5. **Find the entry vector** before cleaning. Correlate shell file mtimes against access logs. The Telescope exposure (Fix #2) and the unauthenticated sync endpoints (Fix #5) are strong candidates.
6. **Rebuild rather than clean.** Redeploy `public/` from a known-good source and re-run `npm run build` / `composer install`. Shells hidden in vendor asset trees are easy to miss by hand — the infection already spans 8 randomised directories plus legitimate asset folders.
7. **Audit for persistence** beyond `public/`: check for unexpected admin rows, scheduled tasks, cron entries, modified `composer.json` scripts, and unfamiliar `vendor/` packages.
8. **Harden**: deny PHP execution outside `public/index.php` at the web-server level.

Example nginx rule:
```nginx
location ~* ^/(?!index\.php$).*\.php$ { deny all; }
```

#### Recommended solution
Treat this as incident response, not cleanup. If customer PII or payment data was reachable — and via Telescope it was — check your notification obligations under the applicable data-protection regime. Engage a specialist if in-house forensics is not available.

#### Priority
**Immediate**

#### Estimated complexity
**Hard** — the technical removal is easy; the forensics, credential rotation, and confident eradication are not.

---

### Fix #2: Lock down Telescope

#### Required changes
Replace the unconditional gate in `app/Providers/TelescopeServiceProvider.php`:

```php
protected function gate(): void
{
    Gate::define('viewTelescope', function (?User $user) {
        return $user !== null
            && in_array($user->email, config('telescope.authorized_emails', []), true);
    });
}
```

Then set `TELESCOPE_ENABLED=false` in production, and confirm `/telescope` returns 403 for anonymous visitors.

#### Recommended solution
Prefer disabling Telescope in production entirely and enabling it temporarily when diagnosing. If it must stay on, gate it on an explicit allowlist **and** put it behind network-level restriction — never rely on the gate alone.

#### Priority
**Immediate**

#### Estimated complexity
**Easy** — a few lines. Do it in the same change window as Fix #3.

---

### Fix #3: Correct the production environment configuration

#### Required changes
In the production `.env`:
```diff
-APP_ENV=local
-APP_DEBUG=true
+APP_ENV=production
+APP_DEBUG=false
```

Then run:
```bash
php artisan config:cache
php artisan route:cache
```

#### Recommended solution
Add a deployment guard so this cannot regress — for example, refuse to boot when `APP_DEBUG` is true and the host is not local, in `AppServiceProvider::boot()`:

```php
if (! $this->app->environment('local') && config('app.debug')) {
    throw new \RuntimeException('APP_DEBUG must be false outside local.');
}
```

Verify `.env` is not web-readable (currently it is outside `public/`, which is correct).

#### Priority
**Immediate**

#### Estimated complexity
**Easy**

---

### Fix #4: Initialise version control

#### Required changes
```bash
cd backend
git init
git add -A
git commit -m "Baseline before audit remediation"
```

Confirm `.gitignore` already excludes `.env`, `/vendor`, `/storage/*.key` — it does.

**Do not commit the webshell files.** Clean `public/` (Fix #1) before the first commit, or exclude the identified paths.

#### Recommended solution
Push to a private remote so the baseline exists off-host. Every subsequent fix should be its own commit — this is what makes the rest of the roadmap safely reversible.

#### Priority
**Immediate**

#### Estimated complexity
**Easy**

---

## Phase 1 — Close the authorization and input holes

### Fix #5: Secure the Shopify endpoints

#### Required changes
1. Move all five routes inside an authenticated, authorized group.
2. Delete the three `*-test` endpoints — they are debug scaffolding that proxies the Shopify Admin API to the public.
3. Convert the two sync operations into queued jobs triggered by an admin action or the scheduler, not synchronous HTTP.
4. Remove the `deactivate_non_shopify` default of `true`; a destructive mass update should never be the default.

```php
// routes/admin.php — inside the api.admin.auth group
Route::post('shopify/sync-categories', [ShopifySyncController::class, 'syncCategories'])
    ->middleware('can:manage-integrations');
Route::post('shopify/sync-products',   [ShopifySyncController::class, 'syncProducts'])
    ->middleware('can:manage-integrations');
```

```php
// app/Console/Kernel.php or routes/console.php
Schedule::job(new SyncShopifyProducts)->hourly()->withoutOverlapping();
```

#### Recommended solution
Move the sync body out of `HomeController` and into `App\Services\Shopify\ShopifySyncService` (see Fix #10), then have a thin job call it. Wrap the deactivation and re-activation in a single `DB::transaction()` so the catalogue is never left globally disabled if the sync fails halfway.

#### Priority
**Immediate**

#### Estimated complexity
**Medium**

---

### Fix #6: Harden the payment callbacks

#### Required changes
1. Make verification mandatory in `MyfatoorahService::error()` — never mutate order state on an unverified callback:

```php
public function error(Order $order, ?string $payment_id = null): void
{
    if (empty($payment_id)) {
        Log::warning('MyFatoorah error callback without payment id', ['order_id' => $order->id]);
        return;                                    // do NOT cancel
    }

    $data = $this->fetchPaymentStatus($payment_id);
    if ((int) data_get($data, 'Data.CustomerReference') !== (int) $order->id) {
        Log::warning('MyFatoorah callback/order mismatch', ['order_id' => $order->id]);
        return;
    }

    $order->update([
        'payment_status' => Order::PAYMENT_FAILED,
        'status'         => Order::STATUS_CANCELLED,
    ]);
}
```

2. Treat a `null` `CustomerReference` as a failure in `validate()`, not a pass.
3. Wrap `validate()` in a transaction with a row lock to close the double-credit race:

```php
DB::transaction(function () use ($order, $data) {
    $order = Order::whereKey($order->id)->lockForUpdate()->first();
    if ($order->payment_status === 'paid') {
        return;                                    // idempotent
    }
    // ...update, then deduct wallet atomically:
    User::whereKey($order->user_id)->decrement('wallet', $deductible);
});
```

4. Dispatch the Shopify and WhatsApp side effects as queued jobs *after* commit, so a slow upstream cannot stall the callback or leave state inconsistent.

#### Recommended solution
Use MyFatoorah's server-to-server webhook with signature verification as the source of truth, and treat the browser redirect purely as navigation. The commented-out `webhook()` / `validateWebhookPayload()` block at `MyfatoorahService.php:246-280` was heading in this direction — finish it rather than deleting it.

#### Priority
**Immediate**

#### Estimated complexity
**Medium**

---

### Fix #7: Implement real admin authorization

#### Required changes
1. **Name every admin route** so permission lookup can work:

```php
Route::prefix('admins')->name('admins.')->group(function () {
    Route::get('/',     [AdminController::class, 'index'])->name('index');
    Route::delete('{id}', [AdminController::class, 'destroy'])->name('destroy');
});
```

2. **Register the middleware** in `bootstrap/app.php`:

```php
$middleware->alias([
    'api.auth'         => \App\Http\Middleware\ApiAuth::class,
    'api.admin.auth'   => \App\Http\Middleware\ApiAdminAuth::class,
    'admin.permission' => \App\Http\Middleware\CheckPermission::class,
    'admin.active'     => \App\Http\Middleware\CheckAdminActivation::class,
]);
```

3. **Make `CheckPermission` fail closed.** The current fall-through at the end of the method is the core defect — an unmapped route must be denied, not allowed:

```php
$link = Permission::where('guard_name', 'admin')->where('link', $routeName)->first();

if ($link === null) {
    return response_api(false, 403, __('app.forbidden'), []);   // fail CLOSED
}

if (! $admin->hasPermissionTo($link->name)) {
    return response_api(false, 403, __('app.forbidden'), []);
}

return $next($request);
```

4. Apply `['api.admin.auth', 'admin.active', 'admin.permission']` to the admin group in `routes/admin.php`.

#### Recommended solution
Longer term, replace the database-driven route→permission table with Laravel **Policies** (`php artisan make:policy OrderPolicy --model=Order`) and explicit `$this->authorize()` calls or `can:` route middleware. Policies are static, greppable, and testable, whereas the current design makes authorization depend on database rows that can silently drift from the route table.

Roll this out carefully: seed the permission rows for every named route *before* switching to fail-closed, or you will lock out legitimate admins. Verify with `php artisan route:list` against the `permissions` table.

#### Priority
**Immediate**

#### Estimated complexity
**Hard** — the middleware change is small, but seeding correct permissions for ~70 routes and validating no admin is wrongly locked out is the real work.

---

### Fix #8: Stop leaking internals in error responses

#### Required changes
1. Remove the trace from `MyfatoorahService.php:89`:

```php
} catch (\Exception $e) {
    Log::error('MyFatoorah payment init failed', [
        'order_id' => $order->id,
        'message'  => $e->getMessage(),
    ]);
    throw ValidationException::withMessages([
        'payment' => __('app.payment_gateway_error'),
    ]);
}
```

2. Fix `UserEloquent.php:116` to stop returning the exception object as the payload.
3. Replace the ~20 `return response_api(false, 500, $e->getMessage(), [])` blocks with a logged, generic message.

#### Recommended solution
Handle this centrally instead of in every `catch`. Register a renderer in `bootstrap/app.php` so repositories can let exceptions propagate:

```php
->withExceptions(function (Exceptions $exceptions) {
    $exceptions->render(function (\Throwable $e, $request) {
        if ($request->is('api/*')) {
            report($e);
            return response_api(false, 500, __('app.server_error'), []);
        }
    });
});
```

This removes the try/catch boilerplate wrapping nearly every repository method and guarantees consistency.

#### Priority
**Immediate**

#### Estimated complexity
**Medium** — mechanical but touches many files.

---

### Fix #9: Constrain mass assignment

#### Required changes
Replace `$guarded = []` with an explicit `$fillable` on each model, starting with those exposed to user input. For `User`:

```php
protected $fillable = ['name', 'email', 'phone', 'password', 'photo', 'lang'];
```

Deliberately exclude `wallet`, `is_active`, `is_verify` — these should only change through explicit, audited code paths (`walletTransaction()`, an admin action).

#### Recommended solution
Do `User`, `Order`, `Product`, and `Admin` first — the models reachable from public input. Adding `@property` docblocks at the same time will clear a large share of the 254 `property.notFound` PHPStan errors:

```php
/**
 * @property int    $id
 * @property string $name
 * @property float  $wallet
 */
```

Consider `Model::preventSilentlyDiscardingAttributes()` in `AppServiceProvider::boot()` for non-production, so unexpected attributes fail loudly during development.

#### Priority
**Short term**

#### Estimated complexity
**Medium** — 41 models, but each is quick; the care is in choosing what to exclude.

---

### Fix #10: Extract the Shopify integration from `HomeController`

#### Required changes
1. Create `App\Services\Shopify\ShopifySyncService` and move all ~20 private methods into it.
2. Split the transport concern into a `ShopifyClient` handling auth, pagination, and retries.
3. Reduce the controller to delegation, matching every other controller in the codebase.
4. Wrap each product upsert in a transaction and dispatch the whole sync from a queued job.

Target shape:

```php
final class ShopifySyncService
{
    public function __construct(
        private readonly ShopifyClient $client,
        private readonly ProductSyncMapper $mapper,
    ) {}

    public function syncProducts(bool $deactivateMissing = false): SyncReport { /* ... */ }
    public function syncCollections(): SyncReport { /* ... */ }
}
```

#### Recommended solution
Move in stages, committing after each: transport first, then mapping/normalisation, then persistence. Because there are no tests (Fix #14), write characterisation tests against recorded Shopify fixtures *before* moving code — otherwise this refactor is unverifiable.

Fold the existing `ShopifyInventoryService` into the same namespace so all Shopify logic lives in one place.

#### Priority
**Short term**

#### Estimated complexity
**Hard** — 1,150 lines of untested integration logic.

---

### Fix #25: Close the rewards-claim wallet exploit — ✅ APPLIED 2026-07-30

> **What was implemented**
>
> | File | Change |
> |---|---|
> | `database/migrations/2026_07_30_120000_create_reward_claims_table.php` | New `reward_claims` table with `unique(user_id, level)` |
> | `config/rewards.php` | Level → amount map, replacing the hardcoded 10/20/30 |
> | `app/Models/RewardClaim.php` | New model (explicit `$fillable`, not `$guarded = []`) |
> | `app/Http/Requests/Api/Reward/ClaimRewardRequest.php` | Validates `level` against the configured keys |
> | `app/Services/Rewards/RewardService.php` | Claim logic: transaction + `lockForUpdate()` + `increment()` |
> | `app/Services/Rewards/Exceptions/*` | `RewardAlreadyClaimedException`, `RewardNotEarnedException` |
> | `app/Http/Controllers/Api/RewardController.php` | New controller; also adds `GET /rewards-claim` for claim state |
> | `app/Http/Controllers/Api/QuestionController.php` | Vulnerable `rewardsClaim()` removed |
> | `routes/api.php` | Route points at `RewardController` |
> | `lang/{en,ar}/app.php` | `reward_already_claimed`, `reward_not_earned` |
> | `tests/Feature/RewardClaimTest.php` | 6 tests, all passing |
>
> **Two incidental fixes were required to verify the work:**
> - `phpunit.xml` — the SQLite in-memory test lines were commented out, so `RefreshDatabase` would have targeted the **configured** database (production credentials at the time of audit). Enabled them.
> - `database/migrations/2026_04_30_194900_fix_orders_status_enum_include_completed.php` — a raw MySQL `ALTER TABLE ... MODIFY ... ENUM` aborted migrations on any other driver, so no test could run. Guarded with a `DB::getDriverName() !== 'mysql'` early return.
>
> **API compatibility:** the request shape is unchanged (`POST /api/v1/rewards-claim` with `{"level": ...}`), and success still returns the standard envelope — now with `wallet_balance` and `level` added to `items`. A repeat claim returns `status: false` with statusCode 422 (matching this endpoint's existing failure convention) rather than silently crediting.

#### Required changes

**1. Stop the bleeding immediately.** Until the logic is correct, disable the route — an endpoint that mints money is worse than a missing feature:

```php
// routes/api.php — comment out until Fix #25 lands
// Route::group(['prefix' => 'rewards-claim'], function () {
//     Route::post('/', [Api\QuestionController::class, 'rewardsClaim']);
// });
```

**2. Add persistent claim tracking.** A dedicated table with a unique constraint is what makes replay structurally impossible rather than merely unlikely:

```php
Schema::create('reward_claims', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('level');
    $table->decimal('amount', 10, 2);
    $table->timestamps();

    $table->unique(['user_id', 'level']);   // one claim per level per user — enforced by the DB
});
```

**3. Move the reward amounts into config**, replacing the hardcoded 10/20/30:

```php
// config/rewards.php
return ['levels' => ['level_one' => 10, 'level_two' => 20, 'level_three' => 30]];
```

**4. Validate the input** with a FormRequest instead of a bare `Request`:

```php
final class ClaimRewardRequest extends FormRequest
{
    public function rules(): array
    {
        return ['level' => ['required', 'string', Rule::in(array_keys(config('rewards.levels')))]];
    }
}
```

**5. Rewrite the handler** to mirror the discipline already used in `CompetitionEloquent::submit()` — transaction, row lock, eligibility check, ledger written after the balance with the post-credit value:

```php
public function claim(ClaimRewardRequest $request): JsonResponse
{
    $level  = $request->validated('level');
    $amount = config("rewards.levels.$level");
    $userId = authApiId();

    try {
        $balance = DB::transaction(function () use ($userId, $level, $amount) {
            $user = User::lockForUpdate()->findOrFail($userId);

            if (! $this->rewards->hasEarned($user, $level)) {
                throw new RewardNotEarnedException();
            }

            // Unique index makes a concurrent duplicate fail here rather than double-credit.
            RewardClaim::create([
                'user_id' => $user->id,
                'level'   => $level,
                'amount'  => $amount,
            ]);

            $user->increment('wallet', $amount);        // atomic
            $user->refresh();

            walletTransaction($user->id, "rewards_claimed_{$level}", $amount, $user->wallet);

            return (float) $user->wallet;
        });

        return response_api(true, 200, null, ['wallet_balance' => $balance]);
    } catch (UniqueConstraintViolationException) {
        return response_api(false, 409, __('app.reward_already_claimed'), empObj());
    } catch (RewardNotEarnedException) {
        return response_api(false, 403, __('app.reward_not_earned'), empObj());
    }
}
```

**6. Implement the eligibility check.** `hasEarned()` is the piece that does not exist today in any form — decide what "level one" actually means (completed N competition stages? placed an order? answered N questions?) and enforce it server-side. Without this, step 2 only limits the theft to one claim per level per user rather than preventing it.

**7. Move the method out of `QuestionController`.** Rewards are not a question concern; this is why the logic bypassed the repository layer's existing safeguards in the first place. Put it behind a `RewardService` (or fold it into the `WalletService` from Fix #24).

#### Recommended solution
The correct implementation already exists in this codebase — `CompetitionEloquent::submit()` at lines 185-290 gets the transaction, the `lockForUpdate()`, the replay guard (`status !== STATUS_IN_PROGRESS`), and the `wallet_credited` flag right. Model the fix on it rather than inventing a new pattern.

Rely on the **database** unique constraint rather than an application-level `exists()` check: a check-then-insert has the same race window as the current read-modify-write, and under concurrency it will still double-credit.

**Then audit the damage.** This has been exploitable in production, so assume it may have been used. Query for accounts with repeat claims and compare wallet balances against the ledger:

```sql
SELECT user_id, action, COUNT(*) AS claims, SUM(cost) AS total
FROM wallet_transactions
WHERE action LIKE 'rewards_claimed_%'
GROUP BY user_id, action
HAVING COUNT(*) > 1
ORDER BY total DESC;
```

Note the caveat from Issue #29 defect 5: because the ledger records the *pre*-credit balance on this path and the *post*-credit balance on the competition path, the `balance` column cannot be trusted for reconciliation. Use `COUNT(*)` and `SUM(cost)` as above, and cross-check against `orders.wallet_amount` to size any real revenue loss.

#### Remaining work (open)

Step 6 — **eligibility** — is implemented as an extension point, not as real logic. `RewardService::hasEarned()` currently returns `true`, which preserves the previous behaviour for legitimate users while the unique constraint bounds abuse.

Concretely, what changed and what did not:

| | Before | Now |
|---|---|---|
| Claim the same level repeatedly | **Unlimited** — +30 per call, forever | Blocked by `unique(user_id, level)` |
| Claim a level never earned | Yes | **Still possible, once per level** |
| Maximum fabricated balance per account | Unbounded | 60 (the configured level total) |
| Concurrent double-credit | Yes (read-modify-write) | Blocked by `lockForUpdate()` + `increment()` |

The unbounded exploit is gone; a bounded one remains until the product defines what earns each level. `hasEarned()` carries a `TODO(product)` with a worked example against completed competition stages.

**Also still required:** run the reconciliation query above against production to size any historical loss. The fix prevents future abuse but does not reverse credits already issued.

#### Priority
**Immediate** — ✅ done, except the eligibility rules above, which are **Short term** and blocked on a product decision.

#### Estimated complexity
**Medium** — the transaction and constraint work is straightforward and complete; defining and implementing real eligibility rules is the open question.

---

## Phase 2 — Structural corrections

### Fix #11: Make repositories return data, not HTTP responses

#### Required changes
1. Change repository methods to return models, collections, and DTOs.
2. Move `response_api()` and API resource construction into controllers.
3. Move business logic into Action or Service classes.
4. Bind `Repository` interfaces to implementations in `AppServiceProvider`, or drop the unused `Interfaces` directory.

Before / after:

```php
// Before — UserEloquent
public function showDash($id) {
    try {
        $user = $this->model->find($id);
        return response_api(true, 200, null, new ProfileResource($user));
    } catch (\Exception $e) {
        return response_api(false, 500, $e->getMessage(), []);
    }
}

// After — UserRepository
public function findOrFail(int $id): User {
    return $this->model->findOrFail($id);
}

// After — UserController
public function show(int $id) {
    return response_api(true, 200, null, new ProfileResource($this->users->findOrFail($id)));
}
```

The try/catch disappears because Fix #8 handles it centrally, and `findOrFail` yields a correct 404 instead of a 200 with `null`.

#### Recommended solution
Migrate one domain at a time, highest-risk first (`OrderEloquent`, then `UserEloquent`, then `ProductEloquent`), committing after each. Do not attempt all 20 at once. Stop extending `Uploader` from repositories — inject an `ImageStorage` service instead, which also fixes the inheritance-for-convenience problem.

#### Priority
**Short term**

#### Estimated complexity
**Hard** — this is the largest single item, but it unblocks testing.

---

### Fix #12: Replace hand-rolled pagination

#### Required changes
Delete the duplicated block from all ~17 repositories and use the framework:

```php
$orders = $query->paginate(
    perPage: (int) ($request['page_size'] ?? max_pagination()),
    page:    (int) ($request['page_number'] ?? 1),
);

return OrderDashResource::collection($orders);   // pagination metadata included automatically
```

If the existing response envelope must be preserved for the frontend, map it once in a shared helper rather than in each repository:

```php
function paginated_response(LengthAwarePaginator $p, string $resource): array
{
    return [
        'data' => $resource::collection($p->items()),
        'pagination' => [
            'current_page' => $p->currentPage(),
            'total_pages'  => $p->lastPage(),
            'total_items'  => $p->total(),
            'page_size'    => $p->perPage(),
        ],
    ];
}
```

#### Recommended solution
Keeping the response shape identical means the frontend needs no change — verify the exact JSON against the current output before rolling out. This removes the negative-offset crash, the duplicate `ORDER BY`, and one of the two queries per listing.

#### Priority
**Short term**

#### Estimated complexity
**Easy** — repetitive but mechanical, and high value for the effort.

---

### Fix #13: Fix the broken and dead references

#### Required changes
1. **`FcmToken` / `FcmNotification` / `SmsJob`** — decide whether push notifications are a live feature.
   - If yes: create the models, the `fcm_tokens` migration, and the job.
   - If no: delete `UserEloquent.php:436` and `:447`, `saveFcmToken()` in `functions.php`, the dead imports, and the commented shell of `NotificationSystemEloquent`.
   Leaving it half-present is the worst option — it currently guarantees a fatal error on the device-reset path.
2. **`$request` undefined** — add the missing parameter to `AdminEloquent::anyData()` and `RoleEloquent::anyData()`, and confirm callers pass it.
3. **Duplicate validation keys** — merge the duplicated `'translations'`, `'answers'`, and `'answers.*.translations'` rules in both Question request classes.
4. **`Intervention\Image`** — either `composer require intervention/image` and wire up compression, or delete `storeImagePublic()` and `storeImageWithCompress()` (neither has a caller).
5. **`email` wipe** — change `UserEloquent.php:134` to `$request->email ?? $user->email`.
6. **Unreachable code** — remove the `return;` after `throw` at `MyfatoorahService.php:57` and `UserEloquent.php:182`.

#### Recommended solution
These are independent, low-risk, high-certainty fixes — each one confirmed by PHPStan. Good first commits after establishing version control, and they will visibly reduce the 445-error baseline.

#### Priority
**Immediate** for items 1, 2, 3, and 5 (active bugs); **Short term** for 4 and 6.

#### Estimated complexity
**Easy**

---

### Fix #14: Establish a test suite

#### Required changes
1. Configure a test database in `phpunit.xml` (SQLite in-memory is adequate).
2. Write feature tests for the money paths first:
   - order creation totals and wallet application
   - `MyfatoorahService::validate()` — success, failure, replay, and mismatched `CustomerReference`
   - cart add/remove/total
   - admin authorization: a low-privilege admin must receive 403 on `DELETE /admins/{id}`
3. Add regression tests for each bug in Fix #13.
4. Backfill characterisation tests before the Shopify (Fix #10) and repository (Fix #11) refactors.

```php
public function test_error_callback_without_payment_id_does_not_cancel_order(): void
{
    $order = Order::factory()->create(['status' => Order::STATUS_PENDING]);

    $this->getJson("/api/tap/error?order_id={$order->id}")->assertRedirect();

    $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
}
```

#### Recommended solution
Aim for meaningful coverage of payment, wallet, and authorization rather than a coverage percentage. Note the ordering dependency: repositories returning `JsonResponse` (Issue #11) makes true unit testing impractical, so early tests will necessarily be feature tests hitting real routes. That is fine — they are exactly the characterisation tests the later refactors need.

Wire `pint --test` and `phpstan` into CI alongside the suite.

#### Priority
**Short term**

#### Estimated complexity
**Hard** — sustained effort, but the prerequisite for everything in Phase 2 and 3.

---

## Phase 3 — Performance and consistency

### Fix #15: Eliminate N+1 queries

#### Required changes
1. Add eager loading to every listing query:

```php
$query = $this->model->with(['user:id,name,phone', 'items.product.translations'])
                     ->orderBy('created_at', 'desc');
```

2. Use `whenLoaded()` in API resources so a missing relation cannot silently trigger a query:

```php
'user'  => new UserResource($this->whenLoaded('user')),
'items' => OrderItemResource::collection($this->whenLoaded('items')),
```

3. Add `Model::preventLazyLoading()` in `AppServiceProvider::boot()` for non-production, turning every N+1 into a loud failure in development:

```php
Model::preventLazyLoading(! $this->app->isProduction());
```

#### Recommended solution
Enable `preventLazyLoading` first — it will immediately enumerate every N+1 rather than requiring you to find them by inspection. Fix them as they surface, starting with the admin order and product listings. Telescope's query watcher is useful here, but only in a local environment (see Fix #2).

#### Priority
**Short term**

#### Estimated complexity
**Medium**

---

### Fix #16: Move blocking I/O to queues

#### Required changes
1. Convert post-payment side effects to queued jobs dispatched after commit:

```php
DB::transaction(function () use ($order) {
    $order->update(['payment_status' => 'paid']);
});

DeductShopifyInventory::dispatch($order);
SendOrderWhatsAppNotification::dispatch($order);
```

2. Make `whatsapp()` a queued notification rather than an inline 20-second HTTP call.
3. Remove `sleep(1)` from `getPexelsImage()`; if that helper is unused, delete it.
4. Run a queue worker under a supervisor (`php artisan queue:work --tries=3`).

#### Recommended solution
Use `dispatchAfterResponse()` for genuinely fire-and-forget work, but a real queue with retries for anything that must not be lost — inventory deduction in particular. `QUEUE_CONNECTION` and the `jobs` table already exist, so the infrastructure is in place and simply unused.

#### Priority
**Short term**

#### Estimated complexity
**Medium**

---

### Fix #17: Improve search performance

#### Required changes
1. Add indexes on the searched columns:

```php
Schema::table('orders', fn (Blueprint $t) => $t->index('order_number'));
Schema::table('users',  fn (Blueprint $t) => $t->index('phone'));
```

2. Prefer prefix matching (`term%`) where the UX allows, so indexes can be used.
3. Apply the existing `escapeLikeString()` helper (already correct in `ProductEloquent.php:340`) consistently across the other repositories.
4. For genuine full-text needs, add a MySQL `FULLTEXT` index and use `whereFullText()`.

#### Recommended solution
Measure before optimising — `EXPLAIN` the actual admin listing queries. If catalogue search is a core product feature, Laravel Scout with Meilisearch is a better fit than escalating `LIKE` patterns.

#### Priority
**Long term**

#### Estimated complexity
**Medium**

---

### Fix #18: Consolidate routing configuration

#### Required changes
1. Choose one mechanism. For Laravel 12, prefer `bootstrap/app.php`:

```php
->withRouting(
    web:      __DIR__.'/../routes/web.php',
    api:      __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health:   '/up',
    then: function () {
        Route::middleware('api')->prefix('api')->group(base_path('routes/admin.php'));
    },
)
```

2. Delete `RouteServiceProvider` and remove it from `bootstrap/providers.php`.
3. Apply `Localization` once, at the outermost group only.
4. Verify with `php artisan route:list` that the route count and middleware stacks are unchanged.

#### Recommended solution
Do this as an isolated commit with a `route:list` diff captured before and after — routing changes are easy to get subtly wrong and hard to notice.

#### Priority
**Short term**

#### Estimated complexity
**Easy**

---

### Fix #19: Move credentials and hardcoded values to config

#### Required changes
1. Replace the literals in `functions.php:125, 175-176` with config reads. `config/services.php`:

```php
'wawp' => [
    'instance_id'  => env('WAWP_INSTANCE_ID'),
    'access_token' => env('WAWP_ACCESS_TOKEN'),
],
'pexels' => ['key' => env('PEXELS_API_KEY')],
```

The `WAWP_*` variables already exist in `.env` and are simply unused.

2. Move the frontend URL out of `WebhookController`:

```php
'frontend_url' => env('FRONTEND_URL', 'https://trendy-hair.vercel.app'),
```

3. Make currency configurable rather than fixed at `'KWD'`.
4. Fix `MyfatoorahService.php:63` — the column is `phone`, not `phone_number`, so the hardcoded fallback is currently used for every customer:

```php
'CustomerMobile' => $user->phone,
```

Remove the unused `$phone` assignment at line 28.

5. **Rotate the exposed Pexels and WAWP credentials** — they must be treated as compromised.

#### Recommended solution
Add the new keys to `.env.example` so deployments fail fast on missing configuration rather than silently falling back to a placeholder — which is precisely how the wrong phone number went unnoticed.

#### Priority
**Short term**

#### Estimated complexity
**Easy**

---

## Phase 4 — Consistency and hygiene

### Fix #20: Apply the style baseline

#### Required changes
```bash
./vendor/bin/pint            # formats 162 files
git commit -am "Apply Pint formatting baseline"
```

Then keep it enforced in CI:
```yaml
- run: ./vendor/bin/pint --test
- run: ./vendor/bin/phpstan analyse
```

#### Recommended solution
Commit formatting **entirely on its own**, with no logic changes mixed in, so the large diff never obscures a functional change. Best done immediately after version control exists (Fix #4) and before the Phase 2 refactors, so subsequent diffs stay readable.

Optionally add a pre-commit hook running `pint --dirty`.

#### Priority
**Short term**

#### Estimated complexity
**Easy**

---

### Fix #21: Drive down the static-analysis baseline

#### Required changes
1. Generate a baseline so new code is held to the standard while existing debt is deferred:

```bash
./vendor/bin/phpstan analyse --generate-baseline
```

2. Fix the high-signal categories first — `class.notFound` (8), `variable.undefined` (7), `array.duplicateKey` (6) — all covered by Fix #13.
3. Clear `property.notFound` (254) by adding `@property` docblocks alongside Fix #9.
4. Remove the 75 redundant `?->` occurrences (`nullsafe.neverNull`) — Rector can do this automatically.
5. Raise the level only once the count is near zero.

#### Recommended solution
The baseline file is what makes level 5 adoptable without a freeze: new violations fail CI immediately while the existing 445 are burned down incrementally. Shrink the baseline deliberately rather than regenerating it — regenerating hides regressions.

#### Priority
**Short term**

#### Estimated complexity
**Medium**

---

### Fix #22: Remove dead code

#### Required changes
1. Delete the commented blocks at `MyfatoorahService.php:213-367` and throughout `NotificationSystemEloquent.php` — **after** Fix #4, so git holds the history.
2. Remove the commented `dd()` and `logout()` calls from `CheckPermission.php`.
3. Run Rector's dead-code set:

```bash
./vendor/bin/rector process --dry-run    # review first
./vendor/bin/rector process
```

4. Clear the 19 files with unused imports (Pint handles these).

#### Recommended solution
Always `--dry-run` first. `rector.php` deliberately skips `RemoveUnusedPrivateMethodRector` and `RemoveUnusedPrivatePropertyRector`, because several private members are referenced only from commented-out blocks and would be deleted before you have decided whether to revive the surrounding feature. Revisit those rules once Fix #13 has settled which features are staying.

#### Priority
**Long term**

#### Estimated complexity
**Easy**

---

### Fix #23: Normalise HTTP semantics and model conventions

#### Required changes
1. Convert read endpoints from `POST` to `GET` (`home`, `products/index`, `by-category`, `by-brand`, `reviews`), using query parameters for filters.
2. Standardise on plural resource names throughout.
3. Adopt route-model binding so 404s are automatic:

```php
Route::get('products/{product}', [ProductController::class, 'show']);
```

4. Remove the per-model date accessors (Issue #21) and format dates in API resources instead:

```php
'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
```

5. Consolidate each model's `casts()` method and `$casts` property into one.

#### Recommended solution
These are breaking API changes — coordinate with the frontend and version the API (`/api/v2`) if clients cannot migrate together. Items 4 and 5 are internal and safe to do immediately; they will restore `Carbon` instances and make date arithmetic behave correctly across the app.

#### Priority
**Long term**

#### Estimated complexity
**Medium** — the code change is small; the coordination cost is the real constraint.

---

### Fix #24: Replace global helpers with injectable services

#### Required changes
1. Move `walletTransaction()` into a `WalletService` with proper transaction handling and locking.
2. Move `whatsapp()` into the existing `WhatsAppOrderNotificationService` (or a Laravel Notification channel).
3. Keep only genuinely presentational helpers (`response_api()`, `empObj()`, `storageUrl()`) global.
4. Fix `settingByKey()` to return `null` on a miss rather than the magic `0`, so a real `0` is distinguishable.
5. Move the misplaced `use` statements at `functions.php:112-113` to the top of the file.

#### Recommended solution
`WalletService` matters most — it currently performs unguarded read-modify-write on balances from global scope (see the race in Fix #6). A service with `lockForUpdate()` and an enforced transaction boundary fixes a real financial correctness bug, not just structure.

#### Priority
**Long term**

#### Estimated complexity
**Medium**

---

# Summary

| Severity | Count | Issues |
|---|---|---|
| **Critical** | 9 | #1 webshells, #2 Telescope exposure, #3 debug in production, #4 broken RBAC, #5 open Shopify endpoints, #6 payment callback abuse, #29 unlimited wallet credit *(fixed)*, **#30 wallet discount without debit**, **#31 double-subtracted discount** |
| **High** | 8 | #7 hardcoded credentials, #8 stack-trace leakage, #9 mass assignment, #10 god controller, #11 inverted layering, #23 no tests, **#32 no order validation**, **#34 no wallet refund** |
| **Medium** | 13 | #12–#22 (missing classes, undefined variables, dropped validation rules, pagination, search, N+1, blocking I/O, email wipe, routing, date casts), **#33 answer leak**, **#35 translation null deref**, **#37 wallet concurrency** |
| **Low** | 7 | #24–#28 (dead code, uninstalled package, HTTP semantics, global helpers, style/analysis baseline), **#36 half-built coupons** |

Issues **#30–#37** come from the dedicated point/wallet review — see **Appendix A**. Two of them are Critical and are losing money in production right now; both are proven by executable tests rather than inspection.

**Recommended order:** Phase 0 (contain — webshells, Telescope, debug flag, git) → Phase 1 (authorization and input) → Phase 2 (structure and tests) → Phase 3 (performance) → Phase 4 (hygiene).

The single highest-leverage structural change is **Fix #11** (repositories returning data instead of HTTP responses), because it is the precondition for the test suite that makes every other refactor safe. But nothing in Phases 1-4 is worth starting until Phase 0 is complete: the host is currently compromised, and there is no version control to undo a mistake.
