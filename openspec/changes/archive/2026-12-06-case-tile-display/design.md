# Design
- `caseSegments(card)` in cases.js is the testable part (states per step); the card only maps states to classes.
- The tag reuses `DataBadge`; a closed case takes the `success` tone on a tile (board: "Afgerond" in green).
- No blockLayout schema change: the display is a block key, so the register version stays.
