// SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtEnvironment, keepiq scenario "The environment tab counts what waits":
// beside the tab count, the environment page's side column carries a card that says keys and
// passwords only come here, with the open handovers and a link to the access details.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor } from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

/** Every `blockNotes` entry of mijn-commonground, as the installer reads them. */
function siteNotes() {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const found = []
	const walk = (node) => {
		if (Array.isArray(node)) {
			node.forEach(walk)
		} else if (node && typeof node === 'object') {
			if (Array.isArray(node.blockNotes)) {
				found.push(...node.blockNotes)
			}
			Object.values(node).forEach(walk)
		}
	}
	walk(site)
	return found
}

const ENVIRONMENT = { app: 'stackiq', blocks: [{ type: 'collection', collection: 'clientEnvironments' }] }
/** The environment page's side-column card that links to the access details. */
function handoverCard(lang) {
	return asideNotesFor(siteNotes(), ENVIRONMENT, lang).find(
		(note) => note.route === '/mijn/keepiq/credentialHandovers',
	)
}

test('the environment page side column says keys and passwords only come here, nl and en', () => {
	const nl = handoverCard('nl')
	assert.ok(nl, 'the environment page carries a side column card for the access details')
	assert.equal(nl.text, 'Sleutels en wachtwoorden krijg je alleen hier, nooit per mail of chat.')
	assert.equal(nl.label, 'Bekijk je toegangsgegevens')

	const en = handoverCard('en')
	assert.equal(en.text, 'You only get keys and passwords here, never by mail or chat.')
	assert.equal(en.label, 'View your access details')
})

test('the card lists the open handovers from keepiq, never a value', () => {
	const [widget] = handoverCard('nl').widgets
	assert.equal(widget.widgetKey, 'nlOwnHandovers')
	assert.deepEqual([widget.props.app, widget.props.collection], ['keepiq', 'credentialHandovers'])
})
