# On the account ground the one-block header stands on that ground

## Why
header-one-ground (#3853) moved the header colour to the header element, so the header is one white
block. But account-ground paints the grey on the main only: the header's parent (the site) stays
white, so the white header is no card there and compdiff still counts the board header
(0,0 1440x168) missing on kvk-PtHome, kvk-PtMessages and kvk-PtCompany (measured 6 Dec 15:49,
portaliq e565900, thematiq 57ead037). The boards draw the whole page grey with the header a white
block on it.

## What changes
- site-theme.css: when a set opts into both `--nldesign-website-header-one-ground: on` and
  `--nldesign-website-account-ground: on`, the site element takes `--nldesign-website-account-ground-color`
  on a signed-in page (a page with the own area, not the sign-in page).

## Impact
Opt-in, two style queries. A set with only one of the two, or neither, is unchanged. The header,
footer and main paint their own colours, so the picture a reader sees does not change; only the
ground behind the header becomes the account ground. Only the kvk set opts into both today.
