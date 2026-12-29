<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Is a promo banner inside its dates?
 *
 * Dates are `Y-m-d` strings (ACF date_picker with return_format `Y-m-d`). An empty date means
 * "no limit": empty start = already started, empty end = never expires. Both ends are inclusive.
 *
 * "Today" is `wp_date('Y-m-d')`, the site time zone (Settings → General). `date()` is not used:
 * WordPress forces PHP to UTC, so a promo ending 12/31 would vanish on the evening of 12/30 in Toronto.
 * Strings in `Y-m-d` order compare correctly with `<=` and `>=`, so no DateTime is needed.
 *
 * A malformed non-empty date returns false: hiding a promo by mistake is cheaper than showing an expired one.
 *
 * @param string      $start Start date or ''.
 * @param string      $end   End date or ''.
 * @param string|null $today Test hook: `Y-m-d` to use instead of the real today.
 */
function flexdesk_promo_is_active(string $start, string $end, ?string $today = null): bool
{
    $today ??= wp_date('Y-m-d');
    $valid   = static fn (string $d): bool => $d === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;

    if (!$valid($start) || !$valid($end)) {
        return false;
    }

    return ($start === '' || $start <= $today) && ($end === '' || $end >= $today);
}

/**
 * Unix time at which a banner stops being shown: the start of the day AFTER its end date, in the site time zone.
 *
 * Printed as `data-promo-until`. A full-page cache keeps the old HTML, so promo.js removes the banner in the
 * browser once the visitor's clock reaches this moment. A Unix time has no time zone, so the browser needs no
 * time zone maths. `modify('+1 day')` moves the wall clock, so a day with a clock change is handled.
 * Returns null for an empty or malformed end date (no expiry).
 */
function flexdesk_promo_until(string $end): ?int
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) !== 1) {
        return null;
    }

    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $end, wp_timezone());

    // createFromFormat() rolls 2026-02-31 over to March 3 instead of failing; the round trip catches it.
    if ($day === false || $day->format('Y-m-d') !== $end) {
        return null;
    }

    return $day->modify('+1 day')->getTimestamp();
}
