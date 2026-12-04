## ADDED Requirements

### Requirement: A message may carry the app's own form to answer it

A `kind: inbox` collection MAY name `formAction`, the id of one of the same contribution's `type: create` actions. Portaliq SHALL drop a `formAction` that names anything else, and SHALL drop it on any other kind of collection. Each message of such a collection SHALL carry the action's id, and the inbox SHALL draw that action's form inside the message, sent through the same scoped create as any action form, instead of the message's own link action. After the form is sent the inbox SHALL be read again.

#### Scenario: The mentor's invitation holds its times
- **GIVEN** learniq's mentor-talk notice collection names `bookConferenceSlotAsPupil` as its form action
- **WHEN** Fenna opens her Berichten
- **THEN** the message "Kies een tijd voor het mentorgesprek" shows the free times and a button that books the chosen one (board vaartveld/Berichten)

#### Scenario: Booking settles the message
- **GIVEN** Fenna chose a time inside the message
- **WHEN** she books it
- **THEN** the booking is written as hers by learniq's own rules and the invitation leaves her Berichten

#### Scenario: A foreign action is dropped
- **GIVEN** an inbox collection whose `formAction` names an update action, or an action of no contribution
- **WHEN** the manifest is normalised
- **THEN** the collection carries no `formAction` and its messages show no form

### Requirement: A time may be asked as radio cards under its day

An action field whose options come from a collection MAY ask `widget: timeChoices` when the provider names `startsField`, the field holding each option's moment. Portaliq SHALL draw the options as radio cards under the day each falls on, days and times in start order, each day as its weekday, day and month and each time as hour and minute in the site's language. Portaliq SHALL drop the widget on a field whose provider names no `startsField`.

#### Scenario: Two days of times
- **GIVEN** free times on Tuesday 13 October 16:10 and 16:30 and Thursday 15 October 18:30
- **WHEN** the field is drawn in Dutch
- **THEN** it shows "Dinsdag 13 oktober" over "16:10 uur" and "16:30 uur", then "Donderdag 15 oktober" over "18:30 uur"
