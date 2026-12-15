---
version: 1
slug: "ilament-members-financial-modal-blade-php-c38fd754"
primary_target: "resources/views/filament/members/financial/modal.blade.php"
related_targets: ["resources/views/filament/members/financial/index.blade.php","resources/views/filament/members/financial/tabs/summary.blade.php","resources/views/filament/members/financial/tabs/incomplete-payments.blade.php","resources/views/filament/members/financial/tabs/cme-payments.blade.php","resources/views/filament/members/financial/tabs/payments.blade.php","resources/views/filament/members/financial/tabs/archive.blade.php"]
---

# Member Financial Records Modal

## Scope
- **Mode:** Operate
- **Audience:** PSA secretariat staff handling membership administration.
- **Job:** Review a member's dues, balances, payments, CME payments, and archive history; launch the existing related actions.
- **Proof:** A member identity header, five clearly ordered financial sections, and the existing tabular records and detail interactions.
- **Constraints:** Preserve all data, calculations, labels, actions, permissions, and the familiar table format. Keep the confirmed blue palette. No database/schema/data changes.

## Direction contract
- **THESIS:** Turn the modal into a clear financial review workspace, ordered from dues status to open balances, payment history, CME payments, and archives; reject the current scattered/duplicated panel feel.
- **OWN-WORLD:** Restrained blue institutional surfaces, crisp borders, compact workhorse typography, consistent row rhythm, and purposeful primary blue for selection and links.
- **STORY:** Staff verify the member, scan dues first, then move through unresolved and historical records without losing context or actions.
- **FIRST VIEWPORT:** Concise member identity and contacts at top; Actions aligned right; a horizontal, scrollable five-section selector beneath; dues table visible first.
- **FORM:** seed: none (pinned), "keep the format of the current table"; organize all five sections while preserving their content and behavior.
- **FINISH:** "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance".
