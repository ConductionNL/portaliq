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
} from '../src/site/components/mijn/blockNotes.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { filledHead, recordHeadFor } from '../src/site/lib/recordHead.js'

function site(name) {
	return JSON.parse(
		readFileSync(
			new URL(`../lib/Settings/sites/${name}.json`, import.meta.url),
			'utf8',
		),
	).portal
}

// The heading the handover list draws in the access-details card, in the
// page language; undefined for any other note.
function accessHeading(note, locale) {
	const widgets = [note.widgets ?? note.widget].flat().filter(Boolean)
	const list = widgets.find((widget) => widget.widgetKey === 'nlOwnHandovers')
	return list ? mijnTranslator(null, locale)(list.props.label) : undefined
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
			// mijn-conduction draws the access-details heading inside the
			// handover list, so its count sits beside it (portaliq#5293).
			assert.deepEqual(
				notes.map((note) => note.title || accessHeading(note, locale)),
				[
					// mijn-commonground's domain and sign-in rows come first, as
					// on board commonground/PtEnvironment (portaliq#5269).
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
				&& (note.title === 'Toegangsgegevens'
					|| accessHeading(note, 'nl') === 'Toegangsgegevens'),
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
			second.title || accessHeading(second, locale),
			locale === 'nl' ? 'Toegangsgegevens' : 'Access details',
		)
	}
})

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
		// Storage and users, then the 30-day availability and the apps, as the board draws them.
		assert.deepEqual(
			note.widgets.map((widget) => widget.widgetKey),
			['nlOwnUsage', 'nlOwnAvailability', 'nlOwnApps'],
		)
		assert.equal(note.widgets[0].props.collection, 'clientEnvironments')
		// Storage and users read their limits from the client's subscription, as on mijn-commonground.
		assert.equal(note.widgets[0].props.contractApp, 'shillinq')
		assert.equal(note.widgets[0].props.licencesField, 'contractedSeats')
		// The two sentences stand under their own lines, as the board draws them, not under the last widget.
		assert.equal(note.text, '')
		assert.deepEqual(Object.keys(note.widgets[0].props.notes), [
			'storage',
			'users',
		])
		assert.match(
			note.widgets[0].props.notes.storage.note,
			/Back-ups tellen niet mee/,
		)
		assert.match(note.widgets[0].props.notes.users.note, /Meer nodig/)
		assert.equal(
			note.widgets[1].props.collection,
			'clientEnvironmentAvailability',
		)
		// The availability heading is an English key the widget translates, at card-heading size.
		assert.equal(note.widgets[1].props.label, 'Availability, last 30 days')
		assert.equal(note.widgets[1].props.display, 'card')
		assert.equal(note.widgets[2].props.appsField, 'apps')
		// The apps draw as the board's table, with "Plan alle updates" beside the heading and an action per state.
		assert.equal(note.widgets[2].props.display, 'table')
		assert.equal(note.widgets[2].props.link.label, 'Plan alle updates')
		assert.deepEqual(
			note.widgets[2].props.actions.map((one) => one.kind),
			['planned', 'update'],
		)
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
	assert.match(
		page,
		/v-for="widget in blockNote(?:Of|Under)\(item\)\.widgets \|\| \[\]"/,
	)
})

test('a widget-only note with display widget survives the viewer fill (board conduction/PtEnvironment "Onderhoudsvenster")', () => {
	const own = site('mijn-conduction').blockNotes
	const notes = asideNotesFor(own, where, 'nl').map((note) =>
		noteForRecord(note, null, {
			locale: 'nl',
			viewer: 'Fatima el Idrissi',
			mandates: [],
		}),
	)
	assert.equal(notes.includes(null), false)
	const card = notes.find((note) =>
		(note.widgets || []).some(
			(widget) => widget.widgetKey === 'nlOwnMaintenance',
		),
	)
	assert.ok(card, 'the maintenance card note is drawn')
})

// Board commonground/PtEnvironment draws the back-ups once, in the side
// column. stackiq also puts a Back-ups card in the main column of the
// environment page (board conduction/PtEnvironment keeps it there), so
// mijn-commonground hides that card and mijn-conduction keeps it.
test('mijn-commonground shows the back-ups once, in the side column', () => {
	const hidesMainBackups = (name) => (site(name).blockLayout ?? []).some((entry) =>
		entry.app === 'stackiq'
		&& entry.page === 'environment'
		&& entry.type === 'collection'
		&& entry.collection === 'clientEnvironmentBackups'
		&& entry.hidden === true)
	assert.equal(hidesMainBackups('mijn-commonground'), true)
	assert.equal(hidesMainBackups('mijn-conduction'), false)
	const aside = site('mijn-commonground').blockNotes
		.filter((note) => note.app === 'stackiq' && note.place === 'aside')
		.map((note) => note.title)
	assert.ok(aside.includes('Back-ups'), 'the side column keeps its Back-ups card')
})
