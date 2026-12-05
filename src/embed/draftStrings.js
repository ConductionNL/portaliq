// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// What "Save and continue later" says in the embed frame, in Dutch and
// English (intake-conditional-questions-and-drafts REQ-ICQ-005). Apart from
// strings.js so only a form that keeps drafts downloads them, with the draft
// block itself.

import { readsEnglish } from '../shared/readingLanguage.js'

const STRINGS = {
	nl: {
		'Save and continue later': 'Opslaan en later verdergaan',
		'Saving…': 'Bezig met opslaan…',
		'Your code': 'Uw code',
		'Keep this code to continue. We keep your answers until {date}.':
			'Bewaar deze code om verder te gaan. We bewaren uw antwoorden tot {date}.',
		'Keep this code to continue.': 'Bewaar deze code om verder te gaan.',
		'Saving did not work. Your answers are still in this form.':
			'Het opslaan is niet gelukt. Uw antwoorden staan nog in dit formulier.',
		'Did you save answers earlier? Enter your code.':
			'Heeft u eerder antwoorden opgeslagen? Vul uw code in.',
		Code: 'Code',
		'Continue with this code': 'Verdergaan met deze code',
		'We could not find answers for this code.':
			'We konden geen antwoorden vinden bij deze code.',
	},
	en: {
		'Save and continue later': 'Save and continue later',
		'Saving…': 'Saving…',
		'Your code': 'Your code',
		'Keep this code to continue. We keep your answers until {date}.':
			'Keep this code to continue. We keep your answers until {date}.',
		'Keep this code to continue.': 'Keep this code to continue.',
		'Saving did not work. Your answers are still in this form.':
			'Saving did not work. Your answers are still in this form.',
		'Did you save answers earlier? Enter your code.':
			'Did you save answers earlier? Enter your code.',
		Code: 'Code',
		'Continue with this code': 'Continue with this code',
		'We could not find answers for this code.':
			'We could not find answers for this code.',
	},
}

/**
 * A translator for the draft block: Dutch unless the frame is English.
 *
 * @param {string} locale The frame's language.
 * @return {(key: string, vars?: object) => string} The translator.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function draftTranslator(locale) {
	const bundle =
		readsEnglish(locale)
			? STRINGS.en
			: STRINGS.nl
	return (key, vars = {}) =>
		String(bundle[key] ?? key).replace(/\{(\w+)\}/g, (match, name) =>
			Object.hasOwn(vars, name) ? String(vars[name]) : match,
		)
}

export default STRINGS
