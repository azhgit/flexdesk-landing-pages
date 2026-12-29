# Runbook: send leads to Google Sheets with Zapier

Plugin: `examples/flexdesk-zapier-sync/flexdesk-zapier-sync.php` (an mu-plugin: WordPress loads it without activation). Verified 2026-11-30, locally and on the public demo.

## What it does

```
visitor submits the form
  → POST /wp-json/flexdesk/v1/lead          (inc/lead-form.php: validation, rate limit, honeypot)
  → do_action('flexdesk/lead_created')       real site
    or do_action('flexdesk/demo_lead_created')   demo mode (no email, no CRM)
  → flexdesk_zapier_send()                   (the plugin)
  → Zapier "Catch Hook" webhook
  → Google Sheets "Create Spreadsheet Row"
```

The theme stays client-agnostic: it only announces a lead. The plugin is the client-specific part ("client logic goes in a plugin, not the theme").

## Plugin rules

| Rule | Why |
| --- | --- |
| Hooks are registered only when `FLEXDESK_ZAPIER_WEBHOOK` is an `https://` URL | Fail closed: no constant, no request. The demo notice also uses `has_action`, so it matches what the form does. |
| `wp_remote_post` with a 5 s timeout | A slow Zapier must not make the visitor wait. |
| A non-2xx answer or a network error is logged (`[flexdesk-zapier] webhook failed for lead <event_id>`) | The lead email still goes out from the theme. The monthly health check reads `debug.log`. |
| Only the fields the sheet needs are sent | `event_id`, name, email, team size, location, variant, `gclid`/`gbraid`/`wbraid`, `utm`, `created_at`. No IP, no `em_hash`. |
| `event_id` is in every row | It lets Zapier skip duplicates and lets a later offline-conversion import match the lead to a Google Ads click. |

## Set it up (new site)

1. **Zapier**: Create → Zap. Trigger: **Webhooks by Zapier** → **Catch Hook**. Copy the *Custom Webhook URL*. Do **not** publish yet.
   - Catch Hook is a Premium app. A new account has a 14-day trial (seen 2026-11-29). After the trial the Zap stops on the free plan.
2. **WordPress**: put the plugin in `wp-content/mu-plugins/` (a symlink works locally) and add to `wp-config.php`:

   ```php
   define('FLEXDESK_ZAPIER_WEBHOOK', 'https://hooks.zapier.com/hooks/catch/<id>/<key>/');
   ```

   The URL is a secret: anyone who knows it can write to the Zap. Keep it out of Git.
3. **Send one sample lead** so Zapier has fields to map:

   ```bash
   curl -sk -X POST https://<site>/wp-json/flexdesk/v1/lead -H 'Content-Type: application/json' \
     -d '{"name":"Test","email":"test@example.com","team_size":"6-15","location_id":"toronto-king-west","lp_variant":"a","gclid":"TEST","utm":{"utm_source":"google"},"fd_hp":""}'
   ```

   `team_size` must be one of `1`, `2-5`, `6-15`, `16+`. Other values return 400 (validation works).
4. **Zapier**: Test trigger. The record shows `Event Id`, `Name`, `Email`, `Team Size`, `Location Id`, `Lp Variant`, `Gclid`, `utm` (as `Utm Utm Source` …), `Created At`.
5. **Google Sheet**: row 1 holds headers: `created_at, event_id, name, email, team_size, location_id, lp_variant, gclid, utm_source`.
6. **Zapier action**: Google Sheets → **Create Spreadsheet Row**, pick the sheet, map each column (table below), Test step, then **Publish** and check the switch is On.

   | Sheet column | Catch Hook field |
   | --- | --- |
   | created_at | Created At |
   | event_id | Event Id |
   | name | Name |
   | email | Email |
   | team_size | Team Size |
   | location_id | Location Id |
   | lp_variant | Lp Variant |
   | gclid | Gclid |
   | utm_source | Utm Utm Source |
7. **Prove it is automatic**: send another lead with a name you can recognise. A new row must appear within about 30 seconds without touching Zapier.

## Traps (all hit on 2026-11-29)

1. **A mapped field that shows only the label is plain text.** The first test wrote the words `Created At`, `Event Id` … into row 2. A real mapping shows a colored pill with a sample value. Fix: clear the field, click the `+` at its right end, pick the value from *1. Catch Hook*. Delete the bad row in the sheet.
2. **Test step writes a real row.** That row comes from sample data, not from an automatic run. Only a lead sent after Publish proves the Zap runs by itself.
3. **Nothing is sent in demo mode unless the webhook is set**, and the real-site hook is `lead_created`. The demo uses its own action `flexdesk/demo_lead_created`, so a demo cannot reach a client CRM by accident.
4. **The Zap URL is shared by every caller.** Local tests and public visitors write to the same sheet. Add a source column in the Zap if you need to tell them apart.

## Public demo (Railway)

Demo mode stays on (notice bar, `noindex`). A demo-only Zap and sheet receive the form data. The notice then says: "Do not enter real details: the form writes them to a demo spreadsheet that the developer can read." The form still sends no email and fires no `lead_created`.

1. The Dockerfile copies the plugin to `mu-plugins/` (`deploy/Dockerfile`).
2. Add one line to the Railway variable `WORDPRESS_CONFIG_EXTRA` (keep the existing lines). Changing a variable redeploys the service:

   ```php
   define('FLEXDESK_ZAPIER_WEBHOOK', 'https://hooks.zapier.com/hooks/catch/<id>/<key>/');
   ```
3. The seeded guide page text lives in the database. Changing `seed/seed.php` does not change a live page. Rerunning the whole seed overwrites all seeded content and needs `CALENDLY_URL` (the Vancouver booking); a one-sentence fix with `wp eval-file` is smaller. Use `railway ssh` for it; Claude Code's auto mode blocks remote writes, so run that command yourself.

Verification on 2026-11-30: the live page shows the new notice; the endpoint answers `demo: true`; a lead sent at 00:21 UTC appeared as a new row ("Prod Demo Test").

## Clean up

Delete test rows (names `Demo Visitor`, `Auto Test …`, `Demo Mode Test`, `Prod Demo Test`) before showing the sheet. Check it now and then: a visitor may type real details despite the notice.
