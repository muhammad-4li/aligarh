# Aligarh brand guide

Aligarh is HashManagement's school management software. One installation runs many schools, so the brand
has to work for the product and sit quietly beside each school's own crest. Design canvas (brand plan,
logo concepts, brand kit, app icons, splash screens and Google Stitch prompts): the "Branding" page of
<https://claude.ai/artifact/NTErjbe2meTwCT3sMhtg9L>.

Chosen on 2026-12-27: concept A, **The Learning Door**.

## 1. Positioning

For schools that want every day in order, Aligarh brings the office, the classroom and the family onto one
calm, trustworthy system, built for how schools in Pakistan really work.

| Where | Line |
|---|---|
| Product | Run your school. Reach every family. |
| Aligarh Parents | Your child's school day, every day. |
| Aligarh Staff | Less paperwork, more teaching. |
| Aligarh Attendance | Every arrival, counted. |

Personality: **trustworthy** (not cold), **warm** (not childish), **clear** (not crowded), **rooted** in the
subcontinent's heritage of learning (not old-fashioned).

## 2. Name family

| Name | What it is | Icon background |
|---|---|---|
| Aligarh | The web app for the school office; the master brand | Chalk `#F7F4EC` |
| Aligarh Parents | Guardian mobile app | Ink navy `#0B2A4A` |
| Aligarh Staff | Teachers' and staff mobile app (classroom work) | Garden teal `#0F766E` |
| Aligarh Attendance | The TMS app: scan and mark attendance only | Lamp gold `#E3A83B` |
| Powered by HashManagement | Sign-off on sign-in pages, the sidebar, app splash screens and store listings | — |

"TMS" stays the code name (`/api/tms`, folder names); people only see "Aligarh Attendance".
Inside every app the school's own crest and name lead; Aligarh signs off small.

## 3. Logo

- **Mark:** a pointed arch doorway (ink navy) with a lamp-gold doorway, an open chalk book as its floor and a
  four-point spark of light. Files: `public/img/brand/aligarh-mark.svg`, `-on-dark.svg`, `-mono.svg`,
  `aligarh-mark-512.png`. In Vue: `components/app/BrandMark.vue` (`variant`: colour, on-dark, mono; `spark`).
- **Wordmark:** lowercase `aligarh`, extra bold, slightly tight, the i dotted with a gold diamond.
  In Vue: `components/app/BrandLogo.vue` (`onDark`, `size`). `public/img/brand/aligarh-logo.svg` is a working
  file that uses live text; replace it with the outlined vector once the final artwork is made.
- **Clear space:** the height of the spark on every side. **Smallest size:** 16 px; below 32 px leave out the spark.
- Don't stretch, recolour outside the palette, add shadows or put the colour mark on a busy photo.
- Keep it clearly different from any university or government emblem; run a trademark search before launch.

## 4. Colour

| Token | Hex | Use |
|---|---|---|
| Ink navy | `#0B2A4A` | Logo, headers, sidebar, main buttons (`--color-navy-900`) |
| Night navy | `#071B31` | Dark mode background, splash (`--color-navy-950`) |
| Lamp gold | `#E3A83B` | Doorway, highlights, active marker, Scan button (`--color-gold-500`) |
| Deep gold | `#8A5A00` | Gold text on light backgrounds (`--color-gold-700`) |
| Garden teal | `#0F766E` | Aligarh Staff, growth |
| Chalk | `#F7F4EC` | Warm backgrounds, print, the book in the mark |
| Sky | `#DCE8F5` | Soft panels, illustrations |
| Ink | `#16202E` | Body text in print and marketing |

Contrast (WCAG 2.1): white on ink navy 14.5:1, ink navy on lamp gold 6.9:1, night navy on lamp gold 8.2:1,
deep gold on chalk 5.4:1, white on teal 5.5:1. **Never** lamp gold as text on white (2.1:1).
Status colours (present, absent, paid, late) stay as in `docs/upgrade/UI_DESIGN.md`.

## 5. Type

Plus Jakarta Sans (headings, the wordmark, big numbers) and Inter (body). The web app loads Inter 400 to 800;
the mobile apps load both. Noto Nastaliq Urdu is kept ready for when Urdu is added.

## 6. Voice

Plain words, the answer first, people by name.

| Say | Not |
|---|---|
| Ayesha arrived at 7:42 AM. | Attendance record created successfully. |
| January fee: Rs 4,500, due 10 January. | Outstanding invoice amount pending. |
| No internet. Your scans are safe on this phone. | Network error. Sync failed. |

## 7. Imagery

- Icons: Lucide, 2 px rounded strokes, navy with gold only for the active state.
- Illustrations: flat shapes in the brand palette, no gradients, outlines no heavier than 3 px.
- People: children in school uniform, parents and teachers who look like the families who use Aligarh.
- Pattern: faint gold line drawings (book, cap, pencil, backpack) on navy headers.

## 8. Files in this repository

| File | Size | Use |
|---|---|---|
| `public/favicon.ico` | 16, 32, 48 | Browsers (all layouts) |
| `public/favicon-32.png`, `public/img/brand/favicon.svg` | 32 / any | Modern browsers |
| `public/apple-touch-icon.png` | 180 | iPhone home screen |
| `public/img/icon-192.png`, `icon-512.png`, `public/site.webmanifest` | 192 / 512 | Install as an app |
| `public/src/icon/favicon.png` | 453 × 290 | Classic sign-in page and the password email |
| `public/img/brand/app-icon-{parents,staff,attendance}-1024.png` | 1024 | Store icons until the final artwork |

These PNGs were drawn from the mark's vector paths. When the final artwork comes back from Google Stitch,
replace them at the same paths and sizes.
