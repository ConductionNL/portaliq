## ADDED Requirements

### Requirement: A detail card may draw a yes/no field as a switch

A detail block MAY name `switches`, at most eight `{field, on, off}`, each a name; the normaliser MUST drop an entry that is not three names. The site MUST resolve `on` and `off` against the collection's row actions and keep a switch only when its field is projected and `on` is a `type: update` action whose `set` fixes that field to `true` and `off` one that fixes it to `false`. The detail card MUST draw that field as a button with `role="switch"`, named by the field's label, `aria-checked` true only when the value is `true`; pressing it MUST run the action for the other state on the record (the server applies the action's own `set`) and then show the record as read again. A field config MAY carry a `hint`, a short text the detail card writes under the field's label.

#### Scenario: Wilma turns the photo consent on and off
- GIVEN shillinq's `consentsOnDetails` detail block on `myConsents` with switches for `remoteMonitoringConsent` and `websitePhotoConsent`, and Wilma Brands' record with remote monitoring on and the photo off
- WHEN she opens Mijn gegevens in Mijn Zuidwaard
- THEN she reads "Meekijken met je warmtepomp op afstand" with its line under it and a switch that is on, and "Foto van je installatie op onze website" with a switch that is off, as board zuidwaard/PtAccount
- AND pressing the photo switch stores it on, and pressing it again stores it off
- @e2e exclude pinned by `tests/detail-switches.spec.mjs`, `BoardKeysTest::testADetailBlockKeepsItsSwitches` and `CollectionFieldConfigNormaliserTest::testAHintIsKeptTrimmedAndOnlyWhenItIsText`; checked live on Nextcloud 34 + PostgreSQL 16
