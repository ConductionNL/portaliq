# Proposal: own-area page titles may take their own line height

## Why
A resident page's own title (Berichten, Mijn gegevens, Machtigingen, Mijn zaken) stands on the page title's line height, which a set tunes for the 44px public page titles. Board kvk/PtMessages and kvk/PtCompany draw these titles 36/43.2, as the greeting on kvk/PtHome; live they stand on the 52px page title line, so compdiff flags lineHeight 52 vs 43.2 and titleY 220 vs 216 (the extra half leading).

## What changes
- A generic token `--nldesign-website-account-title-line-height` sets the line height of the own area's page titles.
- Without it they fall back to `--nldesign-website-page-title-line-height` and then the heading's own, as today.
- The kvk set (thematiq) sets it to 43.2px.
