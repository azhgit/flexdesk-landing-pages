#!/usr/bin/env node
// Turn the leads sheet (downloaded as CSV) into a Google Ads offline-conversion import file.
// Usage: node scripts/ads-offline-csv.mjs leads.csv [--name "Qualified lead"] [--value 0] [--currency CAD] > ads-import.csv
// Runbook: docs/runbooks/offline-conversion-export.md. No dependencies.

import { readFileSync } from 'node:fs';

const argv = process.argv.slice(2);
const file = argv.find((a, i) => !a.startsWith('--') && !argv[i - 1]?.startsWith('--'));
const opt = (name, fallback) => {
  const i = argv.indexOf(`--${name}`);
  return i >= 0 && argv[i + 1] ? argv[i + 1] : fallback;
};
if (!file) {
  console.error('Usage: node scripts/ads-offline-csv.mjs leads.csv [--name "Qualified lead"] [--value 0] [--currency CAD]');
  process.exit(2);
}
const conversionName = opt('name', 'Qualified lead');
const value = opt('value', '');
const currency = opt('currency', '');

/** Minimal CSV reader: quoted fields, doubled quotes, CRLF. */
function parseCsv(text) {
  const rows = [];
  let row = [], field = '', quoted = false;
  for (let i = 0; i < text.length; i++) {
    const c = text[i];
    if (quoted) {
      if (c === '"' && text[i + 1] === '"') { field += '"'; i++; }
      else if (c === '"') quoted = false;
      else field += c;
    } else if (c === '"') quoted = true;
    else if (c === ',') { row.push(field); field = ''; }
    else if (c === '\n' || c === '\r') {
      if (c === '\r' && text[i + 1] === '\n') i++;
      row.push(field); field = '';
      if (row.some((v) => v !== '')) rows.push(row);
      row = [];
    } else field += c;
  }
  row.push(field);
  if (row.some((v) => v !== '')) rows.push(row);
  return rows;
}

/** "2026-11-30 0:43:18" (Sheets) or "2026-11-29T23:33:23+00:00" (plugin) -> "2026-11-30 00:43:18+00:00". No offset means UTC. */
function adsTime(raw) {
  const m = raw.trim().match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{1,2}):(\d{2}):(\d{2})(Z|[+-]\d{2}:?\d{2})?$/);
  if (!m) return null;
  const [, y, mo, d, h, mi, s, off] = m;
  let tz = '+00:00';
  if (off && off !== 'Z') tz = off.includes(':') ? off : `${off.slice(0, 3)}:${off.slice(3)}`;
  return `${y}-${mo}-${d} ${h.padStart(2, '0')}:${mi}:${s}${tz}`;
}

const [header, ...data] = parseCsv(readFileSync(file, 'utf8'));
const col = (name) => header.findIndex((h) => h.trim().toLowerCase() === name);
const [iTime, iId, iGclid] = ['created_at', 'event_id', 'gclid'].map(col);
if ([iTime, iId, iGclid].includes(-1)) {
  console.error('The CSV needs the columns: created_at, event_id, gclid');
  process.exit(2);
}

const seen = new Set();
const out = ['Google Click ID,Conversion Name,Conversion Time,Conversion Value,Conversion Currency'];
const skipped = { noGclid: 0, testGclid: 0, badTime: 0, duplicate: 0 };
for (const r of data) {
  const gclid = (r[iGclid] ?? '').trim();
  const id = (r[iId] ?? '').trim();
  if (!gclid) { skipped.noGclid++; continue; }
  if (/^test/i.test(gclid)) { skipped.testGclid++; continue; }
  if (seen.has(id)) { skipped.duplicate++; continue; }
  const time = adsTime(r[iTime] ?? '');
  if (!time) { skipped.badTime++; continue; }
  seen.add(id);
  out.push([gclid, conversionName, time, value, currency].join(','));
}

// Google Ads reads this first line as the time zone of every Conversion Time that has no offset.
process.stdout.write(`Parameters:TimeZone=Etc/UTC\n${out.join('\n')}\n`);
console.error(`rows: ${out.length - 1}; skipped: ${JSON.stringify(skipped)}`);
