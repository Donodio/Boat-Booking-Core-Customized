# Calendar Synchronization & Channel Manager — Module Design Spec

> Scope: **only** the synchronization module content area. The WordPress global
> sidebar, admin bar, authentication, the booking engine, and the plugin's own
> top chrome already exist and are **not** redesigned here. This module is "one
> additional capability added into an already powerful booking platform."

**Prototype:** open [`calendar-sync-design.html`](./calendar-sync-design.html)
in a browser. It is static, self-contained, and includes a dark/light toggle
(top-right) plus working microinteractions (Sync All, Test sync, feed test,
copy ICS, calendar filtering, log drill-down).

---

## 1. Why this fits the existing product (no new design language)

The Channel Manager already ships a premium **navy + gold "maritime luxury"**
admin layer in [`admin/css/channel-manager.css`](../../admin/css/channel-manager.css).
This design **reuses that exact system** rather than inventing a parallel one:

| Existing token / class | Reused for sync screens |
|---|---|
| `--cm-navy #0a2540`, `--cm-gold #c9a247`, `--cm-ink`, `--cm-muted`, `--cm-line`, `--cm-bg` | All surfaces, text, borders |
| `--cm-good / --cm-warn / --cm-bad` | Every status: connected/warning/failed, log severity, conflict severity |
| `.bbc-cm-page__header` + `.bbc-cm-page__logo` (⚓) + `.bbc-cm-page__nav` tabs | Module header chrome (unchanged, just more tabs) |
| `.bbc-cm-card`, `.bbc-cm-grid--stats`, `.bbc-cm-stat` | Telemetry KPIs on Overview |
| `.bbc-cm-table`, `.bbc-cm-pill`, `.bbc-cm-btn` (+`--ghost/--warn`), `.bbc-cm-form-grid`, `.bbc-cm-status` (dot), `.bbc-cm-pre` (dark log block) | Tables, badges, buttons, forms, status dots, log payloads |

New components keep the **same `bbc-cm-` prefix and BEM style** so they read as
native: `.bbc-cm-conn` (connection card), `.bbc-cm-toggle`, `.bbc-cm-feed`,
`.bbc-cm-conflict`, `.bbc-cm-log` (telemetry), `.bbc-cm-cal` (sync-aware
calendar), `.bbc-cm-opsbar`, `.bbc-cm-toast`, `.bbc-cm-modal`, `.bbc-cm-segmented`.

Three tokens were **added** (and only added — nothing removed) to the existing
palette: `--cm-surface` (so cards invert correctly in dark mode) and a
**source-of-truth colour set** for booking provenance:

```
--src-direct     navy     local / direct bookings
--src-airbnb     #e0565b
--src-boatsetter #0f9d8f
--src-getmyboat  #2f6df0
--src-clickboat  #7a5cf0
--src-ical       #8a97b1  generic feeds
```

These colours are the connective tissue: the **same swatch** marks a channel in
the connection card, the channels table, the calendar event, the conflict tags,
and the log row — so the operator learns the colour once.

**Dark mode** is delivered by overriding the same token names under
`[data-theme="dark"]`, matching the brief's existing dark/light support. No
component has hard-coded colours.

---

## 2. Screen-by-screen

### 2.1 Overview (`screen-overview`)
The operational home. Top-to-bottom information density:

1. **Operations bar** (`.bbc-cm-opsbar`) — fleet-wide **sync-health ring**
   (conic-gradient donut, green/amber/red by success rate), "Healthy · 11 of 12
   boats", **last full sync** timestamp + next-run countdown, and the primary
   CTAs **`Sync all`** (gold) + **`View logs`** (ghost). A thin gold
   **progress strip** (`.bbc-cm-progress`) appears under it during a sync.
2. **KPI grid** — reuses `.bbc-cm-grid--stats` / `.bbc-cm-stat` from the current
   DashboardPage: Sync events 24h, Success rate, Failures 24h, Active boats,
   Open conflicts (with trend deltas).
3. **Platform connection cards** (`.bbc-cm-conn-grid`) — see §3, plus an
   "Add a channel" dashed slot for future channels.

### 2.2 Channels (`screen-channels`)
The per-(boat, channel) operational table — this **mirrors the live
`ChannelsPage` renderer** (Force sync / Reconcile / Reset circuit), now wearing
the source swatches and pill statuses. The connection *cards* live on Overview;
this is the dense management view.

### 2.3 ICS Feeds (`screen-feeds`)
Settings-style two-column subsection:
- **Import** — feed URL, source platform, assign-to-boat, sync frequency,
  **auto-block toggle**, `Add import feed` + `Test feed` (inline
  reachable/event-count feedback), and a list of active feeds with
  **status badges** (Synced / Stale 26h) and per-feed actions.
- **Export** — read-only **copy-ICS-URL** field, **regenerate token** (revokes
  instantly), **feed privacy** + include-pending toggles, and live pull stats.

### 2.4 Conflicts (`screen-conflicts`)
Compact operational **alert rows** (`.bbc-cm-conflict`) with a coloured severity
rail + glyph. Covers all five required types: overlapping reservations
(critical), stale feed, timezone mismatch (warnings), duplicate event
(auto-resolved, info), and failed imports. Each row shows **severity, affected
boat, source platform(s) with swatches, timestamp**, and right-aligned
**quick actions** (Resolve, Open calendar, Retry, Set timezone, Dismiss).

### 2.5 Calendar (`screen-calendar`)
A **sync-aware enhancement** of the existing booking calendar, not a new
product. Month grid where each event is coloured by **source-of-truth**;
`●` marks local/direct and `↧` marks external imports; **conflicts** get a red
ring + diagonal hatch. **Source filter chips** toggle event visibility live, and
hovering an event shows a navy tooltip. A legend ties the colours back to §1.

### 2.6 Sync Log (`screen-logs`)
**Telemetry, not a giant table.** A timeline (`.bbc-cm-log`) with monospace
timestamps, a coloured status dot rail (success/failure/retry/info), an
`event.name` chip, human message, channel swatch, and duration. Click any row to
**drill into the raw payload** in the existing dark `.bbc-cm-pre` block — reads
like deployment history / infra logs. Filter by channel / event / status; export
CSV.

### 2.7 Settings (`screen-settings`)
Grouped settings cards (`.bbc-cm-set-group` → `.bbc-cm-card` with rows):
**Sync defaults** (frequency, timezone handling), **Reliability** (auto-retries,
max attempts → circuit), **Feeds & privacy** (export privacy, token rotation),
**Conflict handling** (overlap strategy, auto-merge duplicates),
**Notifications** (conflict / circuit / digest toggles). Controls are the new
`.bbc-cm-toggle` switch and `.bbc-cm-segmented` control. A dashed
**roadmap-ready** zone shows where future capabilities slot in without redesign.

---

## 3. Connection card states (`.bbc-cm-conn`)

A single card component drives all five required states via a left status rail +
the existing `.bbc-cm-status` dot, so they're scannable in a grid:

| State | Rail / dot | Notable affordance |
|---|---|---|
| `connected` | green | Test sync · Edit · Disconnect |
| `syncing` | gold, **pulsing** dot + spinner | actions disabled while running |
| `warning` | amber | last-success age highlighted |
| `failed` | red | **circuit-breaker "Open"** pill + `Reset & retry` |
| `disconnected` | grey | `Connect` CTA, supported directions shown |

Each card carries: platform **icon placeholder** (brand-coloured), boats linked,
**last successful sync**, **frequency**, and **import/export indicators**
(`↧ Import` / `↥ Export` chips, lit when active).

---

## 4. Microinteractions (all in the prototype)

- **Sync All** → button spinner + top progress strip fills + eligible cards flip
  to the pulsing `syncing` state, then settle to `connected` + success toast.
- **Test sync** → modal stepper resolves credentials → endpoint → sample fetch →
  mapping/timezone, each step ✓-ing in turn, then a toast.
- **Test feed** → inline status dot: "Testing…" → "Reachable · 7 events · valid".
- **Copy ICS** → button confirms "Copied ✓" + toast.
- **Toasts** (`.bbc-cm-toast`) for success/warn/error, auto-dismiss.
- **Live status** → pulsing dot (`cm-pulse`) and spinner (`cm-spin`) keyframes;
  toggles animate with a spring; rows lift on hover.

All animations are short (≤300ms) and easing-based — subtle and professional,
matching an operational SaaS, not consumer flourish.

---

## 5. Future-ready (expands without redesign)

The tab bar and settings model are built to absorb new capability as additional
tabs / groups / card variants — **no structural rework**:

- **Direct API integrations** — connection card swaps "Connect (ICS)" for an
  OAuth flow; the state machine and card are unchanged.
- **Pricing sync** — a new `↥ Rates` indicator on cards + a settings group.
- **OTA management / webhooks** — new tabs slot beside Conflicts/Log; the log
  timeline already models `event.name` rows for webhook deliveries.
- **Fleet analytics** — the KPI grid + source colours extend into an analytics
  tab using the same `.bbc-cm-stat` and source palette.

---

## 6. Mapping to the live codebase (for implementation)

| Prototype screen | Existing renderer | Work to wire it up |
|---|---|---|
| Overview ops bar + connection cards | `ChannelManager/Admin/DashboardPage.php` | add `.bbc-cm-opsbar` + `.bbc-cm-conn-grid`; data already computed (success rate, failures, queued) |
| Channels table | `ChannelManager/Admin/ChannelsPage.php` | add source swatches; actions already exist (`handle_force_sync`, `handle_reconcile`, `handle_reset_circuit`) |
| ICS Feeds | new `Admin/FeedsPage.php` | import feeds + export tokens (Encryption + a feeds table) |
| Conflicts | new `Admin/ConflictsPage.php` | back by `Reconciliation` output |
| Calendar | `Admin/CalendarHandler.php` enhancement | colour by source; flag overlaps |
| Sync Log | `ChannelManager/Admin/LogsPage.php` + `Logger` | re-skin table → timeline; payload into `.bbc-cm-pre` |
| Settings | `ChannelManager/Admin/SettingsPage.php` + `Settings` | grouped cards + toggle/segmented controls |

New tab slugs would follow the existing `Menu::SLUG_*` pattern; CSS additions go
into `admin/css/channel-manager.css` under the same token block. The five source
colours should live as `--src-*` custom properties alongside the existing
`--cm-*` set, and the per-channel registry (`ChannelRegistry`) already provides
the GetMyBoat / Boatsetter / Airbnb / Click&Boat / iCal labels and slugs.
