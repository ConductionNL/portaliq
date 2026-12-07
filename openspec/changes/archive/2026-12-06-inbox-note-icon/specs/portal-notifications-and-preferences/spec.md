## ADDED Requirements

### Requirement: A portal may put a mark before the note in the open message
A portal whose `inboxSplit` declares `detailNoteIconPath` SHALL draw that SVG path (24 px grid) as a
decorative 20 px mark in the primary colour before the detail note. A value that is not an SVG path
SHALL be dropped. Without the key the note SHALL be drawn as before.

#### Scenario: Mijn KVK shows the shield before its safety note
- GIVEN mijn-kvk declares the shield-check path as `detailNoteIconPath`
- WHEN Fenna opens a message in Berichten
- THEN the note starts with the petrol shield and its text starts 12 px after it

#### Scenario: a value that is not a path draws no mark
- GIVEN a portal declares `"/><script>` as `detailNoteIconPath`
- WHEN the shell is projected
- THEN `detailNoteIconPath` is empty and the note has no mark
