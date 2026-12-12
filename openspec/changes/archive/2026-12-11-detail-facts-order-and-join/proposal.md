# Proposal: detail-facts-order-and-join

## Why

Board rijkshuisstijl/PtCase draws 'Uw verzoek' on MijnOverheid (voorbeeld) as Onderwerp, Periode
('1 januari 2025 tot 1 november 2026'), Soort documenten, Ontvangen via, Behandeld door, Contact.
The site drew Periode van and Periode tot as two facts and Contact before Behandeld door, because a
case's portal facts render in the place of their field (helper-dossiq-3's 'Left', 11 Dec 04:09Z).

## What changes

- blockLayout `detail` entries take `fieldOrder` (fields, or `<field>:<label>` for one fact) and
  `joinFacts` (two to four facts read as one through a template, per language).
- `PortalBlockLayoutFacts` normalises both; `blockLayout.js` resolves them for the page language;
  `factList.js` joins and orders the card's entries; register 0.210.0, portal 0.94.0.
- MijnOverheid (voorbeeld) asks for the board's order and the Periode line.

## Impact

portaliq only, additive: without the keys a detail card is unchanged. Facts are addressed by the
label dossiq stores them under (its source-language title).
