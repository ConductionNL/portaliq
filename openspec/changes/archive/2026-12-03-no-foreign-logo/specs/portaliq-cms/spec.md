## ADDED Requirements

### Requirement: A portal shows its set's logo or none, never another organisation's (REQ-NFL-001)

With a resolved set, the site SHALL draw the header and navbar logo from the set's logo file and
the footer logo from the set's light logo, else its logo file. When the set ships no logo file,
the site SHALL draw no logo, whatever image the set's token file declares for those roles. The
portal's own token overrides and its own logo SHALL still take precedence.

#### Scenario: A set whose token file carries another organisation's logo
- **GIVEN** a portal wearing `kvk`, which ships no logo file and declares the VNG mark as its header image
- **WHEN** a visitor opens the portal
- **THEN** the header shows no logo and the portal's name stands in its place

#### Scenario: A set with its own logo file
- **GIVEN** a portal wearing `zuiddrecht`
- **THEN** the header shows `zuiddrecht.svg` and the footer `zuiddrecht-dark.svg`
