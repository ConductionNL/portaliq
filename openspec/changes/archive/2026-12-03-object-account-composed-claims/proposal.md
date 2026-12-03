# Proposal: object-account-composed-claims

## Why

Board kvk/PtOverview draws Mijn KVK's card "Je organisatie" with Vestiging "Polderweg 5, 8021 PD Zwolle",
Activiteit "81301 Hoveniers" and Vennoten "Gerrit van Dijk, Mila van Dijk". An account for a register object
(REQ-PIS-OBJ-001) copies claims off the object by dotted path, one scalar each, so none of those three could be
made from dossiq's kvkCompany record (an address block, a list of activity codes, a list of officers). Only Naam
and KVK-nummer showed (helper-portaliq-3, 3 Dec 2026).

## What changes

- A `claimFields` entry may be a template with `{path}` placeholders; empty parts leave no stray separator.
- A path with `*` (`officers.*.name`), or `{ path, where?, join? }`, reads every item of a list, keeps those whose
  fields equal `where`, and joins them (", " by default).
- A plain path reads as before.
