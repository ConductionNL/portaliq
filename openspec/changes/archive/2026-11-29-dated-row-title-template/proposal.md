---
kind: code
---

# Proposal: dated-row-title-template

## Why

learniq's placement page lists the student's supervisors as dated rows (`display: rows`) titled by `givenName` and `familyName`. A dated row joins its title fields with a dot, so the trainer read "Petra · Bakker" where the board says "Petra Bakker" (learniq board-data-the-schemas-lacked T5, 29 Nov 2026). A tasks block can already be titled by a sentence with fields (`titleTemplate`); a dated row could not.

## What changes

- A `display: rows` block MAY declare `titleTemplate`, kept by the same rule as a task's (a sentence of at most 200 characters whose names the collection projects). The row is then titled by the sentence filled from the row; when a name has no value the row falls back to its title fields joined by a dot.

## Impact

- `lib/Contribution/DisplayKeys.php`, `src/site/components/mijn/displays.js`.
- learniq titles "Je begeleiders" `{givenName} {familyName}` (same day).
