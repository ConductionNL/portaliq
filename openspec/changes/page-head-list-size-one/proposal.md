# Proposal: page-head-list-size-one

## Why

The environment lede on mijn-conduction counts the client's apps (page-head-list-sizes).
With one app it read "Nextcloud 31.0.4 met één apps van Conduction.": the number is
right and the noun is plural. Story ConductionNL/portaliq#5085, board conduction/PtEnvironment.

## What changes

- A `sizes` rule may name `asOne`: the placeholder a list of exactly one item fills
  instead of `as`, so a site can write a singular sentence as its own alternative.
- A filled template (`filledEyebrow`, `filledTitle`, `filledLede`) keeps up to four
  alternatives instead of three, room for the singular sentence.
- mijn-conduction's environment lede reads "met één app van Conduction" (en "with one app of Conduction").
- Register 0.246.0, portal schema 0.129.0 (above 0.245.0 / 0.128.0 that open PRs claim).

## Portal-level fields on an installed portal

`pageHeads` of mijn-conduction (`stackiq:clientEnvironments`): a site reload does not
apply it, so it is PUT by hand after the release.
