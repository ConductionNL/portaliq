# Proposal: binding-stamps-values-from-the-account

## Why

A signed-in business files a change for its own registration. The form must
not ask for its registration number (the visitor could type another one), and
the case still needs it so the clerk's last step updates the right
organisation. The account already holds it in its claims.

## What

- `portalFormBinding.destination.fromAccount`: a map of destination property to
  a dotted path in the signed-in account (`claims.portaliq.kvkNumber`).
- `DestinationIntake::submit` reads the account by its subjectRef and adds the
  values to the destination's fixed values, on the server. Nothing is stamped
  for an anonymous visitor or a path the account does not hold.
- KVK configures it: example set `kvk` (lib/Settings/example-sets/kvk.json) with
  the buildiq form "Verhuizing doorgeven" and its binding on portal `mijn-kvk`
  at `/verhuizing-doorgeven` into a dossiq `kvk-verhuizing` case; the site
  `mijn-kvk` gets that page and its start task "Wijziging doorgeven" points to it.

Generic: any portal and destination can stamp any account value.
