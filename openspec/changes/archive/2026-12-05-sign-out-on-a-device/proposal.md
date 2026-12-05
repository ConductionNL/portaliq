# Proposal: sign-out-on-a-device

## Why

Board zuidwaard/PtAccount (Mijn Zuidwaard, Mijn gegevens) draws a card 'Inloggen en
veiligheid': the devices the resident is signed in on ('Telefoon, Android · vandaag 07:58'),
the current one marked 'Dit apparaat', every other one with its own 'Uitloggen', and 'Overal
uitloggen' with 'Herken je een apparaat niet? Log overal uit en bel ons.' The portal records
every session as a `portalSession` row, but a resident could only end the session in front of
them; ending one elsewhere took a member of staff (REQ-IWI-013).

## What changes

- A `portalSession` row records the device it was signed in on (`device`: kind, system and
  browser, read from the User-Agent when the session is minted; nothing else of the header is
  kept). portalSession 0.5.0, register 0.166.0.
- `GET /portal/api/session/devices` lists the caller's own live sessions (not revoked, not
  expired), the current one first; `DELETE /portal/api/session/devices/{id}` signs one of them
  out; `DELETE /portal/api/session/devices` signs out everywhere, the current session last.
  Each revocation is recorded as `logout`. An id that is not one of the caller's live
  sessions answers 404.
- My details shows the card 'Inloggen en veiligheid' for a signed-in person. 'Overal
  uitloggen' signs this browser out too.

Out of scope: the sign-in way per device ('ingelogd via de link van 24 november') and the rest
of PtAccount (Machtigingen en toestemmingen, privacy, klantnummer line).
