## ADDED Requirements

### Requirement: Own-area page titles take the set's own-area title line
A resident page's own title SHALL stand on `--nldesign-website-account-title-line-height` when the set sets it, and on the page title's line height otherwise.

#### Scenario: Mijn KVK's Berichten
- GIVEN the kvk set with `--nldesign-website-account-title-line-height: 43.2px`
- WHEN Fenna opens Berichten in Mijn KVK
- THEN the title "Berichten" is 36px on a 43.2px line, 216px from the top of the page

#### Scenario: A set without the token
- GIVEN a set that does not set `--nldesign-website-account-title-line-height`
- WHEN a resident opens Mijn zaken
- THEN its title stands on the page title's line height, as before
