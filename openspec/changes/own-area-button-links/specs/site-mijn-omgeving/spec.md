## ADDED Requirements

### Requirement: An own-area button link takes the own-area button measures
A Utrecht button link (`utrecht-button-link--primary-action` or `--secondary-action`) inside the
own area SHALL read the same optional tokens as an own-area button: `--nldesign-website-account-button-color`,
`-radius`, `-min-height`, `-padding-inline`, `-padding-block`, and under
`--nldesign-website-account-button-plain: on` its `-border-width` and `-font-weight`.
A token that is not set SHALL leave the button link as `@utrecht/button-link-css` draws it.

#### Scenario: "Naar de zaak" in Mijn KVK is drawn like the other own-area buttons
- GIVEN the kvk token set (button colour #aa418c, radius 0, min height 48px, inline padding 24px, plain face on)
- WHEN Fenna opens "Bevestiging van je inschrijving" in Berichten
- THEN "Naar de zaak" is outlined 2px in #aa418c, square, weight 500, 24px inline padding

#### Scenario: a theme without the tokens is unchanged
- GIVEN a theme that sets none of the own-area button tokens
- WHEN a resident opens a message with "Ga naar je zaak"
- THEN the button link is drawn as before
