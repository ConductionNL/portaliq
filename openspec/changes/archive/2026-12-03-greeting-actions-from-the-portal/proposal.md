# Proposal: greeting-actions-from-the-portal

## Why

Board rijkshuisstijl/PtOverview (design-system #1320) opens the ministry citizen portal's overview
with the greeting and, at its right, two buttons: "Iets aanvragen of melden" (to the Woo request
form, board PtForm) and "Uw gegevens bekijken". The greeting block is declared by the app's
contribution (dossiq), so it carries no button for one portal; the buttons are the portal's choice,
like the line under the greeting (greeting-line-names-the-account).

## What changes

- **Portal option `greetingActions`** (portal 0.39.0, register 0.141.0): at most two buttons, each
  a `label`, an in-site `route` and optionally `labels` per language. Served in the site shell,
  well formed only; an entry without a label or with a route that is not an in-site path is left out.
- **Greeting block**: without an action of its own, draws the portal's buttons, the first as the
  primary action, a second as the secondary one, the label in the page language.
- **Example site `mijnoverheid-voorbeeld`**: "Iets aanvragen of melden" → `/woo-verzoek-indienen`,
  "Uw gegevens bekijken" → `/mijn/details`, both with an English label.

## Impact

Generic: any portal. Default unchanged: a portal without `greetingActions` draws what it drew, and a
greeting block that carries its own action keeps it.
