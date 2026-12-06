# The own area takes the website's measures for its content edge and buttons

## Why
The board kvk/PtHome sets the signed-in Mijn KVK content 24 px inside the header's 1212 px container
(left edge x 138, the header logo at x 114), and draws its buttons in the KVK action colour #aa418c,
square, 48 px high: the primary filled, the secondary outlined. The live overview starts at x 114 and
draws the workplace's petrol buttons with an 8 px radius. The header tab bar also shows a seventh entry,
"Mijn zaken en verzoeken" (the shell's own cases group: access to cases and dossiq's resident pages),
which the board does not have.

## What changes
- Generic (css/site-theme.css): the own area (`.pq-account`) reads five optional website tokens:
  `--nldesign-website-account-content-inset` (inline inset of the content column),
  `--nldesign-website-account-button-color` (primary fill and border, secondary border and text),
  `--nldesign-website-account-button-radius`, `--nldesign-website-account-button-min-height` and
  `--nldesign-website-account-button-padding-inline`. Each falls back to today's value, so a theme
  that sets none of them is unchanged (Zuiddrecht, Zuidwaard, Lindenmark, the ministry).
- KVK configuration: the kvk token set in thematiq sets the five tokens (separate thematiq PR);
  `lib/Settings/sites/mijn-kvk.json` leaves `access`, `dossiq:mijnZaken`, `dossiq:verzoeken`,
  `dossiq:lopendeZaken`, `dossiq:sharedCases` and `dossiq:berichten` out of the menu. The pages stay
  reachable by their address.
