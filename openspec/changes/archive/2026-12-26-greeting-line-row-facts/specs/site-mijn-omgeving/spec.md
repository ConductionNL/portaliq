# site-mijn-omgeving: delta for greeting-line-row-facts

## ADDED Requirements

### Requirement: A greeting line may say facts from the client's rows

A portal MAY declare `greetingLineFacts`: per placeholder name a `source` in the shape of a key figure's, the `field` of the first row to say and an optional `format` (`time`). The greeting line SHALL fill each such placeholder with that field of the first row that has a value. A part of the line between " · " that names a row fact without a value SHALL be left out. A declaration without a source, without a field or with a name that is no placeholder name SHALL be left out.

#### Scenario: The line names the host, the package and the last check

- GIVEN mijn-commonground's line "DAWO van {organisationName} · {host} · pakket {package} · laatste controle {lastCheck} uur" with row facts for host, package and lastCheck
- AND Sanne's environment runs on noorderwaard.commonground.nu, her package is Gemeente and the last check was at 09.12
- WHEN the overview shows the greeting
- THEN the line reads "DAWO van Gemeente Noorderwaard · noorderwaard.commonground.nu · pakket Gemeente · laatste controle 09.12 uur"

#### Scenario: A fact without a value leaves only its part out

- GIVEN the same line, and the checks could not be read
- WHEN the overview shows the greeting
- THEN the line reads "DAWO van Gemeente Noorderwaard · noorderwaard.commonground.nu · pakket Gemeente"
