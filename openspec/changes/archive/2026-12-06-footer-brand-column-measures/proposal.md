# The footer's brand column and text may take the set's measures

## Why
On every Mijn KVK board (kvk-PtStart, PtSignIn, PtHome, PtMessages, PtCompany) compdiff flags the footer: the board's brand column has no portal name under the logo, a 116x32 logo and a light 17px line, so that line starts in the footer's first row beside the contact lines (first row inset 114); live shows "Mijn KVK" under a 96x26 logo, which pushes the line down (first row inset 566). The board also sets the contact lines and links in 15px, the contact lines and the bottom line light, and the bottom line 24px inside the 1212px column (x 138, live 114).

## What changes
- `--nldesign-website-footer-name-size` (em): the size the footer's portal name may take under the logo; 0 keeps it for screen readers only. Falls back to `--thematiq-logo-text-font-size`, as today.
- `--nldesign-website-footer-legal-gutter`: the bottom band's room inside its column, falling back to the page gutter.
- `--nldesign-website-footer-cta-min-height` (46px), `-cta-padding-block` (the Utrecht button padding) and `-cta-font-weight` (600): the brand column's button (board: 48 high, no vertical padding, 500).
- Only where a set sets `--nldesign-website-footer-text: on` (a style query): `--nldesign-website-footer-description-font-weight`, `-contact-font-size`, `-contact-font-weight`, `-link-font-size`, `-legal-font-weight`.

## Impact
CSS only. A set that names none of the tokens renders as before, so Zuiddrecht and the other portals are unchanged. The footer logo's own size is a thematiq token (`--nldesign-website-footer-logo-width/-height`).
