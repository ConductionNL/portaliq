# Proposal: block buttons may take the set's height

## Why
The buttons inside a block (a toned note on a content page, a block beside the sign-in cards) are 44px high, fixed in the component. Board kvk/PtStart and kvk/PtSignIn draw them 48 high (44px content and a 2px edge); compdiff flags "Bel of chat" 48 vs 44 on both boards.

## What changes
- A generic token `--nldesign-website-block-button-height` sets the height of a toned note's buttons and of a sign-in block's buttons.
- Without it both stay 44px, so every other set and demo is unchanged.
- The kvk set (thematiq) sets it to 48px.
