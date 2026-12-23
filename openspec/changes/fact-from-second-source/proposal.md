# A fact read from the newest row of a second collection

## Why

Board commonground/PtStart draws the card "Contract en facturen" with four
rows: Pakket, Per maand "€ 1.340,00 zonder btw", Laatste factuur
"december 2026" with a green "Betaald" chip, and Verwerkersovereenkomst
"getekend 3 mrt 2026". The card's own row is the contract (pipelinq
`clientContracts`); the latest invoice is a row of another app's collection
(shillinq `salesInvoices`). A facts widget could read one collection only, so
the invoice row was missing and the agreement read as a long date without
"getekend".

## What changes

- A fact MAY carry `from` (`{app, collection}`): it is read from the newest of
  the visitor's own rows of that collection (the row whose `field` is the
  greatest, the latest ISO day), through the same subject-scoped read. While
  that source is unknown or unreadable the fact draws nothing.
- A fact MAY carry `chip`, a field of the same row drawn as a data badge after
  the value: in the words of the collection's `fieldConfigs.<chip>.valueLabels`,
  else the value, in the tone `chipTones` gives the value, else neutral.
- A fact MAY carry `prefix` (per language in `prefixes`), written before a
  non-empty value, beside the existing `suffix`.
- `render` gains `month` ("december 2026") and `shortDate` ("3 mrt 2026").
- mijn-commonground's contract card follows the board: Pakket, Per maand with
  "zonder btw", Laatste factuur from shillinq `salesInvoices` with its state
  chip, Verwerkersovereenkomst "getekend <short day>".

No register change: a widget's props are site config, and the side-note
normaliser already keeps plain maps of strings in a fact entry.
