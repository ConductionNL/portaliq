// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Boards conduction/PtEnvironment and commonground/PtEnvironment: the side
// column of the environment page carries "Toegangsgegevens" (keys only here,
// with a link to the handed-over credentials) and "Back-ups". Configuration
// over the generic block notes; the portal never states figures it cannot read.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	blockNoteFor,
	noteForRecord,
	notesAt,
} from '../src/site/components/mijn/blockNotes.js'
import { filledHead, recordHeadFor } from '../src/site/lib/recordHead.js'

function site(name) {
	return JSON.parse(
		readFileSync(
			new URL(`../lib/Settings/sites/${name}.json`, import.meta.url),
			'utf8',
		),
	).portal
}

const where = {
	app: 'stackiq',
	blocks: [{ type: 'detail', collection: 'clientEnvironments' }],
}

for (const name of ['mijn-conduction', 'mijn-commonground']) {
	test(`${name} puts access details and back-ups beside the environment`, () => {
		const own = site(name).blockNotes
		for (const locale of ['nl', 'en']) {
			const notes = asideNotesFor(own, where, locale).filter(
				(note) => note.display !== 'widget',
			)
			assert.deepEqual(
				notes.map((note) => note.title),
				[
					// The board puts the domain and sign-in block first on
					// mijn-commonground (PtEnvironment).
					...(name === 'mijn-commonground'
						? [
								locale === 'nl'
									? 'Domein en inloggen'
									: 'Domain and sign-in',
							]
						: []),
					locale === 'nl' ? 'Toegangsgegevens' : 'Access details',
					'Back-ups',
					...(name === 'mijn-conduction'
						? [
								locale === 'nl'
									? 'Laatste wijzigingen'
									: 'Latest changes',
							]
						: []),
				],
			)
			for (const note of notes) {
				assert.doesNotMatch(note.text ?? '', /—/)
				assert.doesNotMatch(note.text ?? '', /\b(u|uw)\b/i)
			}
		}
		const creds = own.find(
			(note) =>
				note.collection === 'clientEnvironments'
				&& note.title === 'Toegangsgegevens',
		)
		assert.equal(creds.link.route, '/mijn/keepiq/credentialHandovers')
		assert.equal(creds.link.label, 'Bekijk je toegangsgegevens')
		assert.equal(creds.translations.en.label, 'View your access details')
	})
}

test('mijn-conduction puts the maintenance window above the access details (board conduction/PtEnvironment "Onderhoudsvenster")', () => {
	const own = site('mijn-conduction').blockNotes
	for (const locale of ['nl', 'en']) {
		const [first, second] = asideNotesFor(own, where, locale)
		assert.equal(first.display, 'widget')
		const widget = first.widget
		assert.equal(widget.widgetKey, 'nlOwnMaintenance')
		assert.equal(widget.props.collection, 'clientMaintenance')
		assert.equal(widget.props.display, 'card')
		assert.equal(widget.props.mark, 'hex')
		assert.equal(widget.props.label, 'Maintenance window')
		assert.deepEqual(
			widget.props.actions.map((action) => action.href),
			['/mijn/stackiq/clientMaintenance', '/onderhoud-verplaatsen'],
		)
		assert.equal(
			second.title,
			locale === 'nl' ? 'Toegangsgegevens' : 'Access details',
		)
	}
})

test('mijn-commonground puts the planned update first beside the environment (board commonground/PtEnvironment "Update gepland")', () => {
	const own = site('mijn-commonground').blockNotes
	for (const locale of ['nl', 'en']) {
		const [first, second] = asideNotesFor(own, where, locale)
		assert.equal(first.display, 'widget')
		const widget = first.widget
		assert.equal(widget.widgetKey, 'nlOwnMaintenance')
		assert.equal(widget.props.app, 'stackiq')
		assert.equal(widget.props.collection, 'clientMaintenance')
		assert.equal(widget.props.display, 'card')
		assert.equal(widget.props.label, 'Planned update')
		assert.deepEqual(
			widget.props.actions.map((action) => action.href),
			['/mijn/stackiq/clientMaintenance', '/onderhoud-verplaatsen'],
		)
		assert.equal(
			second.title,
			locale === 'nl' ? 'Domein en inloggen' : 'Domain and sign-in',
		)
	}
})

for (const name of ['mijn-conduction', 'mijn-commonground']) {
	test(`${name} keeps its maintenance card after the viewer fill, as the page draws it`, () => {
		for (const locale of ['nl', 'en']) {
			const notes = notesAt(site(name).blockNotes, {
				app: 'stackiq',
				blocks: where.blocks,
				locale,
				place: 'aside',
			})
				.map((note) => noteForRecord(note, null, { locale }))
				.filter((note) => note !== null)
			assert.equal(notes[0].display, 'widget')
			assert.equal(notes[0].widget.widgetKey, 'nlOwnMaintenance')
		}
	})
}

test('mijn-conduction draws the back-up runs and the latest changes beside the environment (board conduction/PtEnvironment)', () => {
	const notes = asideNotesFor(site('mijn-conduction').blockNotes, where, 'nl')
	const widgetsOf = (title) =>
		notes
			.find((note) => note.title === title)
			.widgets.map((widget) => [
				widget.widgetKey,
				widget.props.app,
				widget.props.collection,
			])
	assert.deepEqual(widgetsOf('Back-ups'), [
		['nlOwnBackups', 'stackiq', 'clientEnvironmentBackups'],
	])
	assert.deepEqual(widgetsOf('Laatste wijzigingen'), [
		['nlOwnChanges', 'stackiq', 'clientEnvironmentEvents'],
	])
	// The board draws the list under its heading with no line of text.
	for (const locale of ['nl', 'en']) {
		const changes = asideNotesFor(
			site('mijn-conduction').blockNotes,
			where,
			locale,
		).find(
			(note) =>
				note.title
				=== (locale === 'nl' ? 'Laatste wijzigingen' : 'Latest changes'),
		)
		assert.ok(changes, 'a note with a title and a widget is kept without text')
		assert.equal(changes.text, '')
	}
})

test('mijn-conduction heads the environment page with its organisation', () => {
	const head = site('mijn-conduction').pageHeads['stackiq:clientEnvironments']
	assert.equal(head.eyebrow, 'Omgeving · {organisationName}')
	assert.equal(head.translations.en.eyebrow, 'Environment · {organisationName}')
})

test('Mijn commonground.nu heads the open environment with its data line (board commonground/PtEnvironment)', () => {
	const heads = site('mijn-commonground').recordHeads
	const head = recordHeadFor(heads, {
		app: 'stackiq',
		collection: 'clientEnvironments',
	})
	assert.ok(head)
	const record = {
		host: 'noorderwaard.commonground.nu',
		nextcloudVersion: '33.0.1',
		hostingLocation: 'Nederland',
		packageName: 'Gemeente',
		testHost: 'test.noorderwaard.commonground.nu',
	}
	assert.equal(
		filledHead(head, record, 'nl').meta,
		'Nextcloud 33.0.1 · Nederland · pakket Gemeente · testomgeving test.noorderwaard.commonground.nu',
	)
	assert.equal(
		filledHead(head, { ...record, testHost: '' }, 'en').meta,
		'Nextcloud 33.0.1 · Nederland · Gemeente package',
		'a part whose field is empty is left out',
	)
	assert.doesNotMatch(JSON.stringify(head), /hostingParty|Centric/)
})

test('Mijn commonground.nu words the stored hosting location in the page language (board commonground/PtEnvironment: Nederland)', () => {
	const head = recordHeadFor(site('mijn-commonground').recordHeads, {
		app: 'stackiq',
		collection: 'clientEnvironments',
	})
	const record = {
		nextcloudVersion: '33.0.1',
		hostingLocation: 'NL',
		packageName: 'Gemeente',
	}
	assert.equal(
		filledHead(head, record, 'nl').meta,
		'Nextcloud 33.0.1 · Nederland · pakket Gemeente',
	)
	assert.equal(
		filledHead(head, record, 'en').meta,
		'Nextcloud 33.0.1 · the Netherlands · Gemeente package',
	)
	assert.equal(
		filledHead(head, { ...record, hostingLocation: 'BE' }, 'nl').meta,
		'Nextcloud 33.0.1 · BE · pakket Gemeente',
		'a value without a word reads as stored',
	)
	assert.equal(record.hostingLocation, 'NL', 'the record itself is not changed')
})

test('mijn-conduction puts storage and users under the environment (board conduction/PtEnvironment)', () => {
	const own = site('mijn-conduction').blockNotes
	for (const locale of ['nl', 'en']) {
		const note = blockNoteFor(
			own,
			{ app: 'stackiq', collection: 'clientEnvironments', type: 'detail' },
			locale,
		)
		assert.ok(note)
		assert.equal(
			note.title,
			locale === 'nl' ? 'Opslag en gebruikers' : 'Storage and users',
		)
		assert.doesNotMatch(note.text, /—/)
		assert.equal(note.widgets.length, 1)
		assert.equal(note.widgets[0].widgetKey, 'nlOwnUsage')
		assert.equal(note.widgets[0].props.collection, 'clientEnvironments')
	}
	// The side column keeps only its own notes.
	assert.equal(
		asideNotesFor(own, where, 'nl').some(
			(note) => note.title === 'Opslag en gebruikers',
		),
		false,
	)
})

test('the contribution page draws the widgets of a note under a block', () => {
	const page = readFileSync(
		new URL(
			'../src/site/pages/collections/ContributionPage.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(page, /v-for="widget in blockNoteOf\(item\)\.widgets \|\| \[\]"/)
})

test('mijn-commonground shows the six domain and sign-in facts the board names', () => {
	const note = site('mijn-commonground').blockNotes.find(
		(entry) => entry.title === 'Domein en inloggen',
	)
	assert.equal(note.place, 'aside')
	assert.deepEqual(
		note.widget[0].props.fields.map((field) => field.field),
		[
			'host',
			'otherHosts',
			'certificateValidUntil',
			'identityProvider',
			'groupSync',
			'secondFactorForAdmins',
		],
	)
})
