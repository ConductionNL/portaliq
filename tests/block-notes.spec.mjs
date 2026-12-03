// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal's own note under a contributed block (blockNotes): the Mijn
// Zuidwaard maintenance contract under planninq's installations.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { blockNoteFor } from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const NOTE = {
	app: 'planninq',
	collection: 'clientInstallations',
	title: 'Onderhoudscontract',
	text: 'Na de oplevering kun je kiezen voor Basis of Zeker.',
	label: 'Vergelijk Basis en Zeker',
	route: '/onderhoudscontract',
	translations: {
		en: { title: 'Maintenance contract', text: 'After the handover you can choose.', label: 'Compare Basis and Zeker' },
	},
}

test('the note under its block, in Dutch', () => {
	assert.deepEqual(
		blockNoteFor([NOTE], { app: 'planninq', collection: 'clientInstallations' }, 'nl'),
		{
			title: 'Onderhoudscontract',
			text: 'Na de oplevering kun je kiezen voor Basis of Zeker.',
			label: 'Vergelijk Basis en Zeker',
			route: '/onderhoudscontract',
		},
	)
})

test('in English, also for en-GB', () => {
	for (const locale of ['en', 'en-GB']) {
		const note = blockNoteFor([NOTE], { app: 'planninq', collection: 'clientInstallations' }, locale)
		assert.equal(note.title, 'Maintenance contract')
		assert.equal(note.label, 'Compare Basis and Zeker')
	}
})

test('another app or another block gets no note', () => {
	assert.equal(blockNoteFor([NOTE], { app: 'pipelinq', collection: 'clientInstallations' }, 'nl'), null)
	assert.equal(blockNoteFor([NOTE], { app: 'planninq', collection: 'clientProjects' }, 'nl'), null)
	const anyApp = { ...NOTE, app: undefined }
	assert.ok(blockNoteFor([anyApp], { app: 'pipelinq', collection: 'clientInstallations' }, 'nl'))
})

test('no notes, no text, or a link that leaves the site', () => {
	assert.equal(blockNoteFor(null, { collection: 'clientInstallations' }, 'nl'), null)
	assert.equal(blockNoteFor([{ collection: 'x' }], { collection: 'x' }, 'nl'), null)
	const away = blockNoteFor([{ collection: 'x', text: 'A note.', label: 'Away', route: '//example.com' }], { collection: 'x' }, 'nl')
	assert.deepEqual(away, { title: '', text: 'A note.', label: '', route: '' })
})

test('Mijn Zuidwaard places the maintenance contract under the installations, nl and en', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	const [note] = site.portal.blockNotes
	// The shell serves link.label and link.route flat (PortalBlockNotes).
	const served = { ...note, label: note.link.label, route: note.link.route }
	const nl = blockNoteFor([served], { app: 'planninq', collection: 'clientInstallations' }, 'nl')
	assert.equal(nl.title, 'Onderhoudscontract')
	assert.match(nl.text, /€ 165/)
	assert.equal(nl.route, '/onderhoudscontract')
	assert.ok(site.pages.some((page) => page.route === '/onderhoudscontract'), 'the link opens a page of the site')
	const en = blockNoteFor([served], { app: 'planninq', collection: 'clientInstallations' }, 'en')
	assert.equal(en.label, 'Compare Basis and Zeker')
	for (const text of [nl.text, en.text, nl.title, en.title]) {
		assert.ok(!text.includes('—'), 'no em-dash')
	}
})

test('the page draws the note under a collection block', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /<BlockNote\s+v-if="item.kind === 'table' && blockNoteOf\(item\)"/)
	assert.match(page, /this\.portal\?\.blockNotes/)
	const shell = read('lib/Service/Cms/PortalShell.php')
	assert.match(shell, /'blockNotes'\s+=> \$this->blockNotes->project/)
})
