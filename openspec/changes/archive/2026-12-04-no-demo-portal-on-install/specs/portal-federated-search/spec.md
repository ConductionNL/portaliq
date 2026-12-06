## ADDED Requirements

### Requirement: A fresh install creates no portal

Portaliq SHALL NOT create a portal when it is installed. Its demo portal step SHALL provision only when the app setting `demo_portal` is `yes`, and only on an instance with no portals. It SHALL never remove a portal it seeded earlier.

#### Scenario: A plain install
- **GIVEN** nobody set `demo_portal`
- **WHEN** Portaliq is installed or repaired
- **THEN** no portal, page or menu is written

#### Scenario: The evaluation stack asks for it
- **GIVEN** `demo_portal=yes` and no portals
- **WHEN** Portaliq is enabled
- **THEN** the 'Open Catalogi' portal with slug `demo` is provisioned once
