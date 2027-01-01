#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// zuiddrecht-resident-boards.spec.mjs: the displays a contribution and a
// portal declare to draw the Mijn Zuiddrecht boards
// (zuiddrecht-resident-pages-match-the-boards), the route of every control
// those displays move, and the control: a block, page or menu that declares
// none of the keys renders the markup it had.
//
// Usage:
//   node --test tests/zuiddrecht-resident-boards.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { ACCOUNT_ROUTE, buildNav, shellSections } from '../src/shared/portalNav.js'
import { caseCard } from '../src/site/components/mijn/cases.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { accountCrumbs } from '../src/site/lib/accountArea.js'
import { residentMenuGroups } from '../src/site/lib/residentMenu.js'
import { pageOwnsHeading } from '../src/site/pages/registry.js'
import { loadSfc, renderComponent, renderSfc, useVueLoader } from './support/render-sfc.mjs'

// A detail card's actions come from a lazy map of the c/ components.
useVueLoader()

function bundle(locale) {
	return JSON.parse(
		readFileSync(
			new URL(`../src/shared/i18n/${locale}.json`, import.meta.url),
			'utf8',
		),
	)
}
function translator(locale) {
	const strings = bundle(locale)
	// A key the bundle lacks is handed back as it is, placeholders and all,
	// so the mijn components fall back to their own strings.
	return (key, vars = {}) =>
		(strings[key] || key).replace(/\{(\w+)\}/g, (match, name) =>
			name in vars ? String(vars[name]) : match,
		)
}
const nl = translator('nl')
const mijn = mijnTranslator(null, 'nl')
const href = (route) => `/apps/portaliq/site?route=${encodeURIComponent(route)}`

/** Friday 2 October 2026, the day the boards were drawn. */
const TODAY = new Date(2026, 9, 2, 12, 0, 0)

const CaseCard = await loadSfc('src/site/components/mijn/CaseCard.vue')
const CasesBlock = await loadSfc('src/site/components/mijn/CasesBlock.vue')
const TasksBlock = await loadSfc('src/site/components/mijn/TasksBlock.vue')
const InboxBlock = await loadSfc('src/site/components/mijn/InboxBlock.vue')
const DocumentsBlock = await loadSfc('src/site/components/mijn/DocumentsBlock.vue')
const DetailCard = await loadSfc('src/site/components/collections/DetailCard.vue')
const CitizenCase = await loadSfc('src/site/components/e/CitizenCase.vue')

/** Dossiq's `mijnZaken`, with the turn words as the MyOverview board reads them. */
const ZAKEN = {
	id: 'mijnZaken',
	register: 'dossiq',
	schema: 'case',
	kind: 'cases',
	label: 'Mijn zaken',
	closedField: 'isFinalStatus',
	dueField: 'deadline',
	turnField: 'portalTurn',
	fieldConfigs: {
		portalTurn: {
			valueLabels: { applicant: 'Wacht op u', us: 'De gemeente is aan zet' },
		},
	},
	documents: { label: 'Documenten', provider: 'caseDocuments' },
	timeline: { label: 'Wat er is gebeurd', provider: 'caseTimeline' },
	detail: { fields: ['identifier', 'title'] },
	columns: [
		{ field: 'identifier', label: 'Zaaknummer' },
		{ field: 'title', label: 'Onderwerp' },
	],
}

const STEPS = [
	{ label: 'Ontvangen', state: 'done', date: '2026-10-03' },
	{ label: 'In behandeling', state: 'current' },
	{ label: 'Besluit', state: 'todo' },
	{ label: 'Besluit genomen', state: 'todo' },
	{ label: 'Afgehandeld', state: 'todo' },
]

const WOO = {
	id: 'c-82',
	identifier: '2026-0082',
	title: 'Verlichting fietspad Lindelaan',
	statusPublicLabel: 'Ontvangen',
	deadline: '2026-11-01',
	portalTurn: 'us',
}

const PARKEREN = {
	id: 'c-61',
	identifier: '2026-0061',
	title: 'Parkeervergunning binnenstad',
	statusPublicLabel: 'In behandeling',
	deadline: '2026-10-25',
	portalTurn: 'applicant',
}

const NAV = [
	{
		key: 'dossiq:mijnZaken',
		label: 'Uw zaak',
		contribution: { app: 'dossiq' },
		page: {
			id: 'mijnZaken',
			record: { collection: 'mijnZaken', titleFields: ['title'] },
			blocks: [{ type: 'collection', collection: 'mijnZaken' }],
		},
	},
]

test('a compact case card is the board folder: "Zaaknummer" over the title, one line over the bar, the tag in the foot', async () => {
	const card = caseCard(WOO, ZAKEN, {
		tr: mijn,
		locale: 'nl',
		today: TODAY,
		steps: STEPS,
		yourTurn: ['applicant'],
	})
	assert.equal(card.number, '2026-0082')
	assert.equal(card.numberLabel, 'Zaaknummer')
	assert.equal(card.readyBy, 'klaar uiterlijk 1 november')
	assert.equal(card.yourTurn, false)
	const html = await renderComponent(CaseCard, {
		card,
		route: '/mijn/dossiq/mijnZaken/c-82',
		display: 'compact',
	})
	assert.match(html, /pq-case-card--folder/)
	assert.match(html, /pq-case-card--compact/)
	assert.match(html, /pq-case-card__tab/)
	assert.match(html, /pq-case-card__paper/)
	assert.match(
		html,
		/pq-case-card__number[^>]*>Zaaknummer <span translate="no">2026-0082<\/span>/,
	)
	assert.match(
		html,
		/pq-case-card__link" href="\/mijn\/dossiq\/mijnZaken\/c-82">Verlichting fietspad Lindelaan<\/a>/,
	)
	assert.match(
		html,
		/pq-case-card__line[^>]*>Stap 2 van 5 · klaar uiterlijk 1 november</,
	)
	assert.match(html, /pq-case-card__bar--board/)
	// The line over the bar, the tag under both, in the foot.
	const foot = html.indexOf('pq-case-card__foot')
	assert.ok(html.indexOf('pq-case-card__line') < html.indexOf('pq-case-card__bar--board'))
	assert.ok(html.indexOf('pq-case-card__bar--board') < foot)
	assert.match(html.slice(foot), /nl-data-badge--info[^>]*>(<!--\[-->)?Ontvangen/)
	// The compact folder has no due day block: the day is in the line.
	assert.doesNotMatch(html, /mijn-case-card-due/)
	assert.doesNotMatch(html, /denhaag-case-card/)
})

test('a folder on the cases page: the tag and "Uiterlijk klaar op" with the day in the foot, the mandate under the title', async () => {
	const card = caseCard(WOO, ZAKEN, { tr: mijn, locale: 'nl', today: TODAY, steps: STEPS })
	const html = await renderComponent(CaseCard, {
		card,
		route: '/mijn/x',
		display: 'folder',
		dueLabel: 'Uiterlijk klaar op',
		mandate: 'Zaak van Bakkerij Lindelaan B.V., u ziet hem via uw machtiging',
	})
	assert.match(html, /pq-case-card-item--folder/)
	assert.match(html, /pq-case-card--folder/)
	assert.doesNotMatch(html, /pq-case-card--compact|pq-case-card--row/)
	assert.match(html, /Zaaknummer <span translate="no">2026-0082/)
	assert.match(html, /pq-case-card__via[^>]*>Zaak van Bakkerij Lindelaan B\.V\./)
	const foot = html.slice(html.indexOf('pq-case-card__foot'))
	assert.match(foot, /nl-data-badge--info[^>]*>(<!--\[-->)?Ontvangen/)
	assert.match(foot, /pq-case-card__due-label[^>]*>Uiterlijk klaar op</)
	assert.match(foot, /<strong>1 november<\/strong>/)
	// The step line and bar belong to the overview folder only.
	assert.doesNotMatch(html, /pq-case-card__bar|pq-case-card__line/)
	assert.equal((html.match(/<a /g) || []).length, 1)
	// A finished case is the neutral folder.
	const done = await renderComponent(CaseCard, {
		card: { ...card, closed: true },
		display: 'folder',
	})
	assert.match(done, /pq-case-card--closed[^"]*pq-case-card--folder/)
	assert.match(done, /nl-data-badge--neutral/)
})

test('a compact card reads "Wacht op u" in the warning tone when the resident must act', async () => {
	const card = caseCard(PARKEREN, ZAKEN, {
		tr: mijn,
		locale: 'nl',
		today: TODAY,
		yourTurn: ['applicant'],
	})
	assert.equal(card.yourTurn, true)
	const html = await renderComponent(CaseCard, { card, display: 'compact' })
	assert.match(html, /nl-data-badge--warning[^>]*>(<!--\[-->)?Wacht op u/)
	assert.doesNotMatch(html, /In behandeling/)
	// The folder draws it as the board's amber pill (#FFF4DE in #7A4F00),
	// the set's warning badge colours first, so it is a chip on an install
	// without them too (live pass 30 Nov: plain text there).
	const css = readFileSync(
		new URL('../src/site/components/mijn/CaseCard.vue', import.meta.url),
		'utf8',
	)
	const rule = css.match(
		/\.pq-case-card--folder \.pq-data-badge\.nl-data-badge--warning \{([^}]*)\}/,
	)
	assert.ok(rule, 'the folder has a warning pill rule')
	assert.match(
		rule[1],
		/--nldesign-component-status-badge-warning-background-color,\s*#fff4de/,
	)
	assert.match(rule[1], /--nldesign-component-status-badge-warning-color, #7a4f00/)
	// Without the block naming the turn values, the status stays.
	const plain = caseCard(PARKEREN, ZAKEN, { tr: mijn, locale: 'nl', today: TODAY })
	assert.equal(plain.yourTurn, false)
})

test('a row: the number over the title, the tag, "Uiterlijk klaar op" and the day', async () => {
	const card = caseCard(WOO, ZAKEN, { tr: mijn, locale: 'nl', today: TODAY })
	const html = await renderComponent(CaseCard, {
		card,
		route: '/mijn/x',
		display: 'row',
		dueLabel: 'Uiterlijk klaar op',
	})
	assert.match(html, /pq-case-card--row/)
	assert.match(html, /pq-case-card__due-label[^>]*>Uiterlijk klaar op</)
	assert.match(html, /<strong>1 november<\/strong>/)
	assert.equal((html.match(/<a /g) || []).length, 1)
})

test('the control: a card without a display is the Den Haag folder card it was', async () => {
	const card = caseCard(WOO, ZAKEN, {
		tr: mijn,
		locale: 'nl',
		today: TODAY,
		steps: STEPS,
	})
	const html = await renderComponent(CaseCard, { card, route: '/mijn/x' })
	assert.match(
		html,
		/<div class="denhaag-case-card pq-case-card"><div class="denhaag-case-card__wrapper"><span class="denhaag-case-card__background" aria-hidden="true">/,
	)
	assert.doesNotMatch(
		html,
		/pq-case-card--board|pq-case-card--compact|pq-case-card--row|nl-data-badge--info/,
	)
	assert.match(html, /Zaak 2026-0082/)
	// The step line above the bar, as before.
	assert.ok(html.indexOf('Stap 2 van 5') < html.indexOf('pq-case-card__bar'))
})

test('a cases block with showAll puts "Alle zaken" beside its heading; without it, as before', async () => {
	const base = {
		collection: ZAKEN,
		rows: [WOO, PARKEREN],
		app: 'dossiq',
		nav: NAV,
		locale: 'nl',
		today: TODAY,
		initialSteps: {},
	}
	const compact = await renderComponent(CasesBlock, {
		...base,
		block: {
			type: 'cases',
			collection: 'mijnZaken',
			display: 'compact',
			showAll: true,
			label: 'Lopende zaken',
			yourTurn: ['applicant'],
		},
	})
	assert.match(compact, /pq-cases-block__head/)
	assert.match(compact, /data-testid="mijn-cases-all"[^>]*>Alle zaken</)
	assert.match(compact, /pq-cases-block__list--compact/)
	assert.match(compact, /Wacht op u/)
	assert.equal((compact.match(/Alle zaken/g) || []).length, 1)
	const plain = await renderComponent(CasesBlock, {
		...base,
		block: { type: 'cases', collection: 'mijnZaken', label: 'Lopende zaken' },
	})
	assert.doesNotMatch(
		plain,
		/pq-cases-block__head|mijn-cases-all|pq-cases-block__list--compact|Alle zaken/,
	)
	assert.match(plain, /denhaag-case-card/)
})

test('a highlight with a tone and the due day in its line; without them, as before', async () => {
	const base = {
		collection: {
			id: 'vragenAanU',
			fields: ['summary', 'hersteltermijn', 'caseTitle'],
		},
		rows: [
			{
				id: 'q1',
				summary: 'Stuur een kopie van uw ID-bewijs',
				caseTitle: 'Voor uw aanvraag parkeervergunning',
				hersteltermijn: '2026-10-18',
			},
		],
		app: 'dossiq',
		nav: [],
		locale: 'nl',
		today: TODAY,
	}
	const toned = await renderComponent(TasksBlock, {
		...base,
		block: {
			type: 'tasks',
			collection: 'vragenAanU',
			display: 'highlight',
			tone: 'warning',
			dueInLine: true,
			dueField: 'hersteltermijn',
			titleFields: ['summary'],
			subtitleFields: ['caseTitle'],
			buttonLabel: 'Document toevoegen',
			label: 'Wat u nog moet doen',
		},
	})
	assert.match(toned, /pq-tasks-block__highlight--warning/)
	assert.match(
		toned,
		/pq-tasks-block__highlight-title[^>]*>Stuur een kopie van uw ID-bewijs</,
	)
	assert.match(toned, /Voor uw aanvraag parkeervergunning, uiterlijk 18 oktober/)
	const plain = await renderComponent(TasksBlock, {
		...base,
		block: {
			type: 'tasks',
			collection: 'vragenAanU',
			display: 'highlight',
			dueField: 'hersteltermijn',
			titleFields: ['summary'],
			subtitleFields: ['caseTitle'],
		},
	})
	assert.doesNotMatch(plain, /pq-tasks-block__highlight--|uiterlijk 18 oktober/)
	assert.match(plain, /Voor uw aanvraag parkeervergunning</)
})

test('a highlight row names its own button with buttonLabelField; without it, buttonLabel', async () => {
	const casePage = {
		id: 'zaak',
		record: { collection: 'mijnZaken' },
		blocks: [{ type: 'tasks', collection: 'vragenAanU', recordField: 'case' }],
	}
	const html = await renderComponent(TasksBlock, {
		collection: {
			id: 'vragenAanU',
			fields: ['summary', 'case', 'actionLabel'],
		},
		rows: [
			{
				id: 'q1',
				summary: 'Betaal de leges',
				case: 'c-77',
				actionLabel: 'Betalen',
			},
			{
				id: 'q2',
				summary: 'Stuur een kopie van uw ID-bewijs',
				case: 'c-78',
				actionLabel: '  ',
			},
		],
		app: 'dossiq',
		locale: 'nl',
		today: TODAY,
		nav: [{ key: 'dossiq:zaak', contribution: { app: 'dossiq' }, page: casePage }],
		block: {
			type: 'tasks',
			collection: 'vragenAanU',
			display: 'highlight',
			titleFields: ['summary'],
			buttonLabel: 'Document toevoegen',
			buttonLabelField: 'actionLabel',
		},
	})
	assert.match(html, /href="[^"]*\/c-77"[^>]*>\s*Betalen\s*</)
	assert.match(html, /href="[^"]*\/c-78"[^>]*>\s*Document toevoegen\s*</)
})

test('a highlight without a page of its own opens its case page with the button', async () => {
	const casePage = {
		id: 'zaak',
		record: { collection: 'mijnZaken' },
		blocks: [{ type: 'tasks', collection: 'vragenAanU', recordField: 'case' }],
	}
	const props = {
		collection: { id: 'vragenAanU', fields: ['summary', 'case'] },
		rows: [{ id: 'q1', summary: 'Stuur een kopie van uw ID-bewijs', case: 'c-77' }],
		app: 'dossiq',
		locale: 'nl',
		today: TODAY,
		block: {
			type: 'tasks',
			collection: 'vragenAanU',
			display: 'highlight',
			titleFields: ['summary'],
			buttonLabel: 'Document toevoegen',
		},
	}
	const withCase = await renderComponent(TasksBlock, {
		...props,
		nav: [{ key: 'dossiq:zaak', contribution: { app: 'dossiq' }, page: casePage }],
	})
	assert.match(withCase, /href="[^"]*\/c-77"[^>]*>\s*Document toevoegen/)
	const without = await renderComponent(TasksBlock, { ...props, nav: [] })
	assert.doesNotMatch(without, /Document toevoegen/)
})

test('an inbox block as a plain list: a title and "vandaag", no badge, no chevron; without it, action rows', async () => {
	const messages = [
		{
			id: 'm1',
			subject: 'Het besluit op uw Woo-verzoek is gepubliceerd',
			receivedAt: '2026-10-02T09:00:00',
			read: false,
		},
		{
			id: 'm2',
			subject: 'Uw vraag is beantwoord',
			receivedAt: '2026-10-01T10:00:00',
			read: true,
		},
		{
			id: 'm3',
			subject: 'Wij hebben uw aanvraag ontvangen',
			receivedAt: '2026-09-28T11:00:00',
			read: true,
		},
	]
	const list = await renderComponent(InboxBlock, {
		block: { type: 'inbox', display: 'list', label: 'Nieuwe berichten' },
		initialMessages: messages,
		locale: 'nl',
		today: TODAY,
	})
	assert.match(list, /data-testid="mijn-inbox-all"[^>]*>Alle berichten</)
	assert.equal((list.match(/mijn-inbox-plain-row/g) || []).length, 3)
	// Each row leads with the board's round mark (MyOverview "Recent").
	assert.equal((list.match(/class="pq-inbox-block__plain-mark" aria-hidden="true"><svg/g) || []).length, 3)
	assert.match(
		list,
		/Het besluit op uw Woo-verzoek is gepubliceerd<\/a>.{0,80}pq-inbox-block__plain-day[^>]*>vandaag</,
	)
	assert.match(list, /pq-inbox-block__plain-day[^>]*>gisteren</)
	assert.match(list, /pq-inbox-block__plain-day[^>]*>28 september</)
	assert.doesNotMatch(list, /denhaag-action|nl-data-badge|pq-action-row__chevron/)
	const rows = await renderComponent(InboxBlock, {
		block: { type: 'inbox', label: 'Nieuwe berichten' },
		initialMessages: messages,
		locale: 'nl',
		today: TODAY,
	})
	assert.match(rows, /denhaag-action/)
	assert.doesNotMatch(rows, /pq-inbox-block__plain|mijn-inbox-all/)
})

test('an inbox block with display recent lists the changes to the records, with "Alles gezien"', async () => {
	const changes = [
		{
			id: 'r1',
			subject: 'Nieuw document bij zaak 2026-0082',
			body: '<p>Raadsvoorstel fietspad Lindelaan is toegevoegd</p>\nMeer tekst',
			receivedAt: '2026-10-02T09:00:00',
			read: false,
			recordLink: { app: 'dossiq', collection: 'zaken', id: 'c-82' },
		},
		{
			id: 'r2',
			subject: 'Status gewijzigd bij zaak 2026-0061',
			body: 'Parkeervergunning binnenstad staat nu op Wacht op u',
			receivedAt: '2026-10-01T09:00:00',
			read: true,
			recordLink: { app: 'dossiq', collection: 'zaken', id: 'c-61' },
		},
		{
			id: 'm9',
			subject: 'Een gewoon bericht',
			receivedAt: '2026-10-02T08:00:00',
			read: false,
		},
	]
	const html = await renderComponent(InboxBlock, {
		block: { type: 'inbox', display: 'recent', label: 'Recent' },
		initialMessages: changes,
		locale: 'nl',
		today: TODAY,
	})
	assert.equal(
		(html.match(/mijn-inbox-recent-row/g) || []).length,
		2,
		'only messages about a record',
	)
	assert.doesNotMatch(html, /Een gewoon bericht/)
	assert.match(
		html,
		/Nieuw document bij zaak 2026-0082<\/a>.{0,120}pq-inbox-block__recent-line[^>]*>Raadsvoorstel fietspad Lindelaan is toegevoegd</,
	)
	assert.match(html, /data-testid="mijn-inbox-all-seen"[^>]*>\s*Alles gezien/)
	assert.doesNotMatch(html, /mijn-inbox-all"/, 'no "Alle berichten" link')

	const seen = await renderComponent(InboxBlock, {
		block: { type: 'inbox', display: 'recent', label: 'Recent' },
		initialMessages: changes.map((m) => ({ ...m, read: true })),
		locale: 'nl',
		today: TODAY,
	})
	assert.doesNotMatch(seen, /mijn-inbox-all-seen/, 'nothing unread, no button')

	const none = await renderComponent(InboxBlock, {
		block: { type: 'inbox', display: 'recent', label: 'Recent' },
		initialMessages: [changes[2]],
		locale: 'nl',
		today: TODAY,
	})
	assert.match(none, /Er is de laatste tijd niets veranderd aan uw zaken\./)

	const marked = []
	const vm = {
		entries: [{ unread: true, message: changes[0] }],
		messages: changes,
		api: { markMessageRead: async (m) => (marked.push(m.id), { ok: true }) },
	}
	await InboxBlock.methods.markAllSeen.call(vm)
	assert.deepEqual(marked, ['r1'])
	assert.equal(vm.messages[0].read, true)
	assert.equal(vm.marking, false)

	// A long first line stays inside its column: the words take a zero basis,
	// so the mark and the day keep their row (live pass 2 Dec: an unread
	// change with a long line wrapped the row and put the day under it).
	const css = readFileSync(
		new URL('../src/site/components/mijn/InboxBlock.vue', import.meta.url),
		'utf8',
	)
	const words = css.match(/\.pq-inbox-block__recent-words \{([^}]*)\}/)
	assert.ok(words, 'the recent words have a rule')
	assert.match(words[1], /flex: 1 1 0;/)
	assert.match(words[1], /min-inline-size: 0;/)
})

test('a documents block with upload offers "Document toevoegen" beside its heading; without it, not', async () => {
	const base = {
		collection: ZAKEN,
		record: { id: 'c-82' },
		api: {},
		locale: 'nl',
		initialAnswer: { documents: [] },
	}
	const upload = await renderComponent(DocumentsBlock, {
		...base,
		block: {
			type: 'documents',
			collection: 'mijnZaken',
			upload: true,
			label: 'Stukken',
		},
	})
	assert.match(upload, /pq-documents-block__head/)
	assert.match(upload, /data-testid="mijn-documents-upload"/)
	assert.match(upload, /Document toevoegen/)
	const plain = await renderComponent(DocumentsBlock, {
		...base,
		block: { type: 'documents', collection: 'mijnZaken' },
	})
	assert.doesNotMatch(
		plain,
		/pq-documents-block__head|mijn-documents-upload|Document toevoegen/,
	)
})

test('a detail card with a label heads its facts and may leave its history out', async () => {
	const base = { collection: ZAKEN, row: WOO, t: nl, locale: 'nl', level: 2 }
	const labelled = await renderComponent(DetailCard, {
		...base,
		label: 'Gegevens',
		showTimeline: false,
	})
	assert.match(
		labelled,
		/<h2 class="utrecht-heading-3 pq-detail__label" data-testid="detail-card-label">Gegevens<\/h2>/,
	)
	assert.doesNotMatch(labelled, /Wat er is gebeurd/)
	const plain = await renderComponent(DetailCard, base)
	assert.doesNotMatch(plain, /detail-card-label/)
	assert.match(plain, /Wat er is gebeurd/)
})

test('the case screen with display actions: the closed window as an ok notice, no status, no documents, save and withdraw kept', async () => {
	const data = {
		case: {
			id: 'c-82',
			title: 'Verlichting fietspad Lindelaan',
			toelichting: 'Graag de stukken.',
		},
		writableSet: {
			status: {
				label: 'In behandeling',
				description: 'Wij kijken of uw verzoek compleet is.',
			},
			window: { open: true },
			fields: { toelichting: { writable: true } },
			documents: { open: true },
		},
		documents: [],
		withdrawal: { declared: true, open: true },
	}
	const base = { collection: ZAKEN, row: WOO, api: {}, t: nl, initialData: data }
	const actions = await renderComponent(CitizenCase, {
		...base,
		block: { type: 'citizenCase', collection: 'mijnZaken', display: 'actions' },
	})
	assert.match(actions, /pq-citizen-case--actions/)
	assert.doesNotMatch(
		actions,
		/data-testid="case-status"|data-testid="case-documents"/,
	)
	assert.match(actions, /data-testid="case-save"/)
	// The board's "Aanvraag intrekken", in the danger tone.
	assert.match(
		actions,
		/utrecht-button--danger pq-case-withdraw" data-testid="case-withdraw"[^>]*>Aanvraag intrekken</,
	)
	// No field the resident may change: nothing to save, no save button.
	const nothingToSave = await renderComponent(CitizenCase, {
		...base,
		block: { type: 'citizenCase', collection: 'mijnZaken', display: 'actions' },
		initialData: {
			...data,
			writableSet: {
				...data.writableSet,
				fields: { toelichting: { writable: false, reason: 'Dicht.' } },
			},
		},
	})
	assert.doesNotMatch(nothingToSave, /data-testid="case-save"/)
	assert.match(nothingToSave, /data-testid="case-withdraw"/)
	const closed = await renderComponent(CitizenCase, {
		...base,
		block: { type: 'citizenCase', collection: 'mijnZaken', display: 'actions' },
		initialData: {
			...data,
			writableSet: {
				...data.writableSet,
				window: { open: false, reason: 'U hoeft nu niets te doen.' },
			},
		},
	})
	assert.match(
		closed,
		/utrecht-alert utrecht-alert--ok pq-case-ok" role="status" data-testid="case-window-closed"/,
	)
	assert.match(closed, /U hoeft nu niets te doen\./)
	const plain = await renderComponent(CitizenCase, base)
	assert.match(plain, /data-testid="case-status"/)
	assert.match(plain, /data-testid="case-documents"/)
	assert.doesNotMatch(plain, /pq-citizen-case--actions|pq-case-ok/)
})

// case-outcome-block REQ-COC-003: board CaseCompleted draws the outcome above
// the steps, so a contributed case page mounts the case screen with
// `display: outcome` there; the block is the outcome and nothing else.
test('the case screen with display outcome: only the ended case outcome, nothing for a running case', async () => {
	const ended = {
		case: {
			id: 'c-76',
			title: 'Verlichting fietspad Lindelaan',
			resultPublicLabel: 'Deels openbaar gemaakt',
			resultPublicDescription: 'In het besluit leest u waarom.',
		},
		outcome: {
			labelField: 'resultPublicLabel',
			descriptionField: 'resultPublicDescription',
		},
		writableSet: {
			ended: true,
			status: { label: 'Afgehandeld', description: 'Uw verzoek is afgehandeld.' },
			window: { open: false, reason: 'Afgehandeld.' },
			fields: {},
			documents: { open: true },
		},
		documents: [],
		withdrawal: { declared: true, open: false },
	}
	const block = { type: 'citizenCase', collection: 'mijnZaken', display: 'outcome' }
	const base = { collection: ZAKEN, row: WOO, api: {}, t: nl, block }
	const html = await renderComponent(CitizenCase, { ...base, initialData: ended })
	assert.match(html, /data-testid="case-outcome"/)
	// The site bundle carries the heading: on a contributed page the case
	// screen gets the collections translator, which does not read the
	// account pages' own strings (a live pass read "Outcome" on nl).
	assert.equal(bundle('nl').Outcome, 'Uitkomst')
	assert.match(html, />\s*Uitkomst\s*</)
	assert.match(html, /data-testid="case-outcome-label"><strong>Deels openbaar gemaakt<\/strong>/)
	assert.match(html, /data-testid="case-outcome-description"[^>]*>\s*In het besluit leest u waarom\./)
	// Nothing else of the case screen: the page's own blocks carry those.
	assert.doesNotMatch(
		html,
		/data-testid="citizen-case"|data-testid="case-status"|data-testid="case-documents"|data-testid="case-withdraw"|data-testid="case-window-closed"/,
	)
	const running = await renderComponent(CitizenCase, {
		...base,
		initialData: { ...ended, writableSet: { ...ended.writableSet, ended: false } },
	})
	assert.doesNotMatch(running, /data-testid="case-outcome"|data-testid="citizen-case"|case-loading|case-unavailable/)
	// The full screen still draws its own outcome; actions-only draws none.
	const plain = await renderComponent(CitizenCase, { ...base, block: undefined, initialData: ended })
	assert.match(plain, /data-testid="citizen-case"/)
	assert.match(plain, /data-testid="case-outcome"/)
	const actions = await renderComponent(CitizenCase, {
		...base,
		block: { ...block, display: 'actions' },
		initialData: ended,
	})
	assert.doesNotMatch(actions, /data-testid="case-outcome"/)
})

test('a page whose record is its heading owns the h1, and passes through Mijn zaken in the breadcrumb', () => {
	const entry = {
		key: 'dossiq:mijnZaken',
		label: 'Uw zaak',
		contribution: { app: 'dossiq' },
		page: {
			id: 'mijnZaken',
			record: { collection: 'mijnZaken', heading: 'record', under: 'cases' },
		},
	}
	assert.equal(pageOwnsHeading(entry), true)
	assert.deepEqual(
		accountCrumbs(entry, nl, href).map((crumb) => [crumb.label, crumb.route]),
		[
			['Home', '/'],
			['Mijn omgeving', ACCOUNT_ROUTE],
			['Mijn zaken', '/mijn/cases'],
			['Uw zaak', '/mijn/dossiq/mijnZaken'],
		],
	)
	const plain = {
		...entry,
		page: { id: 'mijnZaken', record: { collection: 'mijnZaken' } },
	}
	assert.equal(pageOwnsHeading(plain), false)
	assert.equal(accountCrumbs(plain, nl, href).length, 3)
})

test('the record page draws the eyebrow and the h1 when its record is the heading', async () => {
	const html = await renderSfc('src/site/pages/collections/ContributionPage.vue', {
		page: {
			id: 'mijnZaken',
			label: 'Uw zaak',
			record: {
				collection: 'mijnZaken',
				titleFields: ['title'],
				heading: 'record',
			},
			blocks: [],
		},
		contribution: { app: 'dossiq', collections: [ZAKEN] },
		initialData: { mijnZaken: { objects: [WOO], loading: false } },
		initialSelected: { mijnZaken: WOO },
		t: nl,
		locale: 'nl',
	})
	assert.match(html, /data-testid="record-eyebrow">Uw zaak · 2026-0082</)
	assert.match(
		html,
		/<h1[^>]*class="utrecht-heading-2 pq-record__title pq-record__title--h1"[^>]*>Verlichting fietspad Lindelaan<\/h1>/,
	)
	const plain = await renderSfc(
		'src/site/pages/collections/ContributionPage.vue',
		{
			page: {
				id: 'mijnZaken',
				label: 'Uw zaak',
				record: { collection: 'mijnZaken', titleFields: ['title'] },
				blocks: [],
			},
			contribution: { app: 'dossiq', collections: [ZAKEN] },
			initialData: { mijnZaken: { objects: [WOO], loading: false } },
			initialSelected: { mijnZaken: WOO },
			t: nl,
			locale: 'nl',
		},
	)
	assert.doesNotMatch(plain, /record-eyebrow|pq-record__title--h1/)
	assert.match(plain, /<h2[^>]*class="utrecht-heading-2 pq-record__title"/)
})

/** The shell's sections for the demo resident, plus portaliq's Meldingen page. */
function navFor(t) {
	const contributions = {
		contributions: [
			{
				app: 'portaliq',
				label: 'Meldingen',
				pages: [{ id: 'meldingen', label: 'Melding indienen' }],
			},
		],
		cases: { enabled: true },
		tasks: { enabled: true },
		unreadCount: 2,
	}
	return buildNav(contributions.contributions, t, {
		...shellSections({
			session: { subjectRef: 'sanne.devries', name: 'Sanne de Vries' },
			contributions,
			threads: [],
			news: [],
		}),
	})
}

const LAYOUT = [
	{ title: 'Mijn Zuiddrecht', items: ['overview', 'inbox'] },
	{ title: 'Mijn zaken en verzoeken', items: ['cases', 'tasks'] },
	{ title: 'Vragen en contact', items: ['portaliq:meldingen'] },
	{ title: 'Uw gegevens', items: ['details', 'account'] },
]

function names(groups) {
	return groups.map((group) => [group.title, group.items.map((item) => item.name)])
}

test("the resident menu in the portal's own groups, Overzicht first, nothing unreachable, icons off", () => {
	const nav = navFor(nl)
	const own = residentMenuGroups(nav, { t: nl, unread: 2, hrefFor: href })
	const laid = residentMenuGroups(nav, { t: nl, unread: 2, hrefFor: href, recordRows: {}, layout: LAYOUT })
	assert.deepEqual(names(laid).slice(0, 4), [
		['Mijn Zuiddrecht', ['Overzicht', 'Berichten']],
		['Mijn zaken en verzoeken', ['Mijn zaken', 'Mijn taken', 'Toegang tot zaken']],
		['Vragen en contact', ['Melding indienen']],
		['Uw gegevens', ['Mijn gegevens', 'Mijn account']],
	])
	const overview = laid[0].items[0]
	assert.equal(overview.link, ACCOUNT_ROUTE)
	assert.equal(overview.href, href(ACCOUNT_ROUTE))
	// The inbox keeps its count.
	assert.equal(laid[0].items[1].badge, '2')
	// Every item of the site's own groups is still there, by route.
	const routes = (groups) =>
		groups.flatMap((group) => group.items.map((item) => item.link)).sort()
	for (const route of routes(own)) {
		assert.ok(routes(laid).includes(route), `${route} stays reachable`)
	}
	// Toegang tot zaken, not named by the layout, joined the declared group
	// of the same name above, so one heading never stands twice.
	assert.equal(new Set(laid.map((group) => group.title)).size, laid.length)
	assert.ok(
		laid
			.flatMap((group) => group.items)
			.every((item) => item.icon === undefined),
	)
	// Without a layout: as before.
	assert.deepEqual(residentMenuGroups(nav, { t: nl, unread: 2, hrefFor: href, recordRows: {}, layout: null }), own)
	assert.deepEqual(residentMenuGroups(nav, { t: nl, unread: 2, hrefFor: href, recordRows: {}, layout: [] }), own)
})

test('Mijn zaken as rows when the portal says so, folder cards otherwise', async () => {
	const cases = [
		{
			...WOO,
			_source: { appId: 'dossiq', collection: 'mijnZaken', label: 'Dossiq' },
		},
	]
	const contributions = {
		contributions: [{ app: 'dossiq', label: 'Dossiq', collections: [ZAKEN] }],
	}
	const rows = await renderSfc('src/site/pages/e/MyCasesPage.vue', {
		api: {},
		t: nl,
		locale: 'nl',
		initialData: { ok: true, cases },
		portal: { myCases: { display: 'rows' } },
		contributions,
	})
	assert.match(rows, /pq-cases__list--rows/)
	assert.match(rows, /pq-case-card--row/)
	assert.match(rows, /Uiterlijk klaar op/)
	// The day drops its year only within the current year, so the fixture's
	// 1 November 2026 shows a year once that year has passed.
	assert.match(rows, /<strong>1 november( \d{4})?<\/strong>/)
	assert.doesNotMatch(rows, /denhaag-case-card/)
	const cards = await renderSfc('src/site/pages/e/MyCasesPage.vue', {
		api: {},
		t: nl,
		locale: 'nl',
		initialData: { ok: true, cases },
		portal: {},
		contributions,
	})
	assert.match(cards, /denhaag-case-card/)
	assert.doesNotMatch(
		cards,
		/pq-cases__list--rows|pq-case-card--row|Uiterlijk klaar op/,
	)
	const folders = await renderSfc('src/site/pages/e/MyCasesPage.vue', {
		api: {},
		t: nl,
		locale: 'nl',
		initialData: { ok: true, cases },
		portal: { myCases: { display: 'folders' } },
		contributions,
	})
	assert.match(folders, /pq-cases__list--folders/)
	assert.match(folders, /pq-case-card--folder/)
	assert.match(folders, /Uiterlijk klaar op/)
	assert.match(folders, /<strong>1 november( \d{4})?<\/strong>/)
	assert.doesNotMatch(folders, /denhaag-case-card|pq-case-card--row|pq-cases__list--rows/)
})

test('the moved controls keep their place: Bezwaar maken, Klacht indienen, save and withdraw on the case page', () => {
	// dossiq declares them (lib/Portal/PortalPages.php): the two ctas sit on
	// the case page (board Zaak, F1), bound to the open case with
	// `withRecord`, beside the case screen's save and withdraw, which the
	// tests above render. The data badge knows the info tone the compact
	// card uses.
	const badge = readFileSync(
		new URL('../src/site/components/mijn/DataBadge.vue', import.meta.url),
		'utf8',
	)
	assert.match(badge, /'neutral', 'success', 'warning', 'error', 'info'/)
	const pages = readFileSync(
		new URL('../src/site/pages/registry.js', import.meta.url),
		'utf8',
	)
	assert.match(pages, /record\?\.heading === 'record'/)
	const cta = readFileSync(
		new URL('../src/site/components/c/ActionBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(cta, /this\.block\.withRecord === true/, 'a cta on the case page carries the open case')
})

test('with onCase declared, Bezwaar maken and Klacht indienen are in the case screen group, not on the overview', async () => {
	// case-page-objection-and-complaint T08: the server lists the actions a
	// contribution places on the case (`caseActions`); the case screen draws
	// them in "Meer acties voor deze zaak", before save and withdraw. A closed
	// one is its sentence, without a button.
	const data = {
		case: { id: 'c-82', title: 'Verlichting fietspad Lindelaan', toelichting: '' },
		writableSet: {
			window: { open: true },
			fields: { toelichting: { writable: true } },
			documents: { open: true },
		},
		documents: [],
		withdrawal: { declared: true, open: true },
		caseActions: [
			{
				app: 'dossiq',
				action: 'createBezwaar',
				label: 'Bezwaar maken',
				open: true,
				closesOn: '2026-11-13',
				form: { id: 'createBezwaar', type: 'create', fields: ['grounds'] },
			},
			{
				app: 'dossiq',
				action: 'createKlacht',
				label: 'Klacht indienen',
				open: true,
				form: { id: 'createKlacht', type: 'create', fields: ['toelichting'] },
			},
		],
	}
	const html = await renderComponent(CitizenCase, {
		collection: ZAKEN,
		row: WOO,
		api: {},
		t: nl,
		initialData: data,
		block: { type: 'citizenCase', collection: 'mijnZaken', display: 'actions' },
	})
	assert.match(html, /role="group" aria-label="Meer acties voor deze zaak"/)
	assert.match(html, /data-testid="case-action-dossiq:createBezwaar"[^>]*>Bezwaar maken</)
	assert.match(html, /data-testid="case-action-dossiq:createKlacht"[^>]*>Klacht indienen</)
	// Both before save and withdraw.
	assert.ok(html.indexOf('Bezwaar maken') < html.indexOf('data-testid="case-save"'))
	assert.ok(html.indexOf('Klacht indienen') < html.indexOf('data-testid="case-withdraw"'))
	// The form does not open before the button is pressed.
	assert.doesNotMatch(html, /case-action-form-/)

	const closed = await renderComponent(CitizenCase, {
		collection: ZAKEN,
		row: WOO,
		api: {},
		t: nl,
		initialData: {
			...data,
			caseActions: [
				{ app: 'dossiq', action: 'createBezwaar', label: 'Bezwaar maken', open: false, closedText: 'De termijn voor bezwaar is voorbij.' },
			],
		},
	})
	assert.doesNotMatch(closed, /data-testid="case-action-dossiq:createBezwaar"/)
	assert.match(closed, /De termijn voor bezwaar is voorbij\./)

	// A contribution that declares no onCase: no group at all.
	const none = await renderComponent(CitizenCase, {
		collection: ZAKEN,
		row: WOO,
		api: {},
		t: nl,
		initialData: { ...data, caseActions: [] },
	})
	assert.doesNotMatch(none, /Meer acties voor deze zaak/)
})

test('"Alle zaken" never opens the case page without a case: a record page without a list leads to Mijn zaken', async () => {
	// dossiq's mijnZaken page is the page one case opens on (citizenCase and
	// detail blocks, record.under 'cases'); without a case it is an empty
	// "Uw zaak" page, as seen live on MijnOverheid (voorbeeld).
	const recordOnly = {
		key: 'dossiq:mijnZaken',
		label: 'Uw zaak',
		contribution: { app: 'dossiq' },
		page: {
			id: 'mijnZaken',
			record: {
				collection: 'mijnZaken',
				titleFields: ['title'],
				under: 'cases',
			},
			blocks: [
				{ type: 'citizenCase', collection: 'mijnZaken', display: 'outcome' },
				{ type: 'detail', collection: 'mijnZaken' },
			],
		},
	}
	const block = {
		type: 'cases',
		collection: 'mijnZaken',
		display: 'compact',
		showAll: true,
		label: 'Lopende zaken',
	}
	const base = {
		collection: ZAKEN,
		rows: [WOO, PARKEREN],
		app: 'dossiq',
		locale: 'nl',
		today: TODAY,
		initialSteps: {},
		block,
	}
	const withCases = await renderComponent(CasesBlock, {
		...base,
		nav: [{ key: 'cases', special: 'cases', label: 'Mijn zaken' }, recordOnly],
	})
	assert.match(
		withCases,
		/href="\/mijn\/cases"[^>]*data-testid="mijn-cases-all"|data-testid="mijn-cases-all"[^>]*href="\/mijn\/cases"|href="\/mijn\/cases"/,
	)
	assert.doesNotMatch(withCases, /href="\/mijn\/dossiq\/mijnZaken"/)
	// Without Mijn zaken in the menu there is no list to lead to: no link.
	const withoutCases = await renderComponent(CasesBlock, {
		...base,
		nav: [recordOnly],
	})
	assert.doesNotMatch(withoutCases, /Alle zaken/)
	// A case still opens on its own address on the record page.
	assert.match(withCases, /\/mijn\/dossiq\/mijnZaken\//)
})

// board rijkshuisstijl/PtOverview: "Alle berichten (14)" / "Alle zaken (5)",
// counted over everything, not only the rows on screen (allCount).
test('a block the portal asks to count writes how many there are after its all-link', async () => {
	const messages = Array.from({ length: 4 }, (_, index) => ({
		id: `m${index}`,
		subject: `Bericht ${index}`,
		receivedAt: '2026-09-28T11:00:00',
		read: true,
	}))
	const inbox = (allCount) => renderComponent(InboxBlock, {
		block: { type: 'inbox', display: 'list', label: 'Berichtenbox', limit: 2, ...(allCount ? { allCount } : {}) },
		initialMessages: messages,
		locale: 'nl',
		today: TODAY,
	})
	const counted = await inbox(true)
	assert.match(counted, /data-testid="mijn-inbox-all"[^>]*>Alle berichten \(4\)</)
	assert.equal((counted.match(/mijn-inbox-plain-row/g) || []).length, 2)
	assert.match(await inbox(false), /data-testid="mijn-inbox-all"[^>]*>Alle berichten</)

	const cases = (extra) => renderComponent(CasesBlock, {
		collection: ZAKEN,
		rows: [WOO, PARKEREN],
		app: 'dossiq',
		nav: NAV,
		locale: 'nl',
		today: TODAY,
		initialSteps: {},
		block: { type: 'cases', collection: 'mijnZaken', display: 'compact', showAll: true, label: 'Lopende zaken', limit: 1, allCount: true },
		...extra,
	})
	assert.match(await cases({}), /data-testid="mijn-cases-all"[^>]*>Alle zaken \(2\)</)
	assert.match(await cases({ loading: true }), /data-testid="mijn-cases-all"[^>]*>Alle zaken</)
	assert.doesNotMatch(await cases({ loading: true }), /Alle zaken \(/)
})
