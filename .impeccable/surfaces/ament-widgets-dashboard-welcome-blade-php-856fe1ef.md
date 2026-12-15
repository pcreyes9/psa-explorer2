---
version: 1
slug: "ament-widgets-dashboard-welcome-blade-php-856fe1ef"
primary_target: "resources/views/filament/widgets/dashboard-welcome.blade.php"
related_targets: ["app/Filament/Widgets/DashboardStats.php","app/Filament/Widgets/DuesChart.php","app/Filament/Widgets/RecentCmeDelegates.php","app/Filament/Widgets/RecentPayments.php"]
---

# Dashboard surface brief

- Scope: `/admin`, PSA Membership System Filament dashboard.
- Mode: Operate.
- Audience: PSA secretariat staff; occasional operational checks.
- Job: scan membership, collections, payments, and CME activity together, then navigate to existing workflows.
- Success: all four existing data areas remain equally visible and legible; existing widgets and behaviors remain intact. Any added summary must derive from existing read-only data.
- Constraints: no database writes, migrations, schema changes, or fabricated product claims. Preserve Filament navigation and controls.

## Direction contract

**THESIS:** A live association register makes four operational records easy to scan together, instead of splitting them into detached dashboard cards.

**OWN-WORLD:** Cool registry paper, ink-blue classification cues, tabular figures, and one continuous ruled register surface; standard Filament navigation and controls remain familiar.

**STORY:** Staff see member distribution, dues collection, the latest CME program, and recent payments together, then enter the existing workflow they need.

**FIRST VIEWPORT:** Keep Filament's top navigation; place the membership summary first, dues and CME in adjacent work areas, and recent payments in a full-width table below. On narrow screens, stack the same areas without hiding any.

**FORM:** Association membership register; candidate 3 of the grounded list; `seed:77fb5ae0baa4e49c`.

**FINISH:** "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance".
