# Tasks: credential-rotate-page

- [x] 1.1 A generic action-form block (the contact form block now also draws an endpoint action and forwards it; the item and radio-card presentation is still open): choice, text and multi-choice cards from the action's declared fields, posted through the forward, refusals under the field.
- [x] 1.2 No new block: the page reuses the existing `contactForm` block, which is already in the widget catalogue, its labels and its editor entry. The block also reads fields from the page address (`fromQuery`, for the item the link names).
- [x] 1.3 Node spec for the block: the fields shown, what is posted, a refusal under a field.
- [x] 2.1 mijn-commonground page `/toegangsgegevens/roteren` (nl and en) with the form and the aside (steps, old value, misuse).
- [x] 2.2 Point the access details page at it.
- [ ] 2.3 (needs the reference stack, which this sandbox lacks) Render check signed in at 1440 and 390 against board commonground/PtCredentialRotate.
- [x] 2.4 The item, reason and urgency choices come from keepiq's own action declaration (`fieldConfigs.itemId.optionsFrom` over credentialHandovers, `optionsProviders` for reason and urgency; keepiq PR 2701), drawn as choice cards by the generic form. No site-file change is needed.
