# An action field may take its options from a collection the subject reads

## Why
Mijn Conduction round 2, item 4 (lane mijn-conduction-data-1222, pipelinq change `portal-request-types` task 2.2):
a client's ticket form asks for the environment and, for a bug or an outage, the app. Today both are free text,
because an action field takes its options only from the schema's enum. The client's own environments are
already a collection the portal reads for them (stackiq `clientEnvironments`, scoped on their `clientId`),
and each environment row lists its apps. The form should offer those, plus "Anders" and "N.v.t.", so a ticket
names a real environment and app instead of a typed guess.

## What changes
- An action's `fieldConfigs.<field>` may carry `optionsFrom: {app, collection, value, label, extra?}`: the
  options are the rows of that collection as the signed-in subject reads it (same scope, same projection),
  `value` and `label` naming the row fields, `extra` a list of `{value, label, labels?}` appended after the rows.
- `optionsFrom` may carry `list: <row field>` and `dependsOn: <field>`: the options are the entries of that
  list field on the row whose `value` the form's `dependsOn` field holds (the apps of the chosen environment).
- portaliq resolves the options when it serves the form, server-side, through the collection read it already
  scopes; nothing about another subject's rows reaches the form. On submit it refuses (422) a value that is
  neither an option the subject was offered nor an `extra` value.
- A collection that is not offered to the subject, or an app that is not installed, leaves the field a plain
  text input, as today.
- pipelinq declares `optionsFrom` on `environment` (stackiq `clientEnvironments`, value `id`, label `host`) and
  `affectedApp` (list `apps` of the chosen environment), both with extra "Anders" and "N.v.t." (separate PR,
  after this one).

## Out of scope
The look of the select follows the boards (lane mijn-conduction-boards-r2-1222).
