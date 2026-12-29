## Why

A ticket's timeline on mijn.conduction.nl stayed Dutch in English: "Toegewezen aan Sam Pieters", "In behandeling". The portal can word an entry only when it knows the exact text, and a handler's name differs per ticket. pipelinq now sends each entry's words per other language in `messages` (ConductionNL/pipelinq#6249), as a site block carries `label` and `labels`. The portal does not read them yet.

## What changes

- A timeline entry that carries `messages` reads the page language's words, or its base language's, as its `message`.
- An entry without them, or a page in a language it has no words for, reads as before.
- The portal's own words (`texts`) still apply after that, so a portal can still reword an entry.

Source: ConductionNL/portaliq#5339, with ConductionNL/pipelinq#6249.
