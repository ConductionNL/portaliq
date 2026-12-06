## ADDED Requirements

### Requirement: The footer's brand column and text may take the set's measures
The footer MUST read `--nldesign-website-footer-name-size` for the portal name under its logo (0 keeps it for screen readers only) `--nldesign-website-footer-legal-gutter` for the bottom band's room and `--nldesign-website-footer-cta-min-height`, `-cta-padding-block` and `-cta-font-weight` for the brand column's button, each falling back to today's value. The description, contact lines, links and bottom line MUST take the `--nldesign-website-footer-*` font tokens only when the set sets `--nldesign-website-footer-text: on`.

#### Scenario: The kvk set
- GIVEN the kvk token set with name size 0, text on, description weight 300, contact 15px 300, links 15px, legal weight 300 and legal gutter 48px
- WHEN a visitor opens Mijn KVK
- THEN the footer shows no "Mijn KVK" under the logo
- AND the line "Vraag over je inschrijving ..." starts in the row of "Telefoon: 088 000 0000 (voorbeeldnummer)"
- AND the bottom line starts at x 138 on a 1440px screen
- AND "Contact en openingstijden" is 48px high in weight 500

#### Scenario: A set without the tokens
- GIVEN the zuiddrecht set
- WHEN a resident opens the portal
- THEN the footer renders as before
