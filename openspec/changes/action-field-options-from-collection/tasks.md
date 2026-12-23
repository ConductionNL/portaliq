# Tasks: action-field-options-from-collection

- [x] 1.1 Normaliser: accept `fieldConfigs.<field>.optionsFrom` {app, collection, value, label, list?, dependsOn?, extra?}; drop a malformed one.
- [ ] 1.2 Serving the form: resolve the options from the subject's scoped read of the collection; leave the field text when the source is not offered. (Resolver done: `OptionsFromResolver` turns the declaration and the scoped rows into options, per-row options for `list`/`dependsOn`, and `offers()` for 1.3; wiring into the served form is next.)
- [ ] 1.3 Submit: refuse (422) a value outside the offered options and extras.
- [ ] 1.4 Site form: draw the options as a select; a `dependsOn` field's options follow the chosen row.
- [ ] 1.5 PHPUnit for 1.1 to 1.3, node spec for 1.4.
- [ ] 2.1 pipelinq: `environment` and `affectedApp` declare `optionsFrom` (pipelinq change `portal-request-types` task 2.2).
- [ ] 2.2 Render check signed in on mijn-conduction /aanvragen.
