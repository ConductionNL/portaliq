# portal-intake-form: a form in parts as a task list

## ADDED Requirements

### Requirement: a form in parts may show its parts as a task list beside the form

A portal form binding MAY declare `progress: tasks`. The render MUST carry `settings.progress`
as `tasks` for that value and `steps` for any other or none. A form with steps rendered with
`tasks` MUST show, beside the current part, the form's name and every part numbered with its
state as a tag in words: done parts 'Klaar', the current part 'Bezig' with
`aria-current="step"`, later parts 'Nog doen', and the review step last as 'Daarna' (unnumbered).
Above the list it MUST say how many parts are done ('2 van 4 onderdelen klaar'), and above the
part 'Onderdeel n van m'. A done part MUST open again from the list; the next 'Volgende stap'
then goes on to the part after it, not to the review. Without `tasks` the form keeps the
progress list above it (REQ-SMF-010).

#### Scenario: board frankendesk/PtForm, part 3 of 4

- GIVEN Mijn Lindenmark's 'Verhuizing doorgeven' bound with `progress: tasks`
- WHEN Noor is on part 3, 'Nieuw adres'
- THEN beside it the list reads '2 van 4 onderdelen klaar', '1. Wie verhuist Klaar',
  '2. Verhuisdatum Klaar', '3. Nieuw adres Bezig', '4. Bewijs van het adres Nog doen' and
  'Controleer uw antwoorden Daarna'
- AND the part is headed 'Onderdeel 3 van 4' and 'Nieuw adres'

#### Scenario: back to a finished part

- GIVEN Noor on part 3
- WHEN she chooses '1. Wie verhuist' in the list
- THEN part 1 opens, and 'Volgende stap' brings her to part 2
