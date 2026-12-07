# The Mijn KVK case lead says what the status means

## Why
Board kvk/PtStatus opens the case with a two-line lead that says where the case stands. The mijn-kvk head intro
only says when the case was received and when the applicant hears back: one line, so the head card measures a
subtitle where the board has a lead (compdiff: content inset 55 vs 29, gap below title 68 vs 12).

## What changes
Configuration only. The mijn-kvk `recordHeads` intro ends with `{statusPublicDescription}` (nl and en). Dossiq
fills that field from the status type's public description (dossiq#8676 gives the first-registration statuses
one). A sentence whose field is empty is left out, so a case whose status has no public description reads exactly
as before.

No code changes; no other portal changes (Zuiddrecht's portal does not use this file).
