# portal-ways-in: the way in per device

## MODIFIED Requirements

### Requirement: A resident sees where they are signed in and signs a device out (REQ-IWI-015)

A session MUST record the device it was signed in on as kind (phone, tablet or computer),
system and browser, read from the User-Agent when it is minted; nothing else of the header is
kept. A signed-in person MUST be able to list their own live sessions (not revoked, not
expired), the current one first and marked, each with its device, when it was last used and
when it signed in; a session that came in by an e-mail link MUST say so ('ingelogd via de link
van 24 november'), and when the current one did, the card MUST say how the link works (no
password, valid 15 minutes, once). They MUST be able to sign out one of those sessions and to sign out
everywhere, the current session included and revoked last. Only sessions whose subject and
tenant are the caller's MUST ever be listed or revoked; an id that is not one of them MUST
answer 404. Every revocation MUST be recorded as `logout`. My details MUST show these devices
under 'Inloggen en veiligheid' with 'Uitloggen' per other device and 'Overal uitloggen', which
also signs the current browser out.

#### Scenario: board zuidwaard/PtAccount, Wilma's phone and laptop

- GIVEN Wilma signed in to Mijn Zuidwaard on an Android phone and on a laptop with Firefox
- WHEN Wilma opens Mijn gegevens on the phone
- THEN 'Inloggen en veiligheid' lists 'Telefoon, Android' marked 'Dit apparaat' and
  'Computer, Firefox' with 'Uitloggen'
- AND choosing 'Uitloggen' ends the laptop's session, and the laptop is signed out at its next
  request

#### Scenario: an id of someone else

- GIVEN the id of another resident's session
- WHEN Wilma sends `DELETE /portal/api/session/devices/{id}` with it
- THEN the answer is 404 and the session stays live

#### Scenario: sign out everywhere

- WHEN Wilma chooses 'Overal uitloggen'
- THEN every live session of Wilma's is revoked, this one last, and the portal signs Wilma out
