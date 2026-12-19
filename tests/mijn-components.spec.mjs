#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-components.spec.mjs: the mijn omgeving action rows, data badges, empty
// and loading states, and the `tasks` and `inbox` blocks
// (site-mijn-omgeving-components wave 2: REQ-SMO-001, REQ-SMO-004,
// REQ-SMO-009, the tasks and inbox blocks of REQ-SMO-021).
//
// Usage:
//   node --test tests/mijn-components.spec.mjs

import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { OPEN_STORAGE_KEY } from '../src/shared/openRecord.js'
import { fileLine } from '../src/site/components/mijn/documents.js'
import { blocks } from '../src/site/components/mijn/index.js'
import { organisationKind } from '../src/site/components/mijn/organisationKind.js'
import { deadlineBadge, inboxRows, receivedInWords, taskRows } from '../src/site/components/mijn/rows.js'
import { siteHref } from '../src/site/components/mijn/siteHref.js'
import strings from '../src/site/components/mijn/strings.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { collectionIdsFor } from '../src/site/pages/collections/collectionLoader.js'
import { resolveBlocks } from '../src/site/pages/collections/pageBlocks.js'
import { instance, inState } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const MIJN = join(ROOT, 'src', 'site', 'components', 'mijn')

const ActionRow = await loadSfc('src/site/components/mijn/ActionRow.vue')
const TasksBlock = await loadSfc('src/site/components/mijn/TasksBlock.vue')
const InboxBlock = await loadSfc('src/site/components/mijn/InboxBlock.vue')

/** Friday 2 October 2026, midday: the day the mockups were drawn. */
const TODAY = new Date(2026, 9, 2, 12, 0, 0)

const nl = mijnTranslator(null, 'nl')
const en = mijnTranslator(null, 'en')

/** The versions thematiq's Den Haag token mapping pins (thematiq#892). */
const PINNED = {
	'@gemeente-denhaag/action': '4.4.2',
	'@gemeente-denhaag/card': '5.1.4',
	'@gemeente-denhaag/contact-timeline': '4.1.3',
	'@gemeente-denhaag/data-badge': '2.2.2',
	'@gemeente-denhaag/file': '2.5.3',
	'@gemeente-denhaag/process-steps': '4.3.3',
	'@gemeente-denhaag/step-marker': '3.1.3',
}

const NAV = [
	{
		key: 'dossiq:zaken',
		label: 'Mijn zaken',
		contribution: { app: 'dossiq' },
		page: {
			id: 'zaken',
			blocks: [{ type: 'collection', collection: 'vragenAanU' }],
		},
	},
	{ key: '__inbox__', label: 'Berichten', special: 'inbox' },
]

/**
 * A storage that keeps what it is given, like sessionStorage.
 *
 * @return {object} The storage.
 */
function memoryStorage() {
	const map = new Map()
	return {
		getItem: (key) => (map.has(key) ? map.get(key) : null),
		setItem: (key, value) => map.set(key, String(value)),
		removeItem: (key) => map.delete(key),
	}
}

test('a deadline badge says the date in words, counts down from seven days out, and says when it is late', () => {
	assert.deepEqual(deadlineBadge('2026-10-12T12:00:00', TODAY, nl, 'nl'), {
		text: 'Voor 12 oktober',
		state: 'neutral',
		datetime: '2026-10-12',
	})
	assert.equal(deadlineBadge('2026-10-09', TODAY, nl, 'nl').text, 'Nog 7 dagen')
	assert.equal(deadlineBadge('2026-10-09', TODAY, nl, 'nl').state, 'warning')
	assert.equal(
		deadlineBadge('2026-10-10', TODAY, nl, 'nl').text,
		'Voor 10 oktober',
	)
	assert.equal(deadlineBadge('2026-10-03', TODAY, nl, 'nl').text, 'Nog 1 dag')
	assert.equal(
		deadlineBadge('2026-10-02T23:00:00', TODAY, nl, 'nl').text,
		'Vandaag',
	)
	assert.deepEqual(deadlineBadge('2026-10-01', TODAY, nl, 'nl'), {
		text: 'Verlopen',
		state: 'error',
		datetime: '2026-10-01',
	})
	assert.equal(
		deadlineBadge('2027-01-15', TODAY, en, 'en').text,
		'Before 15 January 2027',
		'another year names the year',
	)
	assert.equal(deadlineBadge('', TODAY, nl), null)
	assert.equal(deadlineBadge('geen datum', TODAY, nl), null)
})

test('a tasks block lists the soonest deadline first, rows without one last, within its limit', () => {
	const rows = [
		{ id: 'a', onderwerp: 'Later', antwoordVoor: '2026-10-20' },
		{ id: 'b', onderwerp: 'Zonder datum' },
		{ id: 'c', onderwerp: 'Eerst', antwoordVoor: '2026-10-05' },
		{ id: 'd', onderwerp: 'Ook later', antwoordVoor: '2026-10-21' },
	]
	const block = {
		collection: 'vragenAanU',
		dueField: 'antwoordVoor',
		titleFields: ['onderwerp'],
		limit: 3,
	}
	assert.deepEqual(
		taskRows(rows, block, { label: 'Vragen' }).map((r) => [
			r.id,
			r.title,
			r.due,
		]),
		[
			['c', 'Eerst', '2026-10-05'],
			['a', 'Later', '2026-10-20'],
			['d', 'Ook later', '2026-10-21'],
		],
	)
	assert.equal(
		taskRows(rows, { collection: 'x' }, { label: 'Vragen' }).length,
		4,
		'no limit shows up to five',
	)
	assert.equal(
		taskRows([{ id: 'z' }], { collection: 'x' }, { label: 'Vragen' })[0].title,
		'Vragen',
		'a row without a title is named after its collection',
	)
})

test('an inbox block shows its own inbox, unread first, then newest first, within its limit', () => {
	const messages = [
		{
			id: 'old-unread',
			read: false,
			receivedAt: '2026-09-01T10:00:00Z',
			_source: { appId: 'dossiq', collection: 'berichten' },
		},
		{
			id: 'new-read',
			read: true,
			receivedAt: '2026-10-02T10:00:00Z',
			_source: { appId: 'dossiq', collection: 'berichten' },
		},
		{
			id: 'new-unread',
			read: false,
			receivedAt: '2026-10-01T10:00:00Z',
			_source: { appId: 'dossiq', collection: 'berichten' },
		},
		{
			id: 'elders',
			read: false,
			receivedAt: '2026-10-02T11:00:00Z',
			_source: { appId: 'learniq', collection: 'berichten' },
		},
	]
	assert.deepEqual(
		inboxRows(messages, { collection: 'berichten' }, 'dossiq').map((m) => m.id),
		['new-unread', 'old-unread', 'new-read'],
		"another app's inbox of the same name stays out",
	)
	assert.deepEqual(
		inboxRows(messages, { limit: 2 }, 'dossiq').map((m) => m.id),
		['elders', 'new-unread'],
		'without a collection every inbox',
	)
	assert.deepEqual(inboxRows(null, {}, 'dossiq'), [])
})

test('when a message came in reads as words', () => {
	assert.equal(
		receivedInWords(new Date(2026, 9, 2, 14, 20).toISOString(), TODAY, nl, 'nl'),
		'Vandaag om 14.20 uur',
	)
	assert.equal(
		receivedInWords(new Date(2026, 8, 30, 9, 5).toISOString(), TODAY, nl, 'nl'),
		'30 september om 09.05 uur',
	)
	assert.equal(receivedInWords('', TODAY, nl, 'nl'), '')
})

test('the words fall back to this folder, in both languages, with the same keys and no em-dash', () => {
	assert.deepEqual(Object.keys(strings.nl).sort(), Object.keys(strings.en).sort())
	for (const text of [
		...Object.values(strings.nl),
		...Object.values(strings.en),
	]) {
		assert.doesNotMatch(text, /—/)
	}
	assert.equal(nl('New'), 'Nieuw')
	assert.equal(nl('Loading'), 'Bezig met laden')
	assert.equal(
		mijnTranslator((key) => (key === 'New' ? 'Nieuw!' : key), 'nl')('New'),
		'Nieuw!',
		"the site's own translation wins",
	)
	assert.equal(siteHref(''), '')
	assert.equal(
		siteHref('/mijn/inbox'),
		'/mijn/inbox',
		'outside a browser the route',
	)
})

test('an action row is one link with the badge inside it; a row with nowhere to go is text', async () => {
	const link = await renderComponent(ActionRow, {
		title: 'Wij hebben een vraag over uw Woo-verzoek',
		meta: 'Vandaag om 14.20 uur',
		route: '/mijn/inbox',
		unread: true,
		badges: [{ text: 'Nieuw', state: 'success' }],
	})
	assert.match(
		link,
		/^<li class="pq-action-row" data-testid="mijn-action-row"><a class="denhaag-action denhaag-action--single pq-action-row__control pq-action-row--unread" href="\/mijn\/inbox">/,
	)
	assert.equal((link.match(/<a /g) || []).length, 1, 'one control per row')
	assert.match(
		link,
		/pq-action-row__title">Wij hebben een vraag over uw Woo-verzoek<\/span>.*nl-data-badge--success[^>]*>(<!--\[-->)?Nieuw(<!--\]-->)?<\/span>.*<\/a><\/li>$/,
		'a screen reader hears "Nieuw" with the link name',
	)
	assert.match(
		link,
		/<svg class="denhaag-action__link-icon[^"]*"[^>]*aria-hidden="true"/,
	)

	const text = await renderComponent(ActionRow, { title: 'Niets te openen' })
	assert.match(
		text,
		/<div class="denhaag-action denhaag-action--single pq-action-row__control">/,
	)
	assert.doesNotMatch(text, /<a |<button|<svg/)

	const linked = await renderComponent(ActionRow, { title: 'Betaal de leges', button: true, linkTitle: true })
	assert.match(
		linked,
		/<button class="denhaag-action denhaag-action--single pq-action-row__control pq-action-row--link-title" type="button">/,
		'a link-title row (board ThemeOverview) is still one button, its title drawn as a link',
	)
	assert.doesNotMatch(text, /pq-action-row--link-title/, 'other rows keep their plain title')

	const badge = await renderComponent(ActionRow, {
		title: 'x',
		button: true,
		badges: [{ text: 'Rood?', state: 'purple' }],
	})
	assert.match(badge, /nl-data-badge--neutral/, 'an unknown state is neutral')

	const row = instance(ActionRow, { title: 'x', route: '/mijn/inbox' })
	let prevented = false
	row.onClick({ preventDefault: () => (prevented = true) })
	assert.equal(prevented, true)
	assert.deepEqual(row.emitted, [['open', '/mijn/inbox']])
	const newTab = instance(ActionRow, { title: 'x', route: '/mijn/inbox' })
	newTab.onClick({
		ctrlKey: true,
		preventDefault: () => assert.fail("a new tab is the browser's"),
	})
	assert.deepEqual(newTab.emitted, [])
})

test('a tasks block links each row to the page that shows it and keeps the row to open', async () => {
	const block = {
		type: 'tasks',
		collection: 'vragenAanU',
		dueField: 'antwoordVoor',
		titleFields: ['onderwerp'],
		label: 'Dit moet u nog doen',
	}
	const rows = [
		{
			id: 'v1',
			onderwerp: 'Beantwoord onze vraag over uw Woo-verzoek',
			antwoordVoor: '2026-10-12',
		},
	]
	const html = await renderComponent(TasksBlock, {
		block,
		collection: { id: 'vragenAanU' },
		rows,
		app: 'dossiq',
		nav: NAV,
		locale: 'nl',
		today: TODAY,
	})
	assert.match(
		html,
		/<h2 id="pq-tasks-vragenAanU" class="utrecht-heading-3">Dit moet u nog doen<\/h2>/,
	)
	assert.match(html, /aria-labelledby="pq-tasks-vragenAanU"/)
	assert.match(
		html,
		/<a class="denhaag-action[^"]*" href="\/mijn\/dossiq\/zaken\/v1">/,
	)
	assert.match(html, /Beantwoord onze vraag over uw Woo-verzoek/)
	assert.match(html, /<time datetime="2026-10-12">Voor 12 oktober<\/time>/)

	const storage = memoryStorage()
	globalThis.window = { sessionStorage: storage }
	try {
		const ctx = instance(TasksBlock, {
			block,
			rows,
			app: 'dossiq',
			nav: NAV,
			today: TODAY,
		})
		ctx.open(ctx.entries[0])
		assert.deepEqual(ctx.emitted, [['navigate', '/mijn/dossiq/zaken/v1']])
		assert.deepEqual(JSON.parse(storage.getItem(OPEN_STORAGE_KEY)), {
			app: 'dossiq',
			collection: 'vragenAanU',
			id: 'v1',
		})
		const nowhere = instance(TasksBlock, {
			block,
			rows,
			app: 'dossiq',
			nav: [],
			today: TODAY,
		})
		assert.equal(nowhere.entries[0].route, '', 'no page shows it, so no link')
		nowhere.open(nowhere.entries[0])
		assert.deepEqual(nowhere.emitted, [])
	} finally {
		delete globalThis.window
	}

	const empty = await renderComponent(TasksBlock, {
		block,
		rows: [],
		locale: 'nl',
	})
	assert.match(empty, /U hoeft nu niets te doen\./)
	assert.doesNotMatch(empty, /<ul/)
	const loading = await renderComponent(TasksBlock, {
		block,
		rows: [],
		loading: true,
		locale: 'nl',
	})
	assert.match(loading, /<p class="sr-only" role="status">Bezig met laden<\/p>/)
})

test('a tasks block without a label continues the block above it: rows without a heading, nothing when empty', async () => {
	// learniq's guardian overview: the conversations and the permission slips
	// under one "Wat u nog moet doen" (school-portals-match-their-boards T7).
	const block = {
		type: 'tasks',
		collection: 'parentPermissionRequests',
		dueField: 'respondBy',
		titleFields: ['title'],
	}
	const rows = [{ id: 'p1', title: 'Schoolreisje', respondBy: '2026-10-12' }]
	const html = await renderComponent(TasksBlock, {
		block,
		collection: { id: 'parentPermissionRequests' },
		rows,
		locale: 'nl',
		today: TODAY,
	})
	assert.match(html, /Schoolreisje/)
	assert.doesNotMatch(html, /<h\d/)
	assert.doesNotMatch(html, /aria-labelledby/)

	const empty = await renderComponent(TasksBlock, { block, rows: [], locale: 'nl' })
	assert.doesNotMatch(empty, /U hoeft nu niets te doen\./)
	assert.doesNotMatch(empty, /pq-tasks-block/)
	const loading = await renderComponent(TasksBlock, { block, rows: [], loading: true, locale: 'nl' })
	assert.match(loading, /Bezig met laden/)
	const failed = await renderComponent(TasksBlock, { block, rows: [], failed: true, locale: 'nl' })
	assert.match(failed, /pq-tasks-block/)
})

test('an unread message carries "Nieuw" inside its link, and "Alle berichten" leads to the inbox', async () => {
	const messages = [
		{
			id: 'm1',
			subject: 'Ontvangstbevestiging van uw Woo-verzoek',
			read: true,
			receivedAt: new Date(2026, 9, 2, 14, 10).toISOString(),
			_source: { appId: 'dossiq', collection: 'berichten', label: 'Dossiq' },
		},
		{
			id: 'm2',
			subject: 'Wij hebben een vraag over uw Woo-verzoek',
			read: false,
			receivedAt: new Date(2026, 9, 2, 14, 20).toISOString(),
			recordLink: { app: 'dossiq', collection: 'vragenAanU', id: 'v1' },
			_source: { appId: 'dossiq', collection: 'berichten', label: 'Dossiq' },
		},
	]
	const html = await renderComponent(
		inState(InboxBlock, { messages, failed: false }),
		{
			block: { type: 'inbox', label: 'Nieuwe berichten' },
			app: 'dossiq',
			nav: NAV,
			locale: 'nl',
			today: TODAY,
		},
	)
	const rows = html.split('<li class="pq-action-row"').slice(1)
	assert.equal(rows.length, 2)
	assert.match(
		rows[0],
		/href="\/mijn\/inbox\/berichten\/m2">.*Wij hebben een vraag over uw Woo-verzoek.*Dossiq, Vandaag om 14\.20 uur.*nl-data-badge--success[^>]*>(<!--\[-->)?Nieuw(<!--\]-->)?<\/span>.*<\/a>/,
		'unread first, opening its own message page (a-resident-opens-one-message T06)',
	)
	assert.match(
		rows[1],
		/href="\/mijn\/inbox\/berichten\/m1">/,
		'a message about no shown record opens its own page too',
	)
	assert.doesNotMatch(rows[1], /Nieuw/)
	assert.match(
		html,
		/<a class="utrecht-link" href="\/mijn\/inbox">Alle berichten<\/a>/,
	)
})

test('an inbox row names who sent the message when the message says so', async () => {
	const messages = [
		{
			id: 'm3',
			subject: 'Vanmiddag kom ik om 14.00 uur, is de meterkast vrij?',
			read: false,
			senderRole: 'Kees Rozendaal',
			receivedAt: new Date(2026, 9, 2, 7, 50).toISOString(),
			_source: { appId: 'portaliq', collection: 'inbox', label: '' },
		},
		{
			id: 'm4',
			subject: 'Je montage is bevestigd',
			read: true,
			receivedAt: new Date(2026, 9, 2, 6, 10).toISOString(),
			_source: { appId: 'dossiq', collection: 'berichten', label: 'Dossiq' },
		},
	]
	const html = await renderComponent(
		inState(InboxBlock, { messages, failed: false }),
		{ block: { type: 'inbox', label: 'Berichten' }, nav: NAV, locale: 'nl', today: TODAY },
	)
	const rows = html.split('<li class="pq-action-row"').slice(1)
	assert.equal(rows.length, 2)
	assert.match(rows[0], /Kees Rozendaal, Vandaag om 07\.50 uur/)
	assert.match(rows[1], /Dossiq, Vandaag om 06\.10 uur/, 'without a sender the app still names it')
})

test('no messages yet reads as a sentence; a failed read says so and is not empty', async () => {
	// REQ-SMO-009 scenario "No messages yet".
	const none = await renderComponent(
		inState(InboxBlock, { messages: [], failed: false }),
		{
			block: { type: 'inbox' },
			locale: 'nl',
		},
	)
	assert.match(none, /U heeft nog geen berichten\./)
	assert.doesNotMatch(none, /<ul|Alle berichten/)

	const ctx = instance(InboxBlock, {
		block: { type: 'inbox' },
		api: { fetchInbox: async () => null },
	})
	await ctx.load()
	assert.equal(ctx.failed, true)
	const failed = await renderComponent(
		inState(InboxBlock, { messages: [], failed: true }),
		{
			block: { type: 'inbox' },
			locale: 'nl',
		},
	)
	assert.match(failed, /data-testid="mijn-load-error"/)
	assert.match(failed, /Uw berichten konden niet worden geladen\./)
	assert.match(failed, /Opnieuw proberen/)
	assert.doesNotMatch(failed, /U heeft nog geen berichten/)

	const loaded = instance(InboxBlock, {
		block: { type: 'inbox' },
		api: { fetchInbox: async () => [{ id: 'x', subject: 'Hallo' }] },
	})
	await loaded.load()
	assert.equal(loaded.failed, false)
	assert.equal(loaded.entries.length, 1)

	const loading = await renderComponent(
		inState(InboxBlock, { messages: null, failed: false }),
		{
			block: { type: 'inbox' },
			locale: 'nl',
		},
	)
	assert.match(loading, /<p class="sr-only" role="status">Bezig met laden<\/p>/)
})

test("a page renders its tasks and inbox blocks, and loads the tasks block's collection", () => {
	const contribution = {
		app: 'dossiq',
		collections: [{ id: 'vragenAanU' }, { id: 'berichten', kind: 'inbox' }],
	}
	const page = {
		id: 'overzicht',
		blocks: [
			{ type: 'tasks', collection: 'vragenAanU' },
			{ type: 'inbox', collection: 'berichten' },
			{ type: 'tasks', collection: 'weg' },
		],
	}
	assert.deepEqual(
		resolveBlocks(page, contribution).map((item) => [
			item.kind,
			item.collection?.id,
		]),
		[
			['tasks', 'vragenAanU'],
			['inbox', undefined],
			['none', undefined],
		],
	)
	assert.deepEqual(collectionIdsFor(page), ['vragenAanU', 'weg'])
	assert.equal(typeof blocks.tasks, 'function', 'loaded on demand')
	assert.equal(typeof blocks.inbox, 'function', 'loaded on demand')
})

test("the components take only the Den Haag CSS, at thematiq's pinned versions, and declare no tokens", () => {
	// REQ-SMO-001. The build half (no react in any chunk) runs after
	// `npm run build:site`, in scripts/check-site-chunks.js.
	const pkg = JSON.parse(readFileSync(join(ROOT, 'package.json'), 'utf8'))
	for (const [name, version] of Object.entries(PINNED)) {
		assert.equal(pkg.dependencies[name], version, `${name} is pinned exactly`)
	}
	const files = readdirSync(MIJN).filter((f) => /\.(vue|js)$/.test(f))
	const denhaag = []
	for (const file of files) {
		const source = readFileSync(join(MIJN, file), 'utf8')
		for (const match of source.matchAll(
			/['"](@gemeente-denhaag\/[^'"]+)['"]/g,
		)) {
			denhaag.push(match[1])
		}
		assert.doesNotMatch(
			source,
			/from\s+['"]@gemeente-denhaag|from\s+['"]react/,
			`${file} imports no Den Haag or React module`,
		)
		assert.doesNotMatch(
			source,
			/--(denhaag|nl-data-badge)-[a-z-]+\s*:/,
			`${file} declares no Den Haag token`,
		)
	}
	assert.deepEqual(denhaag.sort(), [
		'@gemeente-denhaag/action/index.css',
		'@gemeente-denhaag/card/index.css',
		'@gemeente-denhaag/contact-timeline/index.css',
		'@gemeente-denhaag/data-badge/index.css',
		'@gemeente-denhaag/file/index.css',
		'@gemeente-denhaag/process-steps/index.css',
		'@gemeente-denhaag/process-steps/index.css',
		'@gemeente-denhaag/step-marker/index.css',
		'@gemeente-denhaag/step-marker/index.css',
	])
})

// portal-identity-from-the-admin 3.2 (REQ-PIA-003): the site names the
// organisation's kind from the portal's TOOI organisation type label, with
// its Dutch article, and never assumes a municipality.
test('a water authority is not called a municipality', () => {
	const nl = mijnTranslator((key) => key, 'nl')
	const line = fileLine({ title: 'Aanslag', date: '2026-10-02' }, nl, 'nl', 'waterschap')
	assert.match(line, /^Van het waterschap, /)
	assert.doesNotMatch(line, /gemeente/i)
	assert.equal(organisationKind('Ministerie', 'nl'), 'het ministerie')
	assert.equal(organisationKind('provincie', 'nl'), 'de provincie')
	assert.equal(organisationKind('gemeente', 'nl'), 'de gemeente')
	assert.equal(strings.nl['From {organisation}'], 'Van {organisation}')
	assert.equal(strings.nl['From the municipality'], undefined)
})

test('no type reads van de organisatie', () => {
	const nl = mijnTranslator((key) => key, 'nl')
	assert.equal(fileLine({ title: 'Brief' }, nl, 'nl'), 'Van de organisatie.')
	assert.equal(fileLine({ title: 'Brief' }, nl, 'nl', '  '), 'Van de organisatie.')
	assert.equal(organisationKind('', 'en'), 'the organisation')
	assert.equal(organisationKind('waterschap', 'en'), 'the organisation')
})

// Board frankendesk/PtOverview: a tasks block whose portal layout says
// `drafts: true` also lists the resident's unfinished forms, with the day
// saved and how many parts hold an answer, tagged Concept.
// @spec openspec/specs/site-forms/spec.md#requirement-an-unfinished-form-says-how-far-it-got-req-fsr-006
test('a tasks block with drafts lists the unfinished forms after its own rows', async () => {
	const drafts = [
		{
			app: 'dossiq',
			action: 'startUittrekselBevolkingsregister',
			label: 'Uittreksel bevolkingsregister',
			updatedAt: '2026-11-30T10:12:00+01:00',
			expiresAt: '2026-12-30T10:12:00+01:00',
			parts: 4,
			partsDone: 2,
		},
	]
	const rows = [{ id: 'v1', onderwerp: 'Stuur een bewijs van uw nieuwe adres', antwoordVoor: '2026-10-12' }]
	const props = {
		block: { type: 'tasks', collection: 'vragenAanU', label: 'Vraagt uw actie', titleFields: ['onderwerp'], dueField: 'antwoordVoor', drafts: true },
		collection: { id: 'vragenAanU' },
		rows,
		app: 'dossiq',
		nav: NAV,
		locale: 'nl',
		today: TODAY,
		initialDrafts: drafts,
	}
	const html = await renderComponent(TasksBlock, props)
	assert.match(html, /Maak uw aanvraag Uittreksel bevolkingsregister af/)
	assert.match(html, /Concept, opgeslagen op 30 november · 2 van 4 onderdelen ingevuld/)
	assert.match(html, /href="[^"]*\/dossiq\/startUittrekselBevolkingsregister"/)
	assert.ok(html.indexOf('Stuur een bewijs') < html.indexOf('Maak uw aanvraag'), 'the block’s own rows come first')
	const en = await renderComponent(TasksBlock, { ...props, locale: 'en' })
	assert.match(en, /Finish your application Uittreksel bevolkingsregister/)
	assert.match(en, /Draft, saved on 30 November · 2 of 4 parts filled in/)
	const without = await renderComponent(TasksBlock, { ...props, block: { ...props.block, drafts: undefined } })
	assert.doesNotMatch(without, /Maak uw aanvraag/, 'without drafts: true the block lists its own rows only')
	const alone = await renderComponent(TasksBlock, { ...props, rows: [] })
	assert.match(alone, /Maak uw aanvraag Uittreksel bevolkingsregister af/, 'a draft alone is not "nothing to do"')
	assert.doesNotMatch(alone, /U hoeft nu niets te doen|nothing to do/)
	// The board's highlight cards: the draft's own line and 'Verder', not the block's button words.
	const cards = await renderComponent(TasksBlock, { ...props, block: { ...props.block, display: 'highlight', buttonLabel: 'Document toevoegen' } })
	assert.match(cards, /Concept, opgeslagen op 30 november · 2 van 4 onderdelen ingevuld/)
	assert.match(cards, />\s*Verder\s*<\/a>/)
	assert.equal((cards.match(/Document toevoegen/g) || []).length, 1, 'the block button stays on its own row only')
})

// site-french-and-german: Mijn Lindenmark reads fr and de, so the mijn
// words do too; any other language reads English, never Dutch.
test('the mijn words read French and German with the same keys', () => {
	for (const lang of ['fr', 'de']) {
		assert.deepEqual(Object.keys(strings[lang]).sort(), Object.keys(strings.en).sort(), lang)
		for (const [key, text] of Object.entries(strings[lang])) {
			assert.doesNotMatch(text, /—/)
			for (const name of key.match(/\{[a-z]+\}/gi) || []) {
				assert.ok(text.includes(name), `${lang} '${key}' keeps ${name}`)
			}
		}
	}
	assert.equal(mijnTranslator(null, 'fr')('Switch to'), 'Passer à')
	assert.equal(mijnTranslator(null, 'de-DE')('Everyone you act for'), 'Alle, für die Sie handeln')
	assert.equal(mijnTranslator(null, 'es')('Switch to'), 'Switch to')
	assert.equal(mijnTranslator((key) => (key === 'Sign in' ? 'Se connecter (site)' : key), 'fr')('Sign in'), 'Se connecter (site)')
})

// The mijn dates, numbers and joining words follow a French or German page
// too, and the list of languages matches the words in strings.js.
test('the mijn dates and joining words read French and German', async () => {
	const { MIJN_LANGUAGES } = await import('../src/site/components/mijn/languages.js')
	const { stepMoment } = await import('../src/site/components/mijn/stepMoment.js')
	const { listInWords, markText } = await import('../src/site/components/mijn/displays.js')
	const { clockOf } = await import('../src/site/components/mijn/timetable.js')
	assert.deepEqual([...MIJN_LANGUAGES].sort(), Object.keys(strings).sort())
	assert.equal(stepMoment('2026-12-07T14:20:00', 'fr'), 'lundi 7 décembre, 14:20')
	assert.equal(stepMoment('2026-12-07T14:20:00', 'nl'), 'maandag 7 december, 14.20 uur')
	assert.match(stepMoment('2026-12-07', 'de'), /^Montag, 7\. Dezember$/)
	assert.equal(listInWords(['A', 'B', 'C'], 'fr'), 'A, B et C')
	assert.equal(listInWords(['A', 'B'], 'de'), 'A und B')
	assert.equal(listInWords(['A', 'B'], 'es'), 'A and B')
	assert.equal(markText(7.5, 'de'), '7,5')
	assert.equal(clockOf(new Date(2026, 11, 7, 8, 5), 'fr'), '08:05')
	assert.equal(clockOf(new Date(2026, 11, 7, 8, 5), 'nl'), '08.05')
})
