# The account eyebrow names the signed-in person

Board conduction/PtAccount puts "Account · Fatima el Idrissi" above the account page's heading: the signed-in person's name. The heading widget's eyebrow could only name the organisation (`{organisationName}`), so mijn-conduction showed "Account · Conduction" instead.

The eyebrow now also takes `{personName}`, the name the header shows for the signed-in person. A placeholder without a value is left out with the separator before it, as `{organisationName}` already was. mijn-conduction's account page uses it in Dutch and in English.

Story: ConductionNL/portaliq#5229. Content stays configuration in `lib/Settings/sites/mijn-conduction.json` over the generic heading widget (ADR-109, ADR-017).
