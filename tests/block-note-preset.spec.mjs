// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A side-column note's button may open its call to action with fields filled
// in: "Meld een storing" on Mijn Conduction opens the new ticket as an outage
// (client-support-contract REQ-CSP-005).
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	notePresetOf,
} from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const OUTAGE = {
	app: 'pipelinq',
	collection: 'clientRequests',
	type: 'collection',
	place: 'aside',
	title: 'Storing? Bel direct.',
	text: 'Een P1 pakken we binnen een uur op.',
	link: { label: 'Meld een storing' },
	action: 'createRequest',
	preset: { requestType: 'storing' },
	tone: 'inverse',
}

const WHERE = {
	app: 'pipelinq',
	blocks: [{ type: 'collection', collection: 'clientRequests' }],
}

test('the outage note opens its action with the outage filled in', () => {
	const [note] = asideNotesFor([OUTAGE], WHERE, 'nl')
	assert.equal(note.action, 'createRequest')
	assert.deepEqual(note.preset, { requestType: 'storing' })
})

test('a note without an action keeps no preset', () => {
	const linked = {
		...OUTAGE,
		action: undefined,
		link: { label: 'Tickets', route: '/tickets' },
	}
	const [note] = asideNotesFor([linked], WHERE, 'nl')
	assert.equal(note.route, '/tickets')
	assert.equal(note.preset, undefined)
})

test('a preset keeps at most five plain fields with a short text', () => {
	assert.deepEqual(
		notePresetOf({
			preset: {
				requestType: ' storing ',
				'bad field': 'x',
				number: 3,
				empty: ' ',
				long: 'a'.repeat(201),
				b: '2',
				c: '3',
				d: '4',
				e: '5',
			},
		}),
		{ requestType: 'storing', b: '2', c: '3', d: '4', e: '5' },
	)
	assert.equal(notePresetOf({ preset: ['storing'] }), null)
	assert.equal(notePresetOf({ preset: { 'bad field': 'x' } }), null)
	assert.equal(notePresetOf({}), null)
})

test('the note button hands its preset to the page, which opens the form with it', () => {
	const block = read('src/site/components/mijn/BlockNote.vue')
	assert.match(block, /\$emit\('action', note\.action, note\.preset \|\| null\)/)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /openFromAction\(action, preset = null(, headButton = null)?\)/)
	assert.match(page, /\.\.\.\(preset \? \{ preset \} : \{\}\)/)
})

test("Mijn Conduction's outage note opens the request as an outage", () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const notes = []
	const walk = (value) => {
		if (Array.isArray(value)) {
			value.forEach(walk)
		} else if (value && typeof value === 'object') {
			if (value.action === 'createRequest' && value.tone === 'inverse') {
				notes.push(value)
			}
			Object.values(value).forEach(walk)
		}
	}
	walk(site)
	assert.equal(notes.length, 1)
	assert.deepEqual(notes[0].preset, { requestType: 'storing' })
})

test('the side-column note list passes the preset on, not only the action', () => {
	const list = read('src/site/pages/collections/AsideNoteList.vue')
	assert.match(list, /@action="\(action, preset\) => \$emit\('action', action, preset\)"/)
	assert.doesNotMatch(list, /@action="\$emit\('action', \$event\)"/)
})

test('an action block hands the preset to its form, also for a form behind a button', () => {
	const block = read('src/site/components/c/ActionBlock.vue')
	const forms = block.match(/<SchemaForm[\s\S]*?\/>/g) || []
	assert.ok(forms.length >= 2, 'both forms of the action block')
	for (const form of forms) {
		assert.match(form, /:preset="formPreset"/)
	}
})
