## ADDED Requirements

### Requirement: The site header draws the portal's own logo (REQ-PCMS-LOGO-001)

When the serving portal has a `logo` that resolves (a published media item, an http(s) address or a
root-relative path), the site SHALL draw it as the header and navbar logo, over the logo its token set
draws. A portal without a logo SHALL render exactly as before.

#### Scenario: Mijn KVK shows its own logo
- **GIVEN** the portal `mijn-kvk` with theme `kvk` and the KVK logo
- **WHEN** a visitor opens the start page
- **THEN** the header shows the KVK logo, not the logo the token set draws

#### Scenario: A portal without a logo is unchanged
- **GIVEN** the portal `zuiddrecht` without a logo
- **WHEN** a visitor opens a page
- **THEN** the head carries no portal logo style and the header shows the set's logo
