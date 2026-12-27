// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn Conduction's ticket page in English: the words pipelinq brings in Dutch
// that the portal can word itself (conversation heading, reply field label, the
// Details labels and the priority words) have an English form, and Dutch stays.
//
// @spec openspec/changes/ticket-pages-english/specs/client-portal-site/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { actionFormIn } from '../src/site/lib/actionForm.js'
import { fieldWordsIn } from '../src/site/lib/blockLayout.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(
	readFileSync(
		join(ROOT, 'lib', 'Settings', 'sites', 'mijn-conduction.json'),
		'utf8',
	),
)
const layout = site.portal.blockLayout

/**
 * The first layout entry of a type that matches.
 *
 * @param {string} type The block type.
 * @param {(entry: object) => boolean} match Which entry.
 * @return {object} The entry.
 */
function entryOf(type, match) {
	const entry = layout.find((one) => one.type === type && match(one))
	assert.ok(entry, `a ${type} entry`)
	return entry
}

const messages = entryOf('messages', (one) => one.display === 'conversation')
const details = entryOf(
	'detail',
	(one) => one.collection === 'clientRequests' && one.fieldWords?.priority,
)

test('the conversation heading is worded in both languages', () => {
	assert.equal(messages.label, 'Gesprek')
	assert.equal(messages.labels.en, 'Conversation')
})

test('the reply field is labelled in both languages', () => {
	const field = messages.askForm.fields.description
	assert.equal(field.label, 'Je antwoord')
	assert.equal(field.labels.en, 'Your reply')
})

test('the Details labels read in English', () => {
	const words = fieldWordsIn(details.fieldWords, 'en')
	assert.deepEqual(
		['reference', 'priority', 'handlerName', 'followerNames', 'agreement'].map(
			(field) => words[field].label,
		),
		['Number', 'Priority', 'Handler', 'Followers', 'Agreement'],
	)
})

test('the Details labels read as before in Dutch', () => {
	const words = fieldWordsIn(details.fieldWords, 'nl')
	assert.deepEqual(
		['reference', 'priority', 'handlerName', 'followerNames', 'agreement'].map(
			(field) => words[field].label,
		),
		['Nummer', 'Prioriteit', 'Behandelaar', 'Volgers', 'Afspraak'],
	)
})

test('the priority words match the Dutch ones the entry already had', () => {
	const nl = fieldWordsIn(details.fieldWords, 'nl').priority.valueLabels
	assert.deepEqual(nl, details.valueLabels.priority)
	const en = fieldWordsIn(details.fieldWords, 'en').priority.valueLabels
	assert.deepEqual(Object.keys(en), Object.keys(nl))
	assert.equal(en.normal, 'P3, question or small problem')
})

test('the reply and submit buttons are worded in both languages', () => {
	const form = messages.askForm
	assert.deepEqual(
		['nl', 'en'].map((locale) => {
			const { label, submitLabel } = actionFormIn(form, locale)
			return [label, submitLabel]
		}),
		[
			['Reageren', 'Verstuur antwoord'],
			['Reply', 'Send reply'],
		],
	)
})
