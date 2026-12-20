# Design rules ("Reef")

Every page uses one stylesheet, `public/css/h4r.css`, one script, `public/js/h4r.js`, a handful of Blade
components and three layouts. Read this before building a page.

## Direction

H4R is a working tool for branch staff and a place where owners and clients check on one home. It should look
calm, warm and local, not like a template. Minimal still applies: every element has a job, content is the hero,
one main action per screen. The difference from the first version is that colour now does work.

- **Sand** neutrals. The page is a warm off-white, cards are white, lines are sand. Nothing is pure grey, so the
  page never reads as a default.
- **Lagoon** teal marks what you can do: the main button, links, the current menu item and the focus ring.
  Its darkest step is the top bar on every page, which carries the brand.
- **Coral** has one meaning: *something is waiting for you*. Unread notifications, queue counts in the menu,
  unread dots. Never use it for decoration or for a button.
- **Status colours** are for status only: green done, amber waiting, red problem, sea blue booked, grey off.
  A status is always a word; the colour is the second cue.

Type: **Newsreader** (a serif) for page titles, prices and big numbers; **Figtree** for everything else.
Numbers in tables, stats and prices use tabular figures.

## Tokens

Defined once in `:root` at the top of `h4r.css`. Use the variable, never a raw value.

| What | Tokens |
|---|---|
| Neutrals | `--color-bg` page · `--color-surface` cards · `--color-surface-soft` wells, read-only fields · `--color-surface-head` table heads, footers · `--color-border` / `--color-border-soft` / `--color-border-field` |
| Text | `--color-ink` titles, values · `--color-text` body · `--color-muted` secondary · `--color-placeholder` |
| Lagoon | `--color-primary` / `-dark` / `-tint` / `-soft` · `--color-deep` top bar · `--color-on-deep` / `--color-on-deep-muted` text on it |
| Coral | `--color-attention` / `--color-attention-tint` |
| Status | `--color-success`, `--color-warning`, `--color-danger`, `--color-info`, `--color-neutral`, each with `-tint` |
| Corners | `--radius-sm` 6 · `--radius` 8 (buttons, fields) · `--radius-card` 12 · `--radius-lg` 16 (auth card) · `--radius-full` (badges, counts) |
| Depth | `--shadow-card` resting cards · `--shadow-raise` hover on clickable cards, the auth card · `--shadow-menu` the phone menu |
| Motion | `--ease-out`, `--fast` (140ms). Hover and press only; the phone menu slides in. Reduced motion turns it all off. |

Contrast: body and muted text pass 4.5:1 on both the page and cards; status text passes on its own tint.

## Blade components

Use these instead of writing the markup by hand. They live in `resources/views/components`.

```blade
<x-page-header title="Leases" subtitle="Every lease in your branch." />
<x-page-header :title="$property->house_name" :back="route('owner.properties.index')" back-label="My properties">
    <x-slot:tags><x-pill :status="$property->status" /></x-slot:tags>
    <x-slot:actions><a class="btn btn-primary" href="...">Submit for review</a></x-slot:actions>
</x-page-header>

<x-card title="Payments">...padded body...</x-card>
<x-card title="Leases" flush>...a table, row list or chat with no padding...</x-card>
<x-card as="form" method="POST" :action="route('...')" title="Edit">
    @csrf
    ...fields...
    <x-slot:footer><button type="submit" class="btn btn-primary">Save</button></x-slot:footer>
</x-card>

<x-empty title="No properties yet">Add one and submit it for review.
    <x-slot:action><a class="btn btn-primary" href="...">Add a property</a></x-slot:action>
</x-empty>

<x-alert tone="warning">This lease ends in 20 days.</x-alert>      {{-- info | success | warning | danger --}}
<x-stat label="Rent collected (MVR)" :value="$rent" />            {{-- only where the number IS the content: reports, earnings --}}
<x-action-panel id="decide-12" label="Decide">...a small form...</x-action-panel>   {{-- row action that needs input --}}
<x-pill :status="$lease->status" />                                  {{-- any status value; picks colour and words --}}

<x-field name="road" label="Road" :value="$property->road" required />
<x-select name="district_id" label="District" :options="$districts" placeholder="Choose a district" />
<x-textarea name="description" label="What is wrong?" />
```

Fields refill from `old()` and show their own validation error. A success message (`->with('status', ...)`) is shown
by the layout; `@include('partials.errors')` shows all errors once above a table whose rows hold small forms.

## CSS classes

The components are built from these; use them directly for anything the components don't cover.

| Need | Use |
|---|---|
| Buttons | `.btn` (white, outlined) · `.btn-primary` (solid lagoon, **one per screen**) · `.btn-danger` · `.btn-sm` · `.btn-block`; `.text-link` for a link-styled action |
| Form layout | `.form-grid` (two columns, one on phones) · `.form-group` · `.form-span-full` · `.filter-bar` (+ `.filter-bar-end`) at the top of a search card |
| Table | `x-card flush` > `.table-scroll` > `table.data-table` with a `<thead>`; `.cell-end` right-aligns; `td.empty-state` for "nothing yet" |
| Lists | `.item-list` > `.item-list-row` > `.item-list-body` (+ `b`, `small`) · `.unread-dot` · `a.item-list-row.is-link` for a whole-row link · `.item-thumb` (or `partials.thumb`) for a property photo |
| Facts | `dl.detail-list` with `dt`/`dd` |
| Layout | `.stack` vertical rhythm · `.layout-split` main + aside · `.layout-grid-2` · `.card-narrow` / `.card-medium` |
| Row actions | In a table cell: `.row-actions` holding `<x-action-panel>` buttons (a native popover panel beside the button; never squeeze a form into a cell). Panel buttons go in `.panel-actions`. |
| Folded form | A full-width form on a page: `<details>` + `<summary>`; a "new record" form is `<details class="add">` with `<summary class="btn btn-primary">` |
| Two options | `.segmented` > `.segmented-item.is-active` |
| Properties | `.property-grid` > `a.property-card` > `img.photo-placeholder` + `.property-card-body` (`.price`, `.property-title`) · `.thumb-grid` |
| Chat | `.chat` > `.chat-message` (`.is-mine`) > `.chat-message-meta` |
| Codes and IDs | `.text-mono`: the UI font with even digits, never a typewriter font |

## What we don't do

- No eyebrow labels above titles, no gradient text, no glass, no coloured side stripes on cards or alerts.
- No rows of identical icon cards, no fake stats, no "coming soon" boxes.
- No count tiles (big number, small label, "View →") on home pages. Show the things themselves: the lease with its rent
  and end date, the viewing with its time, the three oldest items in a queue. A count the menu already shows is never
  repeated on the page. Figures (`x-stat`, drawn as a ledger under a hairline) are only for reports and money totals.
- Only the menu partials name their badge `$navBadge`. An `@include` sees the page's variables, so never pass a
  generic name like `$count` into a shared partial as an optional parameter.
- No emoji or text glyphs as icons; icons are small inline SVGs with one stroke weight.
- No inline `style="..."`, except a width that comes from data (`.progress-bar`).
- No new fonts, CSS frameworks or JavaScript frameworks.

## Phones and tablets

Every page must work from a 360px phone to a desktop. The stylesheet does most of it:

Layout follows the **space a component has**, not only the window. `.main-content`, `.page-container` and every `.card`
are size containers (`container: content` / `container: card`), so the same card behaves the same in a wide main column,
a 340px side column or on a tablet with the side menu open:

| Container | What changes |
|---|---|
| Content area below 960px | Property cards go to two columns (one below 520px). |
| Content area below 820px | `.layout-split` and `.layout-grid-2` become one column. A split whose side column is empty is always one column. |
| Card below 840px | Its table becomes one block per record: the first column is the heading, the other values sit under their column names. |
| Card below 420px | Its `dl.detail-list` puts each name above its value. |

The window still decides the frame:

| Width | What changes |
|---|---|
| Below 900px | The menu folds behind the **Menu** button and opens as a panel under the top bar (Escape or a tap outside closes it; it ends with Log out). Split layouts become one column. |
| Below 760px | Spacing tightens and titles step down. |
| Below 600px | Forms go to one column; page and card buttons stretch to full width. |
| Touch screens | `@media (pointer: coarse)` makes tap areas bigger (40–44px) and fields 16px so iPhones don't zoom. The text itself never grows on small screens. |

What you need to do on a new page:
- Give every table a `<thead>` with short column names: they become the labels on a phone. Name an actions column
  with `<th scope="col"><span class="visually-hidden">Actions</span></th>`.
- Never set a fixed width. Use `.form-grid`, `.layout-split`, `.stat-grid`, `.property-grid`; they reflow by themselves.
- Check the page at 360px, 820px, 1000px (side menu open, narrow content) and 1280px. Nothing may scroll sideways.

Pages still work without `h4r.js`: the menu stays open and tables scroll sideways.

## Layouts

- `layouts.auth` for signed-out and single-task pages (sign in, codes, verification): a white card over the lagoon band.
- `layouts.portal` for staff (side menu). Add menu items in `partials/nav-side`.
- `layouts.portal-top` for owners and clients (menu in the top bar). Add menu items in `partials/nav-top`.
- `layouts.app` for any signed-in page: it picks the right one of the two. Use this one by default.
- `layouts.error` for `resources/views/errors/*`; it doesn't touch the database.

## Before opening a PR

- [ ] Components first; only existing classes, or new rules added to `h4r.css` and actually used
- [ ] No inline styles, no new fonts or libraries
- [ ] Checked at 360px, 768px and 1280px with nothing scrolling sideways
- [ ] Everything clickable works with the keyboard and shows the focus ring
- [ ] The test suite passes
