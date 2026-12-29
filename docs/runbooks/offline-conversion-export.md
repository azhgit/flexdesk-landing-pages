# Runbook: offline conversion export (Google Ads)

Script: `scripts/ads-offline-csv.mjs` (Node, no dependencies). Tested 2026-11-30 with sample data. **Not uploaded to a real Google Ads account** (the demo has none), so the column format follows Google's offline-click-import template from memory: check it against the template download in the account before the first real upload.

## Why

`generate_lead` tells Ads that a form was sent. Ads then optimises for cheap form fills, not for leads that become members. An offline import tells Ads which clicks later turned into a tour, a signed contract or revenue. The link between the two is the **gclid**, the click ID Ads adds to the landing URL. The theme stores it with the lead (`inc/lead-form.php`) and `flexdesk-zapier-sync` writes it to the sheet (see `zapier-lead-sync.md`).

## Where the leads live (decision, 2026-11-30)

The WordPress database does **not** store leads (the form sends email and calls hooks). The store is the Google Sheet that Zapier fills. So the export reads the sheet, not WP-CLI. For a client with a CRM, export the same columns from the CRM instead.

## Steps

1. In the sheet, add a column `status` and fill it by hand: for example `tour done` or `signed`. Only those rows become offline conversions.
2. Filter to the rows to upload, then File → Download → Comma-separated values (.csv).
3. Run:

   ```bash
   cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
   node scripts/ads-offline-csv.mjs ~/Downloads/leads.csv --name "Qualified lead" --value 150 --currency CAD > ads-import.csv
   ```

   The script prints a count on stderr, for example `rows: 2; skipped: {"noGclid":1,"testGclid":1,"badTime":1,"duplicate":1}`.
4. Google Ads → Goals → Conversions → Uploads → upload `ads-import.csv`. The conversion action named in `--name` must exist, with source "Import" → "Track conversions from clicks".

## What the script does

| Rule | Why |
| --- | --- |
| Needs the columns `created_at`, `event_id`, `gclid` | Missing column → exit code 2, nothing written. |
| Skips rows with an empty `gclid` | The lead did not come from an Ads click (organic, direct). Ads cannot match it. |
| Skips `gclid` starting with `TEST` | Test leads must not become conversions. |
| Skips a repeated `event_id` | The same lead twice would count twice. |
| Skips a row with an unreadable time | Ads rejects the whole file on one bad time. |
| Writes times as `yyyy-mm-dd hh:mm:ss+00:00`; a time without an offset is UTC | The sheet shows `2026-11-30 0:43:18` (UTC, from the plugin). |
| First line `Parameters:TimeZone=Etc/UTC` | Ads reads it as the time zone for times without an offset. |

## Limits

1. **Only `gclid`.** iOS clicks may carry `gbraid` or `wbraid` instead. The sheet has no column for them yet; the plugin already sends them. Add the columns in the Zap, then extend the script (a different Ads upload type).
2. **Ads accepts clicks up to 90 days old**, and a conversion time must be after the click.
3. **Value and currency are the same for every row** (`--value`, `--currency`). For per-lead revenue, add a column and extend the script.
4. **Personal data:** the CSV holds only click IDs, no names or emails. Enhanced conversions for leads (hashed email) is a separate method.
