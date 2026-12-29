## ADDED Requirements

### Requirement: An earlier post in the open thread shows its files

In the open thread of a split inbox (`inboxSplit.threadPosts`), each post
other than the opened message that carries files MUST show one button per
file inside its bubble, named after the file, that downloads it. The opened
message MUST keep its files in the block under the thread and MUST NOT repeat
them in its post. A failed download MUST be announced under that post.

#### Scenario: A file sent with an earlier message is downloaded from the thread

- **GIVEN** an open thread whose opening message carries "draaiboek-upgrade.pdf" and whose newest message is opened
- **WHEN** the client looks at the opening post
- **THEN** a button "draaiboek-upgrade.pdf" stands inside its bubble
- **AND** pressing it downloads that file

#### Scenario: The opened message's files are not repeated

- **GIVEN** the same thread with the opening message opened instead
- **WHEN** the thread is shown
- **THEN** the opening post shows no file buttons and its file stands in the block under the thread, as before
