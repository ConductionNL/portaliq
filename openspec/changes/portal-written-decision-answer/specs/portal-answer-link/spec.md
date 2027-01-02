## ADDED Requirements

### Requirement: A contributed answer link opens a generic answer page

The site SHALL open the page of a declared `answerLink` on its path, read the record through the declared `read` action, print the declared fields and offer the answer action's options. It SHALL hold no code specific to one contributing app.

#### Scenario: The member opens their link

- GIVEN a member's link for "Sign the office lease" and a contribution declaring the answer link
- WHEN they follow it signed in
- THEN the page shows the declared fields (title, deadline, how many have answered) and the answers as buttons

#### Scenario: The member answers

- WHEN they pick an answer
- THEN the answer action is posted with the link's values and the chosen value
- AND the page shows their answer and reads the record again for the tally

#### Scenario: A link that is not yours, or a closed round

- WHEN the contributing app refuses (403) or answers that the round is closed
- THEN the page says so in plain words and offers no answer buttons
