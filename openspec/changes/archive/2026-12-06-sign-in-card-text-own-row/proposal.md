# Proposal: a sign-in card's line may be its own row

## Why
On a sign-in page with blocks, a card without a mark already draws its title and its line as the card's own rows (`display: contents` on the head). In the document the line still sits inside the title's block, so a reader of the structure (compdiff on board kvk-PtSignIn) takes the line for part of the title and measures the gap to the first field (56.5) instead of to the line (14).

## What changes
- On a page with blocks, a card without a mark renders its line after the card's head instead of inside the title's block.
- Nothing changes visually: the head was `display: contents` there and the card has no gap, so the line keeps its place.
- Pages without blocks, and cards with a mark, keep today's document.
