# The ticket pages read in English

A client who reads mijn.conduction.nl in English still saw Dutch words on a ticket's page: the conversation heading, the reply field, the Details labels (Nummer, Prioriteit, Behandelaar, Volgers, Afspraak) and the priority description.

The words that pipelinq's contribution brings in Dutch now have an English form in `lib/Settings/sites/mijn-conduction.json`, through the layout words the generic blocks already read: the messages block's heading, the reply field's label and the detail block's `fieldWords` (labels and the word per priority). Dutch reads as before.

Still to do, after a signed-in render: the reply button, the submit button and the timeline's event names, which come from pipelinq's action and timeline contribution and may need a words key in the generic block, or a story in pipelinq.

Story: ConductionNL/portaliq#5339. Content stays configuration over generic widgets (ADR-109, ADR-017).
