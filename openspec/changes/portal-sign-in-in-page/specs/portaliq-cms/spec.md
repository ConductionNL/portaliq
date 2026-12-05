## ADDED Requirements

### Requirement: The account way in may ask for its fields in the page

When a portal's `modeLabels.nextcloud.form` is `password`, the sign-in page SHALL draw the account
card with a user field, a password field, the card's button and the password reset link, and SHALL
post them to the instance's own sign-in with the instance's request token and the account route as
`redirect_url`. The portal app SHALL NOT receive the password. Without `form` the card SHALL keep its
one button.

#### Scenario: Fenna signs in on Mijn KVK
- **GIVEN** Fenna has an account on `mijn-kvk`
- **WHEN** she opens "Inloggen", fills "E-mailadres" and "Wachtwoord" on the card "Met je KVK-account" and presses "Inloggen"
- **THEN** the instance signs her in and she lands on her Mijn KVK overview without seeing the workplace login

#### Scenario: A wrong password
- **WHEN** a visitor sends a wrong password
- **THEN** the instance's own sign-in page says so, as it did before

### Requirement: The sign-in page may show ways in this instance does not offer

A portal MAY write `signInPage.unavailable` with a title, a text, a note and up to four buttons
(`{label, icon}`). The page SHALL draw them as a card whose buttons do nothing and are marked
`aria-disabled`. The modes the portal offers SHALL NOT change.

#### Scenario: DigiD on the demo
- **GIVEN** `mijn-kvk` shows "Inloggen met DigiD" and "Inloggen met eHerkenning" as not offered
- **WHEN** a visitor presses "Inloggen met DigiD"
- **THEN** nothing happens and the note under the buttons says the demo uses the KVK account

### Requirement: The sign-in page may carry blocks beside its cards

A portal MAY write `signInPage.blocks`: up to four blocks, each `inverse` or `card`, with a title, a
text, up to three buttons and one link, every address followable. The page SHALL draw them in a
column beside the cards with the staff line under them. With `ground: primary-light` the page SHALL
lie on the set's light primary band.

#### Scenario: Help beside the cards
- **GIVEN** `mijn-kvk` writes the blocks "Hulp bij inloggen" and "Nog geen account?"
- **WHEN** a visitor opens the sign-in page
- **THEN** both blocks stand beside the cards, and "Werk je bij KVK? Ga naar de werkplek" under them

#### Scenario: The page's own parts reach the page
- **GIVEN** a portal whose `signInPage` names `ground`, `unavailable`, `blocks` and `breadcrumb: false`
- **WHEN** a visitor opens its sign-in page
- **THEN** the page lies on the light band without a breadcrumb trail, with the card of ways not offered under the account card and the blocks beside the cards
