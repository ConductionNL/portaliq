## ADDED Requirements

### Requirement: Portaliq's own message may carry files
A `portalMessage` whose sender set `withFiles: true` SHALL be listed in the inbox with the files on
its object (`_files`: id, name, size), and the resident SHALL be able to download each through the
scoped download of portaliq's own message source. The download SHALL first read the message on the
bearer's own subjectRef; a message that is not the bearer's, or does not exist, SHALL get the same
404 as every other refused download. A message without `withFiles` SHALL be listed without a file
lookup.

#### Scenario: Fenna opens the confirmation of her registration
- GIVEN her "Bevestiging van je inschrijving" message has the letter PDF and `withFiles: true`
- WHEN she opens it in Berichten
- THEN the message shows the letter as an attachment and its download button
- AND downloading it serves the PDF

#### Scenario: another resident's message
- GIVEN a portalMessage of another resident with a file
- WHEN Fenna asks for that file through the download route
- THEN she gets 404 `not_found` and no byte of the file
