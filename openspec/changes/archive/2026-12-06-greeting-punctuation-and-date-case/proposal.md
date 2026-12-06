# A portal may word the greeting without a comma and the date in lower case

## Why
Board kvk/PtHome opens Mijn KVK with "donderdag 3 december 2026" over "Goedemorgen Fenna". The greeting block always writes "Goedemorgen, Fenna" and capitalises the date, so compdiff 20261206-0254 flags the heading text.

## What changes
- Portal keys `greetingComma` (boolean, default true) and `greetingDateCapitalised` (boolean, default true). Register 0.180.0, portal 0.72.0. Additive.
- `greetingFor` takes `{ comma }`; `dateLineOf` writes the date line.
- mijn-kvk sets both to false. Every other portal keeps today's words.
