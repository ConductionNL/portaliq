# The sign-in page may keep its own edge, and a band may be drawn edge to edge

## Why
compdiff 20261206-0730 on the KvK boards:
- kvk-PtStart: the band "Inloggen bij Mijn KVK" is a 1260px column whose ground reaches the viewport edge by a spread shadow. The board draws a 1440px band with its rows 114px in, so compdiff reads a 1640px border, a width of 1260 and a title inset of 24 (board 114).
- kvk-PtSignIn: the sign-in page takes the signed-in pages' content inset (24px) and their top room (24px), so the title sits at x 138, y 239 and the cards are 676 wide (board x 114, y 216, 724).

## What changes
- Optional tokens `--nldesign-website-account-signin-inset` and `--nldesign-website-account-signin-padding-block-start`: the sign-in page's room inside the own area, each falling back to the signed-in content's token, so nothing changes unset.
- Opt-in `--nldesign-website-band-full-bleed: on` (a style query): rows on a band draw the band itself edge to edge, the room inside it being the page gutter or half of what the page column leaves plus the gutter, whichever is more. Without it the band keeps the spread shadow.

## Impact
CSS only (`css/site-theme.css`). Sets that name none of the tokens render as before. thematiq's kvk set opts in.
