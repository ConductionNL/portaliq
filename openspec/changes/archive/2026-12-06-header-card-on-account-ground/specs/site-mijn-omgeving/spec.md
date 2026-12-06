## ADDED Requirements

### Requirement: On the account ground a one-block header stands on that ground
When the theme sets both `--nldesign-website-header-one-ground: on` and
`--nldesign-website-account-ground: on`, a signed-in page SHALL paint the account ground colour
on the site element, so the header is a block on the ground. The sign-in page and themes without
both opt-ins SHALL be unchanged.

#### Scenario: Mijn KVK's header is a white block on the grey page
- GIVEN the kvk set (both opt-ins on, ground #efefef)
- WHEN Fenna opens `/mijn` signed in
- THEN the site element is #efefef and the header a white block on it

#### Scenario: a set with only the account ground is unchanged
- GIVEN a set with `--nldesign-website-account-ground: on` only
- WHEN a resident opens `/mijn`
- THEN the site element keeps its background and only the main is grey
