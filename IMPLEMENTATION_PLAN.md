# Property Management & Applications/Viewing Requests — Architecture & Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship the Property Management and Applications/Viewing Requests modules end-to-end on the stack this repository actually uses — Blade views, web routes, policies and Postgres constraints.

**Architecture:** Three small controller clusters (`PropertyController`, `PropertyPhotoController`, `ViewingController`, `ApplicationController`, `ApplicationDocumentController`) behind three policies, with role/branch/ownership scoping expressed once as Eloquent local scopes and reused by every list and detail action. Validation moves into `app/Http/Requests`; all writes that touch several tables or generated columns run inside `DB::transaction`. Views are standalone Blade pages following the existing hand-written HTML convention, with two shared partials.

**Tech Stack:** PHP 8.5 / Laravel 13.17, PostgreSQL 18 (Docker `db`), Vite 8 + Tailwind v4, PHPUnit feature tests (`RefreshDatabase`, `$seed = true`), Blade + `pagination::bootstrap-4`.

**Spec:** the module brief supplied for this task (Property Management; Applications & Viewing Requests) plus `docs/frontend-handoff.md` (field names, copy, and the "listing and applying require `verified`" rule) and `docs/er-diagrams.md` (39-table ERD, auth sequence).

---

## Global Constraints

- **No API, no React, no SPA.** `routes/api.php` does not exist, `resources/js/app.js` is empty, and `package.json` has no React/Inertia/Axios. Every deliverable in this plan is a server-rendered Blade page + form POST. Do not add a JSON API "for later".
- **RBAC is custom.** Roles are `roles.code` strings; there is no `spatie/laravel-permission`. Route-level gating uses the `role:` alias (`EnsureUserHasRole`), which accepts comma-separated codes. Finer checks use Policies.
- **Role codes, verbatim:** `system_admin`, `branch_manager`, `property_specialist`, `receptionist`, `owner`, `client`.
- **Status strings, verbatim.** Property `verification_status`: `draft`, `pending`, `changes_requested`, `approved`, `rejected`. Property `availability_status`: `available`, `rented`, `under_maintenance`. Viewing `status`: `requested`, `scheduled`, `completed`, `cancelled`, `declined`, `no_show`. Application `status`: `draft`, `submitted`, `under_review`, `approved`, `rejected`, `withdrawn`.
- **Never write `reference`.** `properties.reference` and `applications.reference` are Postgres `storedAs` columns; models carry `#[Refreshes('reference')]`. Assigning them breaks inserts.
- **Respect the database CHECKs.** `(verification_status = 'approved') = (availability_status IS NOT NULL)` means approval must set `availability_status` in the same statement, and un-approving must null it. A `completed` viewing must set `feedback_category_id`, `logged_by_user_id`, `logged_at` together. `applications` has a partial unique index allowing one open application per `(client_user_id, property_id)`.
- **Validation style:** FormRequests for all new endpoints (new directory). Do not retrofit `StaffController`, which uses inline `$request->validate()`.
- **Pagination:** `paginate(20)->withQueryString()`, rendered with `{{ $x->links('pagination::bootstrap-4') }}`.
- **Phone rule (copy from existing code):** `regex:/^[79]\d{6}$/` with message `Enter a Maldivian mobile number: 7 digits starting with 7 or 9.`
- **Feedback:** success → `redirect()->route(...)->with('status', '...')`; failure → `ValidationException::withMessages([...])` or `$request->validate()`. Views read `session('status')` and `$errors`.
- **Money/date casts already defined:** `properties.monthly_rent` is `decimal:2`, `applications.requested_start_date` is `date`, all `*_at` are `datetime`.
- **Tests run inside Docker:** `docker compose exec app php artisan test`. The suite forces `DB_DATABASE=h4r_testing` (Postgres), `MAIL_MAILER=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`. There is no SQLite fallback — raw `DB::statement` CHECKs and `storedAs` would fail there.
- **Storage:** photos on the `public` disk (`storage/app/public`, served at `/storage`); identity documents on the `local` disk (private). `php artisan storage:link` is required once.
- **Do not touch** existing uncommitted work: `compose.yaml`, `composer.json`, `composer.lock`, `docs/er-diagrams.md`, and the `storage/`/`bootstrap/cache` `.gitignore` files.

---

## Review Focus

Inputs and conditions the spec implies but no task's happy-path test covers, most likely to bite first:

1. **Approval without an availability status** — `properties_approval_availability_check` rejects the UPDATE, so a partially applied approval must roll back and surface a validation error, never a 500. Pinned in Task 6.
2. **Photo deletion vs. orphaned files** — removing a `property_photos` row must also remove the file from the `public` disk; a failed unlink must not leave a broken gallery entry. Pinned in Task 7.
3. **Second open application for the same property** — a client who already has a draft/submitted/under_review application must get a readable validation error, not a unique-index QueryException. Pinned in Task 10.
4. **Cross-branch / cross-owner access** — a manager in `MLE` opening a `HLM` property by guessing an id must 403, and an owner must not see another owner's draft. Pinned in Tasks 3 and 4.
5. **Client cancels after staff scheduled** — cancelling a `scheduled` or `completed` viewing must be refused, and a completed viewing must never lose its feedback/log fields. Pinned in Task 9.

---

# 1. Current Codebase Audit

## 1.1 Stack reality check (read this first)

The brief assumed a React frontend, an `routes/api.php`, FormRequests, API Resources and `spatie/laravel-permission`. None of these exist. What exists:

| Assumption in brief | Reality in repo |
| --- | --- |
| React SPA with routing, Axios, context, component library | None. `resources/js/app.js` is empty. `resources/css/app.css` is Tailwind v4 import. All UI is hand-written Blade HTML (standalone documents, no layout). |
| `routes/api.php` | Absent. Six web route files registered in `bootstrap/app.php`: `web`, `admin`, `manager`, `staff`, `owner`, `client`. There is no `api:` key at all. |
| FormRequests | `app/Http/Requests/` does not exist. `StaffController` validates inline via `$request->validate()`. |
| API Resources | `app/Http/Resources/` does not exist. Controllers pass Eloquent models/paginators straight to `view()`. |
| Spatie permissions | Custom tables `roles`, `permissions`, `permission_role`. `EnsureUserHasRole` compares `$user->role->code`. `permissions`/`permission_role` are seeded but **never read** by any code — only the role code is enforced. |
| Policies/Gates | `app/Policies/` does not exist; no `Gate::` calls anywhere. `app/Http/Controllers/Controller.php` is an empty `abstract class` (no `AuthorizesRequests`). |
| Services | `app/Services/OtpService.php` and `TrustedDeviceService.php` exist for auth only. No property/application service layer. |

Consequences for this plan: **the "API endpoints" section below is a web-route contract** (HTTP method, URI, form payload, redirect/response). The "React UI" section is a **Blade view contract**. If a React frontend is genuinely planned, it must be introduced as its own project — this document explicitly does not invent one, because none of its conventions (API client, auth context, component library) exist to match.

`laravel/boost` is present in `require-dev` and was installed (`vendor/laravel/boost` exists), but `AGENTS.md` still holds the bootstrap instructions rather than generated guidelines, and there is no `boost.json`. Not a blocker; noted so the executor is not surprised.

## 1.2 Database schema — the module's tables

### `properties` (`2026_10_13_051736`)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint PK | |
| `reference` | varchar(16) | `storedAs("'H4R-APT-' || lpad(id::text, 4, '0')")`, unique. Generated. |
| `owner_user_id` | FK users, NOT NULL | `restrictOnDelete`, indexed |
| `district_id` | FK districts, NOT NULL | decides the handling branch |
| `branch_id` | FK branches, NOT NULL | copied from the district on submission |
| `house_name` | varchar(80) NOT NULL | |
| `road` | varchar(80) NOT NULL | |
| `unit_no` | varchar(10) NULL | |
| `floor` | smallint NULL | |
| `property_type` | varchar(20) NOT NULL | CHECK `in ('apartment','flat')` |
| `rooms` | smallint NOT NULL | CHECK `> 0` |
| `monthly_rent` | decimal(12,2) NOT NULL | CHECK `> 0` |
| `verification_status` | varchar(20) default `draft` | CHECK 5 values |
| `availability_status` | varchar(20) NULL | CHECK 3 values; **must be non-null iff approved** |
| `submitted_at` | timestamptz NULL | |
| `verified_by_user_id` | FK users NULL | |
| `verified_at` | timestamptz NULL | |
| `created_at`/`updated_at` | timestamps | |

No `description`, no `deleted_at`, no `bedrooms`, no `address` free text, no `review_note`.

### `property_photos` (`2026_10_13_051743`)

`id`, `property_id` (FK cascade delete), `file_path` varchar(255), `sort_order` smallint default 0 (no unique constraint), timestamps. **There is no `is_primary` column.**

### `viewings` (`2026_10_14_034334`)

`id`, `property_id` (FK restrict), `client_user_id` (FK restrict), `status` varchar(20) default `requested`, `requested_at` timestamptz default `now()`, `scheduled_for` timestamptz NULL, `scheduled_by_user_id` FK NULL, `feedback_category_id` FK `feedback_categories` NULL, `staff_note` text NULL, `logged_by_user_id` FK NULL, `logged_at` timestamptz NULL, timestamps.

CHECK `viewings_status_check` (6 values) and `viewings_completed_needs_feedback_check`:
```sql
status <> 'completed' OR (feedback_category_id IS NOT NULL AND logged_by_user_id IS NOT NULL AND logged_at IS NOT NULL)
```
No unique constraint — a client can request the same property twice.

### `applications` (`2026_10_14_044644`)

`id`, `reference` (generated `H4R-APP-####`, unique), `property_id` FK restrict, `client_user_id` FK restrict, `lease_term_id` FK `lease_terms` restrict, `requested_start_date` date NOT NULL, `occupants` smallint NOT NULL CHECK `> 0`, `employer` varchar(120) NULL, `income_bracket` varchar(30) NULL, `status` varchar(20) default `draft` CHECK 6 values, `submitted_at`, `reviewed_at`, `reviewed_by_user_id` FK NULL, `decision_note` text NULL, timestamps.

Partial unique index:
```sql
CREATE UNIQUE INDEX applications_one_open_per_client_property
ON applications (client_user_id, property_id)
WHERE status IN ('draft','submitted','under_review')
```
No documents table, no `is_active`, no completeness/percentage column.

### Lookup tables

- `districts`: `id`, `name` varchar(80) unique, `branch_id` FK restrict, `is_active` bool default true. Seeded: Henveiru, Galolhu, Machchangolhi, Maafannu (MLE); Hulhumalé Phase 1, 2 (HLM); Villingili District (VIL).
- `branches`: `id`, `branch_no`, `code` (MLE/HLM/VIL), `name`, `phone`, `is_active`.
- `lease_terms`: `id`, `months` smallint unique CHECK `> 0`, `label`, `is_active`. Seeded 6/12/24/60 months.
- `feedback_categories`: `id`, `label` varchar(60) unique, `is_rejection` bool, `sort_order`, `is_active`.
- `system_parameters`: `id`, `key` varchar(60) unique, `value` varchar(255), `description`, `updated_by_user_id`. **No seeder, zero references outside the model.** Do not build against it.

## 1.3 Models and their Fillable gaps

All models use PHP attributes (`#[Fillable([...])]`, `#[Table(...)]`) rather than `$fillable` properties — a house style worth keeping.

| Model | Current `Fillable` | Missing for these modules |
| --- | --- | --- |
| `Property` | `district_id, house_name, road, unit_no, floor, property_type, rooms, monthly_rent` | `owner_user_id`, `branch_id` — **`create()` with these keys silently drops them and the NOT NULL insert fails.** Also `verification_status`, `availability_status`, `submitted_at`, `verified_by_user_id`, `verified_at` for staff transitions. |
| `PropertyPhoto` | `file_path, sort_order` | OK as-is; `sort_order` is the only ordering signal. |
| `Viewing` | `scheduled_for, feedback_category_id, staff_note` | `property_id`, `client_user_id`, `status`, `scheduled_by_user_id`, `logged_by_user_id`, `logged_at`. |
| `Application` | `lease_term_id, requested_start_date, occupants, employer, income_bracket` | `property_id`, `client_user_id`, `status`, `submitted_at`, `reviewed_at`, `reviewed_by_user_id`, `decision_note`. |

Existing relations to reuse (do not duplicate):

- `Property`: `owner()`, `district()`, `branch()`, `photos()` (already `orderBy('sort_order')`), `viewings()`, `applications()`, `verifiedBy()`, `leases()`.
- `PropertyPhoto`: `property()`.
- `Viewing`: `property()`, `client()`, `scheduledBy()`, `loggedBy()`, `feedbackCategory()`.
- `Application`: `property()`, `client()`, `leaseTerm()`, `reviewedBy()`, `lease()`.
- `User`: `ownedProperties()`, `viewings()` (as client), `applications()`, `scheduledViewings()`, `loggedViewings()`, `reviewedApplications()`, `staffProfile()`, `role()`, plus `MFA_ROLES`, `requiresMfa()`, `dashboardRoute()`.

## 1.4 Auth & RBAC

- Guard: single `web` session guard, Eloquent provider `App\Models\User` (`config/auth.php`). Two password brokers: `users` (15 min) and `staff_invites` (24 h, table `staff_invite_tokens`). `password_timeout` 10800 s.
- `bootstrap/app.php`: alias `role` → `EnsureUserHasRole`; `EnsureUserIsActive` appended to the `web` group; authenticated redirect goes through `$user->dashboardRoute()`; JSON error rendering only for `api/*` or `Accept: application/json`.
- `EnsureUserHasRole` compares the user's single `role.code` against the comma-separated middleware parameter; wrong role → 403. Note the model has `role()` (BelongsTo) — one role per user, not a set.
- **Branch scoping is not implemented anywhere.** `staff_profiles.branch_id` is the only link (`nullable`, system admin only). Nothing currently restricts a manager/specialist/receptionist to their branch.
- **Owner/client scoping is not implemented anywhere.** `properties.owner_user_id` and `viewings/applications.client_user_id` exist but no query filters on them.
- No `Policy`, no `Gate`, no middleware other than the two above. `permissions`/`permission_role` are dead weight at runtime.
- MFA gate: `system_admin` and `branch_manager` hit `/mfa` after login (`User::MFA_ROLES`). Tests bypass it by acting as the user directly, so module tests need no MFA handling — but if a test uses `$this->post('/login')` for those roles it will land on the MFA challenge instead of the portal.

## 1.5 Routing, controllers, responses

- Route files use flat `Route::get/put/patch` lists with explicit `->name()`, grouped by `middleware(['auth','role:...'])` + `prefix()` + `name()`. No `Route::resource`, no `apiResource`.
- `{user}` is implicit model binding. `StaffController` re-queries with a role constraint and returns 404 (`firstOrFail`) rather than 403 when the target is a client — a deliberate pattern for "this resource is not part of this section".
- Controllers are thin: validate → `DB::transaction` → redirect with flash. No formatter, no JSON envelope. The only non-redirect responses are `view()`.
- Test conventions (`tests/Feature/Admin/StaffTest.php`): `RefreshDatabase` + `protected $seed = true`; users made with `User::factory()->role('system_admin')->create()`; assertions against `assertRedirect`, `assertSessionHas('status')`, `assertSessionHasErrors('field')`, `assertForbidden`, `assertNotFound`, `assertViewHas`. Seeding in the `testing` env creates **no users** — `DemoUserSeeder` only runs when `app()->environment('local')`. Roles/branches/districts/feedback categories/lease terms/payment methods are seeded.
- `public/storage` does not exist yet, and `storage/app/public` is empty apart from `.gitignore`.

## 1.6 Validation, pagination, error copy

From `StaffController` and `RegisterController`:

- Email is normalised before validation: `$request->merge(['email' => strtolower(trim(...))])`.
- Phone: `['required', 'regex:/^[79]\d{6}$/', 'unique:users,phone']` with the custom message above.
- `hired_on` uses `before_or_equal:today`; branch uses `exists:branches,id` plus an `after` hook for `is_active`.
- Filters are validated: invalid `?branch_id=abc` → redirect back with `assertSessionHasErrors('branch_id')`.
- Pagination view is `pagination::bootstrap-4`; filters survive paging via `withQueryString()`.
- Flash keys: `status` only.

## 1.7 File storage

`config/filesystems.php` defines `local` (root `storage/app/private`, `serve => true`), `public` (root `storage/app/public`, url `APP_URL/storage`), and `s3` from `AWS_*`. `.env` sets `FILESYSTEM_DISK=local`; there is no `AWS_*` block, no MinIO service in `compose.yaml`, and `public/storage` is not linked. Nothing in the repo uploads a file yet.

## 1.8 Frontend

- Blade only. Existing pages are complete HTML documents with inline styles/`style="color:red"` and no layout, no Tailwind classes, no Vite directive. `dashboard-placeholder.blade.php` is a stub that prints the portal name.
- `docs/frontend-handoff.md` is the authoritative UI contract and says the frontend work is Blade/Tailwind restyling of these pages against `H4R_Prototype.html` and `ibrahim_waseems_templates/` — **those files are not in the repo**.
- The handoff also fixes field names and the rule that listing a property and applying for one sit behind `verified`.
- No flash component, no error partial, no pagination styling beyond the vendor view.

## 1.9 Seed data relevant to these modules

Branches `MLE`/`HLM`/`VIL`; 7 districts mapped to those branches; 6 roles (`system_admin`, `branch_manager`, `property_specialist`, `receptionist`, `owner`, `client`); feedback categories; lease terms 6/12/24/60; payment methods. **Zero properties, viewings or applications are seeded** — every screen will be empty in a fresh environment, which the empty-state copy must handle.

---

# 2. Gap Analysis

| Area | Exists | Missing | Action |
| --- | --- | --- | --- |
| Property table | Full address/attributes/status columns, generated reference, CHECKs | `review_note` (why changes were requested / why rejected) | **Migration** `add_review_note_to_properties_table` |
| Property photos | `file_path`, `sort_order`, cascade delete | `is_primary`; any storage code | Model primary as `sort_order = 0` (decision D3) |
| Property model | Relations, casts, `#[Refreshes]` | `owner_user_id`, `branch_id`, status fields in Fillable; scoping | Edit model (Task 2) |
| Property endpoints | None | index/show/create/store/edit/update/submit/review/approve/reject/availability/destroy | `PropertyController` + `routes/properties.php` |
| Photo endpoints | None | upload, reorder, set-cover, delete | `PropertyPhotoController` |
| Viewings | Table, CHECKs, relations | Fillable, request/schedule/complete/decline/cancel/no-show, scoping, duplicate guard | `ViewingController` + `routes/viewings.php` |
| Applications | Table, partial unique index, relations | Fillable, draft/submit/withdraw/review/decide; **no document storage** | `ApplicationController` + `ApplicationDocumentController` + migration |
| Application documents | Nothing | Table, model, upload/download/delete | **Migration** `create_application_documents_table` |
| Authorization | `role:` middleware only | Branch/owner/client scoping, transition guards | 3 Policies + local scopes + `AuthorizesRequests` on base controller |
| Validation | Inline in two controllers | Request classes for ~13 payloads | `app/Http/Requests/{Property,PropertyPhoto,Viewing,Application}/` |
| Views | Layout-free Blade pages, 2 auth flows, staff CRUD | All module pages, partials, empty states, badges | `resources/views/{properties,viewings,applications}/` + 2 partials |
| Factories | `UserFactory` only | Property/Photo/Viewing/Application factories | `database/factories/` (Task 2) |
| Tests | `tests/Feature/Admin/StaffTest.php`, `tests/Feature/Auth/*` | All module tests | `tests/Feature/{Properties,Viewings,Applications}/` |
| Storage link | `public` disk configured | `public/storage` symlink | `php artisan storage:link` (Task 7) |
| Notifications | `StaffInvitation` only | Viewing/application notifications | **Out of scope** — no mail is sent for these modules in v1 |

## Decisions requiring sign-off

- **D1 — `properties.review_note` (new column).** Without it a `changes_requested` or `rejected` property gives the owner no reason. Text, nullable, written only by approve/request-changes/reject. Alternative (rejected): reuse `system_parameters` or an audit-log lookup — both are worse than one nullable column.
- **D2 — `application_documents` (new table).** `applications` models employer/income as strings and has nowhere to put the ID/employment proof the brief calls "document submission". Documents go on the **private** disk and are served through an authorised download route, never a public URL.
- **D3 — "primary photo" is derived, not stored.** `property_photos` has no `is_primary`. Adding one creates two sources of truth with `sort_order`. Instead: `sort_order` is always a dense `0..n-1` sequence, and **the photo with `sort_order = 0` is the cover**. "Make primary" renumbers inside a transaction. The UI still shows a Primary badge. If the team insists on an explicit flag later, it is a one-column, one-index migration — deferred deliberately (`YAGNI`).
- **D4 — Who decides applications.** `applications.reviewed_by_user_id` is a staff FK and `decision_note` is the staff reason, so **staff/manager decide; owners get read-only visibility** of applications on their own properties. The brief's "staff/owner review" is honoured as "owner can see and read the decision, cannot approve".
- **D5 — Viewings are staff-booked.** Owner sees viewings on their properties (`staff_note` shown, client identity reduced to initials — the schema comment says exactly this); client requests/cancels. Owners do not schedule.
- **D6 — Deletion is hard delete and narrow.** There is no soft delete and `viewings`/`applications`/`leases` FK out with `restrict`. A property may be deleted only by its owner (draft/changes_requested/rejected) or an admin, and only when it has no viewings, applications or leases; otherwise 422. Photo files are unlinked first.
- **D7 — Forms are Blade + POST, no JS.** Multi-photo upload uses one `<input type="file" multiple>`. Reordering uses explicit "Move up / Move down / Make primary" submit buttons so the feature works with JS disabled; drag-and-drop is a later enhancement, not a dependency.

---

# 3. Backend Implementation Plan

## 3.1 New/modified files

```
database/migrations/2026_11_16_000001_add_review_note_to_properties_table.php   (new)
database/migrations/2026_11_16_000002_create_application_documents_table.php    (new)
app/Models/Property.php                     (modify: Fillable, scopeVisibleTo, coverPhoto)
app/Models/Viewing.php                      (modify: Fillable, scopeVisibleTo, transition helpers)
app/Models/Application.php                  (modify: Fillable, scopeVisibleTo, documents())
app/Models/ApplicationDocument.php          (new)
app/Models/User.php                         (modify: isStaff(), staffBranchId(), isOwnerOf())
app/Http/Controllers/Controller.php         (modify: add AuthorizesRequests)
app/Policies/PropertyPolicy.php             (new)
app/Policies/ViewingPolicy.php              (new)
app/Policies/ApplicationPolicy.php          (new)
app/Policies/ApplicationDocumentPolicy.php  (new)
app/Http/Controllers/PropertyController.php          (new)
app/Http/Controllers/PropertyPhotoController.php     (new)
app/Http/Controllers/ViewingController.php           (new)
app/Http/Controllers/ApplicationController.php       (new)
app/Http/Controllers/ApplicationDocumentController.php (new)
app/Http/Requests/Property/{StorePropertyRequest,UpdatePropertyRequest,ReviewPropertyRequest,UpdateAvailabilityRequest}.php
app/Http/Requests/Property/StorePropertyPhotoRequest.php
app/Http/Requests/Viewing/{StoreViewingRequest,ScheduleViewingRequest,CompleteViewingRequest,DeclineViewingRequest}.php
app/Http/Requests/Application/{StoreApplicationRequest,UpdateApplicationRequest,DecideApplicationRequest,StoreApplicationDocumentRequest}.php
routes/properties.php  routes/viewings.php  routes/applications.php   (new, registered in bootstrap/app.php)
database/factories/{PropertyFactory,PropertyPhotoFactory,ViewingFactory,ApplicationFactory}.php
resources/views/{properties,viewings,applications}/*.blade.php
resources/views/partials/{flash,field-error,property-card,status-badge}.blade.php
tests/Feature/Properties/*.php  tests/Feature/Viewings/*.php  tests/Feature/Applications/*.php
```

Route files are appended to the `web:` array in `bootstrap/app.php`, after `client.php`:

```php
web: [
    __DIR__.'/../routes/web.php',
    // ...existing five...
    __DIR__.'/../routes/properties.php',
    __DIR__.'/../routes/viewings.php',
    __DIR__.'/../routes/applications.php',
],
```

The three new files are registered as web routes (session, CSRF, `EnsureUserIsActive`), not in an `api` group. **Route order matters:** declare `/properties/create` before `/properties/{property}`, or implicit binding will try to resolve a property with id `create`.

## 3.2 Authorization model

Add `use Illuminate\Foundation\Auth\Access\AuthorizesRequests;` to `App\Http\Controllers\Controller`, then use `$this->authorize('ability', $model)`.

### Scoping primitives

```php
// User
public function isStaff(): bool          // in ['system_admin','branch_manager','property_specialist','receptionist']
public function staffBranchId(): ?int    // $this->staffProfile?->branch_id
public function isOwnerOf(Property $p): bool

// Property
public function scopeVisibleTo(Builder $q, User $u): Builder
// system_admin            → no filter
// branch_manager|property_specialist|receptionist → where('branch_id', $u->staffBranchId())
// owner                   → where('owner_user_id', $u->id)
// client                  → where('verification_status','approved')

// Viewing / Application
public function scopeVisibleTo(Builder $q, User $u): Builder
// system_admin → all; staff → whereHas('property', branch); owner → whereHas('property', owner_user_id);
// client → where('client_user_id', $u->id)
```

### PropertyPolicy

| Ability | system_admin | branch_manager | property_specialist | receptionist | owner | client |
| --- | --- | --- | --- | --- | --- | --- |
| `viewAny` | ✓ | ✓ (branch) | ✓ (branch) | ✓ (branch) | ✓ (own) | ✓ (approved) |
| `view` | ✓ | branch | branch | branch | own | approved |
| `create` | ✓ | ✓ | ✓ | ✗ | ✓ | ✗ |
| `update` | ✓ | branch + status ∈ draft/changes_requested/pending | same | ✗ | own + status ∈ draft/changes_requested | ✗ |
| `submit` | ✓ | branch + draft/changes_requested | same | ✗ | own + draft/changes_requested | ✗ |
| `review` (approve/reject/request-changes) | ✓ | branch + pending | branch + pending | ✗ | ✗ | ✗ |
| `updateAvailability` | ✓ | branch + approved | branch + approved | ✗ | ✗ | ✗ |
| `delete` | ✓ + no dependants | ✗ | ✗ | ✗ | own + status ∈ draft/changes_requested/rejected + no dependants | ✗ |
| `managePhotos` | ✓ | branch + status ∈ draft/changes_requested/pending/approved | same | ✗ | own + status ∈ draft/changes_requested | ✗ |

`client` sees approved properties regardless of `availability_status` (so "rented" still has a page), but the *Request viewing* and *Apply* buttons render only when `availability_status === 'available'`.

### ViewingPolicy

| Ability | staff/manager/admin | owner | client |
| --- | --- | --- | --- |
| `viewAny` | branch/all | own properties | own requests |
| `view` | branch/all | own property | own request |
| `create` | ✗ | ✗ | property approved + available |
| `schedule` | branch/all, status ∈ requested/scheduled | ✗ | ✗ |
| `complete` / `noShow` | branch/all, status ∈ scheduled | ✗ | ✗ |
| `decline` | branch/all, status = requested | ✗ | ✗ |
| `cancel` | branch/all, status ∈ requested/scheduled | ✗ | own, status ∈ requested/scheduled |

"staff/manager/admin" in this table means `system_admin`, `branch_manager`, `property_specialist` **or** `receptionist` — receptionists book and log slots, so they hold every staff ability here. Owners and clients hold none of them.

### ApplicationPolicy

| Ability | staff/manager/admin | owner | client |
| --- | --- | --- | --- |
| `viewAny` | branch/all | own properties | own applications |
| `view` | branch/all | own property | own application |
| `create` | ✗ | ✗ | property approved + available + no open application |
| `update` | ✗ | ✗ | own + status = draft |
| `submit` | ✗ | ✗ | own + status = draft |
| `withdraw` | ✗ | ✗ | own + status ∈ draft/submitted/under_review |
| `review` | branch/all + status ∈ submitted/under_review | ✗ | ✗ |
| `decide` | branch/all + status = under_review | ✗ | ✗ |
| `uploadDocument` | ✗ | ✗ | own + status ∈ draft/submitted |
| `downloadDocument` | branch/all | own property | own application |

Policies are auto-discovered (`App\Models\Property` → `App\Policies\PropertyPolicy`); no provider registration needed.

## 3.3 Endpoint contracts

All routes: middleware `['auth','verified']`. Success responses are redirects with `session('status')`; GETs return Blade views. Validation failures redirect back with `$errors` (HTML) — no JSON envelope anywhere.

### 3.3.1 Properties — `routes/properties.php`

| # | Method | URI | Name | Allowed | Payload | Response |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | GET | `/properties` | `properties.index` | all roles, scoped | query: `q, district_id, branch_id, property_type, availability_status, verification_status, rooms, min_rent, max_rent, sort` | `properties.index` view, `$properties` paginator (20), `$districts`, `$branches` |
| 2 | GET | `/properties/create` | `properties.create` | admin, manager, specialist, owner | — | `properties.create`, `$districts`, `$owners` (admin/manager/specialist only) |
| 3 | POST | `/properties` | `properties.store` | same | create payload | redirect `properties.show`, flash "Property saved as a draft." |
| 4 | GET | `/properties/{property}` | `properties.show` | policy `view` | — | `properties.show`, `$property` (photos, owner, district, branch), `$can` flags |
| 5 | GET | `/properties/{property}/edit` | `properties.edit` | policy `update` | — | `properties.edit` |
| 6 | PUT | `/properties/{property}` | `properties.update` | policy `update` | create payload | redirect `properties.show`, flash "Property details updated." |
| 7 | POST | `/properties/{property}/submit` | `properties.submit` | policy `submit` | — | redirect `properties.show`, flash "Property submitted for review." |
| 8 | GET | `/properties/{property}/review` | `properties.review` | policy `review` | — | `properties.review` |
| 9 | POST | `/properties/{property}/approve` | `properties.approve` | policy `review` | `availability_status`, `review_note?` | redirect `properties.index`; flash "Property approved." |
| 10 | POST | `/properties/{property}/request-changes` | `properties.request-changes` | policy `review` | `review_note` required | redirect back; flash "Changes requested from the owner." |
| 11 | POST | `/properties/{property}/reject` | `properties.reject` | policy `review` | `review_note` required | redirect `properties.index`; flash "Property rejected." |
| 12 | PATCH | `/properties/{property}/availability` | `properties.availability` | policy `updateAvailability` | `availability_status` | redirect `properties.show`; flash "Availability updated." |
| 13 | DELETE | `/properties/{property}` | `properties.destroy` | policy `delete` | — | redirect `properties.index`; flash "Property deleted." |

**Create/update payload** (FormRequest, both):

```
district_id            required|integer|exists:districts,id            + district must be is_active
house_name             required|string|max:80
road                   required|string|max:80
unit_no                nullable|string|max:10
floor                  nullable|integer|between:-5,200
property_type          required|in:apartment,flat
rooms                  required|integer|min:1|max:50
monthly_rent           required|numeric|min:1|max:9999999999.99
owner_user_id          required_unless creator is owner|integer|exists:users,id  (+ user must hold role owner)
photos                 nullable|array|max:10
photos.*               image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=800,min_height=600
```

Store logic (transaction):
1. `owner_user_id` = authenticated owner's id when the actor is an owner; otherwise the submitted value, wrapped in `abort_unless($owner->role->code === 'owner', 422)`.
2. Resolve the district → `branch_id` (never trust a submitted branch).
3. `Property::create([...])` with the extended Fillable, then `forceFill(['verification_status' => 'draft'])`.
4. Store any uploaded photos via the photo service path used by `PropertyPhotoController` (Task 7 helper `PropertyPhoto::storeMany`).

Update logic: allowed fields only (`owner_user_id` is ignored on update — ownership does not transfer); if the district changed, re-copy `branch_id`; **if the property is `pending`, any update resets `verification_status` back to `draft` and clears `submitted_at`** (documented behaviour: editing an under-review listing returns it to the owner's queue).

Submit logic (transaction): guard status ∈ `draft|changes_requested`; set `verification_status = 'pending'`, `submitted_at = now()`, `branch_id` re-derived from the district, `review_note = null`.

Approve logic (transaction): guard `verification_status === 'pending'`; `availability_status` = submitted value; **set both in one `update()`** so the CHECK is satisfied for the whole statement; `verified_by_user_id = auth()->id()`, `verified_at = now()`, `review_note` = submitted or null.

Request-changes / reject: `verification_status` = `changes_requested` / `rejected`; `review_note` required; `verified_by_user_id`/`verified_at` cleared; `availability_status` forced to `null` (required for the CHECK when leaving `approved`).

Destroy: `abort_if` any of `viewings|applications|leases` exists (422 with message "This property has activity and cannot be deleted."); unlink every photo file; `$property->delete()` (photos cascade in the DB).

### 3.3.2 Property photos — nested under the same file

| # | Method | URI | Name | Payload | Response |
| --- | --- | --- | --- | --- | --- |
| 1 | GET | `/properties/{property}/photos` | `properties.photos.index` | — | `properties.photos` view |
| 2 | POST | `/properties/{property}/photos` | `properties.photos.store` | `photos[]` (required array, 1..10) | redirect `properties.photos.index`; flash "3 photos uploaded." |
| 3 | PATCH | `/properties/{property}/photos/{photo}` | `properties.photos.update` | `direction` in `up,down` | redirect back; flash "Photo order updated." |
| 4 | PATCH | `/properties/{property}/photos/{photo}/cover` | `properties.photos.cover` | — | redirect back; flash "Cover photo updated." |
| 5 | DELETE | `/properties/{property}/photos/{photo}` | `properties.photos.destroy` | — | redirect back; flash "Photo deleted." |

Use `->scopeBindings()` on the nested group so a photo id from another property 404s. `GET .../photos` requires policy ability `managePhotos`; the `update` action validates `direction` as `required|in:up,down` inline (no separate Request class for a two-value payload).

## 3.4 Photo storage strategy

- Disk: `Storage::disk('public')`. Path: `properties/{property_id}/{ulid}.{ext}` (`Str::ulid()`), so uniqueness never depends on the client filename and all files for a property live in one directory.
- Upload pipeline per file: validate → `storeAs` → insert `property_photos` row with `sort_order = (max existing) + 1` → if the insert throws, `Storage::disk('public')->delete($path)` and rethrow.
- Cover: renumber to a dense sequence inside a transaction — target photo gets 0, the rest keep relative order starting at 1 (`Property::coverPhoto()` returns `sort_order = 0`).
- Move up/down: swap the two `sort_order` values inside a transaction; clamp at the ends (no-op, still redirects with flash).
- Delete: delete the row first, then unlink; if unlink fails, log via `report()` and continue (the row is already gone, so no broken `<img>` renders — Review Focus #2).
- Access: files are public marketing images, so the `public` disk + `/storage` URL is correct. The `local` default disk and `serve => true` apply to documents, not photos.
- Setup step (must be run once per environment): `php artisan storage:link`.
- Templates render `asset('storage/'.$photo->file_path)`; no signed URLs.

## 3.5 Viewings — `routes/viewings.php`

| # | Method | URI | Name | Allowed | Payload | Response |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | GET | `/viewings` | `viewings.index` | all, scoped | query `status, property_id, from, to` | `viewings.index`, paginator 20 |
| 2 | GET | `/viewings/create` | `viewings.create` | client | query `property` | `viewings.create`, `$property` |
| 3 | POST | `/viewings` | `viewings.store` | client | `property_id`, `preferred_date`, `note?` | redirect `viewings.show`; flash "Viewing requested. Our team will confirm a time." |
| 4 | GET | `/viewings/{viewing}` | `viewings.show` | policy `view` | — | `viewings.show` |
| 5 | PATCH | `/viewings/{viewing}/schedule` | `viewings.schedule` | staff/manager/admin | `scheduled_for`, `staff_note?` | redirect `viewings.show`; flash "Viewing scheduled." (also used to reschedule) |
| 6 | PATCH | `/viewings/{viewing}/complete` | `viewings.complete` | staff/manager/admin | `feedback_category_id`, `staff_note?` | redirect `viewings.show`; flash "Viewing outcome logged." |
| 7 | PATCH | `/viewings/{viewing}/no-show` | `viewings.no-show` | staff/manager/admin | `staff_note?` | redirect `viewings.show`; flash "Marked as no-show." |
| 8 | PATCH | `/viewings/{viewing}/decline` | `viewings.decline` | staff/manager/admin | `staff_note` required | redirect `viewings.show`; flash "Viewing declined." |
| 9 | PATCH | `/viewings/{viewing}/cancel` | `viewings.cancel` | client (own), staff | `staff_note?` | redirect `viewings.index`; flash "Viewing cancelled." |

**Status transitions (enforced in the controller before writing):**

| From | To | Actor | Extra columns written |
| --- | --- | --- | --- |
| — | `requested` | client | `requested_at` (DB default), `staff_note` = client's note |
| `requested` | `scheduled` | staff | `scheduled_for`, `scheduled_by_user_id` |
| `scheduled` | `scheduled` (reschedule) | staff | `scheduled_for`, `scheduled_by_user_id` |
| `scheduled` | `completed` | staff | `feedback_category_id`, `logged_by_user_id`, `logged_at`, `staff_note` — **one `update()` call** |
| `scheduled` | `no_show` | staff | `logged_by_user_id`, `logged_at`, `staff_note` |
| `requested` | `declined` | staff | `staff_note`, `logged_by_user_id`, `logged_at` |
| `requested|scheduled` | `cancelled` | client/staff | `staff_note` optional |
| `completed|declined|cancelled|no_show` | — | nobody | terminal; any transition attempt → 422 |

Validation details:
- `StoreViewingRequest`: `property_id` `required|integer|exists:properties,id`; the property must be `approved` + `available` (else 422 "This property is not available for viewings."); no existing `requested|scheduled` viewing for the same client+property (else 422 "You already have an open viewing request for this property."); `preferred_date` `required|date|after_or_equal:today|before:+60 days`; `note` `nullable|string|max:500` (stored in `staff_note`).
- `ScheduleViewingRequest`: `scheduled_for` `required|date|after:now|before:+90 days`; `staff_note` `nullable|string|max:1000`.
- `CompleteViewingRequest`: `feedback_category_id` `required|integer|exists:feedback_categories,id` + category `is_active`; `staff_note` `nullable|string|max:1000`.
- `DeclineViewingRequest`: `staff_note` `required|string|max:1000`.

Owner visibility on `viewings.show`: render client as `Str::of($viewing->client->name)->explode(' ')->map(fn($p) => Str::substr($p,0,1))->implode('.')` (initials), and hide `client_user_id`/phone. `staff_note` is shown.

## 3.6 Applications — `routes/applications.php`

| # | Method | URI | Name | Allowed | Payload | Response |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | GET | `/applications` | `applications.index` | all, scoped | query `status, property_id` | `applications.index`, paginator 20 |
| 2 | GET | `/properties/{property}/applications/create` | `applications.create` | client | — | `applications.create`, `$property`, `$leaseTerms` |
| 3 | POST | `/properties/{property}/applications` | `applications.store` | client, policy `create` | draft payload + `submit` bool | redirect `applications.show`; flash "Application saved." / "Application submitted for review." |
| 4 | GET | `/applications/{application}` | `applications.show` | policy `view` | — | `applications.show`, `$timeline` array |
| 5 | GET | `/applications/{application}/edit` | `applications.edit` | policy `update` | — | `applications.edit`, `$leaseTerms` |
| 6 | PUT | `/applications/{application}` | `applications.update` | policy `update` | draft payload | redirect `applications.show`; flash "Application updated." |
| 7 | POST | `/applications/{application}/submit` | `applications.submit` | policy `submit` | — | redirect `applications.show`; flash "Application submitted for review." |
| 8 | POST | `/applications/{application}/withdraw` | `applications.withdraw` | policy `withdraw` | `decision_note?` (client reason → `decision_note`) | redirect `applications.show`; flash "Application withdrawn." |
| 9 | POST | `/applications/{application}/start-review` | `applications.start-review` | policy `review` | — | redirect `applications.show`; flash "Application moved to review." |
| 10 | POST | `/applications/{application}/approve` | `applications.approve` | policy `decide` | `decision_note?` | redirect `applications.show`; flash "Application approved." |
| 11 | POST | `/applications/{application}/reject` | `applications.reject` | policy `decide` | `decision_note` required | redirect `applications.show`; flash "Application rejected." |
| 12 | POST | `/applications/{application}/documents` | `applications.documents.store` | policy `uploadDocument` | `documents[]`, `document_type` | redirect `applications.show`; flash "Document uploaded." |
| 13 | DELETE | `/applications/{application}/documents/{document}` | `applications.documents.destroy` | policy `uploadDocument` | — | redirect `applications.show`; flash "Document removed." |
| 14 | GET | `/applications/{application}/documents/{document}` | `applications.documents.download` | policy `downloadDocument` | — | streamed download, `Content-Disposition: attachment` |

**Draft payload** (`StoreApplicationRequest` / `UpdateApplicationRequest`):

```
lease_term_id           required|integer|exists:lease_terms,id   (+ is_active)
requested_start_date    required|date|after_or_equal:today|before:+1 year
occupants               required|integer|min:1|max:20
employer                nullable|string|max:120
income_bracket          required|string|max:30            (no lookup table exists; free text, see §2 gap)
submit                  nullable|boolean
```

`StoreApplicationRequest` additionally runs the open-application guard in an `after` callback:

```php
Application::where('client_user_id', $request->user()->id)
    ->where('property_id', $property->id)
    ->whereIn('status', ['draft','submitted','under_review'])
    ->exists()
    ? $fail('You already have an open application for this property.')
    : null;
```

Store logic: property must be `approved` + `available`; `client_user_id` from auth; status `draft`; if `submit` is true, run the same submit transition inline (`status = submitted`, `submitted_at = now()`).

Submit: guard `status === 'draft'`, set `submitted` + `submitted_at`. Guard also requires ≥1 uploaded document? **No** — the schema doesn't require it and the brief treats documents as supporting material. The UI shows a "No documents attached" warning instead.

Review: `start-review` sets `under_review` (no `reviewed_by_user_id` yet); `approve`/`reject` set `reviewed_at`, `reviewed_by_user_id = auth()->id()`, `decision_note`, and the terminal status. Approve does **not** create a lease — the lease module owns that; the UI shows "Approved — lease creation is handled by the Lettings team."

Withdraw: client-only, status ∈ draft/submitted/under_review, writes `decision_note` when supplied.

**Application documents** (migration):

```php
Schema::create('application_documents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
    $table->foreignId('uploaded_by_user_id')->constrained('users')->restrictOnDelete();
    $table->string('document_type', 30);      // national_id | income_proof | employment_letter | other
    $table->string('file_path', 255);
    $table->string('original_name', 255);
    $table->string('mime_type', 100);
    $table->unsignedInteger('size_bytes');
    $table->timestamps();
    $table->index(['application_id', 'document_type']);
});
```

Rules: `documents` `required|array|min:1|max:5`; `documents.*` `file|mimes:pdf,jpg,jpeg,png|max:10240`; `document_type` `required|in:national_id,income_proof,employment_letter,other`. Disk: **`local`** (private), path `applications/{application_id}/{ulid}.{ext}`. Download returns `Storage::disk('local')->download($path, $document->original_name)`.

## 3.7 Error handling and copy

- Authorization → 403 via policy (`$this->authorize`), matching `assertForbidden` in existing tests.
- Missing/foreign record → 404 via implicit binding + `scopeBindings()`; the index/detail queries always start from `visibleTo()`, so a guessed id is a 404 rather than a data leak.
- Illegal transition → `ValidationException::withMessages(['status' => 'This viewing can no longer be changed.'])` so the form re-renders with an error rather than a 500.
- DB CHECK violations must be unreachable by design; if one fires, let it 500 so it shows up in logs — do not swallow it.
- Flash copy is sentence case with a full stop, matching `StaffController` ("Staff account created and invitation sent.").

## 3.8 Explicitly out of scope

Notifications/email for viewings or applications; lease creation from an approved application; a permission-based UI (permissions table stays unused); API/JSON responses; image resizing/thumbnails (no intervention/image dependency — do not add one).

---

# 4. Frontend Implementation Plan

## 4.0 Constraint

There is no React codebase. This section therefore specifies Blade pages. Each page is a **complete HTML document** like `admin/staff/create.blade.php` (no `@extends`), because no layout exists and the layout is owned by the frontend handoff. Tailwind is loaded by Vite but existing pages don't use it; new pages stay inline-styled/hand-written so they can be restyled wholesale later without behavioural changes. Every page includes:

```blade
@include('partials.flash')
@include('partials.errors')
```

and every form uses `@csrf`, `@method('PUT'|'PATCH'|'DELETE')` where needed, `value="{{ old('field', $model->field) }}"`, and `@include('partials.field-error', ['field' => 'house_name'])`.

## 4.1 Component (view) tree

```
resources/views/
├── partials/
│   ├── flash.blade.php            session('status') paragraph, role="status", green
│   ├── errors.blade.php           "Please correct the following errors:" + list (copy of staff create block)
│   ├── field-error.blade.php      @error($field) paragraph, color:red
│   ├── property-card.blade.php    photo cover (or placeholder), reference, house_name/road, rent, rooms, type, status badge
│   └── status-badge.blade.php     $status string → label + colour pair for all 4 enums
├── properties/
│   ├── index.blade.php            filter form + table/cards + pagination + empty state
│   ├── show.blade.php             gallery, details table, owner actions, staff review CTA, viewing/apply CTAs
│   ├── create.blade.php           @include properties._form
│   ├── edit.blade.php             @include properties._form
│   ├── _form.blade.php            all create/update fields + photo file input on create
│   ├── review.blade.php           staff review: details, owner, photos, approve/request-changes/reject
│   └── photos.blade.php           existing photos with Move up/Move down/Make primary/Delete + upload form
├── viewings/
│   ├── index.blade.php            scoped table with status filter, scheduled_for, property link
│   ├── show.blade.php             details + action panel (role-dependent)
│   └── create.blade.php           property summary + preferred date + note
└── applications/
    ├── index.blade.php            scoped table: reference, property, client, status, submitted_at
    ├── show.blade.php             details, documents list, timeline, role-dependent actions
    ├── create.blade.php           @include applications._form
    ├── edit.blade.php             @include applications._form
    └── _form.blade.php            lease term select, start date, occupants, employer, income bracket, Save draft / Submit
```

`partials/status-badge.blade.php` takes `['status' => $property->verification_status]` and maps:
`draft`→Draft/grey, `pending`→Pending/amber, `changes_requested`→Changes requested/orange, `approved`→Approved/green, `rejected`→Rejected/red, `available`→Available/green, `rented`→Rented/blue, `under_maintenance`→Maintenance/grey, `requested`→Requested/amber, `scheduled`→Scheduled/blue, `completed`→Completed/green, `cancelled`→Cancelled/grey, `declined`→Declined/red, `no_show`→No-show/red, `submitted`→Submitted/amber, `under_review`→Under review/blue, `withdrawn`→Withdrawn/grey.

## 4.2 Route/URL map (from `route()` names, never hard-coded paths)

| Page | URL | Route name |
| --- | --- | --- |
| Property list | `/properties` | `properties.index` |
| Property detail | `/properties/{id}` | `properties.show` |
| New property | `/properties/create` | `properties.create` |
| Edit property | `/properties/{id}/edit` | `properties.edit` |
| Photo manager | `/properties/{id}/photos` | `properties.photos.index` |
| Staff review | `/properties/{id}/review` | `properties.review` |
| Viewing list | `/viewings` | `viewings.index` |
| Request viewing | `/viewings/create?property={id}` | `viewings.create` |
| Viewing detail | `/viewings/{id}` | `viewings.show` |
| Application list | `/applications` | `applications.index` |
| New application | `/properties/{id}/applications/create` | `applications.create` |
| Application detail | `/applications/{id}` | `applications.show` |

Entry points added to the four portal dashboards (which are currently `dashboard-placeholder` stubs): staff/manager get Properties + Viewings + Applications; admin gets the same; owner gets "My properties" + "Viewings on my properties" + "Applications"; client gets "Browse properties" + "My viewings" + "My applications". The stubs take a `portal` string only, so add links in `dashboard-placeholder.blade.php` conditioned on `auth()->user()->role->code` — this is the one shared view touched.

## 4.3 State and "API" integration

There is no client state layer, no fetch, no JSON. "Integration" means:

- Server passes data into `view()`; Blade renders it. Lists are `LengthAwarePaginator`; detail pages are models with eager-loaded relations.
- Mutations are plain form POSTs with `@csrf` and method spoofing. No optimistic updates, no toast library — flash text after redirect.
- Filters are a GET form (`<form method="GET">`) so URLs are shareable and preserve `?page` resets naturally.
- Photo ordering is three separate submit buttons per row (up/down/primary) inside one small form each — no drag-and-drop, no JS. `resources/js/app.js` stays empty.
- Client-side `required`, `pattern="[0-9]{7}"`, `maxlength`, and `accept="image/*"` attributes mirror the server rules; server validation remains authoritative.
- 403 renders Laravel's default error page (no `resources/views/errors/403.blade.php` exists; adding one is not part of this plan).

## 4.4 UI workflows

**Owner lists a property**
1. Dashboard → "My properties" → *Add property*.
2. Form: district select (grouped by branch label), address fields, type, rooms, rent, up to 10 photos.
3. Submit → draft created → redirect to detail page showing "Draft" badge and *Edit*, *Manage photos*, *Submit for review*.
4. Submit for review → badge "Pending", edit is still allowed but re-opens as draft (copy explains this).

**Staff approves a property**
1. Staff dashboard → Properties → filter `verification_status=pending`.
2. Detail → *Review* → review page shows address, rent, owner, photos.
3. Approve: choose availability (`available` default) → optional note → redirect, badge "Approved · Available".
4. Or Request changes / Reject: note required; owner sees the note on the detail page under "Reviewer note".

**Client requests a viewing**
1. `/properties` (approved only) → detail → *Request viewing* (disabled with reason when not `available`).
2. Form: preferred date (today..+60 days), message.
3. Submit → detail page "Requested", awaiting confirmation.

**Staff schedules / completes**
1. `/viewings?status=requested` → detail.
2. *Schedule*: datetime-local + note → status "Scheduled", shown to client.
3. Reschedule with the same form (copy: "Update the booked time").
4. After the visit: *Log outcome* → feedback category select + note → "Completed". Alternative buttons: *No-show*, *Decline* (requested only).

**Client applies**
1. Property detail → *Apply* (approved + available) → form: lease term, start date, occupants, employer, income bracket.
2. *Save draft* or *Submit application*.
3. Detail page: reference `H4R-APP-0001`, status, documents section (upload up to 5 PDFs/images, delete while draft/submitted), *Withdraw* while open.

**Staff reviews an application**
1. `/applications?status=submitted` → detail → *Start review* → "Under review".
2. Read documents (download) → *Approve* (optional note) or *Reject* (note required).
3. Owner sees the application read-only with the decision note.

---

# 5. Step-by-Step Execution Checklist

Conventions for every task: write the test first, run it and watch it fail, implement, run it green, commit. Commands run inside Docker:

```bash
docker compose exec app php artisan test --filter=<TestName>
docker compose exec app php artisan migrate
```

Tasks 1–2 are prerequisites for everything else; 3–7 and 8–11 are independent chains that may be parallelised after Task 2.

### Task 1: Schema additions and model fillable fixes

**Files:**
- Create: `database/migrations/2026_11_16_000001_add_review_note_to_properties_table.php`, `database/migrations/2026_11_16_000002_create_application_documents_table.php`, `app/Models/ApplicationDocument.php`
- Modify: `app/Models/Property.php`, `Viewing.php`, `Application.php`, `User.php`, `app/Http/Controllers/Controller.php`
- Test: `tests/Feature/Properties/PropertySchemaTest.php`

**Interfaces produced:** `Property::$fillable` includes `owner_user_id, branch_id, verification_status, availability_status, submitted_at, verified_by_user_id, verified_at`; `Viewing` includes `property_id, client_user_id, status, scheduled_by_user_id, logged_by_user_id, logged_at`; `Application` includes `property_id, client_user_id, status, submitted_at, reviewed_at, reviewed_by_user_id, decision_note`; `User::isStaff(): bool`, `User::staffBranchId(): ?int`, `User::isOwnerOf(Property $p): bool`; `Application::documents()`.

- [ ] **Step 1: Failing test**

```php
public function test_a_property_can_be_created_with_owner_branch_and_status(): void
{
    $owner = User::factory()->role('owner')->create();
    $district = District::where('name', 'Henveiru')->firstOrFail();

    $property = Property::create([
        'owner_user_id' => $owner->id,
        'district_id' => $district->id,
        'branch_id' => $district->branch_id,
        'house_name' => 'Violet', 'road' => 'Boduthakurufaanu Magu',
        'property_type' => 'apartment', 'rooms' => 2, 'monthly_rent' => 12000,
    ]);

    $this->assertSame('H4R-APT-0001', $property->reference);
}

public function test_a_completed_viewing_cannot_skip_its_feedback_columns(): void
{
    // Expect QueryException on update to completed without feedback/logged_by/logged_at.
}
```

- [ ] **Step 2: Run and confirm failure** — `php artisan test --filter=PropertySchemaTest` → FAIL (NOT NULL on `owner_user_id` / mass-assignment silently dropped).

- [ ] **Step 3: Implement** — add both migrations (`review_note` nullable text after `verified_at`; `application_documents` exactly as §3.6), extend the four `#[Fillable]` lists, add `ApplicationDocument` model with `#[Fillable(['document_type','file_path','original_name','mime_type','size_bytes'])]` and `application()`/`uploadedBy()` relations, add `AuthorizesRequests` to the base controller, add the three `User` helpers.

- [ ] **Step 4: Run** — green, plus `php artisan migrate` succeeds and `\d properties` shows `review_note`.

- [ ] **Step 5: Commit** — `git add database/migrations app/Models app/Http/Controllers/Controller.php tests/Feature/Properties && git commit -m "feat: add property review note and application documents schema"`

### Task 2: Factories, scopes, and visibility tests

**Files:**
- Create: `database/factories/{PropertyFactory,PropertyPhotoFactory,ViewingFactory,ApplicationFactory}.php`
- Modify: `app/Models/{Property,Viewing,Application}.php`
- Test: `tests/Feature/Properties/PropertyVisibilityTest.php`

**Interfaces produced:** `Property::factory()`, `Property::factory()->for($owner,'owner')->create()`; `Viewing::factory()`, `Application::factory()`; `Property::scopeVisibleTo(Builder, User)`, same on `Viewing` and `Application`; `Property::coverPhoto(): ?PropertyPhoto`.

- [ ] **Step 1: Failing test** — one test per role asserting the id set returned by `Property::visibleTo($user)->pluck('id')`: client sees only approved; owner only own; manager/specialist/receptionist only their branch (build staff via `User::factory()->role('branch_manager')->create()` + `staffProfile()->create(['staff_code' => 'H4R-STF-0002','branch_id' => $hlmId])`); admin sees all.
- [ ] **Step 2: Run and confirm failure** — method does not exist.
- [ ] **Step 3: Implement** — factories must satisfy NOT NULLs (Property: owner with role `owner`, a seeded district, `branch_id` from that district, valid rent/rooms; Application: seeded `LeaseTerm`, `requested_start_date` today+7, `occupants` 2). Scopes exactly as §3.2.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add module factories and role visibility scopes"`

### Task 3: Property listing (index)

**Files:** Create `routes/properties.php`, `app/Http/Controllers/PropertyController.php` (`index`), `resources/views/properties/index.blade.php`, `partials/{flash,errors,property-card,status-badge}.blade.php`; modify `bootstrap/app.php`. Test `tests/Feature/Properties/PropertyIndexTest.php`.

**Interfaces produced:** route `properties.index`; `PropertyController::index(Request): View`; view vars `$properties`, `$districts`, `$branches`, `$filters`.

- [ ] **Step 1: Failing test** — `test_index_lists_visible_properties`, `test_index_searches_house_name_and_road`, `test_index_filters_by_district_and_availability`, `test_index_is_paginated_to_twenty`, `test_invalid_filter_values_are_rejected` (`?min_rent=abc` → `assertSessionHasErrors('min_rent')`), `test_guest_is_redirected_to_login`.
- [ ] **Step 2: Run and confirm failure** — 404.
- [ ] **Step 3: Implement** — validate filters (`q` `nullable|string|max:80`; `district_id` `nullable|integer|exists:districts,id`; `property_type` `nullable|in:apartment,flat`; `availability_status` `nullable|in:available,rented,under_maintenance`; `verification_status` `nullable|in:draft,pending,changes_requested,approved,rejected`; `rooms` `nullable|integer|min:1`; `min_rent`/`max_rent` `nullable|numeric|min:0`; `sort` `nullable|in:newest,rent_low,rent_high`). Query starts at `Property::visibleTo($request->user())->with(['photos','district','branch','owner'])`, applies filters, `paginate(20)->withQueryString()`. View: filter GET form, cards via `partials.property-card`, empty state "No properties match these filters.", pagination.
- [ ] **Step 4: Run** — green; manually load `/properties` as each demo role.
- [ ] **Step 5: Commit** — `git commit -m "feat: add scoped property listing with filters"`

### Task 4: Property create and store

**Files:** Create `PropertyController::create/store`, `app/Http/Requests/Property/StorePropertyRequest.php`, `resources/views/properties/{create,_form}.blade.php`. Test `tests/Feature/Properties/PropertyStoreTest.php`.

**Interfaces produced:** `StorePropertyRequest` with `rules(): array` per §3.3.1 and `withMessages()`; routes `properties.create`, `properties.store`.

- [ ] **Step 1: Failing test** — `test_owner_can_create_a_draft_property` (assert `verification_status === 'draft'`, `branch_id` equals the district's branch, redirect to `properties.show`), `test_branch_is_derived_from_the_district_and_ignores_submitted_branch`, `test_client_cannot_create_a_property` (403), `test_rent_must_be_positive`, `test_rooms_must_be_at_least_one`, `test_inactive_district_is_rejected`, `test_staff_can_create_on_behalf_of_an_owner`, `test_owner_user_id_must_hold_the_owner_role`.
- [ ] **Step 2: Run and confirm failure** — route missing.
- [ ] **Step 3: Implement** — FormRequest rules; controller transaction per §3.3.1; `$this->authorize('create', Property::class)`. Form view: district select grouping by `$district->branch->name`, all address/attribute fields with `old()`, file input `name="photos[]" multiple`.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: allow owners and staff to create draft properties"`

### Task 5: Property detail, edit, update, and delete

**Files:** Create `PropertyPolicy`, `PropertyController::{show,edit,update,destroy}`, `app/Http/Requests/Property/UpdatePropertyRequest.php`, views `properties/{show,edit}.blade.php`. Test `tests/Feature/Properties/PropertyUpdateTest.php`, `tests/Feature/Properties/PropertyPolicyTest.php`.

**Interfaces produced:** `PropertyPolicy` abilities of §3.2; routes `properties.show/edit/update/destroy`.

- [ ] **Step 1: Failing test** — `test_owner_can_view_their_own_draft`, `test_owner_cannot_view_another_owners_draft` (403), `test_manager_cannot_view_a_property_from_another_branch` (403), `test_client_can_view_an_approved_property`, `test_client_cannot_view_a_pending_property` (403), `test_owner_can_update_a_draft`, `test_owner_cannot_update_an_approved_property` (403), `test_editing_a_pending_property_returns_it_to_draft`, `test_owner_can_delete_a_draft_property`, `test_property_with_viewings_cannot_be_deleted` (422/`assertSessionHasErrors('property')`), `test_non_owner_cannot_delete`.
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — policy per matrix (branch via `staffBranchId()`), controller `$this->authorize`, `withCount(['viewings','applications','leases'])` on show to drive button states, destroy guard + photo unlink.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add property detail, update and guarded delete"`

### Task 6: Property submission and review transitions

**Files:** Create `PropertyController::{submit,review,approve,requestChanges,reject,updateAvailability}`, `app/Http/Requests/Property/{ReviewPropertyRequest,UpdateAvailabilityRequest}.php`, `resources/views/properties/review.blade.php`; modify `routes/properties.php`. Test `tests/Feature/Properties/PropertyReviewTest.php`.

**Interfaces produced:** routes `properties.submit/review/approve/request-changes/reject/availability`.

- [ ] **Step 1: Failing test** — `test_owner_can_submit_a_draft_for_review` (pending + `submitted_at` + branch re-derived), `test_manager_can_approve_a_pending_property` (approved + availability set + `verified_by_user_id`), `test_approval_requires_an_availability_status` (error, status unchanged), `test_rejecting_requires_a_note` (`assertSessionHasErrors('review_note')`), `test_request_changes_stores_the_note_and_clears_verification`, `test_specialist_cannot_approve_a_property_from_another_branch` (403), `test_receptionist_cannot_review` (403), `test_owner_cannot_approve_their_own_property` (403), `test_availability_can_be_changed_after_approval`, `test_availability_cannot_be_set_on_a_draft` (403/422).
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — transitions per §3.3.1, each in `DB::transaction`; approve writes status+availability in one `update()`; leaving `approved` nulls availability.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add property review and approval workflow"`

### Task 7: Property photo management

**Files:** Create `app/Http/Controllers/PropertyPhotoController.php`, `app/Http/Requests/Property/StorePropertyPhotoRequest.php`, `resources/views/properties/photos.blade.php`; modify `routes/properties.php` (nested `scopeBindings()` group), `Property` model (`coverPhoto()`), `PropertyPolicy` (`managePhotos`). Test `tests/Feature/Properties/PropertyPhotoTest.php`.

**Interfaces produced:** routes `properties.photos.{index,store,update,cover,destroy}`; `PropertyPhotoController` methods `index/store/update/cover/destroy`; storage path helper `PropertyPhoto::pathFor(int $propertyId, UploadedFile $file): string`.

- [ ] **Step 1: Failing test** (use `Storage::fake('public')`, `UploadedFile::fake()->image('front.jpg', 1200, 900)`) — `test_owner_can_upload_multiple_photos` (`assertCount(2, $property->photos)`, files exist on the fake disk, `sort_order` 0 and 1), `test_upload_rejects_non_images`, `test_upload_rejects_more_than_ten_photos`, `test_moving_a_photo_up_swaps_sort_order`, `test_making_a_photo_primary_sets_sort_order_zero`, `test_deleting_a_photo_removes_the_file` (`Storage::disk('public')->assertMissing`), `test_photo_from_another_property_returns_404`, `test_client_cannot_manage_photos` (403).
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — upload/cover/move/delete per §3.4, all in `DB::transaction`; run `php artisan storage:link`.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add property photo upload and ordering"`

### Task 8: Viewing request and listing

**Files:** Create `routes/viewings.php`, `app/Http/Controllers/ViewingController.php` (`index/create/store/show`), `ViewingPolicy`, `app/Http/Requests/Viewing/StoreViewingRequest.php`, views `viewings/{index,create,show}.blade.php`; modify `bootstrap/app.php`. Test `tests/Feature/Viewings/ViewingRequestTest.php`.

**Interfaces produced:** routes `viewings.index/create/store/show`; `ViewingController::store(StoreViewingRequest, Property)`.

- [ ] **Step 1: Failing test** — `test_client_can_request_a_viewing_on_an_available_property` (status `requested`, note in `staff_note`), `test_client_cannot_request_on_a_pending_property` (422), `test_client_cannot_request_on_a_rented_property`, `test_client_cannot_request_twice` (422), `test_preferred_date_cannot_be_in_the_past`, `test_client_sees_only_their_viewings`, `test_owner_sees_viewings_for_their_properties`, `test_manager_sees_only_their_branch_viewings`, `test_owner_viewing_page_hides_the_client_name` (`assertDontSee('Caleb Client')`, `assertSee('C.C.')`).
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — scopes, policy, FormRequest with the availability and duplicate guards; views with status filter and role-aware links.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add client viewing requests and scoped viewing list"`

### Task 9: Viewing scheduling, completion, decline, cancel, no-show

**Files:** Create `ViewingController::{schedule,complete,noShow,decline,cancel}`, `app/Http/Requests/Viewing/{ScheduleViewingRequest,CompleteViewingRequest,DeclineViewingRequest}.php`; modify `routes/viewings.php`, `viewings/show.blade.php`. Test `tests/Feature/Viewings/ViewingWorkflowTest.php`.

**Interfaces produced:** routes `viewings.{schedule,complete,no-show,decline,cancel}`; private `ViewingController::ensureTransition(Viewing $v, array $from, string $to): void` throwing `ValidationException` on `status`.

- [ ] **Step 1: Failing test** — `test_staff_can_schedule_a_requested_viewing`, `test_staff_can_reschedule_a_scheduled_viewing`, `test_scheduling_in_the_past_is_rejected`, `test_completing_requires_a_feedback_category`, `test_completing_sets_logged_by_and_logged_at`, `test_completed_viewing_cannot_be_rescheduled` (422 via `status`), `test_staff_can_mark_a_no_show`, `test_declining_requires_a_note`, `test_client_can_cancel_a_requested_viewing`, `test_client_cannot_cancel_a_completed_viewing`, `test_receptionist_can_schedule_a_viewing`, `test_owner_cannot_schedule_a_viewing` (403).
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — transition table §3.5, single `update()` for completion, `logged_by_user_id = auth()->id()`, `logged_at = now()`.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add viewing scheduling and outcome logging"`

### Task 10: Application draft, submit, withdraw

**Files:** Create `routes/applications.php`, `ApplicationController::{index,create,store,show,edit,update,submit,withdraw}`, `ApplicationPolicy`, `app/Http/Requests/Application/{StoreApplicationRequest,UpdateApplicationRequest}.php`, views `applications/{index,show,create,edit,_form}.blade.php`; modify `bootstrap/app.php`. Test `tests/Feature/Applications/ApplicationDraftTest.php`.

**Interfaces produced:** routes `applications.{index,create,store,show,edit,update,submit,withdraw}`; `ApplicationPolicy` of §3.2.

- [ ] **Step 1: Failing test** — `test_client_can_save_an_application_draft` (reference `H4R-APP-0001`, status `draft`), `test_client_can_submit_immediately_with_the_submit_flag`, `test_second_open_application_is_rejected` (422, message asserted), `test_client_can_apply_again_after_withdrawing` (new row allowed by the partial index), `test_start_date_cannot_be_in_the_past`, `test_occupants_must_be_positive`, `test_inactive_lease_term_is_rejected`, `test_owner_cannot_create_an_application` (403), `test_client_can_withdraw_an_under_review_application`, `test_client_cannot_edit_a_submitted_application` (403), `test_owner_sees_applications_for_their_properties`, `test_client_sees_only_their_applications`.
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — notes: `store` uses the route-model-bound `Property`; `submit` guard `draft`; `withdraw` writes `decision_note` when given.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add rental application draft and submission"`

### Task 11: Application documents

**Files:** Create `app/Http/Controllers/ApplicationDocumentController.php`, `app/Http/Requests/Application/StoreApplicationDocumentRequest.php`, `ApplicationDocumentPolicy`; modify `routes/applications.php`, `applications/show.blade.php`. Test `tests/Feature/Applications/ApplicationDocumentTest.php`.

**Interfaces produced:** routes `applications.documents.{store,destroy,download}`; `ApplicationDocumentController::{store,destroy,download}`.

- [ ] **Step 1: Failing test** (`Storage::fake('local')`, `UploadedFile::fake()->create('id.pdf', 500, 'application/pdf')`) — `test_client_can_upload_a_document` (file on `local`, `original_name` preserved), `test_pdf_and_image_only`, `test_max_five_per_request`, `test_document_type_must_be_known`, `test_other_client_cannot_download` (403), `test_staff_can_download_a_document`, `test_owner_can_download_for_their_property`, `test_client_can_delete_a_document_while_draft`, `test_document_cannot_be_deleted_after_approval` (403), `test_file_is_removed_from_disk_on_delete`.
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — private disk paths `applications/{id}/{ulid}.{ext}`; download via `Storage::disk('local')->download(...)`; delete row then unlink.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add application document upload and review downloads"`

### Task 12: Application review decisions

**Files:** Create `ApplicationController::{startReview,approve,reject}`, `app/Http/Requests/Application/DecideApplicationRequest.php`; modify `routes/applications.php`, `applications/show.blade.php`. Test `tests/Feature/Applications/ApplicationReviewTest.php`.

**Interfaces produced:** routes `applications.{start-review,approve,reject}`.

- [ ] **Step 1: Failing test** — `test_staff_can_move_a_submitted_application_to_review`, `test_only_a_reviewing_application_can_be_approved` (draft → 422), `test_approval_records_reviewer_and_time`, `test_rejection_requires_a_note`, `test_owner_cannot_approve_an_application` (403), `test_receptionist_cannot_decide` (403), `test_manager_cannot_decide_for_another_branch` (403), `test_client_cannot_decide_their_own_application` (403).
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — `reviewed_by_user_id = auth()->id()`, `reviewed_at = now()`, status terminal; no lease creation.
- [ ] **Step 4: Run** — green.
- [ ] **Step 5: Commit** — `git commit -m "feat: add application review decisions"`

### Task 13: Dashboard entry points and full-suite verification

**Files:** Modify `resources/views/dashboard-placeholder.blade.php`; no new logic. Test: existing suite.

- [ ] **Step 1: Failing test** — `tests/Feature/Properties/PortalLinksTest.php`: each demo role's dashboard links to the module index routes it can access, and a client dashboard does not link to `/properties/create`.
- [ ] **Step 2: Run and confirm failure.**
- [ ] **Step 3: Implement** — role-conditioned nav lists per §4.2.
- [ ] **Step 4: Run the full suite** — `docker compose exec app php artisan test` → all green, including the pre-existing `tests/Feature/Admin/StaffTest.php` and `tests/Feature/Auth/*`.
- [ ] **Step 5: Commit** — `git commit -m "feat: link property and application modules from portal dashboards"`

---

## Appendix A — Open questions for the product owner

1. **Income bracket** has no lookup table (free-text `varchar(30)`). Should `system_parameters` hold the allowed bands, or is free text acceptable for v1? Plan assumes free text with a datalist of common bands.
2. **Multiple open viewings**: the DB allows one client to request the same property repeatedly; this plan adds an application-level guard, not a constraint. Confirm that's the desired rule.
3. **Editing a pending property** resets it to `draft` (plan's choice). Alternative: block edits while pending.
4. **Owner registration of properties**: plan lets staff create on an owner's behalf and derive the branch from the district. Confirm staff should be allowed to do this rather than owners only.
5. **Notifications**: no email/SMS is sent for viewing or application status changes. If that is required, it belongs in a separate plan (viewing/application notifications + queued mail).

## Appendix B — Verification performed for this report

Read-only inspection of: all 36 migrations, 7 seeders, `User`/`Role`/`Permission`/`Branch`/`District`/`Property`/`PropertyPhoto`/`Viewing`/`Application`/`SystemParameter`/`StaffProfile`/`FeedbackCategory` models, `bootstrap/app.php`, all six route files, both middleware, `config/auth.php`, `config/filesystems.php`, `composer.json`, `package.json`, `phpunit.xml`, `.env`/`.env.example`, `StaffController`, `RegisterController`, representative Blade views, `tests/Feature/Admin/StaffTest.php`, `docs/frontend-handoff.md`, `docs/er-diagrams.md`, and `public/` (no `storage` symlink). No source file was modified and no test was run, because the Docker services are not running in this environment (`docker compose ps` returns no services).
