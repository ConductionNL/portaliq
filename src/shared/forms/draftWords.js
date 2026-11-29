/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The words of "Save and continue later" on a bound form
 * (intake-conditional-questions-and-drafts D6, T08). The site's intake form
 * speaks Dutch only, as every string of IntakeFormBlock does today; the embed
 * frame speaks Dutch or English, so it picks a set with `draftWordsFor()`.
 * The English set is the design's D6 wording.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

import { dayInWords } from '../formDrafts.js'

export const DRAFT_WORDS = Object.freeze({
	lang: 'nl',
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

export const DRAFT_WORDS_EN = Object.freeze({
	lang: 'en',
	saveLater: 'Save and continue later',
	saving: 'Saving…',
	savedSignedIn:
		'We saved your answers. Open this form again to continue. We keep them until {date}.',
	savedSignedInKept: 'We saved your answers. Open this form again to continue.',
	savedAnonymous: 'Keep this code to continue. We keep your answers until {date}.',
	savedAnonymousKept: 'Keep this code to continue.',
	yourCode: 'Your code',
	saveFailed: 'Saving did not work. Your answers are still in this form.',
	unsent: 'You have unsent answers from {date}. Continue or start again.',
	continue: 'Continue',
	startAgain: 'Start again',
	haveCode: 'Did you save answers before? Enter your code.',
	code: 'Code',
	continueWithCode: 'Continue with this code',
	codeNotFound: 'We could not find answers for this code.',
})

/**
 * The word set for a page language: English for `en`, Dutch otherwise.
 *
 * @param {string} locale The page language, e.g. `nl` or `en-GB`.
 * @return {object} The words.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function draftWordsFor(locale) {
	return String(locale || '').slice(0, 2).toLowerCase() === 'en'
		? DRAFT_WORDS_EN
		: DRAFT_WORDS
}

/**
 * The sentence after a save: the signed-in one, or the one under the code.
 *
 * @param {{keptUntil?: string|null}} saved The save's outcome.
 * @param {boolean} signedIn Whether the resident is signed in.
 * @param {object} [words] The word set; the site's Dutch by default.
 * @return {string} The sentence.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function savedSentence(saved, signedIn, words = DRAFT_WORDS) {
	const date = dayInWords(saved?.keptUntil || '', words.lang)
	if (signedIn) {
		return date
			? words.savedSignedIn.replace('{date}', date)
			: words.savedSignedInKept
	}
	return date
		? words.savedAnonymous.replace('{date}', date)
		: words.savedAnonymousKept
}

/**
 * The prompt for a signed-in resident's unsent answers.
 *
 * @param {{savedAt?: string}} draft The saved answers.
 * @param {object} [words] The word set; the site's Dutch by default.
 * @return {string} The sentence.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function unsentSentence(draft, words = DRAFT_WORDS) {
	return words.unsent.replace('{date}', dayInWords(draft?.savedAt || '', words.lang))
}
