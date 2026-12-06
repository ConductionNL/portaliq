# Proposal: sign-in-way-per-device

## Why

Board zuidwaard/PtAccount writes each device's line with the way it signed in ('vandaag 07:58 ·
ingelogd via de link van 24 november') and opens 'Inloggen en veiligheid' with how the e-mail
link works ('Je logt in met een link die we naar … sturen. Er is geen wachtwoord … Een link werkt
15 minuten en één keer.'). sign-out-on-a-device (portaliq#3609) listed the devices without it.

## What changes

- `portalSession` records `way`, the way in of its origin login (the OIDC provider,
  `email-link`, `nextcloud`, or ''); a rotation keeps it. portalSession 0.6.0, register 0.167.0.
- The devices list carries `way`; a device that came in by an e-mail link reads 'ingelogd via de
  link van {date}', and when this device did, the card opens with how the link works.
