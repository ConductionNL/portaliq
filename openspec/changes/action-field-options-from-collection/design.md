# Design: action-field-options-from-collection

## Decisions
- **Server-side resolution.** The form declaration portaliq serves already passes through the contribution
  normaliser per subject. Resolving `optionsFrom` there reuses the collection read and its scope claim, so the
  browser never asks for a collection it would not otherwise read, and the submit check has the same list.
- **Generic shape, named by what it does.** `optionsFrom` names an app, a collection and two row fields; nothing
  in portaliq knows environments or apps. The dependent list (`list` + `dependsOn`) covers "the apps of the
  chosen environment" without a second request: the rows carry their list already.
- **Fail-open to text, fail-closed on submit.** An unavailable source leaves the field as free text (today's
  behaviour); a value outside the offered options is refused, so `optionsFrom` cannot be used to write a
  reference the subject may not see.
- **Extras stay per language** (`labels`), so "Anders" / "Other" and "N.v.t." / "Not applicable" read right in
  both portal languages.
