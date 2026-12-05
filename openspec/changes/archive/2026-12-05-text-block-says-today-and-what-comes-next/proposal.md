# Proposal: text-block-says-today-and-what-comes-next

## Why

Board wilgenboom/Detail opens a child's page with "Vera is vandaag op school. Om 13:15 uur heeft ze
gym." on a green line. learniq's wilgenboom-story-data T3 was BLOCKED on portaliq: the child status
(`status`, card-status-today) only drew a chip on the "Mijn kinderen" cards, and nothing could say
what comes next today.

## What changes

- A template text block MAY carry `status` (the card-status-today lookup) and `next` (another
  collection with `startField`, `titleField`, `recordField` or `recordGroupsField`), sanitised by
  `CardStatusKeys` and the new `TemplateNextKeys`.
- The site fills `{today}`, `{nextTime}` and `{nextTitle}` (`todayLine.js`), loads both collections,
  and gives the block the status's tone.
- learniq declares the line on the child's page; the next lesson needs a guardian collection over
  the group's lessons in learniq (NOTE to the learniq lane).
