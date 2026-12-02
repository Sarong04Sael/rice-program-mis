# Farmer Records — Trash / Recycle Bin

Deleted farmer records are no longer destroyed immediately. They move to a
**Trash** area, can be **undone** within 10 seconds or **restored** anytime,
and are **permanently deleted automatically after 30 days**.

## How it works

1. **Delete (admin only)** — `DELETE /farmers/{farmer}` soft-deletes the record
   (`farmers.deleted_at` set) instead of removing the row. The listing shows an
   Undo toast with a 10-second countdown.
2. **Undo (admin only)** — `POST /trash/undo` restores the most recent deletion.
   The payload is stored in the session with a single-use token that only lives
   for **10 seconds**. When the toast expires nothing is deleted — the record
   simply stays in the Trash for the full 30-day window.
3. **Trash page (admin only)** — `GET /trash` lists soft-deleted records with
   search (name / RSBSA), deleted-at, days remaining, related records and two
   actions: **Restore** (`POST /trash/{id}/restore`) and **Permanently Delete**
   (`DELETE /trash/{id}/force-delete`).
4. **30-day purge** — `php artisan farmers:purge-trashed` permanently deletes
   records whose `deleted_at` is older than 30 days. It is idempotent, bounded
   by `--limit` (default 100 per run), and **always preserves** records that
   still have related interventions or complaints.

## Rules enforced

| Rule | Enforcement |
| --- | --- |
| No immediate permanent deletion | Delete → Trash (soft delete). Only the explicit "Delete Permanently" action removes a row right away. |
| Undo within 10s | Server-side token window + single-use session payload. Expiry never deletes. |
| Restore without duplication | Restore re-invalidates the dashboard cache; the unique `rsbsa_number` index (which includes trashed rows) already prevents number reuse, and restore re-checks for a conflicting active record as a safety net. |
| Permanent delete with dependency checks | Blocked while related interventions or complaints exist (their history must not be orphaned). No cascading deletion. |
| Admin only | All Trash routes and `farmers.destroy` are behind `role:admin`, reusing the existing role model. |
| Audit trail | Write actions are auto-logged via `LogUserActivity` (restore / force-delete / undo / moved-to-trash). |
| Dashboard/reports stay correct | Soft-delete's global scope automatically excludes trashed records from dashboard counts, listing, autocomplete and reports. Intervention/complaint history still shows the (trashed) farmer's name via `withTrashed()`. |

## Scheduled 30-day cleanup on Windows / WAMP

Laravel's scheduler runs over **every minute** via `php artisan schedule:run`.
Windows has no cron, so use Task Scheduler:

### Option A — Task Scheduler running the scheduler every minute (recommended)

1. Open **Task Scheduler** → **Create Task**.
2. **General** tab: name `Laravel Schedule` → check *Run whether user is logged
   on or not* → *Run with highest privileges*.
3. **Triggers** tab: **New** → Begin the task *On a schedule* → **Daily**, repeat
   task every **1 minute** for a duration of *Indefinitely*.
4. **Actions** tab: **New** →
   - Program/script: `C:\wamp64\bin\php\php8.x.xx\php.exe` (your WAMP PHP path)
   - Add arguments: `artisan schedule:run`
   - Start in: `C:\wamp64\www\rice-program-mis`
5. **Conditions** tab: uncheck *Start the task only if the computer is on AC
   power*.
6. OK, enter the Windows account password when prompted. The scheduler then
   fires `farmers:purge-trashed` daily at 03:00 (system timezone) together with
   the existing `backup:database` at 02:00.

### Option B — Run the cleanup manually / standalone

```text
php artisan farmers:purge-trashed            # up to 100 records, 30+ days old
php artisan farmers:purge-trashed --limit=0  # no cap (still chunked)
```

Wrap it in a `.bat` file if it should run from Task Scheduler directly:

```bat
@echo off
cd /d C:\wamp64\www\rice-program-mis
C:\wamp64\bin\php\php8.x.xx\php.exe artisan farmers:purge-trashed >> storage\logs\purge.log 2>&1
```

> The `--limit` cap means very large Trashes are drained over several minutes
> of runs — safe for long intervals. The command reports and logs
> (`Log::info`) how many were deleted vs. skipped each run.

## Notes / limitations

- `exists:farmers,id` validation on the intervention and complaint forms only
  matches **active** farmers, so a trashed farmer can no longer be attached to
  new records. This is intended.
- A manually-triggered "Delete Permanently" removes an eligible record
  immediately (explicit, two-step confirmation); the 30-day rule is enforced by
  the automated purge and reflects the product intent.
- Records with related interventions or complaints can never be permanently
  removed through either path — the history is authoritative and preserved.