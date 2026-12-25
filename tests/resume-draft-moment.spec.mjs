// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The resume dialog names when the answers were saved in Dutch: Mijn
// Lindenmark read "U heeft op 5 december 2026 at 06.57 al antwoorden
// ingevuld", because SchemaForm worded the moment with the site catalogue
// alone, which has no "{date} at {time}". The mijn words fill that gap.
//
// @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-reopening-a-form-asks-before-it-continues-req-fsr-002

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { momentInWords } from '../src/site/components/mijn/documents.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const bundle = (locale) => JSON.parse(readFileSync(join(ROOT, 'src', 'shared', 'i18n', `${locale}.json`), 'utf8'))
function translator (locale) {
	const words = bundle(locale)
	return (key, vars) => {
		let text = words[key] || key
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
}

test('the saved moment in the resume dialog reads in Dutch on a Dutch page', () => {
	const at = '2026-12-05T06:57:00'
	const nl = mijnTranslator(translator('nl'), 'nl')
	assert.equal(momentInWords(at, nl, 'nl'), '5 december 2026 om 06.57 uur')
	assert.equal(momentInWords(at, mijnTranslator(translator('en'), 'en'), 'en'), '5 December 2026 at 06:57')
	assert.match(
		readFileSync(join(ROOT, 'src', 'site', 'components', 'c', 'SchemaForm.vue'), 'utf8'),
		/momentInWords\(at, mijnTranslator\(this\.translate, locale\), locale\)/,
		'the form fills the site catalogue with the mijn words',
	)
})
