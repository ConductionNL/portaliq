---
kind: code
---

# Proposal: case-outcome-block

## Why

Board CaseCompleted puts the outcome of an ended case at the top: "Uitkomst" with the organisation's explanation, above "Waar staat uw aanvraag?". On a contributed case page (dossiq's `mijnZaken` page on the Zuiddrecht example site) the steps, facts and documents are the page's own blocks, and the case screen is mounted with `display: actions` at the bottom, which hides the outcome. A live pass on 28 Nov 2026 (NC 34 + MariaDB, OpenRegister main, dossiq and portaliq development, Zuiddrecht set) showed Sanne de Vries's closed Woo request with the outcome only as two rows in "Gegevens" and no outcome block at all, although dossiq declares `outcome` on the collection (dossiq `case-page-shows-the-outcome`).

## What changes

- A `citizenCase` block MAY declare `display: outcome`. It then renders only the ended case's outcome (REQ-COC-001's rules: ended, words only), and nothing for a running case, a case still loading or one that is not the resident's.
- The full case screen and `display: actions` are unchanged.

## Not in this change

- dossiq mounting the block above its steps block (dossiq `case-page-shows-the-outcome` 2.1).
- The board's other ended-case parts (the headline sentence "Uw aanvraag is toegekend", the decision download, the "afgerond op" notice).

## Rollback

Revert the commit; a block with `display: outcome` then renders the full case screen.
