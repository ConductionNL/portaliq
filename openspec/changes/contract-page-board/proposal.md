# Contract page as board PtContractSign draws it

## Why

Board conduction/PtContractSign opens a contract with a head (breadcrumb Documenten / Contracten / the
contract number, the status, who prepared it and when), a document panel, "In het kort" with the
terms and "Wie tekent" with each signer's state. Mijn Conduction opened a contract on the generic
record page with none of this. pipelinq now keeps the terms and signers on the contract itself
(pipelinq#5672), so the page can read every value from the contract's own data.

## What changes

- mijn-conduction declares a record head for `clientContracts`: the trail Documenten / Contracten /
  `{contractNumber}`, the status as a badge and "Opgesteld door {preparedByName} op {preparedAt}".
- mijn-conduction declares a detail block "In het kort" for `clientContracts`: term, response time,
  availability, price per month and payment term, in the board's order, in Dutch and English.
- A side-column note filled from the open record (`fromRecord`) may draw live widgets, and an own-facts
  widget placed there with `ofOpenRecord` reads the record open on the page, not the first row.
- mijn-conduction declares the note "Het contract" (the page count of the open contract) and the note "Wie tekent" for `clientContracts`: each signer with their state.
- A fact of the own-facts widget that draws a list may name `itemState`: the item field written in
  the words of the fact's `valueLabels`, so each signer reads "Getekend" or "Wacht op handtekening".

## Not in this change

The sign form and the refusal (their own story). The contract note carries the link "Download pdf" to the contract documents; a button inside a
document panel that previews the pages is not drawn here.

## Installed portals

`recordHeads` and `blockLayout` are portal-level fields: a site reload does not apply them. On an
installed mijn-conduction, PUT the two new entries from `lib/Settings/sites/mijn-conduction.json`.
