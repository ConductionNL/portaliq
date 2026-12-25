## ADDED Requirements

### Requirement: An action field may show only when another answer holds

A contribution action's field config MAY declare `visibleWhen`, a local condition over the form's other answers in the shape intake forms use. The portal SHALL keep it when it can decide it locally and SHALL drop it otherwise, so the field then always shows. The site SHALL show the field only while the condition holds and SHALL NOT send the answer of a field it hides.

#### Scenario: A request type's field shows only for that type
@e2e exclude covered by ActionConfigNormaliserTest::testALocalVisibleWhenIsKeptAndAnUndecidableOneDropped (phpunit): a local condition is kept on the field config, a clock condition and a non-object are dropped

- **GIVEN** an action whose field `affectedApp` declares `visibleWhen` `{field: requestType, op: in, value: [bug, storing]}`
- **WHEN** the portal normalises the contribution
- **THEN** the field config of `affectedApp` keeps that `visibleWhen`

#### Scenario: A condition the portal cannot decide is dropped
@e2e exclude covered by ActionConfigNormaliserTest::testALocalVisibleWhenIsKeptAndAnUndecidableOneDropped (phpunit)

- **GIVEN** an action field whose `visibleWhen` compares with `@today`
- **WHEN** the portal normalises the contribution
- **THEN** the field config has no `visibleWhen` and the field always shows
