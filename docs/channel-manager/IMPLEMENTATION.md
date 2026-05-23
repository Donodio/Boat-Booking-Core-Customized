# Calendar Synchronization — Implementation Guide

Production ICS sync built as a native subsystem of the existing **Channel
Manager** module. It does **not** introduce a parallel platform: it reuses the
module's licence gate, admin shell, logger, encryption, the availability gate,
and the canonical booking/availability tables.

Namespace: `BoatBookingCore\ChannelManager\Sync\*`
Code root: `includes/ChannelManager/Sync/`

---

## How it plugs into what already existed

| Existing system | How the sync module uses it (not rebuilds) |
|---|---|
| `Hooks::filter_is_available()` / `bbc_blocked_dates` | **Double-booking prevention.** Imported events are written to `ocean_charter_external_blocks` — the exact table that gate already reads. No new availability store. |
| `bbc_bookings`, `bbc_availability` | **Export source of truth.** `ExportService` reads them directly; reservation logic is never duplicated. |
| `Logger` → `ocean_charter_sync_logs` | Every import/export run is logged through the existing logger (shows in the existing **Sync Logs** page). |
| `Encryption`, `FeatureGate`, `Admin\Menu` | Reused verbatim — secrets, licence gate, header/tabs/upsell. |
| `Activator` | New tables + columns added to the **same** activator + `DB_VERSION` bump (now `1.1.0`). |
| `ChannelManager::boot()/activate()/deactivate()` | `SyncModule` is wired in here — one line each. |

New nav tabs (**Calendar Sync**, **Conflicts**) are injected via the new
`bbc_cm_nav_tabs` filter on the existing header — no navigation rebuild.

---

## Architecture (service-oriented)

```
Scheduler (WP-Cron, 5-min tick + daily)
  └─ enqueues due connections → JobRepository (queue: retries, backoff, locks)
       └─ ImportService.run(connection)
            ├─ ProviderRegistry → SyncProviderInterface (IcsProvider | FutureMarketplaceApiProvider)
            │     └─ RemoteFetcher (SSRF guard, conditional GET) → IcsParser (RFC 5545)
            ├─ ImportedEventRepository.upsert()  → ocean_charter_external_blocks  (availability)
            ├─ ImportedEventRepository.cancel_unseen()  (handles upstream cancellations)
            ├─ ConnectionRepository.record_run()  (health + next_run_at + backoff)
            └─ ConflictDetector.detect_for_boat() → ConflictRepository

REST  /wp-json/bbc-cm/v1/feed/{boat}.ics?token=…
  └─ FeedController (token + rate limit) → ExportService → IcsGenerator (RFC 5545)
```

**Extensibility is real, not aspirational:** the scheduler, repositories,
conflict detector and admin UI depend only on `SyncProviderInterface`.
`FutureMarketplaceApiProvider` is a working stub proving a direct OAuth/API
integration (pricing, webhooks, realtime) drops in by implementing that one
interface and registering it — nothing downstream changes.

### Files

- **Ics/** `IcsParser`, `IcsGenerator`, `IcsEvent` — RFC 5545 read/write (unfolding, DATE/DATE-TIME, TZID/UTC/floating, folding, escaping).
- **Providers/** `SyncProviderInterface`, `AbstractSyncProvider`, `IcsProvider`, `FutureMarketplaceApiProvider`, `ProviderRegistry` (platform → provider + brand colour).
- **Dto/** `Connection` — typed connection value object.
- `RemoteFetcher` — SSRF-hardened HTTP (scheme/IP validation, redirect re-validation, size cap, ETag/Last-Modified).
- `ConnectionRepository`, `ImportedEventRepository`, `ConflictRepository`, `JobRepository` — data access.
- `ImportService`, `ExportService`, `ConflictDetector`, `FeedToken` — services.
- `Scheduler` — WP-Cron runner (queue-compatible).
- `Rest/FeedController` — public tokenised export endpoint.
- `Admin/FeedsPage`, `Admin/ConflictsPage` — UI (reuse `bbc-cm-*` design system).
- `SyncModule` — subsystem bootstrap.

---

## Database (extends, doesn't duplicate)

Added by `Activator` (`DB_VERSION` 1.1.0):

- `ocean_charter_sync_connections` — feed connections (import URL / export token, cadence, health, scheduling state).
- `ocean_charter_sync_conflicts` — detected conflicts (idempotent on `dedupe_key`).
- `ocean_charter_sync_jobs` — queue-compatible job rows (attempts, backoff, locks).
- `ocean_charter_external_blocks` — **reused**; gained `connection_id`, `summary`, `source_hash`, `last_seen_at` for incremental sync.

The brief's `imported_events` and `sync_logs` map onto the pre-existing
`external_blocks` and `sync_logs` tables rather than adding redundant ones.

---

## Security

- **SSRF:** import URLs validated for scheme (http/https/webcal→https); host resolved and rejected if any A/AAAA is private/loopback/link-local/reserved or cloud-metadata (`169.254.169.254`); redirects followed manually and re-validated each hop; 5 MB body cap.
- **Feed access:** 160-bit export tokens, constant-time compare (`hash_equals`), unknown/disabled → 404 (no info leak), per-IP rate limit (60/min). Privacy mode strips guest data by default.
- **Admin:** every mutation = `check_admin_referer` nonce + `manage_options` capability + `FeatureGate::is_active()`.
- **Secrets:** never trust feed bodies; all input sanitised; output escaped; tokens rotatable (instant revoke).

## Performance / scale

- Incremental sync: conditional GET + content-hash short-circuit + per-event `source_hash` (unchanged events cost one "last seen" touch).
- Bounded work per cron tick (10 jobs) + exponential backoff on failing feeds + circuit-style stale detection.
- Export cached per token (default 300 s, busted on booking change).
- All hot queries indexed; logs/jobs pruned by the daily housekeeping job.

---

## Verified

- `php -l` clean on all 23 new + 4 edited files (PHP 8.5).
- Pure-PHP harness: provider interface compatibility; parsing of UTC / `TZID=Europe/Athens` (→correct UTC) / all-day / floating / cancelled events; stable hashing; ICS generation with correct line-folding; parse→generate→parse round-trip.
- SQL kept portable (no MySQL-only constructs) for the SQLite adapter used in dev.

## Not done yet / honest limitations

- **Not exercised against a live WordPress runtime** here (no DB to activate against) — activation will create the tables on next admin load via `Activator::maybe_upgrade()`; first end-to-end run should be smoke-tested on the Local site.
- No automated PHPUnit suite added (manual harness only).
- DNS-rebinding is mitigated best-effort (WP HTTP API resolves the socket itself); documented in `RemoteFetcher`.
- Calendar source-colour indicators are exposed via `ProviderRegistry::platform_color()` for the calendar view; wiring them into the existing calendar renderer is a follow-up.
