# Tasks: action-field-options-from-collection

- [x] 1.1 Normaliser: accept `fieldConfigs.<field>.optionsFrom` {app, collection, value, label, list?, dependsOn?, extra?}; drop a malformed one.
- [x] 1.2 Serving the form: resolve the options from the subject's scoped read of the collection; leave the field text when the source is not offered. (`OptionsFromResolver` + `ActionFieldOptions::fill`, wired in `ContributionController::index` through the same scoped row read as the collection route.)
- [x] 1.3 Submit: refuse (422 `option_not_offered`) a value outside the offered options and extras (`ActionFieldOptions::refusedField` in `ContributionController::action`).
- [x] 1.4 Site form: draw the options as a select; a `dependsOn` field's options follow the chosen row (`servedOptions` in forms.js, SchemaForm clears an answer the new row does not offer).
- [x] 1.5 PHPUnit for 1.1 to 1.3 (`OptionsFromDeclarationTest`, `OptionsFromResolverTest`, `ActionFieldOptionsTest`), node spec for 1.4 (`tests/action-field-options.spec.mjs`).
- [x] 2.1 pipelinq: `environment` and `affectedApp` declare `optionsFrom` (pipelinq change `portal-request-types` task 2.2).
- [ ] 2.2 Render check signed in on mijn-conduction /aanvragen.
  (31 Dec 2026, local stack: not rendered; the options come from stackiq's `clientEnvironments`, and stackiq is not installed on this stack.)
