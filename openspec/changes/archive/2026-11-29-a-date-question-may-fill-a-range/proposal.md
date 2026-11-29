# Proposal: a-date-question-may-fill-a-range

## Why

learniq's guardian absence form (board wilgenboom/MobielDetail) asks "Wanneer?" once and fills both `dateFrom` and `dateTo` (learniq `trainer-reads-whose-week-it-is` T3). The site can only ask one date per field, so the form asked a first and a last day as two questions. OpenRegister validates `required` before any listener runs, so the app cannot stamp the last day of a one-day absence itself: the form has to send it.

## What changes

- A `dateChoices` field MAY name a second date field of its action as `rangeEnd`, and MAY name `openEndWhen: {field, values}`. `DateRangeKeys` keeps both only when they fit: a field name, not the field itself, among the action's `fields`, and a date on both sides.
- The site draws the end field inside the start field's question: the named days and "Een andere dag" are a one-day answer, a new card "Meerdere dagen" asks the first and the last day.
- A one-day answer sends its day as the end too, unless the field `openEndWhen` names holds one of its values (an illness that is not over yet), when the end is left out.
- An error of the end field shows on the question, a last day before the first day is refused, and the review reads "5 oktober 2026 tot en met 7 oktober 2026".

## Impact

- Generic: any app may ask a period in one question. Nothing changes for a field without `rangeEnd`.
- Server: `lib/Contribution/DateRangeKeys.php`, hooked into `FieldWidgetNormaliser`.
- Site: `src/site/components/forms/dateRange.js`, `DateChoices.vue`, `SchemaField.vue`, `ActionFields.vue`, `SchemaForm.vue`, `c/forms.js`, five new l10n keys.
