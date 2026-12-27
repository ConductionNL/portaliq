# site-mijn-omgeving: delta for greeting-heading-state

## ADDED Requirements

### Requirement: A greeting may say a state after the name

A greeting overview block MAY declare `headingState`: one clause in the shape of a status-line clause, with a `source`, an optional `inMonth` date field and `when` rules in the shape of a figure's `stateRules`. The greeting SHALL say the state of the first rule that holds for the clause's number after the greeting, behind a comma. While the rows are unknown, cannot be read or match no rule, the greeting SHALL stand alone. A `headingState` without a readable source or without a rule SHALL be left out when the overview is stored.

#### Scenario: The greeting says that everything works

- GIVEN mijn-commonground's greeting declares a heading state from the mean availability of the client's environments, "alles werkt" from 99.5
- AND the client's environments are available 99.9% of the time
- WHEN Sanne opens the overview in the morning
- THEN the heading reads "Goedemorgen Sanne, alles werkt"

#### Scenario: A state that cannot be read says nothing

- GIVEN a greeting with a heading state whose collection could not be read
- WHEN the overview shows it
- THEN the heading reads "Goedemorgen Sanne"

#### Scenario: A heading state without a rule is left out

- GIVEN a greeting block whose `headingState` has a source but no `when` rules
- WHEN the portal's overview is stored
- THEN the block keeps no `headingState`

### Requirement: A heading state may stay silent while its collection is empty

A heading state or status-line clause MAY declare `silentWhenEmpty: true`. Such a clause SHALL say nothing while its collection holds no rows at all, counted before `where` and `inMonth` keep any, so a count of failed checks does not read as "everything works" for an environment that has no checks. Any other value of `silentWhenEmpty` SHALL be left out when the overview is stored.

#### Scenario: An environment without checks does not say that everything works

- GIVEN mijn-commonground's greeting declares a heading state counting the checks in state failed or warning, "alles werkt" below 1, with `silentWhenEmpty`
- AND the client's environment has no service checks yet
- WHEN Sanne opens the overview in the morning
- THEN the heading reads "Goedemorgen Sanne"

#### Scenario: Every check passed

- GIVEN the same greeting
- AND every service check of the environment passed
- WHEN Sanne opens the overview in the morning
- THEN the heading reads "Goedemorgen Sanne, alles werkt"
