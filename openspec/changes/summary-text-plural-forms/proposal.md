# Summary texts with a singular and a plural form

## Why
The counted line under Mijn tickets read "{count} open, {waiting} wachten op jou" for every count, so one waiting ticket read "1 wachten op jou". The board draws "3 open, waarvan 1 wacht op jou".

## What changes
A `residentMenu.summaries.*.texts` entry may be `{one, other, by}` instead of a string. `one` is used when the count named by `by` (default `count`) is 1, `other` otherwise. A plain string reads as before. mijn-conduction uses the forms for its tickets line.

## Impact
Additive change to the portal schema (register 0.289.0, portal 0.169.0) and an app version bump. Story: ConductionNL/portaliq#6106.
