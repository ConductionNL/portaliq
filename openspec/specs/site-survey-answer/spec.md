# site-survey-answer Specification

## Purpose
A person invited to a survey answers it on a page of the portal site, without
an account: the invitation link is their proof. This is the rendering half of
openregister `survey-object` (its task 7.3, decision D5). OpenRegister mints
the link, serves the form and accepts the answers at
`/apps/openregister/api/public/surveys/{anchor}`; the portal shows the form and
sends the answers. Cluster 51 (the intake form as its own object) is the form
language it follows: the same field shell, choice cards, error summary and
"(optional)" marking as the site's intake forms.

## Requirements

### Requirement: A survey link must open a public form (REQ-SSA-001)

The site SHALL render the route `/enquete/{anchor}` without a CMS page and
without a sign-in. It SHALL read
`/index.php/apps/openregister/api/public/surveys/{anchor}` without the
visitor's session and send the answers to the same address with `POST
{answers: [{question, value}]}`, again without the session. An anchor
OpenRegister cannot have made SHALL NOT be sent. A 404 SHALL say the link does
not open a survey; a 410 SHALL say why the link can no longer be answered
(expired, already answered, or closed); any other failure SHALL say the survey
cannot be shown now. After a 201 the page SHALL thank the respondent and show
no form. The page SHALL be loaded on demand, outside the site's entry bundle.

#### Scenario: A respondent answers by link

- **GIVEN** an invitation OpenRegister sent, with a live link
- **WHEN** a visitor who is not signed in opens `/enquete/{anchor}`, answers and sends
- **THEN** the answers reach OpenRegister through the public survey door and the page thanks them

#### Scenario: The link was already used

- **GIVEN** an invitation answered once, on a survey that does not allow reopening
- **WHEN** the visitor opens the link again
- **THEN** the page says the survey was already answered from this link, and shows no form
- @e2e exclude covered by tests/site-survey-answer.spec.mjs 'the page says when the link is unknown, expired, already used, or the read failed' (node)

### Requirement: The page must show only the survey and its questions (REQ-SSA-002)

The page SHALL show the survey's title as its heading, its introduction, a line
saying whether the answers are anonymous or kept with the respondent's name,
and its questions in OpenRegister's order. A scale or choice question SHALL
render as choice cards (a scale without options of its own offers 1 to 5); a
text question as a text box. No other field of OpenRegister's answer SHALL
reach the page.

#### Scenario: An anonymous survey

- **GIVEN** a survey with anonymity `anonymous`
- **WHEN** the respondent opens its link
- **THEN** the page says the answers do not carry their name

### Requirement: The page must name every required question left open (REQ-SSA-003)

Before sending, the page SHALL check the required questions and, for each one
left open, name it in the error summary and at the question, and send nothing.
When OpenRegister still refuses a submission with a 400 naming a question, the
page SHALL mark that question the same way.

#### Scenario: A required question is skipped

- **GIVEN** a survey whose first question is required
- **WHEN** the respondent sends without answering it
- **THEN** the error summary names the question and nothing is sent
