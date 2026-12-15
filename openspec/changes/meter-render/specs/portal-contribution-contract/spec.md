## ADDED Requirements

### Requirement: A column may draw its value as a meter

A collection column MAY declare `render: meter`. Its value SHALL be read as a
number from 0 to 100, or as an object with `progress` (0 to 100) and optional
`paused` and `state`. The portal SHALL draw it as a bar with role `meter` and
its words: the whole percentage, followed by the word for paused while
`paused` is true. A value without a progress SHALL draw nothing. The same
render SHALL apply on the detail card of a row.

#### Scenario: A ticket waits on the customer

- **GIVEN** a `clientRequests` column `agreement` with render `meter`
- **WHEN** a row's agreement is `{progress: 55, paused: true}`
- **THEN** the cell draws a bar filled to 55% and reads "55%, gepauzeerd" in Dutch

#### Scenario: No agreement

- **GIVEN** the same column
- **WHEN** a row's agreement is `{}`
- **THEN** the cell is empty and the detail card leaves the field out
