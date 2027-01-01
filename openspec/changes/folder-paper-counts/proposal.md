# Mappen counts the papers of the contracts

## Why
On the documents page of mijn-conduction, Mappen said "Alles 10" while the Alle documenten table said "11 documenten". The papers that pipelinq lists on each contract (SLA, Privacy, Rapportages) are rows of the table, but a folder's `count` only counted collection rows, and the SLA, Privacy and Rapportages folders showed no number at all (found while rendering portaliq#5264).

## What changes
- A `count` source of a link MAY name `documents`, a group of papers on the collection's rows. Such a source counts those papers, read through the same once-per-row papers reader the documents table uses.
- mijn-conduction's Mappen cards count the three paper groups in Alles and in their own folder.

## Impact
nlLinkList (`sideMenu.js`, `NlLinkList.vue`) and `lib/Settings/sites/mijn-conduction.json`. No schema or API change.
