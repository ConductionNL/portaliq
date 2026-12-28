## ADDED Requirements

### Requirement: You choose light, dark or your device's scheme (REQ-IPP-009)

A signed-in person MUST be able to choose how the portal shows itself: "Volg mijn apparaat" (`device`), "Licht" (`light`) or "Donker" (`dark`). The choice MUST be stored on their own portal account, so it holds on every device they sign in on, and MUST default to `device` when nothing was chosen. Only the bearer MUST read or write their own choice; an unknown value MUST be refused. With `device` the portal MUST follow the device's `prefers-color-scheme`. The dark look MUST use the dark variant of the site's thematiq token set, never portal-local colours. The Taal en weergave card MUST offer the choice in nl, en, fr and de, as board conduction/PtAccount draws it.

#### Scenario: The Weergave choice on the account page
- GIVEN a signed-in client on /account
- WHEN they open Taal en weergave
- THEN a Weergave choice shows "Volg mijn apparaat", "Licht" and "Donker", with the line "Licht, donker of volg je apparaat.", as board conduction/PtAccount draws it

#### Scenario: The choice holds everywhere
- GIVEN a client who chose Donker
- WHEN they sign in on another device
- THEN the portal opens dark, as board conduction/PtAccountDark draws it

#### Scenario: Follow the device
- GIVEN a client who chose Volg mijn apparaat
- WHEN their device prefers a dark colour scheme
- THEN the portal shows dark, and light otherwise
