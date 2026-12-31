// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn Commonground's environment page shows "Domein en inloggen" in its side
// column (board commonground/PtEnvironment), filled from the client's own
// environment record, with no figure of its own (portaliq#5269).
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor } from '../src/site/components/mijn/blockNotes.js'
import { domainItems } from '../src/site/widgets/nlOwnDomain/domain.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const WHERE = {
	app: 'stackiq',
	blocks: [{ type: 'detail', collection: 'clientEnvironments' }],
}

// shaped like stackiq's clientEnvironments row
const RECORD = {
	host: 'werkplek.noorderwaard.nl',
	otherHosts: ['cloud.noorderwaard.nl'],
	certificateValidUntil: '2027-02-04',
	identityProvider: 'Entra ID (OpenID Connect)',
	groupSync: 'Groepen uit Entra ID, elk uur',
	secondFactorForAdmins: 'Verplicht',
}

const tr = (key) => key
const day = (value) => (typeof value === 'string' ? value : '')

/**
 * The site's side-column note titled `title`, in `locale`.
 *
 * @param {string} title The note's title in that language.
 * @param {string} locale The page language.
 * @return {object|undefined} The note.
 */
function sideNote(title, locale) {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	return asideNotesFor(site.portal.blockNotes, WHERE, locale).find(
		(note) => note.title === title,
	)
}

test('Domein en inloggen draws the nlOwnDomain widget on the environment, nl and en', () => {
	for (const [locale, title] of [
		['nl', 'Domein en inloggen'],
		['en', 'Domain and sign-in'],
	]) {
		const note = sideNote(title, locale)
		assert.ok(note, `the ${locale} note is drawn`)
		assert.equal(note.text, '', 'no hand-written lines remain')
		assert.deepEqual(
			note.widgets.map((widget) => [
				widget.widgetKey,
				widget.props.app,
				widget.props.collection,
			]),
			[['nlOwnDomain', 'stackiq', 'clientEnvironments']],
		)
	}
})

test('the domain widget shows the six facts of the environment', () => {
	const items = domainItems(RECORD, tr, day)
	assert.deepEqual(
		items.map((item) => item.key),
		[
			'domain',
			'aliases',
			'certificateEnds',
			'identityProvider',
			'groupSync',
			'adminSecondStep',
		],
	)
	assert.equal(items[0].value, 'werkplek.noorderwaard.nl')
	assert.equal(items[1].value, 'cloud.noorderwaard.nl')
	assert.equal(items[2].value, '2027-02-04')
	assert.equal(items[5].value, 'Verplicht')
})

test('the domain widget leaves out a fact the environment does not have and invents none', () => {
	const items = domainItems({ host: 'werkplek.noorderwaard.nl' }, tr, day)
	assert.deepEqual(
		items.map((item) => item.key),
		['domain'],
	)
	assert.deepEqual(domainItems(null, tr, day), [])
})
