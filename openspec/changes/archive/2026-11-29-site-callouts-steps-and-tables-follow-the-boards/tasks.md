# Tasks: site callouts, steps and tables follow the boards

- [x] 1. `nlAlert`: `action`, `kind: plain`, bold parts, warning and error mark; `alert.js`; meta fields.
- [x] 2. `nlList`: `display: numbered`; `stepLead()`.
- [x] 3. `nlTable`: `rowHeaders`.
- [x] 4. `tests/site-look/callouts-steps-tables.spec.mjs`; `widget-tokens` allow-list.
- [x] 5. Live check on :8092 (needs learniq's block declarations).
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, learniq and thematiq development, the po example set on the wilgenboom set, with learniq#2958's page on the stored `/praktisch/afwezig-melden`. Beside wilgenboom/Contentpagina: "Online melden" tinted with the primary button "Afwezig melden" and its chevron inside it; "Liever bellen?" as a white card with a hairline and "[telefoonnummer]" in bold; "Zo werkt het" as compact numbered steps in the primary colour with only the lead in bold ("Ziek?", "Langer ziek:", "Weer beter?"); the table's first column as bold row headers (four `th scope="row"`); the closing line as a warning callout with its triangle. vo, mbo and training declare `rowHeaders` only in that PR; their other moves wait for a pass beside their own boards.
