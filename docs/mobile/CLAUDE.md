# Building the Aligarh mobile apps: rules for Claude

Read this file, [API.md](API.md), the brief of the app you are working on in [apps/](apps/) and
[../brand/BRAND.md](../brand/BRAND.md) before writing code. The design canvas
(<https://claude.ai/artifact/NTErjbe2meTwCT3sMhtg9L>) shows every screen; match it.

## 1. Working agreement

- Muhammad decides scope. Build only what an app brief or his message asks for; put new ideas in the brief's
  "Later" list instead of building them.
- Small commits, each one buildable, and **push after every commit**.
- Backend work happens in this repository (aligarh) on the branch he names; app work happens in the
  separate mobile repository. Never mix the two in one commit.
- Keep the old `/api/guardian/*` and `/api/tms/*` paths working until the matching `/api/mobile/v1/*`
  endpoint ships; then retire the old one in its own commit (no app uses them today).
- When something in this file or a brief turns out wrong, fix the document in the same pull request.

## 2. Stack (all three apps)

| Concern | Choice |
|---|---|
| Runtime | Expo (latest SDK) + React Native + TypeScript `strict` |
| UI | gluestack-ui (NativeWind / Tailwind tokens). No other UI kit |
| Navigation | Expo Router, file-based; bottom tabs as drawn on the canvas |
| Server data | TanStack Query (cache, retry, refetch on focus); no hand-rolled fetch state |
| App state | Zustand: session, chosen school, chosen child (Parents) |
| Secure storage | expo-secure-store for tokens; nothing secret in AsyncStorage |
| Forms | react-hook-form + zod |
| Push | expo-notifications (Expo push service) |
| Icons and images | lucide-react-native, expo-image |
| Text | i18next; every visible string in `locales/en.json` (Urdu comes later) |
| API client | Generated from aligarh's OpenAPI spec (`php artisan l5-swagger:generate default`) with orval into `packages/api` |
| Attendance only | expo-camera (QR + Code 128), expo-sqlite (offline queue), expo-haptics, expo-audio |
| Tests | Jest + React Native Testing Library; Maestro for the main flows |
| Builds | EAS Build and EAS Submit |

## 3. Repository layout (aligarh-mobile)

```
apps/
  parents/       Aligarh Parents   (bundle id: com.hashmanagement.aligarh.parents)
  staff/         Aligarh Staff     (com.hashmanagement.aligarh.staff)
  attendance/    Aligarh Attendance (com.hashmanagement.aligarh.attendance)
packages/
  ui/            gluestack theme from the brand tokens + shared parts
  api/           generated client, auth (token, refresh), school lookup
  config/        tsconfig, eslint, prettier, tailwind preset
```

Shared parts in `packages/ui` (build each once, use everywhere): `StatusChip` (Present, Absent, Late,
Leave, Paid, Unpaid), `StatCard`, `PeriodRow`, `PersonRow` (avatar with initials when there is no photo),
`ChildSwitcher`, `MonthCalendar`, `SegmentedTabs`, `EmptyState`, `OfflineBanner`, `PoweredBy`,
`BrandMark` (same paths as `resources/js/components/app/BrandMark.vue`).

## 4. Brand and design tokens

Use the tokens below in the gluestack/Tailwind config; never hard-code another colour.

| Token | Value | Notes |
|---|---|---|
| `brand` | `#0B2A4A` ink navy | Headers, tab icons, main buttons |
| `brand-night` | `#071B31` | Dark mode background, splash |
| `primary` | `#13497A` | Links, secondary buttons |
| `accent` | `#E3A83B` lamp gold | Highlights, active tab pill background is `#FBEDD2`, Scan button. Never as text on white |
| `accent-text` | `#8A5A00` | Gold-coloured text on light backgrounds |
| `teal` | `#0F766E` | Aligarh Staff icon and splash only |
| `success` / `warning` / `danger` / `info` | `#047857` / `#B45309` / `#BE123C` / `#0369A1` | With soft backgrounds `#E3F4EC` / `#FDF0E1` / `#FDE7EC` / `#E2F0FA` |
| `background` / `card` / `border` / `muted` | `#F3F5F9` / `#FFFFFF` / `#E2E8F0` / `#566175` | |

- Fonts: Plus Jakarta Sans 700/800 for headings and big numbers, Inter 400–700 for text. 15 px body; nothing under 11 px.
- Radius 18 px on cards, 14 px on inputs and buttons, 999 px on chips. Spacing on a 4 px grid; screen padding 20 px.
- Touch targets at least 44 × 44 px. Main action at the bottom of the screen.
- Status is always a word and a colour, never colour alone. Contrast 4.5:1 for text (checked for every token pair above).
- Headers are ink navy with faint gold doodles (book, cap, pencil, backpack at 16% opacity).
- Inside an app the **school's own crest and name lead**; Aligarh signs off small ("Powered by HashManagement" on sign-in, More and splash).
- App icons: one mark, told apart by background colour (Parents navy, Staff teal, Attendance gold). Files: `public/img/brand/app-icon-*-1024.png` until the final artwork arrives.

## 5. Behaviour every app must have

- **Sign in:** school code → `GET /api/schools/lookup?code=` (landlord) → school address, name, crest; then user ID and password. Never ask for a web address.
- **Tokens:** access token + refresh token; refresh silently; on 401 after refresh, go back to sign in. Sign-out calls logout and deletes the device token.
- **Slow and no network:** show cached data with an `OfflineBanner`; retry with backoff; never lose a form the user typed (keep drafts in storage).
- **Loading:** skeleton cards, not spinners on a blank screen. **Empty:** `EmptyState` with one plain sentence and, where it helps, one action.
- **Errors:** say what happened and what to do, in plain words ("No internet. Your scans are safe on this phone."), never a code.
- **Permissions:** hide what the user's role can't do, but always trust the server's 403; show "Your role can't do this" if it happens.
- **Time zone:** show times in the school's time zone (from `GET /…/school`), never the phone's.
- **Accessibility:** every icon button has a label; screen-reader order follows the layout; dynamic type up to 130% without clipping.
- **Privacy:** no analytics SDKs that send personal data; no student data in logs or crash reports.

## 6. Definition of done (each screen)

1. Matches its artboard on the canvas (layout, words, states).
2. Uses only `packages/ui` parts and tokens; strings in `locales/en.json`.
3. Loading, empty, offline and error states built and tested.
4. Unit tests for logic, a component test for the screen, and the Maestro flow for its main path updated.
5. Works on a small Android phone (360 × 640) and an iPhone with large text.
6. The API it calls is in API.md with its permission; the OpenAPI spec and generated client are updated.

## 7. Backend rules (this repository)

See API.md §4. In short: routes in `routes/tenant_mobile.php` under `/api/mobile/v1`, controllers in
`app/Http/Controllers/Api/Mobile/{Guardian,Staff,Tms}`, JSON resources for every answer, the same
permission names as the web app (`permission.route:…`), reuse the web app's services instead of copying
queries, a feature test for every endpoint (including the "someone else's record answers 404" case), and the
OpenAPI attributes in `app/OpenApi/Mobile`.
