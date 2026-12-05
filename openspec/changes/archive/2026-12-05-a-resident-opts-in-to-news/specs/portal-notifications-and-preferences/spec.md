## ADDED Requirements

### Requirement: News reaches a resident only after they opt in (REQ-NAP-014)

A notice whose rule key is an app's key with `news` as its last part (`<app>.news`,
`<app>.<part>.news`) SHALL be of the kind `news`. For this kind a missing choice SHALL mean off:
the notice SHALL be sent on a channel only when the resident stored `true` for it, and the
account-wide e-mail opt-out SHALL still win. Its e-mail SHALL say only that the organisation has news
and link to it. The inbox's notification settings SHALL show a News row, unchecked until chosen, only
when a contribution on the portal declares a news rule; without one the row SHALL NOT be shown.
There SHALL be no SMS choice while no SMS transport exists.

#### Scenario: News without a choice is not sent
- **GIVEN** pipelinq declares `pipelinq.news` and Wilma made no news choice
- **WHEN** pipelinq writes her a portal message with rule key `pipelinq.news`
- **THEN** no e-mail is sent and no notification row is logged

#### Scenario: A resident who opted in gets the news e-mail
- **GIVEN** Wilma switched News on for e-mail
- **WHEN** pipelinq writes her a portal message with rule key `pipelinq.news`
- **THEN** she gets an e-mail "Nieuws van Zuidwaard" with a link, and nothing of the message's text

#### Scenario: No row for news that nobody sends
- **GIVEN** no contribution on the portal declares a news rule
- **WHEN** a resident opens the notification settings
- **THEN** the settings show "Wijzigingen in uw zaken" and "Nieuwe berichten" only
