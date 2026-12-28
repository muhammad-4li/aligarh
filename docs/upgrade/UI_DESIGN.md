# UI design direction

Users are school office staff, accountants, teachers and principals. Many use the app all day on a
desktop, some on a phone or tablet. The design aims for: calm, readable, fast to scan, few clicks for daily
jobs (mark attendance, collect a fee, find a student).

## 1. Principles

1. **Daily jobs first.** Dashboard shows today: attendance taken or not, fees collected today, absent
   staff, notices. Quick actions: Add student, Collect fee, Mark attendance.
2. **Find anything fast.** Global search (`Ctrl + K`) for students, guardians, staff and pages.
3. **One pattern everywhere.** Every list: title, primary button on the right, filter bar, table, pagination.
   Every form: sections in cards, labels above fields, errors under the field, sticky Save bar.
4. **Safe actions.** Delete, leave, promote and bulk actions ask for confirmation and say exactly what will
   change ("Mark 42 students of Class 5-A as promoted to Class 6-A?").
5. **Works on small screens.** Sidebar becomes a drawer; tables switch to stacked cards below 768 px.
6. **Accessible.** WCAG 2.1 AA contrast, full keyboard use, visible focus ring, labels on every field
   (Reka UI gives the ARIA wiring).

## 2. Colour theme

Since 2026-12-27 the colours come from the new Aligarh brand, "The Learning Door" (brand guide:
[docs/brand/BRAND.md](../brand/BRAND.md)): ink navy `#0B2A4A` and lamp gold `#E3A83B`, a shade deeper and
warmer than the first theme, which was taken from the old crest (`#06243E` and `#C9A13B`). Light and dark mode.
Defined once as CSS variables in `styles/app.css` (`@theme`), so a school-specific brand colour can be added
later by overriding `--color-primary-*`.

| Token | Light | Use |
|---|---|---|
| `brand` | ink navy `#0B2A4A` (from the Aligarh mark) | Sidebar background, logo area, login side panel |
| `primary` | navy 600 `#13497A` | Main buttons, active menu item, links (white text, contrast 9:1) |
| `primary-hover` | navy 700 `#0E3A62` | Hover / pressed |
| `accent` | lamp gold `#E3A83B` | Highlights, active menu marker, "New admission" badges (navy text on gold) |
| `success` | emerald 700 `#047857` | Paid, Present, Active |
| `warning` | amber 700 `#B45309` | Partly paid, Late, Leave |
| `danger` | rose 600 `#E11D48` | Unpaid, Absent, Delete |
| `info` | sky 700 `#0369A1` | Notices, tips |
| `background` | slate 50 `#F8FAFC` | App background |
| `card` | white | Panels |
| `muted-foreground` | slate 500 `#64748B` | Secondary text |
| `border` | slate 200 `#E2E8F0` | Lines |
| `ring` | sky 600 `#0284C7` | Keyboard focus ring (3:1 or more on white and navy) |

Dark mode: background night navy `#071B31`, cards `#0A223B`, primary lightens to `#4C8BD0`, gold stays.
The full 50–950 scales are in `resources/js/styles/app.css`. Checked in Phase 5.1 (WCAG 2.1 AA):
white on primary 9.3:1, night navy on lamp gold 8.2:1, white on success/warning/info/danger 5.5/5.0/5.9/4.7:1,
muted text on white 4.8:1, sidebar text 12.6:1, dark-mode primary 5.1:1. Status colours were moved one
step darker (600 → 700) because the 600 shades were below 4.5:1 for normal text.

Font: Inter (400/500/600/700). Radius 10 px on cards, 8 px on inputs and buttons. Spacing on a 4 px grid.

## 3. Icons (lucide)

| Module | Icon | Module | Icon |
|---|---|---|---|
| Dashboard | `LayoutDashboard` | Exams | `ClipboardList` |
| Admission enquiries (visitors) | `UserPlus` | Results | `Award` |
| Students | `GraduationCap` | Quizzes | `ListChecks` |
| Guardians | `Users` | Promotions (student migrations) | `ArrowUpRight` |
| Teachers | `Presentation` | Library | `LibraryBig` |
| Employees | `BriefcaseBusiness` | Notice board | `Megaphone` |
| Classes | `School` | Fees | `Wallet` |
| Sections | `LayoutGrid` | Expenses | `HandCoins` |
| Subjects | `BookOpen` | Vendors | `Store` |
| Timetable (routines) | `CalendarClock` | Items | `Package` |
| Student attendance | `CalendarCheck` | Vouchers | `ReceiptText` |
| Staff attendance | `UserCheck` | SMS / messages | `MessageSquare` |
| Leave | `CalendarOff` | Notifications | `Bell` |
| Reports | `ChartColumn` | Users | `UserCog` |
| Roles and permissions | `ShieldCheck` | Academic sessions | `CalendarRange` |
| Fee scenario | `SlidersHorizontal` | Exam grades | `BadgePercent` |
| System settings | `Settings` | | |

## 4. Navigation (grouped sidebar)

- **Overview:** Dashboard
- **People:** Admission enquiries, Students, Guardians, Teachers, Employees
- **Academics:** Classes, Sections, Subjects, Timetable, Exams, Results, Quizzes, Student reviews, Promotions
- **Attendance:** Students, Teachers, Employees, Leave
- **Finance:** Fees, Expenses, Vouchers, Vendors, Items
- **Communication:** Notice board, SMS / messages, Notifications
- **Library:** Books
- **Reports:** Fee collection, Exam reports, Performance, Seats
- **Administration:** Users, Roles, Academic sessions, Fee scenario, Exam grades, System settings

Items the user has no permission for, or modules switched off for the school, are hidden.

## 5. Page review checklist (used for every page in Phase 6)

- What job does this page do, and who uses it?
- List every field, filter, button, bulk action, print/export and validation rule in the old page.
- Which features are unused or duplicated (e.g. `student_profile` vs `student_profileV2`) → ask before dropping.
- What is the shortest path for the most common task?
- Empty state, loading state, error state, no-permission state.
- Mobile layout.
- Keyboard and screen-reader check.
