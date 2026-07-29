# OpenSourcePOS Enterprise Licensing — Setup Notes

## 1. Run migrations
```
php spark migrate
```
This creates the additive tables only: `licenses`, `activation_codes`,
`license_devices`, `license_logs`, `owner_settings`, `subscriptions`,
`license_history`, `audit_logs`, `notifications`, `system_settings`,
`backup_history`, `failed_logins`. Nothing in the original schema is
touched.

## 2. Designate the Owner (one-time, CLI-only)
There is deliberately no "create Owner" button in the UI. Pick an
existing employee's `person_id` (visible in the `people` / `employees`
tables) and run:
```
php spark license:set-owner <person_id>
```
That employee becomes the single, permanent Owner: exempt from
licensing, and the only account that can reach `/licensing/*`.

## 3. Everyone else needs a license
Any other employee will be redirected to `/license/activate` until the
Owner issues them an Activation Code from `/licensing/codes` (single or
bulk) and they redeem it.

## 4. Optional Owner 2FA
`/licensing/security` lets the Owner turn on TOTP-based two-factor
authentication (compatible with Google Authenticator/Authy). Off by
default.

## 5. Backups
`/licensing/backup` runs a manual `mysqldump`-based backup. This
requires the `mysqldump` binary to be on the server's PATH and PHP's
`exec()` to be enabled. Scheduled/automatic backups are not wired to a
cron job yet — see "Not yet implemented" below.

## 6. Requirements already satisfied by the existing project
- `dompdf/dompdf` is already a Composer dependency (used for receipts)
  and is reused here for the PDF export of licenses — no new package
  was added.
- Arabic (`ar-EG`, already shipped) gained a full `License.php`
  language file; the new Owner/activation screens render `dir="rtl"`
  automatically when the active language starts with `ar`.

## 7. Not yet implemented (honest scope note)
The following items from the spec are still open and would need a
follow-up session:
- Excel (.xlsx) export (would require adding `phpoffice/phpspreadsheet`
  as a new Composer dependency — CSV/PDF are implemented today).
- A cron-driven `php spark` command for scheduled automatic backups and
  expiry-warning notifications (the tables/settings exist; the
  scheduler command does not yet).
- Full RTL/dark-mode/accessibility pass across the *original* OSPOS
  screens (the new Licensing/Owner screens are RTL-aware and
  self-contained; the legacy UI was left untouched per the
  "don't modify existing" rule).
- A global cross-module search engine with saved filters.
- CSV/user import.
