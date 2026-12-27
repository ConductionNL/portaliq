# Proposal: credential-rotate-page

## Why

Board commonground/PtCredentialRotate draws the request to replace an access detail as a page of its
own: a breadcrumb, the item chosen, six reason cards, two urgency choices, a note with a warning not
to type a secret, who is told, and the buttons "Rotatie aanvragen" and "Annuleren". Beside it stands
an aside with the four steps that follow, what happens to the old value and what to do when it is
being misused. mijn-commonground has no such page: keepiq's `requestCredentialRotation` can only be
reached through a row button. Part of portaliq#5382, the twin of mijn-conduction (portaliq#5234).

## What changes

- A page `/toegangsgegevens/roteren` in `lib/Settings/sites/mijn-commonground.json` (nl and en),
  built from generic blocks only (ADR-109, ADR-017): heading with eyebrow, an action form for
  keepiq's `requestCredentialRotation` (`itemId`, `reason`, `urgency`, `note`, `notify`), and an
  aside made of the existing steps, note and link blocks.
- A generic action-form block: it renders the declared fields of one app action as cards (a
  choice field as radio cards with a label and a hint, a text field as a textarea with a warning,
  a multi-choice as checkboxes), posts to the app's action through the existing forward, and shows
  the app's refusals under the field they name. It is configuration over the field list the action
  declares, never a page for one action.
- The breadcrumb and the Cancel link return to the access details page.

## Design notes (found while reading the code, 27 Dec 2026)

- keepiq declares `requestCredentialRotation` as an endpoint **row** action (`rowField: itemId`,
  fields `itemId`, `reason`, `urgency`, `note`, `notify`, `minTrust: substantial`), not a create
  action, so the existing `contactForm` block (create actions only, drawn by `SchemaForm`) cannot be
  reused as it is.
- The row-action dialog (portal-row-action-inputs REQ-RAI-001) already collects declared fields
  with `fieldConfigs`. The new block reuses that field handling and the trust step and differs only
  in being a page: the row is chosen in the form (a select over the visitor's `credentialHandovers`)
  or preselected from the route.
- Reason and urgency need a radio-card presentation with a hint line per option, so a field config
  gains an optional `hint` per option.

## Out of scope

The Phone board is not drawn for this page; at 390 px the two columns stack, aside below the form.
The rotation itself, its audit and the notices stay keepiq's.
