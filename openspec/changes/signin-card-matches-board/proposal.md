# The Mijn sign-in account card matches its board

## Why

On mijn.zuiddrecht.nl the "Met een account" card shows one button that leads away to a separate login. Board portaliq/SignIn draws the card with the e-mail and password fields on it, a passkey button, "Account aanmaken" and a link to follow a case by its number, and draws the eHerkenning card with a lock icon instead of the "eH" tile.

Tracking issue: ConductionNL/portaliq#5739 (epic ConductionNL/.github#1298).

## What changes

- Mijn Zuiddrecht's account card uses the password form portals already have (`modeLabels.nextcloud.form: "password"`), with the board's labels in Dutch and English, in the site file and in the example set's change that sets the card on an installed portal.
- "Account aanmaken" keeps coming from the registration the portal already declares (`registration.residentGroup`).
- Still to build: the passkey button, the case-number link and the eHerkenning lock icon (see tasks.md).

## Impact

Configuration of the Zuiddrecht example site only for the first part; no other portal changes.
