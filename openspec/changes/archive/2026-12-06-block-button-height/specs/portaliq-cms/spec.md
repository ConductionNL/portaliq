## ADDED Requirements

### Requirement: Block buttons take the set's block button height
The buttons of a toned note and of a sign-in page block SHALL be as high as `--nldesign-website-block-button-height`, edge included, and 44px when the set does not set it.

#### Scenario: Mijn KVK's help block
- GIVEN the kvk set with `--nldesign-website-block-button-height: 48px`
- WHEN a visitor opens Mijn KVK's start page or sign-in page
- THEN "Veelgestelde vragen" and "Bel of chat" in the help block are 48px high

#### Scenario: A set without the token
- GIVEN a set that does not set `--nldesign-website-block-button-height`
- WHEN a visitor opens a page with a toned note or sign-in blocks
- THEN their buttons are 44px high, as before
