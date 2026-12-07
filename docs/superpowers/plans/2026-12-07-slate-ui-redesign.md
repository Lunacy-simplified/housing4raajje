# Slate UI Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Restyle every Blade page in HOUSING_4_RAAJJE to the Slate design system without changing routes, form contracts, controllers, or Laravel logic.

**Architecture:** `redesign.css` becomes the only visual stylesheet, loaded from `partials/head.blade.php`. A tiny documented `slate-helpers.css` adds styles for browser-native controls the mock-up never drew (pagination, validation, `<details>`, real file inputs). Shared layouts, navigation and form components are migrated first so every page group inherits the new frame; each page group is then migrated by renaming mock-up classes and preserving the existing DOM logic and form markup. Each batch is verified in a real headless Chromium session against the running Laravel app.

**Tech Stack:** Laravel 13 Blade, PHP 8.5 in a PHP 8.4 Apache container, PostgreSQL 18 (Podman compose), plain CSS (`redesign.css`), headless Chromium 158 + Node 22 CDP for inspection.

**Spec:** `docs/ui-examples/redesign.css` plus `docs/ui-examples/staff-dashboard.html`, `docs/ui-examples/owner-dashboard.html`, and `docs/ui-examples/client-dashboard.html`.

## Global Constraints

- Do **not** alter route names (`route(...)`), form `action` or `method` attributes, input/select/textarea `name` attributes, `@csrf`, `@method(...)`, or `@include(...)` targets.
- Keep `$portal`, role conditionals, `@if`, `@unless`, `@foreach`, `@forelse`, `@error`, `partials.errors`, and `partials.verify` intact.
- Keep `DashboardController` stat definitions, queries, counts, and URLs untouched.
- `redesign.css` is the visual source of truth: `#F6F7F9` page background, `#FFFFFF` surfaces, `#3B5BDB` primary, Fraunces headings, Inter UI, flat surfaces, no card shadows.
- Only `redesign.css` and the small `slate-helpers.css` may be loaded as stylesheets. No inline `<style>` blocks and no new visual classes outside those two files.
- Inline `style` is allowed only for the width of `.progress-bar` (`style="width: N%"`), as the mock-up specifies.
- Desktop at ≥1080px must match the reference DOM and spacing; the additive responsive rules already in `redesign.css` handle smaller widths.
- The design is light-only; `color-scheme` is `light`.
- Use the existing `partials/logo-mark.blade.php` and `partials/logo.blade.php`; do not redraw the logo.
- Keep all user-facing copy unless this plan explicitly names a navigation/stat label change; never change a field label's meaning.

## Review Focus

These are the failure modes the design implies but no single page test covers. Each line is pinned to the task that owns the code.

1. **Long text in table cells and list rows** (property addresses, maintenance descriptions, audit JSON) must wrap or truncate without widening the page; verified in Tasks 2, 5, 7 by inspecting a row with long content at 1440px and 390px.
2. **Empty results** (filtered queues, no notifications, no payouts) must render the centered `.empty-state`, not a collapsed card; verified in Tasks 2, 3, 5, 7 by opening a filter with no matches.
3. **390px layout** must keep the staff sidebar usable, the owner/client top nav scrollable, and tables scrollable instead of overflowing the viewport; verified in every page task with a 390×844 screenshot.
4. **Validation and flash messages** can be long and must wrap inside `.alert` without breaking the card; verified in Tasks 7 and 8 by submitting an invalid form and viewing the red alert.
5. **Multi-field forms** (property registration, admin staff create/edit) must collapse to one column at 600px and keep labels, hints and errors attached to their control; verified in Tasks 3 and 7 at 390px.

---

## File Structure

No new Blade components or controllers. The only new application files are the served CSS and a developer inspection script:

- `public/css/redesign.css` — copied verbatim from `docs/ui-examples/redesign.css`.
- `public/css/slate-helpers.css` — documented additions using existing tokens only (pagination, validation state, button-shaped links, `<details>`, table scrolling, real photo elements, 6-digit code input). Not a second design system.
- `scripts/ui-inspect.mjs` — headless Chromium/CDP inspection helper used only during development. Not referenced by the app.
- Existing Blade files are edited in place; `public/css/h4r.css` and `public/js/h4r.js` stay on disk but are no longer loaded.

Responsibilities stay where they are today: layouts own the frame, partials own navigation/status, components own field markup, and each page owns only its content classes.

## Global Class Map

Apply this map consistently. Where a Slate class is missing a browser-control reset, use only the helper classes defined below.

| Old (current Blade) | Slate target |
|---|---|
| `.ph` | `.page-header` |
| `.crumb` | `.page-back` |
| `.t` | `.page-title` |
| `.sub` | `.page-subtitle` |
| `.acts` | `.page-actions` |
| `.top` | `.topbar` |
| `.brand` | `.topbar-brand` |
| `.who` | `.topbar-right` |
| `.tnav` | `.topnav`; link `.topnav-link` + `.is-active` |
| `.side` | `.sidebar`; link `.sidebar-link` + `.is-active` |
| `.grp` | `.sidebar-group-label` |
| `.shell` | `.app-shell` |
| `.main` | `.main-content` |
| `.wrap` | `.page-container` |
| `.card.flush` | `.card` with a `.table-scroll` child |
| `.card.limit` | `.card .card-narrow` |
| `.h` | `.card-title` inside `.card-header` (or `.card-body` when no header) |
| `.split` / `.wide` / `.narrow` | `.layout-split`; first grid child is main, second is aside |
| `.grid` (property search) | `.property-grid` > `.property-card` |
| `.photos` | `.thumb-grid` |
| `.kv` | `.detail-list` |
| `.stats` / `.stat` / `.stat .hint` / `.stat b` | `.stat-grid` / `.stat-card` / `.stat-label` / `.stat-value` |
| `.btn-p` | `.btn .btn-primary` |
| `.btn-s`, `.btn-n` | `.btn` (add `.btn-sm` inside tables/filters) |
| `.btn-d` | `.btn .btn-danger` (add `.btn-sm` inside tables) |
| `.act` (link or button) | `.text-link .text-link-sm` (buttons also get the `button.text-link` reset) |
| `.fld` | `.form-group` |
| `.fld > label` | `.form-label` |
| `.in` | `.form-control` |
| `select.in` | `.form-control .form-select` |
| `textarea.in` | `.form-control .form-textarea` |
| `.fgrid` | `.form-grid` |
| `.flt` | `.filter-bar` |
| `.pre` / `.pre span` | `.input-group` / `.input-group-prefix` |
| `.hint` | `.form-hint` |
| `.err` | `.form-error` |
| `.bad` | `.is-invalid` |
| `.chk` | `.form-check` (native checkbox inside) |
| `.sep`, `.form-end` | `.form-footer` when at the bottom of a form; `.mt` for other separated blocks |
| `.code` | `.form-control .is-code` |
| `.sx` | `.table-scroll` |
| `.tbl` | `.data-table` |
| `.r` | `.cell-end` |
| `.mono` | `.text-mono` |
| `.muted` | `.text-muted` |
| `.empty` | `.empty-state` |
| `.inline` | `.inline-actions` |
| `.sr` | `.visually-hidden` |
| `.b.b-ok` / `.b-warn` / `.b-err` / `.b-info` / `.b-off` | `.badge.badge-success` / `.badge.badge-warning` / `.badge.badge-danger` / `.badge.badge-info` / `.badge.badge-neutral` |
| `.al.al-ok` / `.al.al-err` | `.alert.alert-success` / `.alert.alert-danger` |
| `.msgs` / `.msg` / `.msg.me` | `.chat` / `.chat-message` / `.chat-message.is-mine` |
| `.meter` / `.meter i` | `.progress` / `.progress-bar` (keep inline width) |
| `.box` | `.card` > `.card-body` |
| `.pg` | `.pg` styled by the helper file |

## Shared Helper Stylesheet

Create `public/css/slate-helpers.css` with exactly the selectors below and only existing `redesign.css` variables. This is the only permitted additional CSS.

```css
/* App controls the mock-up never drew. Uses only redesign.css tokens. */
.visually-hidden{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.table-scroll{overflow-x:auto}
.form-error{font-size:var(--text-xs2);color:var(--color-danger);font-weight:var(--weight-medium)}
.form-control.is-invalid{border-color:var(--color-danger)}
.form-control.is-code{font-family:var(--font-mono);letter-spacing:.35em;text-align:center}
button.text-link{background:none;border:0;padding:0;font:inherit;color:var(--color-primary)}
button.text-link.text-link-sm{font-size:var(--text-sm)}
details>summary{cursor:pointer}
details>summary:not(.btn){color:var(--color-primary)}
details.add[open]>summary{margin-bottom:var(--space-7)}
img.photo-placeholder{display:block;width:100%;object-fit:cover}
.pg{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:var(--space-5);color:var(--color-muted);font-size:var(--text-sm)}
.pagination{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:var(--space-1)}
.pagination .page-link{display:flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 var(--space-4);border:1px solid var(--color-border);border-radius:var(--radius);color:var(--color-text);font-size:var(--text-sm)}
.pagination a.page-link{color:var(--color-primary)}
.pagination .active .page-link{background:var(--color-primary-tint);border-color:var(--color-primary-tint);color:var(--color-primary);font-weight:var(--weight-medium)}
.pagination .disabled .page-link{color:var(--color-placeholder)}
```

---

### Task 0: Live Inspection Harness and Baseline

**Files:**
- Create: `scripts/ui-inspect.mjs`
- Create (temporary, not committed): `/tmp/h4r-contracts-before.txt`, `/tmp/h4r-shots/*.png`

**Interfaces:**
- Produces: `node scripts/ui-inspect.mjs <email> <password> <path> <out.png> [width] [height]` — logs in through the real form, navigates to `<path>`, writes a PNG screenshot, prints the HTTP login status and rendered HTML length. Defaults: 1440×1000.
- Produces: a contract snapshot used by every later task to prove no backend contract changed.

- [ ] **Step 1: Start the application stack**

Run:

```bash
podman compose up -d db app
podman compose ps
curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8000/login
```

Expected: both containers `Up`; curl prints `200`.

- [ ] **Step 2: Create the inspection script**

Implement `scripts/ui-inspect.mjs` as a Node 22 ES module. It must:

1. Launch `/usr/bin/ungoogled-chromium` headless with `--no-sandbox --disable-gpu --hide-scrollbars --remote-debugging-port=9333 --user-data-dir=/tmp/h4r-prof-<pid> --window-size=<width>,<height>`, then wait for port 9333.
2. Open the CDP page target from `http://127.0.0.1:9333/json/list`.
3. Navigate to `http://localhost:8000/login`, read `input[name="_token"]`, then `fetch` a POST to `/login` with `_token`, `email`, `password` (form-urlencoded; follow redirects).
4. Navigate to `http://localhost:8000<path>`, wait 1200 ms, write `document.documentElement.outerHTML` to `/tmp/h4r-shots/<name>.html`, and capture the viewport screenshot to `<out.png>`.
5. Print `login status <code>` and `saved <out.png> <n> html chars`; close the browser on exit.

Use the demo accounts: `specialist@h4r.local / SecretSpecialist123!`, `owner@h4r.local / SecretOwner123!`, `client@h4r.local / SecretClient123!`, `manager@h4r.local / SecretManager123!`, `admin@h4r.local / SecretAdmin123!`.

- [ ] **Step 3: Verify the harness against the unmodified dashboard**

Run:

```bash
mkdir -p /tmp/h4r-shots
node scripts/ui-inspect.mjs owner@h4r.local SecretOwner123! /owner /tmp/h4r-shots/before-owner.png
```

Expected: `login status 200`, screenshot shows the current white Apple-style owner dashboard at `/owner`, and the HTML file contains `topnav`.

- [ ] **Step 4: Snapshot every backend contract**

Run:

```bash
grep -rhoE "route\('[^']+'|@include\('[^']+'|action=\"[^\"]*\"|method=\"[^\"]*\"|name=\"[^\"]+\"|@csrf|@method\('[^']+'\)" resources/views \
  | sort | uniq -c > /tmp/h4r-contracts-before.txt
wc -l /tmp/h4r-contracts-before.txt
```

Expected: a line count greater than 200. This file is the baseline for every later `diff`.

---

### Task 1: Slate Frame, Shared Partials, Components, and Dashboard

**Files:**
- Create: `public/css/redesign.css` (copy of `docs/ui-examples/redesign.css`)
- Create: `public/css/slate-helpers.css`
- Modify: `resources/views/partials/head.blade.php`
- Modify: `resources/views/layouts/portal.blade.php`
- Modify: `resources/views/layouts/portal-top.blade.php`
- Modify: `resources/views/layouts/auth.blade.php`
- Modify: `resources/views/partials/nav-side.blade.php`
- Modify: `resources/views/partials/nav-top.blade.php`
- Modify: `resources/views/partials/nav-link.blade.php`
- Modify: `resources/views/partials/account-links.blade.php`
- Modify: `resources/views/partials/logout.blade.php`
- Modify: `resources/views/partials/status.blade.php`
- Modify: `resources/views/partials/errors.blade.php`
- Modify: `resources/views/partials/verify.blade.php`
- Modify: `resources/views/components/field.blade.php`
- Modify: `resources/views/components/select.blade.php`
- Modify: `resources/views/components/textarea.blade.php`
- Modify: `resources/views/components/pill.blade.php`
- Modify: `resources/views/dashboard.blade.php`

**Interfaces:**
- Consumes: the helper classes and class map above.
- Produces: `partials/nav-link.blade.php` accepts `['route', 'label', 'match' => null, 'variant' => 'side']`; `variant === 'top'` emits `.topnav-link`, otherwise `.sidebar-link`. Both emit `.is-active` when `request()->routeIs($match ?? $route)`.
- Produces: `partials/account-links.blade.php` renders the topbar cluster only: `.notif-bell` anchor to `notifications.index` (with `.notif-bell-dot` when `$unread > 0`), `.avatar` anchor to `profile.edit` with initials, `.topbar-user` anchor to `profile.edit`, and the existing optional `phone.verification.show` link. It ignores the old `$class` argument but keeps accepting it so existing includes stay valid.
- Produces: `components/field` emits `.form-group`, `.form-label`, `.form-control`, `.is-invalid`, `.form-hint`, `.form-error`; `select` adds `.form-select`; `textarea` adds `.form-textarea`; `pill` emits `.badge` plus a tone class.

- [ ] **Step 1: Serve the design system**

Copy `docs/ui-examples/redesign.css` to `public/css/redesign.css` without editing it. Create `public/css/slate-helpers.css` with the exact block from “Shared Helper Stylesheet”. Keep `public/css/h4r.css` on disk but stop loading it.

- [ ] **Step 2: Update `partials/head.blade.php`**

Keep the favicon, viewport, title and `@yield` logic. Set `<meta name="color-scheme" content="light">` and `theme-color` to `#F6F7F9`. Replace the `h4r.css` link with:

```blade
<link rel="stylesheet" href="{{ asset('css/redesign.css') }}">
<link rel="stylesheet" href="{{ asset('css/slate-helpers.css') }}">
```

Remove the `js` class script and the `js/h4r.js` script tag; the new layout does not use the Menu button or the old table-stacking script.

- [ ] **Step 3: Migrate the staff frame (`layouts/portal.blade.php`)**

Produce this structure, keeping the existing `route($user->dashboardRoute())` and include targets:

```blade
<div class="app">
    <header class="topbar">
        <a class="topbar-brand" href="{{ route($user->dashboardRoute()) }}" aria-label="H4R home">
            @include('partials.logo-mark')
        </a>
        <span class="topbar-portal">{{ $user->role->name }}@if ($user->staffProfile?->branch?->name) · {{ $user->staffProfile->branch->name }}@endif</span>
        <div class="topbar-right">
            @include('partials.account-links', ['class' => 'acct'])
            @include('partials.logout')
        </div>
    </header>
    <div class="app-shell">
        @include('partials.nav-side')
        <main class="main-content">
            @include('partials.status')
            @yield('content')
        </main>
    </div>
</div>
```

Do not add the old Menu button. Delete any include of `partials.account-links` from `nav-side` so the cluster appears once.

- [ ] **Step 4: Migrate the owner/client frame (`layouts/portal-top.blade.php`)**

Use `.topbar` with the brand, `@include('partials.nav-top')`, then `.topbar-right` containing `account-links` and `logout`. Wrap content in `<main class="page-container">`. Keep the status include and dashboard route. Remove the Menu button and remove the `account-links` include from `nav-top`.

- [ ] **Step 5: Migrate the auth frame (`layouts/auth.blade.php`)**

Use:

```blade
<div class="auth-page">
    <main class="auth-card">
        <div class="auth-logo">@include('partials.logo')</div>
        @yield('content')
    </main>
</div>
```

- [ ] **Step 6: Migrate navigation partials**

In `nav-side`, use `<nav class="sidebar" id="menu" aria-label="Main menu">`; change every `<span class="grp">` to `<span class="sidebar-group-label">`; keep every role conditional and route. In `nav-top`, use `<nav class="topnav" id="menu" aria-label="Main menu">` and pass `'variant' => 'top'` on every `nav-link` include. Update `nav-link` to emit `@class([$variant === 'top' ? 'topnav-link' : 'sidebar-link', 'is-active' => ...])`.

- [ ] **Step 7: Migrate account, status, error, and verification partials**

`account-links`: compute initials from the user's name (first letter of the first two words, uppercase), query `unreadNotifications()->count()` as today, and emit the topbar cluster described in Interfaces. Keep the notifications and phone routes. `logout`: keep the POST form, `@csrf` and `route('logout')`, and change only the button class to `btn btn-sm`. `status`: emit `<div class="alert alert-success" role="status">` with the same session text. `errors`: emit `<div class="alert alert-danger" role="alert">` with the same loop. `verify`: keep the outer `@unless ($user->hasVerifiedEmail() && $user->hasVerifiedPhone())` and both inner `@unless` blocks, but render one `.alert.alert-warning` for email and one `.alert.alert-info` for phone. Keep the resend form with `@csrf`, `route('verification.send')`, and the `route('phone.verification.show')` link.

- [ ] **Step 8: Migrate form components**

`field`: wrapper `.form-group`; label `.form-label`; input `form-control` plus `is-invalid` when `$errors->has($name)`; hint `.form-hint`; error `.form-error` with `role="alert"`. `select`: same wrapper plus `form-control form-select`. `textarea`: `form-control form-textarea`. `pill`: map statuses to Slate badge tones, keeping every current status value; use `success` for approved, active, available, paid, completed, resolved, verified; `warning` for pending, submitted, requested, pending_signature, changes_requested, open, triaged, assigned, in_progress, routed, under_maintenance, under_review, drafting; `info` for rented and scheduled; `danger` for rejected, declined, terminated, no_show, urgent, high; `neutral` for everything else, including draft, closed and inactive. Emit `.badge.badge-<tone>`.

- [ ] **Step 9: Migrate the dashboard**

Keep `@extends('layouts.app')`, `@section('title', $portal)`, `@include('partials.verify')`, and the exact `@foreach ($stats as [$label, $value, $url])`. Render:

```blade
<div class="page-header">
    <div>
        <h1 class="page-title">Welcome, {{ auth()->user()->name }}</h1>
        <p class="page-subtitle">@switch($portal) @case('Staff') Your branch work queues @break @case('Owner') How your properties are doing @break @case('Client') Your search, viewings and lease in one place @break @default System overview @endswitch</p>
    </div>
</div>
@include('partials.verify')
<div class="stat-grid">
    @foreach ($stats as [$label, $value, $url])
        <a class="stat-card" href="{{ $url }}">
            <span class="stat-label">{{ $label }}</span>
            <b class="stat-value">{{ $value }}</b>
            <em class="stat-link">View →</em>
        </a>
    @endforeach
</div>
```

Do not change `$stats` or add a controller call.

- [ ] **Step 10: Inspect all four dashboards live**

Run the inspection script for each role:

```bash
node scripts/ui-inspect.mjs specialist@h4r.local SecretSpecialist123! /staff /tmp/h4r-shots/staff-dashboard.png
node scripts/ui-inspect.mjs owner@h4r.local SecretOwner123! /owner /tmp/h4r-shots/owner-dashboard.png
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /client /tmp/h4r-shots/client-dashboard.png
node scripts/ui-inspect.mjs admin@h4r.local SecretAdmin123! /admin /tmp/h4r-shots/admin-dashboard.png
```

Open each PNG. Expected: `#F6F7F9` page, white bar, Fraunces welcome title, Fraunces stat values, staff sidebar vs owner/client top nav exactly as in the three HTML references, no browser default blue links, no missing CSS. Repeat owner at `390 844` and confirm the top nav is a horizontally scrollable row below the bar.

- [ ] **Step 11: Verify no contract changed**

Run:

```bash
grep -rhoE "route\('[^']+'|@include\('[^']+'|action=\"[^\"]*\"|method=\"[^\"]*\"|name=\"[^\"]+\"|@csrf|@method\('[^']+'\)" resources/views \
  | sort | uniq -c > /tmp/h4r-contracts-after.txt
diff -u /tmp/h4r-contracts-before.txt /tmp/h4r-contracts-after.txt
```

Expected: no output.

---

### Task 2: Staff Work Pages

**Files:**
- Modify: `resources/views/staff/properties/index.blade.php`
- Modify: `resources/views/staff/properties/show.blade.php`
- Modify: `resources/views/staff/applications.blade.php`
- Modify: `resources/views/staff/viewings.blade.php`
- Modify: `resources/views/staff/maintenance.blade.php`
- Modify: `resources/views/staff/inquiries.blade.php`
- Modify: `resources/views/staff/tickets.blade.php`
- Modify: `resources/views/staff/contacts.blade.php`
- Modify: `resources/views/partials/property-facts.blade.php`
- Modify: `resources/views/partials/escalate.blade.php`

**Interfaces:**
- Consumes: Task 1 components, layouts, helpers and class map.
- Produces: `partials/property-facts` renders `dl.detail-list`; `partials/escalate` renders a `<details>` with a `.text-link` summary and `.inline-actions` form. Their include arguments do not change.

- [ ] **Step 1: Convert the queue pages to Slate tables**

For `properties/index`, `applications`, `viewings`, `maintenance`, `inquiries`, `tickets`, and `contacts`:

- `.ph` → `.page-header`; `.t` → `.page-title`; `.sub` → `.page-subtitle`.
- `.seg` → `.segmented`; each filter link gets `.segmented-item` and `is-active` instead of `on`.
- `.card.flush > .sx` → `.card > .table-scroll`; `table.tbl` → `table.data-table`.
- `.r` → `.cell-end` on the same `th`/`td`; `.mono` → `.text-mono`; `.muted` → `.text-muted`.
- `<td colspan="N" class="empty">` → `class="empty-state"`.
- `.inline` forms → `.inline-actions`; `.in` controls → `.form-control`; `.btn btn-s` → `.btn .btn-sm`; `.btn btn-n` → `.btn .btn-sm`; `.btn btn-d` → `.btn .btn-danger .btn-sm`.
- `.act` links/buttons → `.text-link .text-link-sm`; keep the same element (`<a>` or `<button>`) and route.
- Keep every `@csrf`, `@method`, input name, `<details>` open/close and `partials.errors` include.

For `inquiries`, the add form stays inside `<details class="add" @if ($errors->any()) open @endif>`; summary becomes `class="btn btn-primary"`, and the form becomes `class="card card-narrow"`.

- [ ] **Step 2: Convert the two detail pages**

`properties/show`: `.page-back` for the back link; pills remain; `.split` → `.layout-split`; the main column is `.stack`; aside is `.stack`. Use `.card` + `.card-header`/`.card-body` for the Details and Owner cards. `property-facts` uses `.detail-list`. Photo grids use `.thumb-grid` with `img.photo-placeholder`. The matching-client table uses `.data-table` and `.empty-state`. The decision form is a `.card` with a `.card-header` title and `.card-body`; the submit button is `.btn .btn-primary`.

`applications`, `viewings` and `maintenance` row forms keep every input type (`datetime-local`, hidden values, selects) and only change classes.

- [ ] **Step 3: Inspect live**

Run:

```bash
node scripts/ui-inspect.mjs specialist@h4r.local SecretSpecialist123! /staff/properties /tmp/h4r-shots/staff-properties.png
node scripts/ui-inspect.mjs specialist@h4r.local SecretSpecialist123! /staff/applications /tmp/h4r-shots/staff-applications.png
node scripts/ui-inspect.mjs specialist@h4r.local SecretSpecialist123! /staff/inquiries /tmp/h4r-shots/staff-inquiries.png
```

Open each PNG. Then run the application list at `390 844`. Expected: Slate table header band, badges with colored left edge, inline row actions, page never wider than viewport, long descriptions wrap inside the cell. Open `/staff/properties?status=rejected` (or any empty filter) and confirm the centered empty state.

- [ ] **Step 4: Verify no contract changed**

Repeat the contract snapshot/diff from Task 1 Step 11. Expected: no output.

---

### Task 3: Owner Pages

**Files:**
- Modify: `resources/views/owner/properties/index.blade.php`
- Modify: `resources/views/owner/properties/show.blade.php`
- Modify: `resources/views/owner/properties/form.blade.php`
- Modify: `resources/views/owner/earnings.blade.php`

**Interfaces:**
- Consumes: Task 1 and Task 2 partials.
- Produces: the property form uses `.form-grid` with `.form-span-full` where a control should span both columns; no field name, `min`, `max`, `step` or route changes.

- [ ] **Step 1: Convert the list and earnings pages**

`owner/properties/index`: `.page-header` with `.page-actions` containing the existing `owner.properties.create` link as `.btn .btn-primary`; table becomes `.card > .table-scroll > .data-table`; pills become badges; empty row uses `.empty-state`.

`owner/earnings`: `.stats` → `.stat-grid` with `.stat-card` blocks (not links, because these values are not links in the controller); table becomes `.data-table` with `.cell-end` on numeric columns; keep the CSV link as `.btn`. Do not change the sums or payout fields.

- [ ] **Step 2: Convert the owner property detail**

Use `.page-header`, `.page-back`, `.layout-split`. Details and Photos cards get `.card-header` + `.card-body`; photo grid uses `.thumb-grid`; the viewing-history table uses `.data-table`; the aside uses `.stack`, with Availability, Current lease and Viewings cards. Keep the conditional `@if`s exactly. Convert the viewing-reason meter to:

```blade
<div class="progress" role="img" aria-label="{{ $percent }}% of viewers: {{ $label }}">
    <span class="progress-bar" style="width: {{ $percent }}%"></span>
</div>
```

Map `.price` unchanged for the big count.

- [ ] **Step 3: Convert the registration form**

Use `<form ... class="card card-narrow">` with a `.card-body` around `.form-grid` and a `.form-footer` for the actions. Keep the exact `action` expression, `@csrf`, `@method('PUT')`, every `x-field`/`x-select` name and validation attributes. At `390px` each field must be full width.

- [ ] **Step 4: Inspect live**

```bash
node scripts/ui-inspect.mjs owner@h4r.local SecretOwner123! /owner/properties /tmp/h4r-shots/owner-properties.png
node scripts/ui-inspect.mjs owner@h4r.local SecretOwner123! /owner/properties/create /tmp/h4r-shots/owner-property-create.png
node scripts/ui-inspect.mjs owner@h4r.local SecretOwner123! /owner/earnings /tmp/h4r-shots/owner-earnings.png
```

Expected: property grid/form styling matches the owner reference, stat cards align, progress bars render. Repeat the create form at `390 844` and confirm one column, visible labels and no clipped inputs.

- [ ] **Step 5: Verify no contract changed**

Repeat the contract diff. Expected: no output.

---

### Task 4: Client Pages

**Files:**
- Modify: `resources/views/client/properties/index.blade.php`
- Modify: `resources/views/client/properties/show.blade.php`
- Modify: `resources/views/client/viewings.blade.php`
- Modify: `resources/views/client/applications.blade.php`

**Interfaces:**
- Consumes: Tasks 1–3.
- Produces: property search uses `.property-grid > .property-card`; all search fields keep their names and query-string behavior.

- [ ] **Step 1: Convert the search page**

Use `.page-header` + `.page-title`/`.page-subtitle`. The GET form becomes `.filter-bar` with `.form-group` fields and `.form-control`/`.form-select`; keep `branch_id`, `rooms`, `max_rent`, the search button and the Clear link. Replace `.grid` with `.property-grid`; each listing anchor becomes `.property-card`. Real photos use `img.photo-placeholder`; the empty photo span uses `.photo-placeholder`. Body becomes `.property-card-body` with `.price`, `.property-title`, muted meta. Keep pagination in `.pg`.

- [ ] **Step 2: Convert the listing detail**

Use `.layout-split`; photo grid `.thumb-grid`; Details card with `.card-header`/`.card-body`; `property-facts` already uses `.detail-list`; the “Ask a question” form is a `.card` with `.card-header` and `.card-body`; the Viewing and Apply aside cards use the same structure. Keep the `@error('viewing')` alert as `.alert.alert-danger`, every `@if`/`@elseif` and every hidden `property_id`.

- [ ] **Step 3: Convert viewings and applications**

Tables become `.card > .table-scroll > .data-table`; `.cell-end` for action columns; `.empty-state` rows; `.text-link` for Cancel/Withdraw/Open lease links. Keep forms, `@csrf`, `@method('PATCH')` and status conditions.

- [ ] **Step 4: Inspect live**

```bash
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /client/properties /tmp/h4r-shots/client-properties.png
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /client/viewings /tmp/h4r-shots/client-viewings.png
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /client/applications /tmp/h4r-shots/client-applications.png
```

Expected: three-column property cards at 1440, one column at 390, price in Fraunces, badges aligned. Inspect one property detail by opening the first card's URL and screenshot it too.

- [ ] **Step 5: Verify no contract changed**

Repeat the contract diff. Expected: no output.

---

### Task 5: Shared Pages — Messages, Notifications, Profile, Maintenance, Leases

**Files:**
- Modify: `resources/views/messages/index.blade.php`
- Modify: `resources/views/messages/show.blade.php`
- Modify: `resources/views/notifications.blade.php`
- Modify: `resources/views/profile.blade.php`
- Modify: `resources/views/maintenance.blade.php`
- Modify: `resources/views/leases/index.blade.php`
- Modify: `resources/views/leases/show.blade.php`
- Modify: `resources/views/leases/contract.blade.php`
- Modify: `resources/views/staff/leases/index.blade.php`
- Modify: `resources/views/staff/leases/create.blade.php`
- Modify: `resources/views/staff/leases/show.blade.php`

**Interfaces:**
- Consumes: Tasks 1–4.
- Produces: `leases/contract` remains include-safe for both the client/owner lease page and the staff lease page; it must not assume a layout wrapper.

- [ ] **Step 1: Convert messages**

`messages/index`: Slate table as before. `messages/show`: `.card card-medium`; `.chat` container; each message becomes `.chat-message` (add `.is-mine` for own messages) with a `.chat-message-meta` line before the body containing the same sender, role and timestamp. The reply form keeps `route('messages.reply', $thread)`, `@csrf`, `x-textarea name="body"` and becomes a `.card-footer` or `.mt` block.

- [ ] **Step 2: Convert notifications and profile**

Notifications: `.page-header`; table `.card > .table-scroll > .data-table` with no `<thead>`; unread marker becomes `.badge.badge-warning`; empty row `.empty-state`; action link `.text-link .text-link-sm`.

Profile: form `.card card-medium` with `.card-body` and `.form-grid`; owner/client conditional fields unchanged; branch preferences remain `.form-check` labels with native checkboxes; MFA switch becomes a `.form-check` label with a native checkbox. Footer `.form-footer` with `.btn .btn-primary`.

- [ ] **Step 3: Convert maintenance**

Use `.layout-split`; the request table card is main, the “Report a problem” form is aside as `.card` + `.card-header`/`.card-body`. Keep `$properties` conditional, every select option and the `route('maintenance.store')` action.

- [ ] **Step 4: Convert leases and the shared contract**

All lease tables become `.card > .table-scroll > .data-table` with `.cell-end`. `leases/show` and `staff/leases/show` use `.layout-split`; the sign/record/terminate forms are `.card` + `.card-header`/`.card-body` with `.form-group` children. In `contract`, replace `.kv` with `.detail-list`, `.tbl/.sx` with `.table-scroll`/`.data-table`, `.mono/.muted` with helper classes, and keep every `@foreach`, `@forelse`, signature lookup and payment row unchanged. `staff/leases/create` uses `.card card-narrow` + `.form-grid` + `.form-footer` with its exact `action`, `@csrf` and field names.

- [ ] **Step 5: Inspect live**

```bash
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /messages /tmp/h4r-shots/client-messages.png
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /notifications /tmp/h4r-shots/client-notifications.png
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /profile /tmp/h4r-shots/client-profile.png
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /leases /tmp/h4r-shots/client-leases.png
node scripts/ui-inspect.mjs specialist@h4r.local SecretSpecialist123! /staff/leases /tmp/h4r-shots/staff-leases.png
```

Expected: chat bubbles align left/right, contract is a clean detail list, profile form is two columns at 1440 and one at 390, notification rows have badges and no broken table. Open a message thread and a lease detail by their links and screenshot both.

- [ ] **Step 6: Verify no contract changed**

Repeat the contract diff. Expected: no output.

---

### Task 6: Manager Pages

**Files:**
- Modify: `resources/views/manager/report.blade.php`
- Modify: `resources/views/manager/staff.blade.php`
- Modify: `resources/views/manager/escalations.blade.php`

**Interfaces:**
- Consumes: Tasks 1–5.
- Produces: manager report keeps the associative `$stats` loop; no controller changes.

- [ ] **Step 1: Convert the three pages**

`report`: `.page-header`; keep `@include('partials.verify')`; convert the `$stats` list to `.stat-grid` with non-link `.stat-card` blocks (`stat-label` + `stat-value`); staff table to `.data-table`. `staff`: table with `.data-table`, `.cell-end` numeric columns, salary inline form `.inline-actions`; status text `.badge.badge-success`/`.badge.badge-neutral`. `escalations`: `.data-table`, `.inline-actions`, `.empty-state`, preserve every route and conditional.

- [ ] **Step 2: Inspect live**

```bash
node scripts/ui-inspect.mjs manager@h4r.local SecretManager123! /manager /tmp/h4r-shots/manager-report.png
node scripts/ui-inspect.mjs manager@h4r.local SecretManager123! /manager/staff /tmp/h4r-shots/manager-staff.png
node scripts/ui-inspect.mjs manager@h4r.local SecretManager123! /manager/escalations /tmp/h4r-shots/manager-escalations.png
```

Expected: staff sidebar frame, stat cards, salary inline fields fit at 1440; escalation resolution form wraps cleanly. Repeat `/manager/staff` at 390.

- [ ] **Step 3: Verify no contract changed**

Repeat the contract diff. Expected: no output.

---

### Task 7: Admin Pages

**Files:**
- Modify: `resources/views/admin/staff/index.blade.php`
- Modify: `resources/views/admin/staff/create.blade.php`
- Modify: `resources/views/admin/staff/edit.blade.php`
- Modify: `resources/views/admin/payouts.blade.php`
- Modify: `resources/views/admin/lookups.blade.php`
- Modify: `resources/views/admin/settings.blade.php`
- Modify: `resources/views/admin/audit.blade.php`

**Interfaces:**
- Consumes: Tasks 1–6.
- Produces: every admin form keeps its separate `action`, `@csrf`, `@method`, hidden `is_active`, and `old()` calls.

- [ ] **Step 1: Convert the staff pages**

`index`: `.page-header` + `.page-actions`; GET filter form becomes `.filter-bar` with `.form-group` selects and `.form-control .form-select`; table `.data-table`; status/invite markup becomes `.badge`; pagination in `.pg`.

`create`: `.page-header` + `.page-back`; error banner `.alert.alert-danger`; form `.card card-narrow` with `.form-grid`; convert each manual `.fld`/`.in`/`.err`/`.pre` block using the class map. Keep every `aria-describedby`, `aria-invalid`, `old()` and `max` attribute. Footer `.form-footer`.

`edit`: same field conversion inside the Details form; keep the three separate forms, the hidden `is_active` input, the invite-only `@if`, and `.layout-split` (details main, status/invite aside). The status button uses `.btn .btn-danger` or `.btn` per the existing condition.

- [ ] **Step 2: Convert payouts, lookups, settings, audit**

Filter/prepare forms → `.filter-bar` with `.form-group`; tables → `.data-table`; empty rows → `.empty-state`; inline bank-reference form → `.inline-actions`; `.box`-style master-data rows → `.item-list-row` only where a row is not a table, otherwise use `.data-table`. Keep `$lists` iteration, every toggle/store route and the district/lease-term/feedback conditionals. Audit keeps monospace JSON via `.text-mono` and must wrap inside the cell.

- [ ] **Step 3: Inspect live**

```bash
node scripts/ui-inspect.mjs admin@h4r.local SecretAdmin123! /admin/staff /tmp/h4r-shots/admin-staff.png
node scripts/ui-inspect.mjs admin@h4r.local SecretAdmin123! /admin/staff/create /tmp/h4r-shots/admin-staff-create.png
node scripts/ui-inspect.mjs admin@h4r.local SecretAdmin123! /admin/payouts /tmp/h4r-shots/admin-payouts.png
node scripts/ui-inspect.mjs admin@h4r.local SecretAdmin123! /admin/lookups /tmp/h4r-shots/admin-lookups.png
node scripts/ui-inspect.mjs admin@h4r.local SecretAdmin123! /admin/audit /tmp/h4r-shots/admin-audit.png
```

Expected: filter bar controls align, create form is two columns at 1440, one at 390, long audit JSON wraps (page has no horizontal scrollbar), sidebar frame intact. Submit the create form empty to confirm the red `.alert.alert-danger` and per-field `.form-error`.

- [ ] **Step 4: Verify no contract changed**

Repeat the contract diff. Expected: no output.

---

### Task 8: Account Pages

**Files:**
- Modify: `resources/views/auth/login.blade.php`
- Modify: `resources/views/auth/register.blade.php`
- Modify: `resources/views/auth/mfa.blade.php`
- Modify: `resources/views/auth/forgot-password.blade.php`
- Modify: `resources/views/auth/reset-password.blade.php`
- Modify: `resources/views/auth/staff-invite.blade.php`
- Modify: `resources/views/auth/verify-email.blade.php`
- Modify: `resources/views/auth/verify-phone.blade.php`

**Interfaces:**
- Consumes: Task 1 auth layout and form components.
- Produces: auth pages render inside `.auth-card`; all auth POST routes, field names, hidden tokens and `session('status')` blocks stay unchanged.

- [ ] **Step 1: Convert the sign-in and registration pages**

`login`: `.page-title` and `.page-subtitle` as needed; fields become `.form-group`/`.form-label`/`.form-control`/`.form-error`; “Forgot password?” becomes `.text-link .text-link-sm`; `remember` becomes a `.form-check` with a native checkbox; submit `.btn .btn-primary .btn-block`; footer becomes `.form-hint` with existing links. Keep `old('email')`, autocomplete, and error markup.

`register`: segmented control becomes `.segmented` > `.segmented-item.is-active`; every field converts with the class map; the `+960` prefix becomes `.input-group`/`.input-group-prefix`; the owner-only ID field stays inside `@if ($type === 'owner')`; terms checkbox becomes `.form-check`; submit `.btn .btn-primary .btn-block`.

- [ ] **Step 2: Convert MFA, password reset, invite, and verification pages**

Use `.page-title`/`.page-subtitle`, `.form-group`, `.form-control`, `.form-error`, `.form-check`, `.form-footer`, `.alert`. The 6-digit code input gets `.form-control .is-code`; keep `maxlength="6"`, `inputmode`, `autocomplete="one-time-code"` and trusted-device checkbox. Password reset and invite forms keep hidden `token` and `email` fields. Verify-email keeps the resend form and logout include. Verify-phone turns the read-only number block into `.card` + `.card-body` (or `.alert.alert-info`) and converts both forms; keep the `onsubmit` one-click disable on the send button.

- [ ] **Step 3: Inspect live**

Capture the public pages with plain Chromium:

```bash
/usr/bin/ungoogled-chromium --headless=new --no-sandbox --disable-gpu --hide-scrollbars \
  --window-size=1440,1000 --screenshot=/tmp/h4r-shots/login.png http://localhost:8000/login
/usr/bin/ungoogled-chromium --headless=new --no-sandbox --disable-gpu --hide-scrollbars \
  --window-size=1440,1100 --screenshot=/tmp/h4r-shots/register.png http://localhost:8000/register/client
/usr/bin/ungoogled-chromium --headless=new --no-sandbox --disable-gpu --hide-scrollbars \
  --window-size=1440,900 --screenshot=/tmp/h4r-shots/forgot.png http://localhost:8000/forgot-password
```

Then inspect the logged-in phone page:

```bash
node scripts/ui-inspect.mjs client@h4r.local SecretClient123! /phone/verify /tmp/h4r-shots/verify-phone.png
```

Expected: centered 420px white card on `#F6F7F9`, 104px logo, Fraunces title, full-width primary button, segmented control matches the reference. Log in with a wrong password and confirm the `.alert`/`.form-error` styling and that the card does not overflow.

- [ ] **Step 4: Verify no contract changed**

Repeat the contract diff. Expected: no output.

---

### Task 9: Whole-App Sweep and Responsive Verification

**Files:**
- Verify only; fix any file from Tasks 1–8 that fails.
- No new CSS beyond `slate-helpers.css`.

**Interfaces:**
- Consumes: all previous tasks.
- Produces: a verified Slate application.

- [ ] **Step 1: Compile every Blade view**

Run:

```bash
podman compose exec -T app php artisan view:clear
podman compose exec -T app php artisan view:cache
```

Expected: `Blade templates cached successfully.` A Blade syntax error fails here.

- [ ] **Step 2: Check every named route as its intended demo role**

Run the inspection script for one representative page from each portal at 1440 and 390, including: `/staff`, `/staff/properties`, `/staff/applications`, `/staff/viewings`, `/staff/maintenance`, `/staff/inquiries`, `/staff/tickets`, `/staff/contacts`, `/staff/leases`, `/owner`, `/owner/properties`, `/owner/properties/create`, `/owner/earnings`, `/client`, `/client/properties`, `/client/viewings`, `/client/applications`, `/manager`, `/manager/staff`, `/manager/escalations`, `/admin`, `/admin/staff`, `/admin/staff/create`, `/admin/payouts`, `/admin/lookups`, `/admin/settings`, `/admin/audit`, `/messages`, `/notifications`, `/profile`, `/maintenance`, `/leases`.

Expected: each screenshot is full-page Slate (background, topbar, sidebar or top nav, cards/tables). No page has a horizontal scrollbar at 390px; tables scroll inside `.table-scroll`; the top nav scrolls or stacks as designed.

- [ ] **Step 3: Check the five Review Focus cases**

1. Open a long-content staff property/inquiry row and the audit log at 1440 and 390; no layout widening.
2. Open an empty filtered queue and an empty notifications list; `.empty-state` is centered.
3. Confirm 390px screenshots for staff, owner/client, table, form, and chat pages.
4. Submit invalid admin create and wrong-password login; alerts wrap.
5. Open owner property create and admin staff create at 390; one column, labels/hints/errors attached.

- [ ] **Step 4: Final contract and diff audit**

Run:

```bash
grep -rhoE "route\('[^']+'|@include\('[^']+'|action=\"[^\"]*\"|method=\"[^\"]*\"|name=\"[^\"]+\"|@csrf|@method\('[^']+'\)" resources/views \
  | sort | uniq -c > /tmp/h4r-contracts-final.txt
diff -u /tmp/h4r-contracts-before.txt /tmp/h4r-contracts-final.txt
git diff --stat
git diff -U0 | grep -E '^[+-].*(route\(|@include|name=|action=|@csrf|@method)' || true
```

Expected: `diff` produces no output. The grep may print moved lines; each must be visually confirmed as a class/markup move, not a changed route/name/action/method. `git diff --stat` lists only Blade views plus the two CSS files and `scripts/ui-inspect.mjs`.

- [ ] **Step 5: Confirm controllers and routes are untouched**

Run:

```bash
git diff --name-only -- app routes database config
```

Expected: no output.
