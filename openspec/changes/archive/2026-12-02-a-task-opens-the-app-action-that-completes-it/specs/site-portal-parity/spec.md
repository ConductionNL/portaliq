## ADDED Requirements

### Requirement: A task that names its app action must open that action

When a task row carries `metadata.completeVia` with a non-empty `app` and
`action`, "Mijn taken" SHALL NOT offer the generic upload form for it. It SHALL
look the action up in the subject's own contributions aggregate and, when that
app contributes an endpoint action with that id, SHALL render that action's
form with the task uuid preset in the action's `taskField` (default `taskId`),
never asked of the resident, and SHALL send the answers through the portal's
endpoint forward. When the subject's aggregate holds no such action, the page
SHALL say the form is not available and SHALL offer no upload form. A
completion refused with code `complete-via-app` SHALL read as a sentence.

#### Scenario: The checklist task opens the app's form

- GIVEN a task with `metadata.completeVia` = `{app: dossiq, action: completeChecklistTask}`
- AND the subject's aggregate holds dossiq's endpoint action `completeChecklistTask`
- WHEN the resident opens the task
- THEN the page shows that action's form and no file field
- AND submitting it forwards to `dossiq/completeChecklistTask` with `taskId` = the task uuid

#### Scenario: An action the subject may not run is not offered

- GIVEN the same task and an aggregate without that action
- WHEN the resident opens the task
- THEN the page says the form for this task is not available and shows no upload form

### Requirement: A task that carries a checklist must ask one answer per item

When the opened task names its app action and carries `metadata.checklist`
(`{field, items[]}`, each item `{itemId, label, kind, required, choices?,
helpText?}`), the page SHALL ask each item on its own above the action's form:
radio buttons Yes / No / Not applicable for `yes_no_na`, a number box for
`number`, a select of the choices for `choice`, and a text box for anything
else. The action's form SHALL NOT ask the checklist's field again. On submit
the page SHALL refuse to send while a required item is open or a number item
holds no number, naming the item, and SHALL otherwise send the answered items
in the checklist's field as a list of `{itemId, value | numericValue |
choice}`. The app still checks the answers.

#### Scenario: The inspector answers each checklist item

- GIVEN dossiq's external inspection task carrying `metadata.checklist` with field `responses` and a required yes/no item and a number item
- WHEN the inspector opens the task
- THEN each item shows with its own kind of answer and no `responses` text field shows
- AND sending without answering the required item sends nothing and says "Answer this item." at that item
- AND after answering, the forward to `dossiq/completeChecklistTask` carries `taskId` and `responses` = `[{itemId, value: ja}, {itemId, numericValue: 18}]`
