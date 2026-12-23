# Proposal: action-field-visible-when

## Why

Mijn Conduction round 2, item 4: a client filing a ticket picks its type (Bug, Storing, Vraag, App of omgeving aanvragen) and should only see the fields of that type. pipelinq#5535 offers the type and its fields on the `createRequest` action. Intake forms already show a question only when a condition over the other answers holds (`visibleWhen`, REQ-ICQ-001), but a contribution action's field configs drop the key, so an action form shows every field at once.

## What changes

- `ActionConfigNormaliser` keeps a field config's `visibleWhen` when it is a local condition the portal can decide (`VisibleWhenLocal::isDecidable`); one that asks a server, the clock or the installed apps is dropped and the field always shows.
- The site's action form (`SchemaForm`) shows such a field only while the condition holds, and does not send the answer of a field it hides.

## Not in this change

- pipelinq declaring `visibleWhen` on the request-type fields: a follow-up in pipelinq once this is merged.
- Server-side refusal of an answer to a hidden action field: the fields stay whitelisted, so a sent answer is still a field the action allows.
