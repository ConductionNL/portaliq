## 1. Build
- [x] 1.1 `blockValueLabelsIn` reads a word per language
- [x] 1.2 `supportBlockOf` reads `support.translations` for the page language
- [x] 1.3 The register schema declares both; mijn-commonground words its tickets block and support line in English
- [x] 1.4 Node tests for both

## 2. Check
- [ ] 2.1 Render the tickets page signed in at 1440 px in English and Dutch and compare
  (31 Dec 2026, local stack, `lang=en`: the head, tabs, side cards and outage line are English; the summary sentence "4 open. 1 wacht op je antwoord. 1 ticket buiten de afgesproken tijd." and the chips "Wacht op je reactie", "In behandeling", "Ontvangen" stay Dutch. The sentence comes from pipelinq's PortalClientCollections and pipelinq on this stack is a build of 20 Dec 2026, older than pipelinq#5568 (24 Dec) and #5718 (26 Dec), so this is checked again on a stack with current pipelinq before it counts as a defect.)
