<?php
/**
 * Checks flexdesk_promo_is_active() without WordPress: `php qa/promo-logic.php`.
 * Exit code 0 = all pass, 1 = a case failed. CLI only.
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI test output, never served over HTTP.

define('ABSPATH', __DIR__ . '/');
/** Stub: the real wp_date() is only used when $today is not passed, and these cases always pass it. */
function wp_date(string $format): string
{
    return gmdate($format);
}
/** Stub: the site time zone; each until-case below sets it. */
function wp_timezone(): DateTimeZone
{
    return new DateTimeZone($GLOBALS['site_tz']);
}
require __DIR__ . '/../inc/promo.php';

// [start, end, today, expected, why]
$cases = [
    ['', '', '2026-12-01', true, 'no dates: always on'],
    ['2026-12-01', '2026-12-31', '2026-12-01', true, 'first day is shown'],
    ['2026-12-01', '2026-12-31', '2026-12-31', true, 'last day is shown'],
    ['2026-12-01', '2026-12-31', '2026-11-30', false, 'day before start is hidden'],
    ['2026-12-01', '2026-12-31', '2027-01-01', false, 'day after end is hidden'],
    ['', '2026-12-31', '2026-06-01', true, 'empty start: already started'],
    ['2026-12-01', '', '2030-01-01', true, 'empty end: never expires'],
    ['2026-12-31', '2026-12-01', '2026-12-15', false, 'end before start: never on'],
    ['12/01/2026', '', '2026-12-15', false, 'malformed start: hidden'],
    ['', 'tomorrow', '2026-12-15', false, 'malformed end: hidden'],
];

$failed = 0;
foreach ($cases as [$start, $end, $today, $expected, $why]) {
    $got = flexdesk_promo_is_active($start, $end, $today);
    $ok  = $got === $expected;
    $failed += $ok ? 0 : 1;
    printf("%s %s\n", $ok ? 'PASS' : 'FAIL', $why);
}
// flexdesk_promo_until(): [site time zone, end date, expected Unix time as UTC text or null, why]
$until_cases = [
    ['UTC', '2026-11-30', '2026-12-01 00:00:00', 'UTC site: midnight after the end date'],
    ['America/Toronto', '2026-11-29', '2026-11-30 05:00:00', 'Toronto (UTC-5): local midnight is 05:00 UTC'],
    ['America/Toronto', '2026-03-07', '2026-03-08 05:00:00', 'day before the spring clock change (EST)'],
    ['America/Toronto', '2026-03-08', '2026-03-09 04:00:00', 'the clock-change day has 23 hours: next midnight is 04:00 UTC (EDT)'],
    ['UTC', '', null, 'empty end: no expiry'],
    ['UTC', '30-11-2026', null, 'malformed end: no expiry'],
    ['UTC', '2026-02-31', null, 'impossible date: no expiry'],
];
foreach ($until_cases as [$tz, $end, $expected, $why]) {
    $GLOBALS['site_tz'] = $tz;
    $got      = flexdesk_promo_until($end);
    $got_text = $got === null ? null : gmdate('Y-m-d H:i:s', $got);
    $ok       = $got_text === $expected;
    $failed  += $ok ? 0 : 1;
    printf("%s %s%s\n", $ok ? 'PASS' : 'FAIL', $why, $ok ? '' : " (got " . json_encode($got_text) . ')');
}

printf("%d cases, %d failed\n", count($cases) + count($until_cases), $failed);
exit($failed > 0 ? 1 : 0);
