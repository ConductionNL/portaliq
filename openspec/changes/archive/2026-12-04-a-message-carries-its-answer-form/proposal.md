# Proposal: a-message-carries-its-answer-form

## Why

Board vaartveld/Berichten draws the mentor's invitation "Kies een tijd voor het mentorgesprek" with the free times inside the message: a fieldset per day ("Dinsdag 13 oktober"), a radio card per time ("16:30 uur"), and the button that books it. Today the message only links to a separate page with a select (demo-school, 4 Dec 2026: "the time picker inside the mentor message"). The inbox can answer a message with a reply (portal-inbox-reply), but a booking is not a reply: it is the app's own create action, with the app's own scope stamping and rules.

## What Changes

- A `kind: inbox` collection MAY name `formAction`: the id of one of the same contribution's `type: create` actions. Portaliq drops anything else. Each message of that collection carries `_source.formAction`, and the inbox draws that action's form inside the message, sent through the same scoped create as an action block. The message's own link action is not drawn beside it. After sending, the inbox is read again, so a message the answer settles leaves the list.
- An action field with options from a collection MAY ask `widget: timeChoices`: the options as radio cards under the day each falls on, in start order. The collection provider names the moment with `startsField`; portaliq keeps the widget only on such a provider.
- learniq declares it on the pupil's mentor-talk notice (`studentConferenceNotices`): `formAction: bookConferenceSlotAsPupil`, its time field as `timeChoices` over `startsAt`.

## Impact

- portaliq: `InboxFormActionNormaliser`, `PortalInboxReader` (projection), `ActionOptionsNormaliser` (`startsField`), `FieldWidgetNormaliser` (`timeChoices`); site `InboxPage`, `TimeChoices`, `SchemaField`, `optionOf`.
- learniq: `StudentSelfBooking` declarations only.
- No data model change; an app that declares nothing sees nothing new.
