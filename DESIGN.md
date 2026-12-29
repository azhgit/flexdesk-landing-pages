---
name: FlexDesk
description: Location landing pages drawn as a midnight transit diagram; every line arrives at FlexDesk and the scarlet line runs on into the booking ticket.
colors:
  midnight: "#0b1230"
  midnight-raised: "#131c47"
  enamel-deep: "#060a1f"
  enamel-rule: "#2a3466"
  ghost-street: "#18214d"
  outline: "#6f7ab0"
  on-enamel: "#ffffff"
  on-enamel-soft: "#aeb6d8"
  porcelain: "#ffffff"
  tile: "#f3f4f8"
  rule: "#dde0ea"
  ink: "#0b1230"
  ink-soft: "#4b5272"
  line-amber: "#ffc20e"
  line-scarlet: "#e21d2d"
  line-scarlet-hi: "#f03442"
  line-cobalt: "#1e5bff"
  scarlet-disabled: "#7a2a33"
  scarlet-disabled-ink: "#e6c9cc"
typography:
  display:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "clamp(2.45rem, 1.5rem + 4vw, 5.2rem)"
    fontWeight: 700
    lineHeight: 0.95
    letterSpacing: "0.005em"
  display-wide:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "clamp(3.4rem, 1rem + 3.4vw, 5rem)"
    fontWeight: 700
    lineHeight: 0.95
    letterSpacing: "0.005em"
  headline:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "clamp(2.1rem, 1.6rem + 2vw, 3.4rem)"
    fontWeight: 700
    lineHeight: 0.95
    letterSpacing: "0.01em"
  headline-ticket:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "clamp(2rem, 1.5rem + 1.6vw, 2.7rem)"
    fontWeight: 700
    lineHeight: 0.95
    letterSpacing: "0.01em"
  headline-last-stop:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "clamp(1.9rem, 1.4rem + 2vw, 3rem)"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.01em"
  title:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "24px"
    fontWeight: 700
    lineHeight: 1.1
    letterSpacing: "0.03em"
  title-question:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "22px"
    fontWeight: 700
    lineHeight: 1.15
    letterSpacing: "0.02em"
  fare:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "32px"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.01em"
    fontFeature: "tnum"
  fare-hero:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "28px"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.02em"
    fontFeature: "tnum"
  board-time:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "20px"
    fontWeight: 700
    lineHeight: 1.1
    letterSpacing: "0.04em"
    fontFeature: "tnum"
  button:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "21px"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.07em"
  label:
    fontFamily: "Barlow Condensed, Arial Narrow, sans-serif"
    fontSize: "14px"
    fontWeight: 500
    lineHeight: 1.2
    letterSpacing: "0.1em"
  body:
    fontFamily: "Barlow, system-ui, -apple-system, Segoe UI, sans-serif"
    fontSize: "17px"
    fontWeight: 400
    lineHeight: 1.5
    letterSpacing: "normal"
  body-small:
    fontFamily: "Barlow, system-ui, -apple-system, Segoe UI, sans-serif"
    fontSize: "14px"
    fontWeight: 400
    lineHeight: 1.3
    letterSpacing: "normal"
rounded:
  focus: "2px"
  control: "6px"
  panel: "10px"
  bullet: "50%"
spacing:
  gutter-phone: "16px"
  gutter-tablet: "32px"
  gutter-desktop: "clamp(32px, 4vw, 64px)"
  col-gap: "24px"
  col-max: "92px"
  section-y: "44px"
  section-y-desktop: "88px"
components:
  button-action:
    backgroundColor: "{colors.line-scarlet}"
    textColor: "{colors.on-enamel}"
    typography: "{typography.button}"
    rounded: "{rounded.control}"
    padding: "15px 16px"
  button-action-hover:
    backgroundColor: "{colors.line-scarlet-hi}"
    textColor: "{colors.on-enamel}"
  button-action-disabled:
    backgroundColor: "{colors.scarlet-disabled}"
    textColor: "{colors.scarlet-disabled-ink}"
  button-ride:
    backgroundColor: "{colors.line-scarlet}"
    textColor: "{colors.on-enamel}"
    typography: "{typography.button}"
    rounded: "{rounded.control}"
    padding: "15px 20px"
  phone-button:
    backgroundColor: "{colors.midnight}"
    textColor: "{colors.on-enamel}"
    rounded: "{rounded.control}"
    padding: "9px 14px"
  ticket:
    backgroundColor: "{colors.midnight-raised}"
    textColor: "{colors.on-enamel}"
    rounded: "{rounded.panel}"
    padding: "22px 20px 20px"
  ticket-wide:
    backgroundColor: "{colors.midnight-raised}"
    textColor: "{colors.on-enamel}"
    rounded: "{rounded.panel}"
    padding: "48px 26px 20px"
  input-field:
    backgroundColor: "{colors.midnight-raised}"
    textColor: "{colors.on-enamel}"
    typography: "{typography.body}"
    rounded: "{rounded.control}"
    padding: "11px 13px"
  field-label:
    textColor: "{colors.on-enamel-soft}"
    typography: "{typography.label}"
  line-bullet-subway:
    backgroundColor: "{colors.line-amber}"
    textColor: "{colors.ink}"
    rounded: "{rounded.bullet}"
    size: "30px"
  line-bullet-streetcar:
    backgroundColor: "{colors.line-scarlet}"
    textColor: "{colors.on-enamel}"
    rounded: "{rounded.bullet}"
    size: "30px"
  line-bullet-parking:
    backgroundColor: "{colors.line-cobalt}"
    textColor: "{colors.on-enamel}"
    rounded: "{rounded.bullet}"
    size: "30px"
  line-bullet-fact:
    backgroundColor: "{colors.porcelain}"
    textColor: "{colors.ink}"
    rounded: "{rounded.bullet}"
    size: "30px"
  fare-row:
    backgroundColor: "{colors.porcelain}"
    textColor: "{colors.ink}"
    typography: "{typography.title}"
    padding: "16px 0"
  faq-question:
    backgroundColor: "{colors.tile}"
    textColor: "{colors.ink}"
    typography: "{typography.title-question}"
    padding: "18px 0"
  last-stop-band:
    backgroundColor: "{colors.midnight}"
    textColor: "{colors.on-enamel}"
    typography: "{typography.headline-last-stop}"
    padding: "36px 16px"
---

# Design System: FlexDesk

This file records the design build so it can be ported into `page-landing.php`, `template-parts/` and `assets/css/main.css` without losing anything.

## Overview

**Creative North Star: "The Midnight Transit Diagram"**

The location is an interchange. The hero is a band of midnight-blue enamel on which every line that reaches the neighbourhood (subway, streetcar, parking, the walk) is drawn as a transit-map line and converges on one white ring: FlexDesk. The scarlet line keeps going past the ring and ends at the booking ticket. Below the hero the page turns to porcelain tile, and the same signage language becomes a fare board, a question list and a departures board.

The material is line and type, nothing else. There are no photographs in the hero, no textures, no shadows and no gradients; depth comes from two enamel tones and thin outlines. Barlow Condensed in capitals is the station-sign voice for headings, labels and numbers; Barlow carries the reading text. Density is low in the hero (one headline, one diagram, two fares, one ticket) and tabular below it (rows ruled by 1px lines under a 2px ink head rule).

The world was code-led with no comps. A glass-partition world was built earlier and dropped by the user because without a real glass texture it read as a plain grid; this world renders fully in code by design.

**Key Characteristics:**
- Midnight enamel hero, porcelain tile below; one deep-enamel strip at the very top and bottom (demo notice, footer).
- Four line inks, each with exactly one meaning; scarlet is also the action.
- Lines bend only at 45 and 90 degrees; interchanges and termini are white rings.
- Condensed capitals for every sign; tabular numerals for every price and time.
- One motion on load (the lines draw in), one on focus (the ticket outline brightens). Nothing else moves.
- Every map and board label is a real location fact.

## Colors

A night palette of two enamel blues and white, with four transit inks that carry fixed meanings and a cool porcelain ground for everything below the hero.

### Primary
- **Streetcar Scarlet** (`line-scarlet`): the 504 King streetcar line on the map, the line that runs into the ticket, the ticket's terminus glyph, the last-stop band's line-end, and every action button ("Request a tour", "Book a tour"). Also the text-selection background. White text on it measures 4.72:1.
- **Signal Scarlet** (`line-scarlet-hi`): hover state of scarlet buttons only. White text on it measures 3.98:1, which passes because button text is 21px bold (large text).
- **Pending Scarlet** (`scarlet-disabled` with `scarlet-disabled-ink`): the submit button while the request is in flight (`:disabled`, `cursor: wait`). It is the visual half of the double-submit guard.

### Secondary
- **Rail Amber** (`line-amber`): rail rapid transit (subway, SkyTrain) on the map (12-unit line, 4-unit station ticks) and the rail bullet on the departures board (ink text on amber, 11.35:1). Toronto's Line 1 happens to be TTC yellow too. Also the keyboard focus ring and the text caret; see The Interaction Exception Rule.

### Tertiary
- **Parking Cobalt** (`line-cobalt`): the parking spur and its "P" terminus on the map, and the parking bullet on the board. White on cobalt measures 5.26:1.
- **Bike Green** (`--green`, #22b14c): the bike-storage spur and its terminus, and the bike bullet (ink text on green). Added in the theme port for Vancouver.

### Neutral
- **Midnight Enamel** (`midnight`): hero band, header, ticket section on phones, last-stop band. Also the fill inside interchange rings.
- **Raised Enamel** (`midnight-raised`): the ticket panel; the only "raised" surface, made by tone, not shadow.
- **Deep Enamel** (`enamel-deep`): demo notice strip and footer, framing the page top and bottom.
- **Enamel Rule** (`enamel-rule`): 1px rules between hero fares. The header uses its own bottom rule (`1px solid #1d2754`).
- **Ghost Street** (`ghost-street`): the unlabelled street grid under the map lines (3-unit strokes). Decorative, `aria-hidden`.
- **Thin Outline** (`outline`): 1.5px outlines on enamel (phone button, ticket, inputs). Measures 4.45:1 on midnight and 3.96:1 on raised enamel, above the 3:1 non-text minimum.
- **Sign White** (`on-enamel`): text and rings on enamel, the walking line, outlines on hover and focus.
- **Soft Sign** (`on-enamel-soft`): secondary text and labels on enamel (9.17:1 on midnight, 8.16:1 on raised enamel). Also the outline colour of inputs on hover.
- **Porcelain** (`porcelain`) and **Tile** (`tile`): section grounds below the hero; they alternate (Plans porcelain, Questions tile, Getting here porcelain).
- **Rule** (`rule`): 1px row rules on porcelain.
- **Ink** (`ink`) and **Soft Ink** (`ink-soft`): text on porcelain. Soft ink measures 7.64:1 on porcelain and 6.95:1 on tile. Ink is also the 2px head rule above every board and list.

### Line-ink meaning table

| Ink | Meaning on the map and board | Also allowed | Never |
| --- | --- | --- | --- |
| Amber | Rail rapid transit (subway, SkyTrain) | Focus ring, caret (interaction state) | Errors, warnings, highlights, decoration |
| Scarlet | Street transit (streetcar, bus), and the action | Selection background | Errors, sale badges, decorative accents |
| Cobalt | Parking | Nothing else | Links, info states |
| Green | Bike storage | Nothing else | Success states, decoration |
| White dashed | Walking (4-unit stroke, `2 10` dash, round caps) | Nothing else | Borders or dividers |

Inks mean the **mode** of transport, not a transit agency's brand, so every city maps onto the same four inks (decided in the theme port). The scarlet line from the interchange to the ticket is always drawn: it is the action, even where a location has no street route (Vancouver). Data comes from three fixed location slots (`rail_*`, `surface_*`, `spur_*` in `inc/acf.php`); `template-parts/transit-map.php` draws only the filled slots.

### Named Rules
**The One Ink, One Meaning Rule.** A line ink stands for one thing on the whole page. Errors use a 2px white border plus a written message with an icon, never amber or scarlet. A new meaning (a bike lane, a second subway line) needs a new ink decided in DESIGN.md first.

**The Interaction Exception Rule.** Amber is the focus ring (`2px solid`, `3px` offset; `2px` offset on inputs) and the caret. That is interaction state, not content, and it is the only second use any ink has.

**The Scarlet Ends at the Action Rule.** Scarlet is the colour you follow to book. Every scarlet surface that is not the streetcar line is something that books a tour or points at it.

## Typography

**Display Font:** Barlow Condensed 500 and 700 (with Arial Narrow, sans-serif)
**Body Font:** Barlow 400 and 500 (with system-ui, -apple-system, Segoe UI, sans-serif)

**Character:** Barlow Condensed in capitals is station signage: narrow, upright, readable at distance. Barlow is its plain reading sibling, so signs and sentences share one skeleton.

Fonts are self-hosted WOFF2 (`assets/fonts/`), all `font-display: swap`. Only `barlow-condensed-700.woff2` is preloaded, because the H1 is the LCP element (the hero has no photo).

### Hierarchy
- **Display** (700, `clamp(2.45rem, 1.5rem + 4vw, 5.2rem)`, 0.95, uppercase, `text-wrap: balance`): the H1 only, read as the station sign. At ≥1200px it uses `display-wide`. It must hold both A/B headlines.
- **Headline** (700, `clamp(2.1rem, 1.6rem + 2vw, 3.4rem)`, 0.95, uppercase): section H2s on porcelain ("Plans", "Questions", "Getting here").
- **Headline, ticket** (700, `clamp(2rem, 1.5rem + 1.6vw, 2.7rem)`, 0.95, uppercase): the ticket H2; at ≥1200px `clamp(1.9rem, 1rem + 1.2vw, 2.3rem)`.
- **Headline, last stop** (700, `clamp(1.9rem, 1.4rem + 2vw, 3rem)`, 1, uppercase): the closing offer line.
- **Title** (700, 24px, 1.1, uppercase, 0.03em): plan names on the fare board.
- **Title, question** (700, 22px, 1.15, 0.02em, sentence case): FAQ summaries. Questions stay in sentence case because they are sentences.
- **Fare** (700, 32px board / 28px hero, tabular numerals): prices. The unit (`/month`, `/mo`) is a `small` at 0.55em (board) or 0.6em (hero), weight 500, soft ink.
- **Board time** (700, 20px, 1.1, 0.04em, uppercase, tabular, right aligned): "4 min walk", "At the door".
- **Button** (700, 21px, 1, 0.07em, uppercase): scarlet buttons. The phone button uses 700 18px, 0.05em, tabular.
- **Label** (500, 14px, 1.2, 0.1em, uppercase): form labels. Hero fare keys use 500 15px, 0.09em; the header place line 500 15px, 0.08em; the logo 700 23px, 0.02em.
- **Body** (Barlow 400, 17px, 1.5): reading text. Hero sub and ticket lede at 16px (hero sub 18px at ≥1200px, max 44ch). FAQ answers max 62ch, section asides max 34ch. Inputs use 16px so iOS does not zoom.
- **Body small** (Barlow 400, 14px, 1.3): field errors, footer. The demo notice uses Barlow 500 13px, 1.4.

Map labels are SVG text in viewBox units, Barlow Condensed, white: station 17 (700, 0.08em), note 14 (500, 0.08em, soft sign), FlexDesk 22 (700, 0.06em). Below 1200px they grow to 25 / 21 / 31 so they render at 12px or more at the smaller map scale.

### Named Rules
**The Sign Case Rule.** Signs (headings, labels, fares, times, buttons) are condensed capitals. Sentences (body, answers, questions, errors) are Barlow in sentence case.

**The Tabular Fare Rule.** Every price, phone number and time uses `font-variant-numeric: tabular-nums`.

## Layout

Phone first. One column with a side gutter of 16px (32px from 680px, `clamp(32px, 4vw, 64px)` from 1024px). Section padding is 44px vertical (88px from 1024px); the last-stop band 36px (56px).

**Breakpoints:** 680px (tablet: header place line shows, map 320px tall, hero fare gap 32px), 1024px (12-column grid), 1200px (three-part hero), `max-height: 820px` combined with ≥1200px (short laptops), `max-width: 1199px` (map label sizes).

**Phone first viewport (390 wide):** header (ring mark, phone button), the H1, the map at 232px tall, the two hero fares in a 2-column row, and the top of the ticket above the fold. The ticket section continues on midnight directly under the hero.

**The 14-track grid (≥1024px).** `main` is the grid:
`[full-start] minmax(var(--gutter), 1fr) [content-start] repeat(12, minmax(0, 92px)) [content-end] minmax(var(--gutter), 1fr) [full-end]`, `column-gap: 24px`. Two gutter tracks plus twelve content columns of at most 92px. Every direct `section` spans `full` and uses `grid-template-columns: subgrid`, so all sections share one set of grid lines. Line 2 is `content-start`, line 14 is `content-end`.

Porcelain placement (grid lines): section head `2 / 6`; fare board and FAQ list `6 / 14`; Getting-here photo `6 / 10` and departures board `10 / 14`; last-stop inner `2 / 14` with the offer line and button side by side and the scarlet line-end spanning the full width above them.

**1024–1199px:** the grid applies to the porcelain sections, but the hero stays stacked (padding 48px top, 28px bottom); the ticket sits under it, max 640px wide.

**The wide hero (≥1200px).** Headline, map and ticket share the grid lines:
1. The hero takes `main` row 1 with `min-height: calc(100svh - 120px)` and rows `1fr auto auto 1fr` (row gap 0), so headline and fares sit as one band in the vertical middle.
2. Headline: lines `2 / 7`, row 2, aligned to the end. Fares: lines `2 / 7`, row 3, 40px below.
3. Map: lines `7 / 11`, rows `1 / 5`, full height, `overflow: visible`.
4. Ticket section: lines `11 / 14`, `main` rows `1 / 5`, so it overlaps the hero in row 1. It has a transparent background, `z-index: 1`, and starts at the top.

**The map geometry.** The SVG uses `viewBox="0 20 400 360"` with `preserveAspectRatio="xMinYMin meet"`. At ≥1200px the map is width-driven: scale `s = map width / 400`. The interchange centre (y 180) sits `(180 − 20) × s = 0.4 × map width` below the map's top. The scarlet line is drawn to x 460, past the viewBox edge, so it crosses the 24px gap and runs under the ticket.

**Docking the ticket on the line.** At ≥1200px `main` is a size container (`container-type: inline-size`). The hero and ticket compute the same column math in container units:
- `--col: min(92px, (100cqw − 2 × var(--gutter) − 13 × var(--col-gap)) / 12)`
- `--map-w: calc(4 × var(--col) + 3 × var(--col-gap))`
- `--hero-pad: clamp(32px, 5vh, 64px)` (hero top padding; bottom is `clamp(32px, 5vh, 56px)`)
- ticket section `margin-top: calc(var(--hero-pad) + var(--map-w) × 0.4 − 22px)`

The 22px is the measured centre of the terminus glyph inside the ticket (ticket top padding 48px, terminus 46×14 at `top: 16.5px; left: -1.5px`). These three numbers move together. The finish review measured a 0px offset between the glyph and the scarlet line from 1200px to 1920px.

**Short screens (≥1200px and `max-height: 820px`):** `--hero-pad: 16px`, ticket top padding 40px, terminus `top: 12.5px`, and the offset constant becomes 18px. This keeps "Request a tour" above the fold on 1366×768 and 1280×800.

**Below 1200px** the hero stacks (headline, map, fares) and the map is `width: 100%` at a fixed height (232px, 320px from 680px) with `overflow: hidden`; at those sizes the scale is height-driven and smaller, which is why the label units grow (25 / 21 / 31). The ticket terminus is hidden.

### Named Rules
**The Pricing Below the Fold Rule.** The Plans section (`data-track-view="view_pricing"`, fires at 50% in view) must start below the first viewport at every size, so the event means the visitor scrolled to prices. The finish review measured 0–3% of it visible on load. Any change to hero height, ticket height or section order must re-check this.

**The Shared Lines Rule.** At ≥1024px nothing positions itself outside `main`'s grid lines; new sections use the subgrid and the same line numbers.

## Elevation & Depth

Flat. There are no shadows and no gradients anywhere. Depth is tonal: raised enamel (the ticket) sits on midnight enamel, deep enamel frames the page edges, and tile alternates with porcelain below. Edges are drawn with 1.5px outlines on enamel and 1px rules on porcelain. The only layering is the wide-hero overlap, where the ticket (`z-index: 1`) sits on top of the scarlet line's end.

### Named Rules
**The Line Not Shadow Rule.** A surface separates from its ground by tone or by a thin line, never by a shadow or blur.

## Shapes

Lines and rings. Transit lines are 12-unit strokes with flat (butt) ends; bends happen only at 45 and 90 degrees (the walking line is the 45-degree run from King Station to FlexDesk). Interchanges and termini are white rings: the FlexDesk interchange is r 23 with an 8-unit white stroke over a midnight fill; the streetcar's left terminal is a solid white dot r 7; station ticks are 5-unit white bars across the line; the parking spur ends in a cobalt disc r 17 with a "P".

The logo mark repeats the interchange: a white ring (r 10.5, 3.5 stroke) with a short scarlet stub on each side. The ticket terminus is a scarlet bar ending in a ring (r 6, 3 stroke, raised-enamel fill); the last-stop band ends its 6px scarlet bar in a 14px ring with a 3px white stroke.

Corners: 6px for controls (buttons, inputs, phone button), 10px for panels (ticket, Getting-here photo), full circles for line bullets, 2px on the focus ring.

## Components

### Buttons
Scarlet slabs with a label and an arrow, spread to both ends like a destination sign.
- **Shape:** gently rounded (6px).
- **Action (submit):** scarlet, white, full width, padding 15px 16px, label left and 22px arrow icon right (`justify-content: space-between`), 4px top margin.
- **Ride (last stop):** same skin, `inline-flex`, padding 15px 20px, gap 14px, sized to content.
- **Hover:** background to signal scarlet over 300ms ease-out.
- **Focus:** the global amber ring.
- **Pending:** `:disabled` uses pending scarlet with its ink and `cursor: wait`.

### Header phone button
An outlined sign on enamel: 1.5px thin outline, 6px corners, padding 9px 14px, 17px phone icon, the number in condensed 700 18px tabular. Hover turns the outline white (300ms). It keeps `href="tel:..."` and `data-track="click_to_call"`; a visually hidden "Call" prefixes the number. The header itself is midnight with padding 14px (16px from 1024px) and a `#1d2754` bottom rule; the centre place line ("King West · address") shows from 680px.

### Hero fares
A 2-column list on enamel, 1px enamel rules above and between, column gap 20px (32px from 680px). Each cell is a soft-sign key ("Hot desks from") and a white fare ("$299/mo"); the pair wraps if narrow. The second cell is a link to the ticket ("Your first day · Free") with a scarlet arrow; on hover its key turns white. Variant B swaps the first cell to "Contract · Month to month" because the B headline already carries the price.

### Ticket (tour form)
The destination of the scarlet line. Raised enamel panel, 1.5px thin outline, 10px corners, padding 22px 20px 20px (48px 26px 20px at ≥1200px).
- **Focus:** while anything inside has focus, the outline turns white over 400ms (`:focus-within`). This is the signature focus motion.
- **Terminus:** at ≥1200px a scarlet bar and ring glyph sits on the ticket's left edge, exactly on the map's scarlet line (see Layout).
- **Labels:** condensed 500 14px uppercase soft sign, 6px above the field.
- **Inputs and select:** transparent on raised enamel, white 16px Barlow text, 1.5px thin outline, 6px corners, padding 11px 13px, amber caret. Hover: outline to soft sign. Focus-visible: outline white plus the amber ring at 2px offset. The select draws its own white chevron (18px, right 12px) with 40px right padding; options use ink.
- **Error:** `:user-invalid` makes the border white and 2px, and reveals a white 14px message with a 16px circled-exclamation icon under the field (linked by `aria-describedby`). No ink colour is used for errors.
- **Status:** `.tour-form__status` is a white 15px live region with a reserved 1.5em height so the success message does not shift layout.
- **Links to the ticket (`a[href="#tour"]`: hero offer, last-stop button):** `assets/js/landing.js` lands where the whole form is visible, then puts the cursor in Name (`focus({ preventScroll: true })`). If the submit button fits on the first screen (ticket docked in the hero, ≥1200px, short laptops included) the page goes to the top, so headline, map and ticket show together; otherwise (phones, tablets) the ticket sits 16px below the top of the window. A plain anchor cut the headline in half on desktop. Instant jump under `prefers-reduced-motion: reduce`. Measured 2026-11-28 at 375×667, 768×1024, 1024×768 (ticket at 16px) and 1280×720, 1366×768, 1440×900, 1920×1080 (top of page, headline and submit visible).
- **Calendly step:** on a location with a booking URL, a successful submit swaps the form for Calendly in the same ticket, and the section takes its own full-width row (see `docs/runbooks/demo-site.md`).
- **Tracking contract (do not change):** `form.tour-form[data-form-id]`, field names `name`, `email`, `team_size`, `location_id`, `lp_variant`, `gclid`, `gbraid`, `wbraid`, honeypot `fd_hp` (`display: none`, never off-screen: autofill fills off-screen fields), and `.tour-form__status`.

### Fare board (Plans)
Plans as rows, not cards. A 2px ink head rule, then rows with 1px rules, padding 16px 0: plan name (title style) left, fare right, the note spanning both columns in soft ink. "from" sits before the private-office fare as a small. A soft-ink terms line follows with an ink link back to the ticket. The section keeps `data-track-view="view_pricing"` and `data-plan-count`.

### Questions (FAQ)
Native `details` / `summary` on tile. 2px ink rule above the first item, 1px rules between. Summary: question in title-question style, padding 18px 0, a 22px plus icon on the right that rotates 45 degrees to a cross when open (400ms ease-out). The default marker is hidden. Hover darkens the question to `#26306a`. Answers in soft ink, max 62ch.

### Departures board (Getting here)
A list in the departures-board pattern: 2px ink head rule, rows `34px | 1fr | auto` with 14px gaps and 1px rules, padding 14px 0. Each row is a line bullet, the destination ("King Station" with "Subway Line 1" as a soft-ink small), and the time in board-time style.
- **Line bullets:** 30px circles, condensed 700 17px. Line 1: amber with ink "1". Streetcar: scarlet with white "504" at 12px. Parking: cobalt with white "P". Address and hours: transparent with a 2px ink ring and a 16px ink icon.
- The city photo sits beside the board on wide screens (16:9, 10px corners, lazy-loaded). It is the only photograph and is never the LCP element.

### Last-stop band
The end of the line, back on midnight. A 6px scarlet bar ending in a white ring (the line-end), then the offer line ("Your first day at King West is free") and the ride button. Phone: stacked with 18px gaps. ≥1024px: offer and button side by side, 40px apart, under the full-width line-end.

### Consent bar
A bar, not a modal: the page stays usable behind it. `midnight-2` fill, 1.5px outline border, 10px corners, fixed 12px from the edges on phones (full width, actions in two equal columns) and 24px from the bottom-left on ≥680px (max 520px, text and actions side by side). Bottom-left because the ticket docks on the right of the hero.
- **Equal choices:** Reject and Accept are the same outlined white button, same size, same order every time. No scarlet: scarlet means "book a tour", and a brighter Accept would push the choice.
- **Copy:** one heading ("Cookies for measurement") and one sentence that says what the cookies do and that none are set before a choice.
- **Reopen:** an underlined "Cookie settings" text button in the footer.

### The diagram (hero map)
The signature component. Inline SVG with `role="img"`, a `title` and a `desc` that states the same facts in a sentence. Layers bottom to top: ghost street grid, Line 1 with its ticks and the station bar, the dashed walk with its minutes, the streetcar with terminal and ticks, the parking spur, then the FlexDesk interchange and labels.
- **Motion:** on load the three lines draw into the interchange once: `pathLength="1"`, dash 1, offset 1 to 0, 1100ms `cubic-bezier(0.16, 1, 0.3, 1)`, delays 0 / 180 / 420ms (Line 1, streetcar, parking). The walk and its labels fade in over 600ms after 650ms. This runs only inside `prefers-reduced-motion: no-preference`; the default CSS state is the fully drawn map.
- **Content:** every label (station, line number, walk minutes, streetcar route, parking, address) comes from the location's real facts. Never invent a stop or a line to fill the diagram.

## Do's and Don'ts

### Do:
- **Do** keep one meaning per ink: amber = rail, scarlet = street transit and the action, cobalt = parking, green = bike, white dashed = walking.
- **Do** show errors with a 2px white border, an icon and a written message.
- **Do** draw lines only at 45 and 90 degrees, and mark interchanges and termini with white rings.
- **Do** build every map and board label from location data (station, line, walk minutes, streetcar, parking, address, hours).
- **Do** keep `main` as the 14-track grid with subgrid sections at ≥1024px, and keep the ticket's margin-top formula, terminus offset and ticket padding in step.
- **Do** keep the map's default state drawn; animate only under `prefers-reduced-motion: no-preference`.
- **Do** keep map label units at 25 / 21 / 31 below 1200px so labels stay 12px or larger.
- **Do** re-check that Plans starts below the fold after any change to the hero, the ticket or section order.
- **Do** preload only the Barlow Condensed 700 file and keep every face on `font-display: swap`.
- **Do** keep the tracking markup exactly as it is: `data-track="click_to_call"` on the `tel:` link, `data-track-view="view_pricing"`, `form.tour-form[data-form-id]`, its field names and `.tour-form__status`.

### Don't:
- **Don't** use amber, scarlet or cobalt for errors, warnings, badges or decoration.
- **Don't** add shadows, gradients, blur or textures; depth is enamel tone and thin lines.
- **Don't** put a photo in the hero or make the city photo the LCP element.
- **Don't** add motion beyond the one line-draw on load and the ticket outline on focus.
- **Don't** invent stop names, lines or walk times to fill the diagram.
- **Don't** set sentences (questions, answers, errors) in condensed capitals.
- **Don't** let the first viewport show the Plans section.

### Known gaps
- **Ghost grid edge (fixed 2026-11-30):** the ghost street grid used to stop at a hard rectangle (`clipPath`, x 0 to 400). It now uses an SVG `<mask>` of the same box with a linear gradient: black at x 0 and 400, white from 14% to 86% of the width, so lines fade out over about 56 map units at the left and right edges. A mask, not a CSS `mask-image`: on an SVG `<g>` a CSS mask is sized to the group's own bounding box (the paths run from x -600 to 1400), not to the 0 to 400 map box. Checked in Chromium only.
- **No material rasters:** there are no glass or enamel texture images. The world is line and type by design; do not add textures to compensate.
- **Per-location line data:** the ACF fields for transit lines and walk minutes are not designed yet, and the ink mapping for Vancouver and Calgary is not decided.
