# A fact may add a second value

## Why
Board commonground/PtStart draws the package in "Contract en facturen" as
"Pakket  Gemeente, 420 licenties": the contract's package and, behind a comma,
the number of licences. The licences are `contractedSeats` on the client's
shillinq subscription, not a field of the pipelinq contract the card reads.
The own-facts widget (`nlOwnFacts`) could read one value per fact, from the
card's row or from a second collection, so the count could not stand beside
the package.

## What changes
- A fact of `nlOwnFacts` may declare `and`: a second value written after its
  own, behind a comma. `and` names a `field`, optional words around it
  (`prefix`/`prefixes`, `suffix`/`suffixes`) and an optional `from`
  (`{app, collection}`). With `from` the value is read from the newest of the
  visitor's rows of that collection, without it from the fact's own row. An
  empty second value adds nothing.
- mijn-commonground's "Contract en facturen" card writes the seats of the
  subscription after the package: "<package>, 420 licenties" (English
  "licences").

## Out of scope
- The package's own words. The seeded contract is titled
  "commonground.nu, pakket Gemeente" where both boards draw "Gemeente"; that
  is example data in pipelinq, followed up in its own story.
- The Documenten block of PtInvoices, which has no source yet.
