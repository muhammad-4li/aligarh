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

Indigo for trust and focus (common in education), amber as a warm "school gold" highlight. Light and
dark mode. Defined once as CSS variables in `styles/app.css` (`@theme`), so a school-specific brand colour
can be added later by overriding `--color-primary-*`.

| Token | Light | Use |
|---|---|---|
| `primary` | indigo 600 `#4F46E5` | Main buttons, active menu, links |
| `primary-foreground` | white | Text on primary |
| `accent` | amber 500 `#F59E0B` | Highlights, badges like "New admission" |
| `success` | emerald 600 `#059669` | Paid, Present, Active |
| `warning` | amber 600 `#D97706` | Partly paid, Late, Leave |
| `danger` | rose 600 `#E11D48` | Unpaid, Absent, Delete |
| `info` | sky 600 `#0284C7` | Notices, tips |
| `background` | slate 50 `#F8FAFC` | App background |
| `card` | white | Panels |
| `muted-foreground` | slate 500 `#64748B` | Secondary text |
| `border` | slate 200 `#E2E8F0` | Lines |
| Sidebar | slate 900 with indigo active item | Strong contrast with content |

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
- **Academics:** Classes, Sections, Subjects, Timetable, Exams, Results, Quizzes, Promotions
- **Attendance:** Students, Teachers, Employees, Leave
- **Finance:** Fees, Expenses, Vouchers, Vendors, Items
- **Communication:** Notice board, SMS / messages, Notifications
- **Library:** Books
- **Reports:** Fee collection, Exam reports, Seats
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
