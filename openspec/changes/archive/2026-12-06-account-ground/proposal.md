# Proposal: account-ground

## Why

The four signed-in boards of kvk (PtHome, PtStatus, PtMessages, PtCompany) draw the page between the
header and the footer on a light grey ground (#efefef), with the cards white on it. The live
signed-in pages stay on the page's own white, so compdiff reads every card edge and the page ground
as different. Nothing in portaliq lets a set give the own area a ground of its own.

## What changes

- An opt-in `--nldesign-website-account-ground: on` (style query) with the colour `--nldesign-website-account-ground-color`: when a set opts in, the main of a
  signed-in page (the own area, not its sign-in page) is painted in that colour from edge to edge,
  down to the footer. A set that does not opt in keeps its main exactly as it was.
- The cards on that ground keep or take a white face through the existing card tokens.

## Impact

portaliq `css/site-theme.css` only. thematiq's kvk set sets the token (#efefef) in a follow-up.
