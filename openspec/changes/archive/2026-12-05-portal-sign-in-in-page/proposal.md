# Portal sign-in in the page

## Why

"Inloggen" on Mijn KVK led to the Nextcloud workplace login, the staff login page (board kvk/SignIn).
Ruben (5 Dec): the portal needs a sign-in page of its own. Board kvk/PtSignIn (design-system #1380)
draws it inside the portal frame: the account's e-mail address and password on the page, DigiD and
eHerkenning shown but not offered on the demo, and a column with help, how to get an account and a
line for staff.

## What changes

Generic, each off unless the portal writes it:

- `authentication.modeLabels.nextcloud.form: password` with `userLabel`, `userPlaceholder`,
  `passwordLabel`, `lostPasswordLabel`: the account card carries the fields. They post to the
  instance's own `/login` with its request token (fetched from `/csrftoken`) and
  `redirect_url` = the account route, which mints the portal session and returns to the site as
  before. This app still never sees a password.
- `modeLabels.<mode>.icon: none`: a card without its mark.
- `signInPage.unavailable` `{title, text, note, buttons: [{label, icon}]}`: a card of ways in the
  page shows but the instance does not offer; its buttons do nothing (`aria-disabled`).
- `signInPage.blocks` `[{tone: inverse|card, title, text, buttons, link}]`: a column beside the
  cards; the staff line moves under it.
- `signInPage.ground: primary-light`: the page lies on the set's light primary band.
- Two icons for the buttons: `ShieldAccount`, `OfficeBuilding` (Material Design Icons).

Configuration: `mijn-kvk` writes all of it (Dutch and English).

## Impact

`lib/Service/Cms/PortalSignInText.php`, `lib/Settings/portaliq_register.json` (schema docs),
`src/site/components/chrome/{SignInPage,PasswordSignIn}.vue`, `src/site/lib/passwordSignIn.js`,
`src/site/lib/menuIcons.js`, `css/site-theme.css`, `lib/Settings/sites/mijn-kvk.json`.
