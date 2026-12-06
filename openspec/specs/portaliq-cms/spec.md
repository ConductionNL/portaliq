# portaliq-cms Specification

## Purpose
The portal site's content and chrome as the CMS serves them: the portal's logo, its header and footer, and the blocks an example site carries.

## Requirements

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

### Requirement: The Mijn KVK example site carries the designed footer

The `mijn-kvk` example site SHALL write the footer of board kvk/PtFooter: a brand column with its line
and the button "Contact en openingstijden", the contact column with three lines, the menus "Snel naar" and
"Over deze website", and the demo line in the bottom band.

#### Scenario: A visitor reads the footer
- **WHEN** a visitor opens any page of `mijn-kvk`
- **THEN** the footer shows "Contact", "Snel naar" and "Over deze website" beside the brand column

### Requirement: A portal may name its own light logo for the footer

A portal MAY name `logoInverse` (a media item or an address); the site SHALL draw it as the footer's
logo on the dark band, after the set's light logo. An example site MAY name it as `logoInverseAsset`, a
path under the app's `img/`, which the installer turns into the address. Without it the footer SHALL keep
the set's light logo.

#### Scenario: The white KVK mark on the petrol footer
- **GIVEN** `mijn-kvk` names `logoInverseAsset: example-sites/kvk-logo-light.svg`
- **WHEN** a visitor opens any page
- **THEN** the footer's brand column shows the white KVK mark

#### Scenario: Column titles in the body face
- **GIVEN** a portal with the lockup header on a set naming `--nldesign-website-footer-heading-font-family` and `-font-size`
- **WHEN** a visitor opens any page
- **THEN** the footer's column titles ("Contact", "Snel naar") take that face and size, and the columns start `--nldesign-website-footer-padding-block-start` under the stripe

### Requirement: A list may mark each line with a tick

An `nlList` with `display: checks` SHALL draw each line with a tick in the primary colour before
it and no bullet. Without it the list SHALL render as before.

#### Scenario: A start page lists what waits after signing in
- **GIVEN** a page with an `nlList` of three lines and `display: checks`
- **WHEN** a visitor opens the page
- **THEN** each line shows a tick before its text and no bullet

### Requirement: A task list may draw each task as a tile with a line of text

An `nlQuickTasks` with `look: tiles` SHALL draw each task as a tile of its own: its name and a
chevron on one line and the task's `text`, when given, under it, on the set's card line and corner
tokens. With `look: list` (the default) the list SHALL render as before and ignore `text`.

#### Scenario: Six tasks as tiles
- **GIVEN** a task list with `look: tiles`, three columns and six tasks that each carry a `text`
- **WHEN** a visitor opens the page
- **THEN** six tiles show in two rows of three, each a single link with its name, a chevron and its text

### Requirement: A note may stand on a ground with buttons

An `nlNote` with `tone: subtle` or `tone: inverse` SHALL draw a block on the set's subtle ground or
its primary colour, its heading a level-2 heading, its text under it and up to three `buttons`
(`{label, href}`) under the text: outlined in the action colour on the subtle ground, a ghost button
in the text colour on the primary colour. A button without a label or a usable address SHALL be left
out. Without a `tone` the note SHALL render as the plain note it was.

#### Scenario: A help block on the primary colour
- **GIVEN** a note with `tone: inverse`, the heading "Hulp nodig?" and two buttons
- **WHEN** a visitor opens the page
- **THEN** the block shows on the primary colour with its heading, its text and two ghost buttons

### Requirement: The sign-in card's note may end in a link

An `nlSignIn` card MAY carry `noteLink` (`{label, href}`): a link after the note's text. A set MAY
name the card's padding, the gap between its parts and a rule above the note as tokens; a set that
names none keeps the card as it was.

#### Scenario: The note leads to how an account is made
- **GIVEN** a sign-in card with a note and `noteLink` "Lees hoe dat werkt"
- **WHEN** a visitor opens the page
- **THEN** the note ends in the link "Lees hoe dat werkt"

### Requirement: A set may name the band's room and the grid's gaps

The site SHALL read the room above and under rows on a band, the gap between grid cells and the
gap in a stack of cells from set tokens, with 40px, 8px and 1rem as the defaults.

#### Scenario: A set without the tokens
- **GIVEN** a portal whose set names none of these tokens
- **WHEN** a visitor opens a page with rows on a band
- **THEN** the band keeps 40px above and under its rows and the cells keep their gaps

### Requirement: A link may carry a chevron before its text

An `nlLink` with `chevron: true` SHALL draw a small chevron in the link's colour before its text.
Without it the link SHALL render as before.

#### Scenario: A start page's "read more" link
- **GIVEN** a page with an `nlLink` "Lees meer over Mijn KVK" and `chevron: true`
- **WHEN** a visitor opens the page
- **THEN** a chevron shows before the link's text, in the link's colour

### Requirement: A page's lead takes the set's website measures

A paragraph block's lead SHALL read the set's website lead tokens (size, weight, line, width)
before its Utrecht lead tokens, so a set that names both shows its website lead on the site. A set
that names no website lead token SHALL keep the Utrecht lead.

#### Scenario: Mijn KVK's start page lead
- **GIVEN** the kvk set, which names an 18px light website lead at most 600px wide and a 20px Utrecht lead
- **WHEN** a visitor opens the Mijn KVK start page
- **THEN** the lead is 18px, light and at most 600px wide

### Requirement: A set may size the start page's headings and colour its sign-in button

The site SHALL draw an `nlHeading` at level 1 at `--nldesign-website-heading-1-font-size`, the tiles
look's heading at `--nldesign-website-heading-2-font-size`, a list of checks in
`--nldesign-website-color-text` and the outline sign-in card's primary button in
`--nldesign-website-signin-button-color`, each only when the set names the token.

#### Scenario: KVK's start page
- **GIVEN** the `mijn-kvk` portal on the kvk set
- **WHEN** a visitor opens the start page
- **THEN** "Inloggen bij Mijn KVK" is 44px, each task name 20px and the "Inloggen" button purple

#### Scenario: A set without the tokens
- **GIVEN** a portal on a set that names none of these tokens
- **WHEN** a visitor opens its start page
- **THEN** the headings, the list and the button look as before

### Requirement: The account way in may ask for its fields in the page

When a portal's `modeLabels.nextcloud.form` is `password`, the sign-in page SHALL draw the account
card with a user field, a password field, the card's button and the password reset link, and SHALL
post them to the instance's own sign-in with the instance's request token and the account route as
`redirect_url`. The portal app SHALL NOT receive the password. Without `form` the card SHALL keep its
one button.

The request token MUST be one the platform has stored in the visitor's session, read from the
platform's own sign-in page, with the platform's token route as the fallback. The site page MUST let
the browser name its origin on that post (`<meta name="referrer" content="same-origin">`, as the
platform's own sign-in page does), because the platform refuses a sign-in whose Origin is not one of
its trusted domains.

#### Scenario: Fenna signs in on Mijn KVK
- **GIVEN** Fenna has an account on `mijn-kvk`
- **WHEN** she opens "Inloggen", fills "E-mailadres" and "Wachtwoord" on the card "Met je KVK-account" and presses "Inloggen"
- **THEN** the instance signs her in and she lands on her Mijn KVK overview without seeing the workplace login

#### Scenario: A visitor without a session signs in
- **GIVEN** a visitor who opened the portal and nothing else on the instance
- **WHEN** they fill a working e-mail address and password and press "Inloggen"
- **THEN** the platform signs them in and sends them through the account route back to the portal
- **AND** the post carries the site's own origin, not `null`
- **AND** they do not see the platform's own sign-in page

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

### Requirement: A sign-in card's line is its own row beside blocks
On a sign-in page that carries blocks, a card without a mark SHALL render its line after the card's head, as the card's own row. Elsewhere the line SHALL stay inside the title's block.

#### Scenario: Mijn KVK's account card
- GIVEN mijn-kvk's sign-in page with blocks and the card "Met je KVK-account" without a mark
- WHEN a visitor opens /mijn
- THEN the line "Voor ondernemers die van KVK een account kregen bij hun inschrijving." is a sibling after the card's head
- AND it stands 14px under the title, as before

#### Scenario: A page without blocks
- GIVEN a sign-in page without blocks
- WHEN a visitor opens it
- THEN each card's line stays inside the title's block, as before

### Requirement: The sign-in page may keep its own edge
The site SHALL read the sign-in page's inline room and top room inside the own area from `--nldesign-website-account-signin-inset` and `--nldesign-website-account-signin-padding-block-start`, each falling back to the signed-in content's token.

#### Scenario: Mijn KVK's sign-in page on the header column
- GIVEN the kvk set with the signed-in content inset 24 and the sign-in inset 0 and top room 0
- WHEN a visitor opens /mijn without a session
- THEN the title "Inloggen bij Mijn KVK" starts at x 114 on a 1440px screen
- AND Fenna's overview, once she is signed in, still starts at x 138

#### Scenario: A set without the tokens
- GIVEN a set that names neither token
- WHEN a visitor opens the sign-in page
- THEN it keeps the signed-in content's room, as before

### Requirement: A set may draw a band edge to edge
Where a set declares `--nldesign-website-band-full-bleed: on`, rows on a band SHALL draw the band as wide as the page, its rows on the page column. Otherwise the band SHALL keep the page column and paint its ground to the viewport edge as before.

#### Scenario: The Mijn KVK start page
- GIVEN mijn-kvk's start page with its first rows on the primary-light band and the kvk set opting in
- WHEN a visitor opens it on a 1440px screen
- THEN the band is 1440 wide with no shadow and its title starts at x 114

#### Scenario: Another set
- GIVEN a set without the option
- WHEN a visitor opens a page with rows on a band
- THEN the band is the page column wide and its ground reaches the edge by its shadow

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

### Requirement: The outline sign-in card's button takes the set's weight
On a site with a designed header, the button of an outline sign-in card SHALL be set in `--nldesign-website-signin-button-font-weight`, and in 600 when the set does not set it.

#### Scenario: Mijn KVK's start page
- GIVEN the kvk set with `--nldesign-website-signin-button-font-weight: 500`
- WHEN a visitor opens Mijn KVK's start page
- THEN "Inloggen" in the "Mijn KVK" card is set in 500

#### Scenario: A set without the token
- GIVEN a set that does not set `--nldesign-website-signin-button-font-weight`
- WHEN a visitor opens a page with an outline sign-in card
- THEN its button is set in 600, as before
