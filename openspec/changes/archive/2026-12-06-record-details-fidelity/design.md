# Design: record-details-fidelity

- The paths live in configuration (`lib/Settings/sites/mijn-kvk.json`); the code learns nothing about KVK.
- Properties the company record needs and its schema lacked are declared in dossiq's `kvkCompany` schema
  (dossiq PR), never written as undeclared keys: OpenRegister would drop them silently (MagicDroppedProperties).
- `_updated` prefers the entity's getter, so an entity that has one behaves as before.
