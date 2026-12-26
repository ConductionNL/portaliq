# site-mijn-omgeving: delta for figure-share-as-value

## ADDED Requirements

### Requirement: A figure may show its share of what it is measured against

A key figure with an `against` source MAY set `shareAsValue: true`. The figure SHALL then show its number as a whole percentage of the other value, written in the page language, in place of its own value. While the other value is unknown or zero, the figure SHALL keep its own value. Without an `against` source the option SHALL be ignored.

#### Scenario: Storage reads as a share of the contracted storage

- GIVEN the Opslag figure reads 1.84 TB in use, is measured against 2 TB contracted and sets `shareAsValue`
- WHEN the overview shows it
- THEN its value reads "92%"
- AND its note reads "van 2 TB opslag in gebruik"
- AND its chip reads "Bijna vol"

#### Scenario: The other value is not known yet

- GIVEN the same figure while the contracted storage cannot be read
- WHEN the overview shows it
- THEN its value reads "1,84 TB" and its plain note stands

#### Scenario: The option needs an against source

- GIVEN a figure that sets `shareAsValue` without an `against` source
- WHEN the portal's overview is stored
- THEN the option is left out
