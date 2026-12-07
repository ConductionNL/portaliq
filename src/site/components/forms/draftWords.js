/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The words of "Save and continue later" on a bound form, in the site's
 * Dutch (intake-conditional-questions-and-drafts D6, T08). The English
 * originals are in the change's tasks; the intake form's words are Dutch
 * only, as every string of IntakeFormBlock is today.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

import { dayInWords } from '../../lib/formDrafts.js'

export const DRAFT_WORDS = Object.freeze({
	saveLater: 'Opslaan en later verdergaan',
	saving: 'Bezig met opslaan…',
	savedSignedIn:
		'We hebben uw antwoorden opgeslagen. Open dit formulier opnieuw om verder te gaan. We bewaren ze tot {date}.',
	savedSignedInKept:
		'We hebben uw antwoorden opgeslagen. Open dit formulier opnieuw om verder te gaan.',
	savedAnonymous:
		'Bewaar deze code om verder te gaan. We bewaren uw antwoorden tot {date}.',
	savedAnonymousKept: 'Bewaar deze code om verder te gaan.',
	yourCode: 'Uw code',
	saveFailed:
		'Het opslaan is niet gelukt. Uw antwoorden staan nog in dit formulier.',
	unsent: 'U heeft nog niet verstuurde antwoorden van {date}. Ga verder of begin opnieuw.',
	continue: 'Verdergaan',
	startAgain: 'Opnieuw beginnen',
	haveCode: 'Heeft u eerder antwoorden opgeslagen? Vul uw code in.',
	code: 'Code',
	continueWithCode: 'Verdergaan met deze code',
	codeNotFound: 'We konden geen antwoorden vinden bij deze code.',
})

/**
 * The sentence after a save: the signed-in one, or the one under the code.
 *
 * @param {{keptUntil?: string|null}} saved The save's outcome.
 * @param {boolean} signedIn Whether the resident is signed in.
 * @return {string} The sentence.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function savedSentence(saved, signedIn) {
	const date = dayInWords(saved?.keptUntil || '')
	if (signedIn) {
		return date
			? DRAFT_WORDS.savedSignedIn.replace('{date}', date)
			: DRAFT_WORDS.savedSignedInKept
	}
	return date
		? DRAFT_WORDS.savedAnonymous.replace('{date}', date)
		: DRAFT_WORDS.savedAnonymousKept
}

/**
 * The prompt for a signed-in resident's unsent answers.
 *
 * @param {{savedAt?: string}} draft The saved answers.
 * @return {string} The sentence.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function unsentSentence(draft) {
	return DRAFT_WORDS.unsent.replace('{date}', dayInWords(draft?.savedAt || ''))
}
