#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-school-displays.spec.mjs: the Mijn omgeving displays of the school
// portals (site-school-blocks wave 2), as the plain functions they draw from.
//
// Usage:
//   node --test tests/site-school-displays.spec.mjs
//
// @spec openspec/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { calendarItems } from '../src/shared/recordPage.js'
import {
	amountOf,
	barRows,
	cardParts,
	chipRows,
	dateRows,
	dayTitleOf,
	markText,
	numberOf,
	overlineOf,
	placeText,
	rowActionLabel,
	segmentsOf,
	statusText,
	subtitleOf,
	textOf,
	titled,
	toneOf,
} from '../src/site/components/mijn/displays.js'
import {
	dateLineOf,
	firstNameOf,
	greetingActionsFor,
	greetingEyebrowFor,
	greetingFor,
	greetingLineFor,
	portalTextIn,
} from '../src/site/components/mijn/greeting.js'
import { homeGreets, homeListsTasks } from '../src/site/components/mijn/home.js'
import {
	decidedInWords,
	statusNoteInWords,
} from '../src/site/components/mijn/rows.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { resolveBlocks } from '../src/site/pages/collections/pageBlocks.js'

const COLLECTION = {
	id: 'meldingen',
	fieldConfigs: {
		reden: { valueLabels: { sick: 'Ziek' } },
		status: { valueLabels: { seen: 'Gezien door de leerkracht' } },
	},
}

test('a value reads as its word, a missing field as nothing', () => {
	assert.equal(textOf({ reden: 'sick' }, 'reden', COLLECTION), 'Ziek')
	assert.equal(textOf({ reden: 'other' }, 'reden', COLLECTION), 'other')
	assert.equal(textOf({ count: 3 }, 'count'), '3')
	assert.equal(textOf({ nested: { a: 1 } }, 'nested'), '')
	assert.equal(textOf({}, 'missing'), '')
	assert.equal(textOf({ a: 'x' }, ''), '')
})

test('the line under a status says who set it and when, as wilgenboom/MijnLijst reads it', () => {
	const [row] = dateRows(
		[
			{
				id: 'r1',
				status: 'approved',
				besluitDoor: 'Meester Daan',
				besluitOp: '2026-10-01T08:20:00',
			},
		],
		{
			statusField: 'status',
			statusNoteField: 'besluitDoor',
			statusNoteAtField: 'besluitOp',
		},
	)
	assert.equal(row.statusNoteAt, '2026-10-01T08:20:00')
	const tr = mijnTranslator(null, 'nl')
	const today = new Date(2026, 9, 5, 9, 0)
	assert.equal(
		decidedInWords(
			{ who: row.statusNote, at: row.statusNoteAt },
			{ today, tr, locale: 'nl' },
		),
		'Meester Daan, 1 oktober 8:20 uur',
	)
	assert.equal(
		decidedInWords(
			{ who: 'Juf Esra', at: '2026-10-05T08:12:00' },
			{ today, tr, locale: 'nl' },
		),
		'Juf Esra, vandaag 8:12 uur',
	)
	assert.equal(
		decidedInWords({ who: 'Juf Esra', at: '' }, { today, tr, locale: 'nl' }),
		'Juf Esra',
		'no moment: the name alone',
	)
	assert.equal(
		decidedInWords(
			{ who: '', at: '2026-10-05T08:12:00' },
			{ today, tr, locale: 'nl' },
		),
		'Vandaag 8:12 uur',
	)
	assert.equal(
		decidedInWords(
			{ who: 'Ms Esra', at: '2026-10-01T08:20:00' },
			{ today, tr: mijnTranslator(null, 'en'), locale: 'en' },
		),
		'Ms Esra, 1 October 8:20',
	)
})

test('dated rows carry every part the block names, with the status tone', () => {
	const block = {
		dateField: 'datum',
		titleFields: ['kind', 'reden'],
		quoteField: 'toelichting',
		statusField: 'status',
		statusNoteField: 'gezienDoor',
		statusTones: { seen: 'success' },
	}
	const [row] = dateRows(
		[
			{
				id: 'r1',
				datum: '2026-10-05',
				kind: 'Sami',
				reden: 'sick',
				toelichting: 'Buikgriep',
				status: 'seen',
				gezienDoor: 'Juf Esra, 8.12 uur',
			},
		],
		block,
		COLLECTION,
	)
	assert.equal(row.key, 'r1')
	assert.equal(row.date, '2026-10-05')
	assert.equal(row.title, 'Sami · Ziek')
	assert.equal(row.quote, 'Buikgriep')
	assert.equal(row.status, 'Gezien door de leerkracht')
	assert.equal(row.tone, 'success')
	assert.equal(row.statusNote, 'Juf Esra, 8.12 uur')
	assert.equal(
		toneOf({ status: 'open' }, block),
		'neutral',
		'a value without a tone is neutral',
	)
	assert.equal(
		toneOf({ status: 'seen' }, { ...block, statusTones: { seen: 'purple' } }),
		'neutral',
	)
})

test('a card gains a sub line, a status with its note and what is coming up', () => {
	const parts = cardParts(
		{
			groep: 'Groep 7',
			leerkracht: 'Meester Daan',
			vandaag: 'Op school',
			notitie: 'Gym om 13.15 uur',
			binnenkort: 'Woensdag: kinderboerderij',
		},
		{
			subtitleFields: ['groep', 'leerkracht'],
			statusField: 'vandaag',
			noteField: 'notitie',
			soonField: 'binnenkort',
			statusTones: { 'Op school': 'success' },
		},
	)
	assert.deepEqual(parts, {
		subtitle: 'Groep 7 · Meester Daan',
		status: 'Op school',
		tone: 'success',
		note: 'Gym om 13.15 uur',
		soon: 'Woensdag: kinderboerderij',
	})
})

test('marks read with a decimal comma in Dutch and bars are a share of the maximum', () => {
	assert.equal(numberOf('7,9'), 7.9)
	assert.equal(numberOf(''), null)
	assert.equal(numberOf('acht'), null)
	assert.equal(markText(7.9, 'nl'), '7,9')
	assert.equal(markText(8, 'en'), '8.0')
	const bars = barRows(
		[
			{ vak: 'Rekenen', cijfer: 7.9 },
			{ vak: 'Taal', cijfer: '8,3' },
			{ vak: 'Gym', cijfer: null },
			{ vak: '', cijfer: 6 },
		],
		{ labelField: 'vak', valueField: 'cijfer' },
		'nl',
	)
	assert.deepEqual(
		bars.map((bar) => [bar.label, bar.text, bar.width]),
		[
			['Rekenen', '7,9', '79%'],
			['Taal', '8,3', '83%'],
		],
	)
	assert.equal(
		barRows([{ vak: 'X', cijfer: 30 }], {
			labelField: 'vak',
			valueField: 'cijfer',
			max: 20,
		})[0].width,
		'100%',
		'a bar never runs past its track',
	)
})

test('a mark below the pass mark is marked low, and so is a low average', () => {
	const [row] = chipRows(
		[{ vak: 'Wiskunde A', cijfers: [5.2, '6,1', 4.7, 'x'], gemiddelde: 5.4 }],
		{
			labelField: 'vak',
			valuesField: 'cijfers',
			averageField: 'gemiddelde',
			lowBelow: 5.5,
		},
		'nl',
	)
	assert.deepEqual(row.marks, [
		{ text: '5,2', low: true },
		{ text: '6,1', low: false },
		{ text: '4,7', low: true },
	])
	assert.equal(row.average, '5,4')
	assert.equal(row.averageLow, true)
	assert.equal(
		chipRows([{ vak: 'X', cijfers: [3] }], {
			labelField: 'vak',
			valuesField: 'cijfers',
		})[0].marks[0].low,
		false,
		'no pass mark, nothing is low',
	)
})

test('a segmented figure shares out its total, from a field or a fixed target', () => {
	const block = {
		segments: [
			{ field: 'goedgekeurd', label: 'Goedgekeurd', tone: 'positive' },
			{ field: 'wachtend', label: 'Wacht', tone: 'waiting' },
			{ field: 'terug', label: 'Terug', tone: 'warning' },
		],
		target: 480,
	}
	const figure = segmentsOf({ goedgekeurd: 96, wachtend: 16, terug: 8 }, block)
	assert.equal(figure.total, 480)
	assert.deepEqual(
		figure.segments.map((segment) => segment.width),
		['20.00%', '3.33%', '1.67%'],
	)
	assert.equal(
		segmentsOf(
			{ goedgekeurd: 10, wachtend: 10, terug: 0, doel: 40 },
			{ ...block, totalField: 'doel', target: undefined },
		).total,
		40,
	)
	assert.equal(
		segmentsOf(
			{ goedgekeurd: 3, wachtend: 1, terug: 0 },
			{ segments: block.segments },
		).total,
		4,
		'without a total, the parts are the whole',
	)
	assert.equal(segmentsOf(null, block), null)
})

test('the greeting goes by the hour and uses only a real first name', () => {
	const tr = (key, vars) => key.replace('{name}', vars?.name ?? '')
	assert.equal(
		greetingFor(
			{ displayName: 'Fatima Hulstkamp' },
			new Date(2026, 9, 5, 8, 30),
			tr,
		),
		'Good morning, Fatima',
	)
	assert.equal(
		greetingFor(
			{ displayName: 'Fatima Hulstkamp' },
			new Date(2026, 9, 5, 14),
			tr,
		),
		'Good afternoon, Fatima',
	)
	assert.equal(
		greetingFor(
			{ displayName: 'Fatima Hulstkamp' },
			new Date(2026, 9, 5, 19),
			tr,
		),
		'Good evening, Fatima',
	)
	assert.equal(
		greetingFor({ displayName: '123456782' }, new Date(2026, 9, 5, 9), tr),
		'Good morning',
	)
	assert.equal(firstNameOf({ name: 'ref-1', subjectRef: 'ref-1' }), '')
	assert.equal(firstNameOf(null), '')
})

test('a portal may word the greeting without a comma and the date in lower case', () => {
	const tr = (key, vars) => key.replace('{name}', vars?.name ?? '')
	const fenna = { displayName: 'Fenna Roelofs' }
	const morning = new Date(2026, 11, 3, 9)
	assert.equal(
		greetingFor(fenna, morning, tr, { comma: false }),
		'Good morning Fenna',
	)
	assert.equal(greetingFor(fenna, morning, tr, {}), 'Good morning, Fenna')
	assert.equal(greetingFor(null, morning, tr, { comma: false }), 'Good morning')
	assert.equal(
		dateLineOf('donderdag 3 december 2026'),
		'Donderdag 3 december 2026',
	)
	assert.equal(
		dateLineOf('donderdag 3 december 2026', false),
		'donderdag 3 december 2026',
	)
})

test('/mijn hands its heading to a greeting only on one home page that has one', () => {
	const greeting = { page: { blocks: [{ type: 'greeting' }, { type: 'tasks' }] } }
	assert.equal(homeGreets([greeting]), true)
	assert.equal(homeGreets([greeting, greeting]), false)
	assert.equal(homeGreets([{ page: { blocks: [{ type: 'tasks' }] } }]), false)
	assert.equal(homeGreets([]), false)
})

test('a greeting resolves its action like a cta, and an unknown action is none', () => {
	const contribution = {
		actions: [{ id: 'createExcuseRequest', type: 'create' }],
		collections: [],
	}
	const [known] = resolveBlocks(
		{
			blocks: [
				{
					type: 'greeting',
					action: 'createExcuseRequest',
					label: 'Afwezig melden',
				},
			],
		},
		contribution,
	)
	assert.equal(known.kind, 'greeting')
	assert.equal(known.action.id, 'createExcuseRequest')
	const [plain] = resolveBlocks({ blocks: [{ type: 'greeting' }] }, contribution)
	assert.equal(plain.kind, 'greeting')
	assert.equal(plain.action, null)
})

test('a calendar item carries its source meta line', () => {
	const items = calendarItems(
		{
			sources: [
				{
					collection: 'agenda',
					startField: 'start',
					titleField: 'titel',
					metaField: 'wie',
				},
			],
		},
		{
			agenda: {
				objects: [
					{
						id: 'e1',
						start: '2026-10-07',
						titel: 'Schoolfotograaf',
						wie: 'Woensdag, Vera en Sami',
					},
				],
			},
		},
		null,
	)
	assert.equal(items[0].meta, 'Woensdag, Vera en Sami')
	const plain = calendarItems(
		{
			sources: [
				{ collection: 'agenda', startField: 'start', titleField: 'titel' },
			],
		},
		{ agenda: { objects: [{ id: 'e1', start: '2026-10-07', titel: 'X' }] } },
		null,
	)
	assert.equal(plain[0].meta, '')
})

// rows-status-note-per-state: learniq's absence page says who saw a report
// while it is still being decided (wilgenboom/MijnLijst).
test('a status with its own note reads its own field, moment and template; other statuses keep statusNoteField', () => {
	const block = {
		statusField: 'lifecycle',
		statusNoteField: 'decidedBy',
		statusNoteAtField: 'decidedAt',
		statusNotes: {
			submitted: {
				field: 'seenBy',
				atField: 'seenAt',
				template: 'Gezien door {name} om {time} uur',
			},
		},
	}
	const [submitted, approved, unseen] = dateRows(
		[
			{
				id: 'a',
				lifecycle: 'submitted',
				seenBy: 'Juf Esra',
				seenAt: '2026-10-05T08:12:00',
				decidedBy: '',
			},
			{
				id: 'b',
				lifecycle: 'approved',
				seenBy: 'Juf Esra',
				decidedBy: 'Meester Daan',
				decidedAt: '2026-10-01T08:20:00',
			},
			{ id: 'c', lifecycle: 'submitted', seenBy: '', seenAt: '' },
		],
		block,
	)
	const today = new Date(2026, 9, 5, 9, 0)
	const context = { today, tr: mijnTranslator(null, 'nl'), locale: 'nl' }
	const words = (entry) =>
		statusNoteInWords(
			{
				who: entry.statusNote,
				at: entry.statusNoteAt,
				template: entry.statusNoteTemplate,
			},
			context,
		)

	assert.equal(words(submitted), 'Gezien door Juf Esra om 8.12 uur')
	assert.equal(
		words(approved),
		'Meester Daan, 1 oktober 8:20 uur',
		'a status without its own note keeps the decision line',
	)
	assert.equal(words(unseen), '', 'nobody saw it yet: no line')
	assert.equal(
		statusNoteInWords(
			{
				who: 'Ms Esra',
				at: '2026-10-01T08:12:00',
				template: 'Seen by {name} on {date} at {time}',
			},
			{ ...context, tr: mijnTranslator(null, 'en'), locale: 'en' },
		),
		'Seen by Ms Esra on 1 October at 8:12',
	)
	assert.equal(
		statusNoteInWords(
			{ who: 'Juf Esra', at: '', template: 'Gezien door {name} {time}' },
			context,
		),
		'Gezien door Juf Esra',
		'no moment: the placeholder is left out',
	)
	assert.deepEqual(
		dateRows([{ lifecycle: 'toString', decidedBy: 'Meester Daan' }], block)[0]
			.statusNote,
		'Meester Daan',
		"only the block's own entries count, not inherited object keys",
	)
})

test('a dated row with a titleTemplate reads as one sentence, else its title fields joined', () => {
	// learniq's "Je begeleiders": "Petra Bakker", not "Petra · Bakker".
	const block = {
		display: 'rows',
		titleFields: ['givenName', 'familyName'],
		titleTemplate: '{givenName} {familyName}',
	}
	assert.equal(
		dateRows([{ id: 't1', givenName: 'Petra', familyName: 'Bakker' }], block)[0]
			.title,
		'Petra Bakker',
	)
	// A name without a value falls back to the joined fields.
	assert.equal(titled({ givenName: 'Petra' }, block), 'Petra')
	assert.equal(
		titled(
			{ givenName: 'Sami', familyName: 'Rekenen' },
			{ titleFields: ['givenName', 'familyName'] },
		),
		'Sami · Rekenen',
	)
})

test('a home page with its own tasks block lists the tasks once, so the overview leaves its own list out', () => {
	const own = {
		page: {
			blocks: [
				{ type: 'greeting' },
				{ type: 'tasks', collections: ['mijnTaken'] },
			],
		},
	}
	const bare = { page: { blocks: [{ type: 'greeting' }, { type: 'cases' }] } }
	assert.equal(
		homeListsTasks([own]),
		true,
		"Zuiddrecht: dossiq's home page carries the highlight task",
	)
	assert.equal(homeListsTasks([bare]), false)
	assert.equal(
		homeListsTasks([own, bare]),
		false,
		'several home pages: the overview keeps its own list',
	)
	assert.equal(homeListsTasks([]), false)
})

test('a block that declares hideWhenEmpty leaves the page once it has loaded with no rows', async () => {
	// Live on Wilgenboom: learniq's "Wacht op de school" declares hideWhenEmpty
	// and still read "Hier staat nog niets."; the board draws no such block.
	const { hiddenWhenEmpty } = await import(
		new URL('../src/site/pages/collections/hiddenWhenEmpty.js', import.meta.url)
	)
	const item = { kind: 'table', block: { hideWhenEmpty: true } }
	assert.equal(hiddenWhenEmpty(item, { loading: false, rows: [] }), true)
	assert.equal(
		hiddenWhenEmpty(item, { loading: true, rows: [] }),
		false,
		'while loading it stays',
	)
	assert.equal(hiddenWhenEmpty(item, { loading: false, rows: [{ id: 1 }] }), false)
	assert.equal(
		hiddenWhenEmpty({ kind: 'table', block: {} }, { loading: false, rows: [] }),
		false,
		'without the key the empty text shows as before',
	)
	assert.equal(
		hiddenWhenEmpty(
			{ kind: 'richText', block: { hideWhenEmpty: true } },
			{ loading: false, rows: [] },
		),
		false,
	)
	assert.match(
		readFileSync(
			new URL(
				'../src/site/pages/collections/ContributionPage.vue',
				import.meta.url,
			),
			'utf8',
		),
		/hiddenWhenEmpty\(item, \{/,
	)
})

test('a page the menu lists once per record draws no switcher of its own', async () => {
	// Live on Wilgenboom: Fenna's page opened with "Kies voor wie" and all three
	// children; board wilgenboom/Detail has none, the menu is the switcher.
	const { showsRecordSwitcher } = await import(
		new URL('../src/site/pages/collections/recordSwitcher.js', import.meta.url)
	)
	const rows = [{ id: 'f1' }, { id: 'r1' }]
	assert.equal(
		showsRecordSwitcher({ records: { collection: 'kids' } }, rows),
		true,
	)
	assert.equal(
		showsRecordSwitcher(
			{ records: { collection: 'kids' }, perRecord: 'kids' },
			rows,
		),
		false,
	)
	assert.equal(showsRecordSwitcher({ records: { collection: 'kids' } }, []), false)
	assert.equal(
		showsRecordSwitcher({ record: { collection: 'kids' } }, rows),
		false,
		'a record page without records never switched',
	)
	assert.equal(showsRecordSwitcher(null, rows), false)
	assert.match(
		readFileSync(
			new URL(
				'../src/site/pages/collections/ContributionPage.vue',
				import.meta.url,
			),
			'utf8',
		),
		/<RecordSwitcher\s+v-if="showsSwitcher"/,
	)
})

test('a portal words a line under the greeting from the company facts, never a half line', () => {
	const session = {
		organisationName: 'Bakkerij De Gouden Korst',
		organisationFacts: {
			organisationName: 'Bakkerij De Gouden Korst',
			kvkNumber: '90012345',
		},
	}
	const template =
		'Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}.'
	assert.equal(
		greetingLineFor(template, session),
		'Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90012345.',
	)
	assert.equal(
		greetingLineFor(template, { organisationName: 'Bakkerij De Gouden Korst' }),
		'',
	)
	assert.equal(
		greetingLineFor('Je bent ingelogd voor {organisationName}.', {
			organisationName: 'X BV',
		}),
		'Je bent ingelogd voor X BV.',
	)
	assert.equal(greetingLineFor('', session), '')
	assert.equal(greetingLineFor(undefined, session), '')
	assert.equal(greetingLineFor(template, null), '')
})

test('a portal words a line over the greeting, leaving out a part it cannot fill (board conduction/PtHome)', () => {
	const template = '{organisationName} · klant sinds {clientSince}'
	const full = {
		organisationName: 'Gemeente Zuiddrecht',
		organisationFacts: { clientSince: '2024' },
	}
	assert.equal(
		greetingEyebrowFor(template, full),
		'Gemeente Zuiddrecht · klant sinds 2024',
	)
	// A part without its value is left out; the rest of the line stays.
	assert.equal(
		greetingEyebrowFor(template, { organisationName: 'Gemeente Zuiddrecht' }),
		'Gemeente Zuiddrecht',
	)
	// Nothing to fill: no line, so the greeting shows its date.
	assert.equal(greetingEyebrowFor(template, null), '')
	assert.equal(greetingEyebrowFor('', full), '')
	assert.equal(greetingEyebrowFor(undefined, full), '')
	assert.equal(greetingEyebrowFor('Klantportaal', null), 'Klantportaal')
	// In the page language, as the line under the greeting.
	assert.equal(
		greetingEyebrowFor(
			portalTextIn(
				template,
				{ en: '{organisationName} · client since {clientSince}' },
				'en',
			),
			full,
		),
		'Gemeente Zuiddrecht · client since 2024',
	)
	const block = readFileSync(
		new URL('../src/site/components/mijn/GreetingBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(block, /v-if="eyebrow"[\s\S]*?v-else-if="today"/)
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	assert.equal(site.portal.greetingEyebrow, template)
})

test('a dated row writes a number in the page language: a grade reads 6,9 on a Dutch page', () => {
	const block = { titleFields: ['courseName'], statusField: 'value' }
	const rows = [{ id: 'g1', courseName: 'Engels', value: 6.9 }]
	assert.equal(dateRows(rows, block, null, 'nl')[0].status, '6,9')
	assert.equal(dateRows(rows, block, null, 'en')[0].status, '6.9')
	assert.equal(dateRows(rows, block)[0].status, '6.9', 'no locale: as stored')
	assert.equal(
		dateRows([{ id: 'g2', value: 'Goed' }], block, null, 'nl')[0].status,
		'Goed',
		'text stays text',
	)
	assert.equal(
		dateRows([{ id: 'g3', value: 7 }], block, null, 'nl')[0].status,
		'7',
	)
	const labelled = { fieldConfigs: { value: { valueLabels: { 1: 'Voldaan' } } } }
	assert.equal(
		dateRows([{ id: 'g4', value: 1 }], block, labelled, 'nl')[0].status,
		'Voldaan',
		'a value label wins',
	)
})

test('a row carries a line above its title: its day, "Vandaag" today, then its fields (vaartveld/MyOverview)', () => {
	const block = { overlineDateField: 'dueAt', overlineFields: ['courseName'] }
	const now = new Date(2026, 9, 5, 9, 0)
	const nl = { now, tr: mijnTranslator(null, 'nl'), locale: 'nl' }
	const en = { now, tr: mijnTranslator(null, 'en'), locale: 'en' }
	assert.equal(
		overlineOf(
			{ dueAt: '2026-10-05T08:30:00+02:00', courseName: 'Nederlands' },
			block,
			null,
			nl,
		),
		'Vandaag · Nederlands',
	)
	assert.equal(
		overlineOf({ dueAt: '2026-10-02', courseName: 'Economie' }, block, null, nl),
		'Vrijdag 2 okt · Economie',
	)
	assert.equal(
		overlineOf({ dueAt: '2026-10-02', courseName: 'Economie' }, block, null, en),
		'Friday 2 Oct · Economie',
	)
	assert.equal(
		overlineOf({ dueAt: '2025-10-02' }, block, null, nl),
		'Donderdag 2 okt 2025',
	)
	assert.equal(overlineOf({ courseName: 'Engels' }, block, null, nl), 'Engels')
	assert.equal(overlineOf({ dueAt: 'not a date' }, block, null, nl), '')
	assert.equal(overlineOf({ dueAt: '2026-10-05' }, {}, null, nl), '')
})

test('a rows block may name the words of its status; the tone stays on the stored value', () => {
	const block = {
		statusField: 'handIn',
		statusLabels: {
			open: 'Open',
			submitted: 'Ingeleverd',
			late: 'Te laat ingeleverd',
		},
		statusTones: { open: 'warning', submitted: 'success', late: 'error' },
	}
	const [open, late, other] = dateRows(
		[{ handIn: 'open' }, { handIn: 'late' }, { handIn: 'returned' }],
		block,
	)
	assert.equal(open.status, 'Open')
	assert.equal(open.tone, 'warning')
	assert.equal(late.status, 'Te laat ingeleverd')
	assert.equal(late.tone, 'error')
	// A value without words reads as stored, as before.
	assert.equal(other.status, 'returned')
	assert.equal(other.tone, 'neutral')
	// The collection's own words still serve when the block names none.
	assert.equal(
		statusText({ reden: 'sick' }, { statusField: 'reden' }, COLLECTION),
		'Ziek',
	)
	assert.equal(
		statusText({ value: 6.9 }, { statusField: 'value' }, null, 'nl'),
		'6,9',
	)
})

test('a portal places at most two buttons beside the greeting, in the page language (greeting-actions-from-the-portal)', () => {
	const actions = [
		{
			label: 'Iets aanvragen of melden',
			route: '/woo-verzoek-indienen',
			labels: { en: 'Request or report something' },
		},
		{ label: 'Uw gegevens bekijken', route: '/mijn/details' },
		{ label: 'Derde', route: '/contact' },
	]
	assert.deepEqual(greetingActionsFor(actions, 'nl'), [
		{
			label: 'Iets aanvragen of melden',
			route: '/woo-verzoek-indienen',
			primary: true,
		},
		{ label: 'Uw gegevens bekijken', route: '/mijn/details', primary: false },
	])
	assert.equal(
		greetingActionsFor(actions, 'en')[0].label,
		'Request or report something',
	)
	assert.equal(
		greetingActionsFor(actions, 'en-GB')[0].label,
		'Request or report something',
		'the language of a regional tag',
	)
	assert.equal(
		greetingActionsFor(actions, 'en')[1].label,
		'Uw gegevens bekijken',
		'no English label: the label',
	)
	assert.deepEqual(
		greetingActionsFor(
			[
				{ label: 'Weg', route: 'https://example.com' },
				{ label: '', route: '/x' },
				{ label: 'Twee', route: '//x' },
			],
			'nl',
		),
		[],
	)
	assert.deepEqual(greetingActionsFor(null, 'nl'), [])
	assert.deepEqual(greetingActionsFor('x', 'nl'), [])
	// Board conduction/PtHome: the main action is the second button.
	assert.deepEqual(
		greetingActionsFor(
			[
				{ label: 'Vraag een app aan', route: '/aanvragen' },
				{
					label: 'Nieuw ticket',
					route: '/tickets',
					primary: true,
					icon: 'Plus',
				},
			],
			'nl',
		),
		[
			{ label: 'Vraag een app aan', route: '/aanvragen', primary: false },
			{
				label: 'Nieuw ticket',
				route: '/tickets',
				primary: true,
				icon: 'Plus',
			},
		],
	)
})

test('a dated row shows its amount in euros when the block names an amount field', () => {
	// Mijn Zuidwaard (board zuidwaard/PtOverview): "Thermostaat extra zone · € 185 · Open".
	const block = {
		titleFields: ['invoiceNumber'],
		amountField: 'grossAmount',
		statusField: 'lifecycleState',
	}
	const [row] = dateRows(
		[
			{
				id: 'f1',
				invoiceNumber: 'VF-2026-0318',
				grossAmount: 185,
				lifecycleState: 'issued',
			},
		],
		block,
		null,
		'nl',
	)
	assert.equal(row.amount.replace(/\s/g, ' '), '€ 185,00')
	assert.equal(
		amountOf({ grossAmount: '6560.0' }, block, 'en').replace(/\s/g, ' '),
		'€6,560.00',
	)
	assert.equal(
		amountOf({ grossAmount: 'x' }, block, 'nl'),
		'',
		'no number, no amount',
	)
	assert.equal(
		amountOf({ grossAmount: 185 }, {}, 'nl'),
		'',
		'no amountField, no amount',
	)
})

test('a lesson row is titled by its day and its button names that day', () => {
	// Mijn Zuiddrecht (board vaartveld/Detail): "Dinsdag 6 oktober" with
	// "Inschrijven voor dinsdag 6 oktober" under it.
	const now = new Date(2026, 9, 5)
	const block = { titleDateField: 'startsAt', subtitleField: 'placesLeftLine' }
	const lesson = {
		id: 'l1',
		startsAt: '2026-10-06T15:20:00',
		placesLeftLine: 'Nog 6 plekken',
	}
	assert.equal(dayTitleOf(lesson, block, 'nl', now), 'Dinsdag 6 oktober')
	assert.equal(dayTitleOf(lesson, block, 'en', now), 'Tuesday 6 October')
	assert.equal(
		dayTitleOf({ startsAt: '2027-01-05T15:20:00' }, block, 'nl', now),
		'Dinsdag 5 januari 2027',
		'another year names it',
	)
	assert.equal(dayTitleOf(lesson, {}, 'nl', now), '', 'no titleDateField, no day')
	const [row] = dateRows([lesson], block, null, 'nl')
	assert.match(row.title, /^Dinsdag 6 oktober( \d{4})?$/)
	const titled = dateRows(
		[{ ...lesson, room: '2.14' }],
		{ ...block, titleFields: ['room'] },
		null,
		'nl',
	)[0]
	assert.match(titled.title, /^Dinsdag 6 oktober( \d{4})?, 2\.14$/)

	const action = {
		id: 'signUp',
		label: 'Inschrijven voor deze les',
		rowLabel: 'Inschrijven voor {startsAt:day}',
	}
	assert.equal(
		rowActionLabel(action, lesson, 'nl', now),
		'Inschrijven voor dinsdag 6 oktober',
	)
	assert.equal(
		rowActionLabel(
			{ ...action, rowLabel: 'Sign up for {startsAt:day}' },
			lesson,
			'en',
			now,
		),
		'Sign up for Tuesday 6 October',
	)
	assert.equal(
		rowActionLabel(
			{ ...action, rowLabel: 'Kom naar {room}' },
			{ room: '2.14' },
			'nl',
			now,
		),
		'Kom naar 2.14',
	)
	assert.equal(
		rowActionLabel(action, { startsAt: '' }, 'nl', now),
		'Inschrijven voor deze les',
		'an empty place falls back to the label',
	)
	assert.equal(
		rowActionLabel({ id: 'x', label: 'Go' }, lesson, 'nl', now),
		'Go',
		'no rowLabel, the label',
	)
})

test('a dated row writes its sub line as a sentence: dates in words, an empty part left out, a sentence per status', () => {
	// shillinq's invoices on Mijn Zuidwaard (board zuidwaard/PtOverview).
	const now = new Date('2026-12-03T10:00:00')
	const block = {
		display: 'rows',
		statusField: 'lifecycleState',
		subtitleField: 'invoiceType',
		subtitleTemplate:
			'factuur {invoiceNumber} · {invoiceDate} · betalen voor {dueDate}',
		subtitleTemplates: { paid: 'factuur {invoiceNumber} · {invoiceDate}' },
	}
	const open = {
		id: 'a',
		invoiceNumber: '2026-0944',
		invoiceDate: '2026-11-28',
		dueDate: '2026-12-12',
		lifecycleState: 'issued',
	}
	assert.equal(
		dateRows([open], block, null, 'nl', now)[0].subtitle,
		'factuur 2026-0944 · 28 november · betalen voor 12 december',
	)
	assert.equal(
		subtitleOf(
			open,
			{
				...block,
				subtitleTemplate:
					'invoice {invoiceNumber} · {invoiceDate} · pay before {dueDate}',
			},
			null,
			'en',
			now,
		),
		'invoice 2026-0944 · 28 November · pay before 12 December',
	)
	const paid = {
		...open,
		invoiceNumber: '2026-0917',
		invoiceDate: '2026-11-07',
		lifecycleState: 'paid',
	}
	assert.equal(
		subtitleOf(paid, block, null, 'nl', now),
		'factuur 2026-0917 · 7 november',
	)
	// A part whose field is empty is left out; last year's date names its year.
	assert.equal(
		subtitleOf(
			{ invoiceNumber: 'X-1', invoiceDate: '2025-11-07T09:00:00Z' },
			block,
			null,
			'nl',
			now,
		),
		'factuur X-1 · 7 november 2025',
	)
	// Without a sentence the sub line stays its field.
	assert.equal(
		dateRows(
			[{ invoiceType: 'standaard' }],
			{ display: 'rows', subtitleField: 'invoiceType' },
			null,
			'nl',
			now,
		)[0].subtitle,
		'standaard',
	)
	assert.equal(
		subtitleOf(
			{ lifecycleState: 'toString' },
			{ statusField: 'lifecycleState', subtitleTemplates: {} },
		),
		'',
	)
})

test("the greeting line and the menu card read the page language, else the portal's own", () => {
	const line = 'Je bent ingelogd voor {organisationName}.'
	const lines = { en: 'You are logged in for {organisationName}.' }
	assert.equal(
		portalTextIn(line, lines, 'en'),
		'You are logged in for {organisationName}.',
	)
	assert.equal(
		portalTextIn(line, lines, 'en-GB'),
		'You are logged in for {organisationName}.',
	)
	assert.equal(
		portalTextIn(
			line,
			{ 'en-GB': 'Signed in for {organisationName}.', en: 'x' },
			'en-GB',
		),
		'Signed in for {organisationName}.',
	)
	assert.equal(portalTextIn(line, lines, 'nl'), line)
	assert.equal(portalTextIn(line, lines, 'fr'), line)
	assert.equal(portalTextIn(line, { en: '  ' }, 'en'), line)
	assert.equal(portalTextIn(line, null, 'en'), line)
	assert.equal(portalTextIn(undefined, ['x'], 'en'), '')
	assert.equal(
		greetingLineFor(portalTextIn(line, lines, 'en'), {
			organisationName: 'Bakkerij De Gouden Korst',
		}),
		'You are logged in for Bakkerij De Gouden Korst.',
	)
	const page = readFileSync(
		new URL(
			'../src/site/pages/collections/ContributionPage.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(
		page,
		/portalTextIn\(\s*this\.portal\?\.greetingLine,\s*this\.portal\?\.greetingLines,\s*this\.lang,?\s*\)/,
	)
	const area = readFileSync(
		new URL('../src/site/components/AccountArea.vue', import.meta.url),
		'utf8',
	)
	assert.match(
		area,
		/portalTextIn\(\s*menu\?\.cardLabel,\s*menu\?\.cardLabels,\s*this\.locale,?\s*\)/,
	)
})

test("a dated row's sentence may name a path into a field", () => {
	// shillinq's invoice titled by what it is for (board zuidwaard/PtOverview).
	const now = new Date('2026-12-03T10:00:00')
	const row = {
		invoiceNumber: 'VF-2026-0318',
		invoiceDate: '2026-11-29',
		invoiceLines: [
			{
				itemName: 'Thermostaat extra zone slaapkamer',
				netAmount: 152.89,
				deliveredOn: '2026-11-20',
			},
		],
	}
	const block = {
		display: 'rows',
		titleFields: ['invoiceNumber'],
		titleTemplate: '{invoiceLines.0.itemName}',
		subtitleTemplate:
			'factuur {invoiceNumber} · {invoiceDate} · geleverd {invoiceLines.0.deliveredOn}',
	}
	const [entry] = dateRows([row], block, null, 'nl', now)
	assert.equal(entry.title, 'Thermostaat extra zone slaapkamer')
	assert.equal(
		entry.subtitle,
		'factuur VF-2026-0318 · 29 november · geleverd 20 november',
	)
	assert.equal(placeText(row, 'invoiceLines.0.netAmount', null, 'nl'), '152,89')
	// A path that leads nowhere, or ends on a structure, leaves the place empty:
	// the title falls back to its fields, the sub line drops the part.
	assert.equal(
		dateRows([{ ...row, invoiceLines: [] }], block, null, 'nl', now)[0].title,
		'VF-2026-0318',
	)
	assert.equal(placeText(row, 'invoiceLines.0', null, 'nl'), '')
	assert.equal(placeText(row, 'invoiceLines.toString', null, 'nl'), '')
	assert.equal(
		subtitleOf({ invoiceNumber: 'X' }, block, null, 'nl', now),
		'factuur X',
	)
})

// A dated row about a person: initials where no date tile stands, a list of
// names in words in its title, and a block that keeps only some rows
// (board zuidwaard/PtProject, the technician who comes).
test('a dated row without a date shows the initials of its person', async () => {
	const { dateRows, initialsOf } =
		await import('../src/site/components/mijn/displays.js')
	assert.equal(initialsOf({ who: 'Kees Rozendaal' }, 'who'), 'KR')
	assert.equal(initialsOf({ who: 'Niek van Doorn' }, 'who'), 'ND')
	assert.equal(initialsOf({ who: 'Youssef' }, 'who'), 'Y')
	assert.equal(initialsOf({ who: ['Kees Rozendaal', 'Niek'] }, 'who'), 'KR')
	assert.equal(initialsOf({ who: '' }, 'who'), '')
	assert.equal(initialsOf({ who: 'Kees' }, undefined), '')
	const [row] = dateRows([{ id: 't1', assignedTo: 'Kees Rozendaal' }], {
		avatarField: 'assignedTo',
	})
	assert.equal(row.avatar, 'KR')
	assert.equal(row.date, '')
})

test('a list in a row sentence reads as words in the page language', async () => {
	const { dateRows, listInWords } =
		await import('../src/site/components/mijn/displays.js')
	assert.equal(listInWords(['Niek', 'Youssef'], 'nl'), 'Niek en Youssef')
	assert.equal(
		listInWords(['Niek', 'Sam', 'Youssef'], 'nl'),
		'Niek, Sam en Youssef',
	)
	assert.equal(listInWords(['Niek', 'Youssef'], 'en'), 'Niek and Youssef')
	assert.equal(listInWords(['Niek'], 'en'), 'Niek')
	assert.equal(listInWords([{}, ' '], 'nl'), '')
	const block = {
		titleTemplate: '{assignedTo} komt, met {sharedWith}',
		titleFields: ['assignedTo'],
	}
	const rows = [
		{
			id: 'a',
			assignedTo: 'Kees Rozendaal',
			sharedWith: ['Niek van Doorn', 'Youssef Haddaoui'],
		},
		{ id: 'b', assignedTo: 'Kees Rozendaal', sharedWith: [] },
	]
	const [withCrew, alone] = dateRows(rows, block, null, 'nl')
	assert.equal(
		withCrew.title,
		'Kees Rozendaal komt, met Niek van Doorn en Youssef Haddaoui',
	)
	// A list without names leaves the sentence half, so the title fields name the row.
	assert.equal(alone.title, 'Kees Rozendaal')
})

test('a block with rowsWhen shows only the rows whose field holds one of its values', async () => {
	const { windowRows, rowsWhen } = await import('../src/shared/listWindow.js')
	const rows = [
		{ id: 1, status: 'done', startDate: '2026-11-01' },
		{ id: 2, status: 'open', startDate: '2026-12-03' },
		{ id: 3, status: 'open', startDate: '2026-12-04' },
	]
	const block = {
		rowsWhen: { field: 'status', in: ['open', 'in_progress'] },
		sort: { field: 'startDate', direction: 'asc' },
		limit: 1,
	}
	assert.deepEqual(
		windowRows(rows, block).rows.map((row) => row.id),
		[2],
	)
	assert.equal(windowRows(rows, block).more, true)
	assert.equal(rowsWhen(rows, {}).length, 3)
	assert.equal(rowsWhen(rows, { rowsWhen: { field: 'status', in: [] } }).length, 3)
})

// A dated row with a list under its text (board zuidwaard/PtProject, what the
// client can prepare for the visit).
test('a dated row lists the entries of its list field', async () => {
	const { dateRows, listItemsOf } =
		await import('../src/site/components/mijn/displays.js')
	assert.deepEqual(
		listItemsOf(
			{
				prep: [
					'De meterkast is bereikbaar.',
					' ',
					{ text: 'De radiatoren staan open.' },
					{},
					null,
				],
			},
			'prep',
		),
		['De meterkast is bereikbaar.', 'De radiatoren staan open.'],
	)
	assert.deepEqual(listItemsOf({ prep: 'niet een lijst' }, 'prep'), [])
	assert.deepEqual(listItemsOf({ prep: ['a'] }, undefined), [])
	assert.equal(
		listItemsOf(
			{ prep: Array.from({ length: 30 }, (v, i) => `stap ${i}`) },
			'prep',
		).length,
		20,
	)
	const [row] = dateRows(
		[{ id: 't1', title: 'Inbedrijfstelling', prep: ['Iemand is thuis.'] }],
		{ listField: 'prep', titleFields: ['title'] },
	)
	assert.deepEqual(row.items, ['Iemand is thuis.'])
	const [plain] = dateRows([{ id: 't2', title: 'Montage' }], {
		titleFields: ['title'],
	})
	assert.deepEqual(plain.items, [])
})

test('a row hands its callout to the foot of the block, in the page language', async () => {
	const { dateRows } = await import('../src/site/components/mijn/displays.js')
	const block = {
		titleFields: ['title'],
		subtitleField: 'note',
		calloutField: 'callout',
	}
	const rows = [
		{
			id: 'a',
			title: 'Subsidie ISDE 2026',
			note: '',
			callout: 'De subsidie wordt op jouw rekening gestort.',
		},
		{ id: 'b', title: 'Aanbetaling 40%' },
	]
	const [subsidy, deposit] = dateRows(rows, block, null, 'nl')
	assert.equal(subsidy.callout, 'De subsidie wordt op jouw rekening gestort.')
	assert.equal(subsidy.subtitle, '')
	assert.equal(deposit.callout, '')
	const [none] = dateRows(rows, { titleFields: ['title'] }, null, 'nl')
	assert.equal(none.callout, '')
})

test('a consent row draws its status as a switch, a signed mandate keeps its pill (rows-switch)', async () => {
	const { switchOf } = await import('../src/site/components/mijn/displays.js')
	const block = { statusField: 'state', switchValues: { on: 'on', off: 'off' } }
	assert.equal(switchOf({ state: 'on' }, block), 'on')
	assert.equal(switchOf({ state: 'off' }, block), 'off')
	assert.equal(switchOf({ state: 'signed' }, block), '')
	assert.equal(switchOf({}, block), '')
	assert.equal(switchOf({ state: 'on' }, { statusField: 'state' }), '')
	assert.equal(
		switchOf({ state: 'on' }, { switchValues: { on: 'on', off: 'off' } }),
		'',
	)
	// The template draws a real switch that runs the row's one offered action.
	const source = readFileSync(
		new URL('../src/site/components/mijn/DateRows.vue', import.meta.url),
		'utf8',
	)
	assert.match(source, /role="switch"/)
	assert.match(
		source,
		/:aria-checked="\s*switchOf\(\s*entry\.row,?\s*\)\s*===\s*'on'/,
	)
	assert.match(
		source,
		/\$emit\('rowAction', actionsFor\(entry\.row\)\[0\], entry\.row\)/,
	)
	assert.match(
		source,
		/v-if="\s*!switchOf\(\s*entry\.row,?\s*\)\s*&&\s*actionsFor\(\s*entry\.row,?\s*\)\.length\s*>\s*0\s*"/,
	)
})
