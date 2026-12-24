# Overview lead with the reply time

## Why

Board conduction/PtHome opens the "Open tickets" card with one line: "3 open,
1 wacht op jou. Reactietijd deze maand: 1 uur 40." The overview drew
pipelinq's own lead for the tickets page instead ("3 open. 1 wacht op je
antwoord. Alles binnen de afgesproken tijd."), and no lead could say a reply
time: the mean time from opening to first answer had no source on the
overview. The side-column note on the tickets page already computes it
(`average`), so the number exists; only the lead could not say it.

## What changes

- A lead sentence MAY be an average sentence: `average` (`from` and `to`,
  two fields), an optional `since` (a field and the period `month`) and a
  `text` whose only place is `{average}`. The site fills it with the mean time
  between the two moments over the matching rows, written as the side-column
  notes write a duration ("1u 40"), and leaves the sentence out when no row
  holds both moments. `CollectionLeadKey` keeps it through the new
  `CollectionLeadAverage`; anything malformed is dropped.
- A declared overview `collection` block MAY carry its own `lead` (one lead or
  a list) and `leads` per language code. `PortalOverview` keeps them in a
  collection lead's shape; the site shows the block's lead in place of the
  collection's.
- mijn-conduction's "Open tickets" card leads with "3 open. 1 wacht op jou.
  Reactietijd deze maand: 1u 40." (and in English).
- Register 0.247.0, portal schema 0.130.0: `lead` and `leads` on an overview
  item. Additive.

## Impact

- Portal-level field on an installed portal: `portal.overview` (the laptop
  PUTs it until a site reload applies portal-level fields).
- No change for a collection block without `lead`.
