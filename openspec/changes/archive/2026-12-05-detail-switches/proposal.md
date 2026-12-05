# Proposal: detail-switches

## Why

Board zuidwaard/PtAccount, "Machtigingen en toestemmingen": the customer turns her consents (remote monitoring of her heat pump, a photo of her installation on the website) on and off with a switch, each with a short line under its name. A detail card could only read a yes/no field as "Ja"/"Nee", and a field had no line under its label.

## What Changes

- A detail block may name `switches`, `[{field, on, off}]`: the field reads as an on/off switch (`role="switch"`, `aria-checked`) that runs the collection's update action `on` or `off`, each resolving only when it is an update row action whose `set` fixes that field to true or false.
- A field config may carry a `hint`, a short line under the field's label in a detail card.
- shillinq (its own PR) adds the two consents to CustomerMaster, the four `set` actions and the section on Mijn gegevens.

Not in this change: the ISDE authorisation row (a signed document with the project).
