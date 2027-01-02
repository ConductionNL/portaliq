#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-widgets.spec.mjs: the Mijn omgeving widgets a CMS page may place
// (site-nlds-widget-palette T9, REQ-SNW-012). They read only what the
// signed-in shell hands down, look a placement's names up in the visitor's
// own contributions, and show a sign-in prompt and read nothing signed out.
// The two content widgets of the wave (steps, files) keep only what they may
// draw.
//
// Usage:
//   node --test tests/mijn-widgets.spec.mjs
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { loaders, metas, SIGNED_IN_WIDGETS } from '../src/site/widgets/index.js'
import {
	authoredFigures,
	authoredFiles,
	authoredSteps,
	ownBlock,
	ownCollection,
	ownContribution,
	ownRecord,
	ownRows,
	ownShell,
	ownStore,
	portalTaskRows,
	recordRouteOf,
	rowId,
	signInWays,
} from '../src/site/widgets/ownData.js'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

const WAVE = [
	'nlCases',
	'nlTasks',
	'nlInbox',
	'nlTimeline',
	'nlFigures',
	'nlCalendar',
	'nlSteps',
	'nlFileList',
	'nlRecordSwitcher',
]

const CASES = { id: 'mijn-zaken', register: 'r', schema: 'zaak', label: 'Zaken' }

/**
 * A shell whose api records every call.
 *
 * @param {object} [answers] What the api answers.
 * @return {{mijn: object, calls: Array<string>}} The shell and its calls.
 */
function shell(answers = {}) {
	const calls = []
	const api = {
		async fetchCollection(collection) {
			calls.push(`collection:${collection.id}`)
			if (answers.throws) {
				throw new Error('down')
			}
			return Object.hasOwn(answers, collection.id)
				? answers[collection.id]
				: []
		},
		async fetchTasks() {
			calls.push('tasks')
			return answers.tasks ?? { results: [], total: 0 }
		},
		async fetchInbox() {
			calls.push('inbox')
			return []
		},
	}
	return {
		calls,
		mijn: {
			api,
			contributions: [
				{
					app: 'dossiq',
					collections: [
						CASES,
						null,
						{ id: 'besluiten', register: 'r', schema: 'b' },
					],
					pages: [
						{
							id: 'overzicht',
							blocks: [
								{
									type: 'kpi',
									collection: 'mijn-zaken',
									cards: [{ field: 'n', label: 'Zaken' }],
								},
								{
									type: 'calendar',
									sources: [
										{ collection: 'mijn-zaken' },
										{ collection: 'elders' },
									],
								},
							],
						},
					],
				},
			],
			nav: [],
			t: null,
			locale: 'nl',
		},
	}
}

test('the wave registers nine widgets, the Mijn omgeving ones signed in and the content ones public', () => {
	for (const key of WAVE) {
		assert.equal(typeof loaders[key], 'function', `${key} has no loader`)
		assert.equal(metas[key].key, key)
	}
	assert.deepEqual(
		[...SIGNED_IN_WIDGETS].sort(),
		Object.keys(metas)
			.filter((key) => metas[key].scope === 'signedIn')
			.sort(),
		'the grid hands the shell data to exactly the signed-in widgets',
	)
	for (const key of SIGNED_IN_WIDGETS) {
		assert.equal(metas[key].group, 'mijn', `${key} sits in Mijn omgeving`)
	}
	assert.equal(metas.nlSteps.scope, 'public')
	assert.equal(metas.nlFileList.scope, 'public')
	assert.equal(metas.nlSteps.group, 'content')
	assert.equal(metas.nlFileList.group, 'content')
})

test('a placement can name no data, endpoint or subject of its own', () => {
	// The authored fields name an app, a collection or a page; never the
	// shell's data, the api or the ways in.
	for (const key of SIGNED_IN_WIDGETS) {
		const names = metas[key].fields.map((field) => field.name)
		for (const forbidden of [
			'mijn',
			'api',
			'signInRoutes',
			'routeParam',
			'rows',
			'subject',
		]) {
			assert.equal(
				names.includes(forbidden),
				false,
				`${key} lets an author set ${forbidden}`,
			)
		}
	}
	const grid = readFileSync(
		new URL('../src/site/components/WidgetGrid.vue', import.meta.url),
		'utf8',
	)
	assert.match(
		grid,
		/\.\.\.props,\s*mijn: this\.signedIn === true \? this\.mijn : null,\s*signInRoutes: this\.signInRoutes,/,
		'the shell data comes after the authored props, and only with a session',
	)
	assert.match(grid, /SIGNED_IN_WIDGETS\.includes\(widget\.widgetKey\)/)
	const app = readFileSync(new URL('../src/site/App.vue', import.meta.url), 'utf8')
	assert.match(app, /mijn: this\.mijnContext,/)
	assert.match(app, /mijnContext\(\) \{\s*if \(!this\.session\) \{\s*return null/)
})

test("a name is looked up in the visitor's own contributions only", () => {
	const { mijn } = shell()
	assert.equal(ownShell(null), null)
	assert.equal(ownShell({ contributions: [] }), null, 'no api is no shell')
	assert.equal(ownContribution(mijn, 'dossiq').app, 'dossiq')
	assert.equal(
		ownContribution(mijn, 'learniq'),
		null,
		'an app the visitor has nothing from',
	)
	assert.equal(ownContribution(mijn, ''), null)
	assert.equal(ownContribution(null, 'dossiq'), null)
	assert.equal(ownCollection(mijn, 'dossiq', 'mijn-zaken'), CASES)
	assert.equal(
		ownCollection(mijn, 'dossiq', 'other'),
		null,
		'a collection the contribution does not declare',
	)
	assert.equal(ownCollection(mijn, 'dossiq', ''), null)
	assert.equal(
		ownBlock(mijn, 'dossiq', 'overzicht', 'kpi').collection,
		'mijn-zaken',
	)
	assert.equal(ownBlock(mijn, 'dossiq', 'overzicht', 'calendar').sources.length, 2)
	assert.equal(ownBlock(mijn, 'dossiq', 'overzicht', 'tasks'), null)
	assert.equal(ownBlock(mijn, 'dossiq', 'elders', 'kpi'), null)
	assert.equal(ownBlock(mijn, 'dossiq', '', 'kpi'), null)
})

test('rows come through the scoped read, and a failed read is not an empty list', async () => {
	const ok = shell({ 'mijn-zaken': [{ id: 'z1' }] })
	assert.deepEqual(await ownRows(ok.mijn, CASES), [{ id: 'z1' }])
	assert.deepEqual(ok.calls, ['collection:mijn-zaken'])

	const refused = shell({ 'mijn-zaken': null })
	assert.equal(await ownRows(refused.mijn, CASES), null)
	const down = shell({ throws: true })
	assert.equal(await ownRows(down.mijn, CASES), null)
	assert.equal(await ownRows(null, CASES), null, 'signed out reads nothing')
	assert.equal(await ownRows(ok.mijn, null), null)

	const both = shell({ 'mijn-zaken': [{ id: 'z1' }] })
	const { store, failed } = await ownStore(both.mijn, 'dossiq', [
		'mijn-zaken',
		'elders',
		'mijn-zaken',
	])
	assert.deepEqual(store, { 'mijn-zaken': { objects: [{ id: 'z1' }] } })
	assert.equal(failed, false)
	assert.deepEqual(
		both.calls,
		['collection:mijn-zaken'],
		'an undeclared source is not read, a repeat once',
	)
	assert.equal(
		(await ownStore(refused.mijn, 'dossiq', ['mijn-zaken'])).failed,
		true,
	)
})

test('portal tasks answer null on a failed read', async () => {
	const { mijn } = shell({ tasks: { results: [{ title: 'Upload' }], total: 1 } })
	assert.deepEqual(await portalTaskRows(mijn), [{ title: 'Upload' }])
	assert.equal(
		await portalTaskRows(shell({ tasks: { results: [], failed: true } }).mijn),
		null,
	)
	assert.equal(await portalTaskRows(null), null)
	const broken = shell()
	broken.mijn.api.fetchTasks = async () => {
		throw new Error('down')
	}
	assert.equal(await portalTaskRows(broken.mijn), null)
})

test("the route opens only one of the visitor's own records", () => {
	const rows = [{ id: 'a' }, { uuid: 'b' }, { '@self': { id: 'c' } }]
	assert.equal(rowId(rows[1]), 'b')
	assert.equal(rowId(rows[2]), 'c')
	assert.equal(rowId(null), '')
	assert.equal(ownRecord(rows, 'c'), rows[2])
	assert.equal(ownRecord(rows, 'someone-else'), null)
	assert.equal(ownRecord(rows, ''), null)
	assert.equal(ownRecord(null, 'a'), null)
	assert.equal(recordRouteOf('/kinderen/', 'a b'), '/kinderen/a%20b')
	assert.equal(
		recordRouteOf('https://elders.example', 'a'),
		'',
		'not a route in the site',
	)
	assert.equal(recordRouteOf('//elders.example', 'a'), '')
	assert.equal(recordRouteOf('/kinderen', ''), '')
})

test("the ways in are the shell's, and authored content keeps only what it may draw", () => {
	assert.deepEqual(
		signInWays([
			{ mode: 'digid', label: 'Inloggen met DigiD', href: '/sign-in/digid' },
			{
				key: 'broker',
				mode: 'oidc',
				label: ' Met eHerkenning ',
				href: '/sign-in/broker',
			},
			{ mode: 'x', label: '', href: '/x' },
			{ mode: 'y', label: 'Y' },
			null,
		]),
		[
			{ id: 'digid', label: 'Inloggen met DigiD', href: '/sign-in/digid' },
			{ id: 'broker', label: 'Met eHerkenning', href: '/sign-in/broker' },
		],
	)
	assert.deepEqual(signInWays(null), [])

	assert.deepEqual(
		authoredFigures([
			{ value: 3, label: 'Open' },
			{ value: '2', label: '' },
			{ value: {}, label: 'x' },
		]),
		{
			cards: [{ field: 'figure0', label: 'Open' }],
			row: { figure0: 3 },
		},
	)
	assert.deepEqual(authoredFigures(null), { cards: [], row: null })

	assert.deepEqual(
		authoredSteps([
			{ label: 'Aanvraag', state: 'done', date: '2026-10-01' },
			{ label: 'Beoordeling', state: 'current', text: 'Wij kijken ernaar.' },
			{ label: 'Besluit', state: 'weird' },
			{ label: '' },
		]),
		[
			{
				label: 'Aanvraag',
				state: 'done',
				description: '',
				date: '2026-10-01',
			},
			{
				label: 'Beoordeling',
				state: 'current',
				description: 'Wij kijken ernaar.',
				date: '',
			},
			{ label: 'Besluit', state: 'upcoming', description: '', date: '' },
		],
	)

	assert.deepEqual(
		authoredFiles([
			{
				label: 'Folder',
				href: 'https://example.org/folder.pdf',
				line: 'PDF, 84 kB',
			},
			{ label: 'Kwaad', href: 'javascript:alert(1)' },
			{ label: '', href: 'https://example.org/x.pdf' },
		]),
		[
			{
				label: 'Folder',
				href: 'https://example.org/folder.pdf',
				line: 'PDF, 84 kB',
			},
		],
	)
})

test('signed out, a case list on a CMS page shows a sign-in prompt and sends no case request', async () => {
	const html = await renderSfc('src/site/widgets/nlCases/NlCases.vue', {
		app: 'dossiq',
		collection: 'mijn-zaken',
		label: 'Mijn zaken',
		mijn: null,
		signInRoutes: [
			{ mode: 'digid', label: 'Inloggen met DigiD', href: '/sign-in/digid' },
		],
	})
	assert.match(html, /data-testid="mijn-sign-in-prompt"/)
	assert.match(html, /Log in om dit te zien\./)
	assert.match(html, /href="\/sign-in\/digid"/)
	assert.doesNotMatch(html, /mijn-cases-block/)

	// The read itself: signed out, load() asks nothing.
	const component = await loadSfc('src/site/widgets/nlCases/NlCases.vue')
	const { calls } = shell()
	const self = {
		mijn: null,
		app: 'dossiq',
		collection: 'mijn-zaken',
		rows: [],
		loading: false,
		failed: false,
	}
	self.signedIn = component.mixins[0].computed.signedIn.call(self)
	self.ownCollection = component.mixins[0].computed.ownCollection.call(self)
	await component.mixins[0].methods.load.call(self)
	assert.deepEqual(calls, [])
	assert.equal(self.loading, false)
})

test('signed in, a case list reads the named collection through the shell', async () => {
	const component = await loadSfc('src/site/widgets/nlCases/NlCases.vue')
	const { mijn, calls } = shell({ 'mijn-zaken': [{ id: 'z1' }] })
	const self = {
		mijn,
		app: 'dossiq',
		collection: 'mijn-zaken',
		rows: [],
		loading: false,
		failed: false,
	}
	const mixin = component.mixins[0]
	self.signedIn = mixin.computed.signedIn.call(self)
	self.ownCollection = mixin.computed.ownCollection.call(self)
	await mixin.methods.load.call(self)
	assert.deepEqual(calls, ['collection:mijn-zaken'])
	assert.deepEqual(self.rows, [{ id: 'z1' }])
	assert.equal(self.failed, false)

	// A collection the visitor's contribution does not declare is not read.
	const other = shell()
	const foreign = {
		mijn: other.mijn,
		app: 'dossiq',
		collection: 'iemand-anders',
		rows: [],
	}
	foreign.signedIn = mixin.computed.signedIn.call(foreign)
	foreign.ownCollection = mixin.computed.ownCollection.call(foreign)
	await mixin.methods.load.call(foreign)
	assert.deepEqual(other.calls, [])

	assert.equal(mixin.computed.rowLimit.call({ limit: '50' }), 20)
	assert.equal(mixin.computed.rowLimit.call({ limit: 0 }), 5)
	assert.equal(mixin.computed.rowLimit.call({ limit: 3 }), 3)
})

test('every signed-in widget shows the prompt signed out', async () => {
	const stubs = {}
	for (const key of SIGNED_IN_WIDGETS) {
		const html = await renderSfc(
			`src/site/widgets/${key}/Nl${key.slice(2)}.vue`,
			{ app: 'dossiq', mijn: null },
			stubs,
		)
		assert.match(
			html,
			/data-testid="mijn-sign-in-prompt"/,
			`${key} shows no sign-in prompt`,
		)
		assert.match(
			html,
			/href="[^"]*mijn"/,
			`${key} offers no way to the signed-in area`,
		)
	}
})

test('the tasks widget reads the portal tasks when it names no collection', async () => {
	const component = await loadSfc('src/site/widgets/nlTasks/NlTasks.vue')
	const { mijn, calls } = shell({
		tasks: { results: [{ title: 'Upload', dueAt: '2026-12-01' }] },
	})
	const self = {
		mijn,
		collection: '',
		rows: [],
		loading: false,
		failed: false,
		signedIn: true,
	}
	await component.methods.load.call(self)
	assert.deepEqual(calls, ['tasks'])
	assert.equal(self.rows.length, 1)
	assert.deepEqual(
		component.computed.taskBlock.call({ collection: '', rowLimit: 5, label: '' })
			.dueField,
		'dueAt',
	)
	assert.equal(
		component.computed.taskBlock.call({
			collection: 'c',
			dueField: 'deadline',
			rowLimit: 5,
			label: '',
		}).dueField,
		'deadline',
	)
})

test('the figures and calendar widgets read the sources of the named block', async () => {
	const figures = await loadSfc('src/site/widgets/nlFigures/NlFigures.vue')
	const { mijn, calls } = shell({ 'mijn-zaken': [{ n: 4 }] })
	const self = { mijn, app: 'dossiq', page: 'overzicht', rows: [], signedIn: true }
	self.kpiBlock = figures.computed.kpiBlock.call(self)
	await figures.methods.load.call(self)
	assert.deepEqual(calls, ['collection:mijn-zaken'])
	assert.deepEqual(figures.computed.figures.call(self).row, { n: 4 })
	const typed = figures.computed.figures.call({
		kpiBlock: null,
		items: [{ value: 2, label: 'Open' }],
	})
	assert.deepEqual(typed.cards, [{ field: 'figure0', label: 'Open' }])

	const calendar = await loadSfc('src/site/widgets/nlCalendar/NlCalendar.vue')
	const second = shell({ 'mijn-zaken': [] })
	const cal = {
		mijn: second.mijn,
		app: 'dossiq',
		page: 'overzicht',
		signedIn: true,
		store: {},
	}
	cal.calendarBlock = calendar.computed.calendarBlock.call(cal)
	await calendar.methods.load.call(cal)
	assert.deepEqual(
		second.calls,
		['collection:mijn-zaken'],
		'a source the contribution does not declare is not read',
	)
	assert.equal(
		calendar.computed.chosenRange.call({ range: 'week', calendarBlock: null }),
		'week',
	)
	assert.equal(
		calendar.computed.chosenRange.call({
			range: 'year',
			calendarBlock: { range: 'month' },
		}),
		'month',
	)
})

test("the record switcher opens only the visitor's own record on the authored page", async () => {
	const component = await loadSfc(
		'src/site/widgets/nlRecordSwitcher/NlRecordSwitcher.vue',
	)
	const emitted = []
	const self = {
		rows: [{ id: 'k1' }],
		route: '/kind',
		$emit: (...args) => emitted.push(args),
	}
	component.methods.choose.call(self, 'k1')
	component.methods.choose.call(self, 'iemand-anders')
	assert.deepEqual(emitted, [['navigate', '/kind/k1']])
})

test('the steps and files widgets render what an author typed, and nothing unsafe', async () => {
	const steps = await renderSfc('src/site/widgets/nlSteps/NlSteps.vue', {
		heading: 'Zo werkt het',
		steps: [
			{ label: 'Aanvraag', state: 'done' },
			{ label: 'Beoordeling', state: 'current' },
		],
	})
	assert.match(steps, /Zo werkt het/)
	assert.match(steps, /aria-current="step"/)
	assert.match(steps, /Beoordeling/)

	const files = await renderSfc('src/site/widgets/nlFileList/NlFileList.vue', {
		heading: 'Downloads',
		files: [
			{ label: 'Folder', href: 'https://example.org/folder.pdf' },
			{ label: 'Kwaad', href: 'javascript:alert(1)' },
		],
	})
	assert.match(files, /Folder/)
	assert.doesNotMatch(files, /Kwaad/)
})

test("the own facts widget shows the facts of the visitor's own record, each address with a way in (REQ-CES-002)", async () => {
	const { authoredFacts, factItems, factsRecord, linkHref } = await import(
		'../src/site/widgets/nlOwnFacts/facts.js'
	)
	const facts = authoredFacts([
		{ field: 'url', label: 'Adres', link: 'Open de omgeving' },
		{ field: 'testUrl', label: 'Testomgeving', link: 'Open de testomgeving' },
		{ field: 'nextcloudVersion', label: 'Nextcloud-versie' },
		{ field: 'package' },
		{ field: 'location', label: 'Locatie' },
		{ label: 'no field' },
		null,
	])
	assert.equal(facts.length, 5, 'a fact without a field is dropped')
	assert.equal(facts[3].label, 'package', 'the label falls back to the field')

	const rows = [
		{
			id: 'env-1',
			url: 'noorderwaard.commonground.nu',
			testUrl: 'https://test.noorderwaard.commonground.nu',
			nextcloudVersion: '33.0.1',
			package: { name: 'Gemeente' },
			location: '',
		},
		{ id: 'env-2', url: 'zuiddrecht.conduction.cloud' },
	]
	const items = factItems(factsRecord(rows, ''), facts)
	assert.deepEqual(
		items.map((item) => [item.key, item.value]),
		[
			['url', 'noorderwaard.commonground.nu'],
			['testUrl', 'https://test.noorderwaard.commonground.nu'],
			['nextcloudVersion', '33.0.1'],
			['package', 'Gemeente'],
		],
		'an empty fact is left out',
	)
	assert.equal(items[0].href, 'https://noorderwaard.commonground.nu')
	assert.equal(items[0].linkLabel, 'Open de omgeving')
	assert.equal(items[1].href, 'https://test.noorderwaard.commonground.nu')
	assert.equal(items[2].slot, false, 'a fact without a link label opens nothing')

	assert.equal(factsRecord(rows, 'env-2').id, 'env-2', 'the route picks the record')
	assert.equal(
		factsRecord(rows, 'env-of-another-organisation'),
		null,
		'a record that is not the visitor\'s is not found (REQ-CES-001)',
	)
	assert.equal(factsRecord([], ''), null)
	assert.equal(linkHref('javascript:alert(1)'), '', 'only http(s) opens')
	assert.equal(linkHref('not an address'), '')
})

test("the own health block states each service of the visitor's own environment and sums it up in one line (REQ-CES-003)", async () => {
	const { environmentChecks, healthItems, healthSummary, isStale, lastCheck } = await import(
		'../src/site/widgets/nlOwnHealth/health.js'
	)
	const tr = (key, vars) => {
		let text = key
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
	const now = new Date('2026-12-12T09:20:00Z')
	const rows = [
		{ environment: 'env-1', service: 'mail', state: 'ok', text: '212 ms', checkedAt: '2026-12-12T09:12:00Z', expectedIntervalMinutes: 5 },
		{ environment: 'env-1', service: 'workplace', state: 'ok', text: '', checkedAt: '2026-12-12T09:12:00Z', expectedIntervalMinutes: 5 },
		{ environment: 'env-1', service: 'sign-in', state: 'ok', checkedAt: '2026-12-12T09:11:00Z', expectedIntervalMinutes: 5 },
		{ environment: 'env-2', service: 'mail', state: 'failed', checkedAt: '2026-12-12T09:12:00Z' },
	]

	// Scenario: Everything works.
	const checks = environmentChecks(rows, '')
	assert.deepEqual(checks.map((row) => row.service), ['workplace', 'sign-in', 'mail'], 'board order, one environment')
	const items = healthItems(checks, tr, 'nl-NL', now)
	assert.deepEqual(items.map((item) => [item.name, item.tone, item.text]), [
		['Workplace', 'success', 'Works'],
		['Sign-in', 'success', 'Works'],
		['Mail', 'success', '212 ms'],
	])
	assert.equal(healthSummary(items, tr).text, 'Everything works.')
	assert.equal(lastCheck(checks), '2026-12-12T09:12:00.000Z', 'the newest check is the last check')

	// Scenario: One service fails, named in the summary, its row in the failing tone.
	const failing = environmentChecks(rows, 'env-2')
	const failingItems = healthItems(failing, tr, 'nl-NL', now)
	assert.equal(failingItems[0].tone, 'error')
	assert.deepEqual(healthSummary(failingItems, tr), { text: 'Not working: Mail.', tone: 'error' })

	// The route names an environment that is not the visitor's: nothing (REQ-CES-001).
	assert.deepEqual(environmentChecks(rows, 'env-of-another-organisation'), [])

	// Per service only the newest check counts.
	const twice = environmentChecks([
		{ environment: 'env-1', service: 'mail', state: 'failed', checkedAt: '2026-12-12T08:00:00Z' },
		{ environment: 'env-1', service: 'mail', state: 'ok', checkedAt: '2026-12-12T09:00:00Z' },
	], '')
	assert.deepEqual(twice.map((row) => row.state), ['ok'])

	// A stale check is not shown with its old state (REQ-CES-011).
	const stale = { environment: 'env-1', service: 'backup', state: 'ok', checkedAt: '2026-12-12T07:00:00Z', expectedIntervalMinutes: 30 }
	assert.equal(isStale(stale, now), true)
	const staleItems = healthItems([stale], tr, 'nl-NL', now)
	assert.deepEqual([staleItems[0].state, staleItems[0].tone, staleItems[0].text], ['unknown', 'neutral', 'Not available right now.'])
	assert.equal(healthSummary(staleItems, tr).text, 'Could not be checked: Back-up.')
	assert.equal(isStale({ checkedAt: '2026-12-12T07:00:00Z' }, now), false, 'no interval, no staleness on that ground')

	// A warning is named when nothing fails; an unknown state reads unknown.
	const warned = healthItems([
		{ service: 'certificate', state: 'warning', text: 'Verloopt over 9 dagen' },
		{ service: 'test-environment', state: 'nonsense' },
	], tr, 'nl-NL', now)
	assert.deepEqual(healthSummary(warned, tr), { text: 'Needs attention: Certificate.', tone: 'warning' })
	assert.equal(warned[1].state, 'unknown')
	assert.equal(healthSummary([], tr).text, '', 'no rows, no summary')
})

test("the own availability block shows the period's figure, one mark per day and each incident on its day (REQ-CES-004)", async () => {
	const { dayMarks, percentFormat, periodDays, periodIncidents, periodUptime, rowsByDay } = await import(
		'../src/site/widgets/nlOwnAvailability/availability.js'
	)
	const tr = (key) => key
	const now = new Date('2026-12-12T10:00:00Z')
	const days = periodDays(30, now)
	assert.equal(days.length, 30)
	assert.equal(days[0], '2026-11-13')
	assert.equal(days[29], '2026-12-12', 'the period ends today')
	assert.equal(periodDays(90, now).length, 90, 'the overview tile reads 90 days')

	const rows = [
		{ environment: 'env-1', date: '2026-11-25', uptimePercent: 100, downMinutes: 0, incidents: [] },
		{
			environment: 'env-1',
			date: '2026-11-26',
			uptimePercent: 96.53,
			downMinutes: 50,
			incidents: [{ startedAt: '2026-11-26T08:10:00Z', minutes: 50, text: 'Werkplek' }],
		},
		{ environment: 'env-1', date: '2026-10-01', uptimePercent: 0, downMinutes: 1440, incidents: [{ startedAt: '2026-10-01T00:00:00Z', minutes: 1440 }] },
		{ environment: 'env-2', date: '2026-11-27', uptimePercent: 50 },
	]
	const byDay = rowsByDay(rows, '')
	assert.equal(byDay.has('2026-11-27'), false, 'one environment only')

	// Scenario: An incident shows on its day.
	const percent = percentFormat('nl-NL')
	const marks = dayMarks(days, byDay, percent, (day) => day, tr)
	const mark = (day) => marks.find((entry) => entry.day === day)
	assert.equal(mark('2026-11-26').tone, 'error')
	assert.equal(mark('2026-11-26').label, '2026-11-26: 96,53%')
	assert.equal(mark('2026-11-25').tone, 'success')
	assert.equal(mark('2026-12-01').tone, 'neutral', 'a day without a figure is not called up')
	const incidents = periodIncidents(days, byDay)
	assert.deepEqual(incidents.map((incident) => [incident.day, incident.minutes, incident.text]), [['2026-11-26', 50, 'Werkplek']], 'an incident outside the period is left out')

	assert.equal(percent(periodUptime(days, byDay)), '98,27%', 'the mean of the days with a figure')
	assert.equal(periodUptime(days, rowsByDay([], '')), null, 'no figure at all is no figure')
	assert.equal(rowsByDay(rows, 'env-of-another-organisation').size, 0, 'another organisation\'s environment finds nothing (REQ-CES-001)')
})

test("the own changes block lists the environment's latest changes newest first, an incident marked apart (REQ-CES-009)", async () => {
	const { changeItems, isIncident, latestEvents } = await import(
		'../src/site/widgets/nlOwnChanges/changes.js'
	)
	const tr = (key, vars) => {
		let text = key
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
	const rows = [
		{ id: 'e1', environment: 'env-1', type: 'incident', tone: 'incident', label: 'Storing werkplek', occurredAt: '2026-11-26T08:10:00Z', durationMinutes: 50 },
		{ id: 'e2', environment: 'env-1', type: 'app-updated', tone: 'change', label: 'Mail bijgewerkt naar 5.13', occurredAt: '2026-12-05T02:00:00Z' },
		{ id: 'e3', environment: 'env-2', type: 'app-installed', tone: 'change', label: 'Ander', occurredAt: '2026-12-10T02:00:00Z' },
		{ id: 'e4', environment: 'env-1', type: 'setting-changed', occurredAt: '2026-11-01T02:00:00Z' },
	]

	// Scenario: An incident stands out among changes.
	const events = latestEvents(rows, '', 5)
	assert.deepEqual(events.map((row) => row.id), ['e2', 'e1', 'e4'], 'newest first, one environment')
	const items = changeItems(events, tr, (value) => value.slice(0, 10))
	assert.deepEqual(items.map((item) => [item.label, item.date, item.incident, item.duration]), [
		['Mail bijgewerkt naar 5.13', '2026-12-05', false, ''],
		['Storing werkplek', '2026-11-26', true, '50 min.'],
		['Change', '2026-11-01', false, ''],
	])

	assert.deepEqual(latestEvents(rows, '', 1).map((row) => row.id), ['e2'], 'the limit holds')
	assert.deepEqual(latestEvents(rows, 'env-of-another-organisation', 5), [], 'another organisation\'s environment finds nothing (REQ-CES-001)')
	assert.equal(isIncident({ type: 'incident' }), true, 'without a tone the type decides')
	assert.equal(isIncident({ type: 'incident', tone: 'change' }), false, 'the tone wins')
	assert.equal(changeItems([{ type: 'incident', occurredAt: '2026-11-26T08:10:00Z', durationMinutes: null }], tr, (value) => value)[0].duration, '', 'an incident still running has no duration')
})

test('the own apps block lists the installed apps with version, newest version and state (REQ-CES-005)', async () => {
	const { appItems, installedApps } = await import('../src/site/widgets/nlOwnApps/apps.js')
	const tr = (key, vars) => {
		let text = key
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
	const rows = [
		{
			id: 'env-1',
			apps: [
				{ appId: 'dossiq', name: 'Dossiq', installedVersion: '2.4.1', availableVersion: '2.5.0', availableVersionState: 'update', state: 'planned', plannedFor: '2026-12-18', usage: 'Dossiers van het team' },
				{ appId: 'mail', installedVersion: '5.12.0', availableVersion: '5.12.0', availableVersionState: 'current' },
				{ appId: 'old', installedVersion: '1.0.0', enabled: false },
			],
		},
		{ id: 'env-2', apps: [{ appId: 'other', installedVersion: '1.0.0' }] },
	]

	// Scenario: An app has an update planned.
	const items = appItems(installedApps(rows, '', 'apps'), tr, (value) => value)
	assert.deepEqual(items.map((item) => [item.name, item.installed, item.available, item.state, item.tone]), [
		['Dossiq', '2.4.1', '2.5.0', 'Planned 2026-12-18', 'info'],
		['mail', '5.12.0', '5.12.0', 'Up to date', 'success'],
	], 'an app switched off is left out')
	assert.equal(items[0].usage, 'Dossiers van het team')

	// Scenario: The app store does not answer.
	const unread = appItems([{ appId: 'dossiq', installedVersion: '2.4.1', availableVersion: null, availableVersionState: 'unreadable' }], tr, (value) => value)[0]
	assert.equal(unread.installed, '2.4.1', 'the installed version still shows')
	assert.equal(unread.available, 'Cannot be read right now.')
	assert.equal(unread.state, '')

	assert.equal(appItems([{ appId: 'x', installedVersion: '1.0', availableVersionState: 'update', availableVersion: '1.1' }], tr, (v) => v)[0].state, 'Update ready')
	assert.deepEqual(installedApps(rows, 'env-of-another-organisation', 'apps'), [], 'another organisation\'s environment finds nothing (REQ-CES-001)')
	assert.deepEqual(installedApps(null, '', 'apps'), [])
})

test('the own back-ups block lists the latest runs and the last restore test, a failed run marked apart (REQ-CES-008)', async () => {
	const { backupItems, backupRuns, bigSize } = await import('../src/site/widgets/nlOwnBackups/backups.js')
	const tr = (key) => key
	const rows = [
		{ id: 'b1', environment: 'env-1', kind: 'daily', startedAt: '2026-12-12T02:00:00+01:00', result: 'succeeded', sizeBytes: 418000000000 },
		{ id: 'b2', environment: 'env-1', kind: 'daily', startedAt: '2026-12-11T02:00:00+01:00', result: 'failed' },
		{ id: 'b3', environment: 'env-1', kind: 'restore-test', startedAt: '2026-11-20T10:00:00+01:00', result: 'succeeded' },
		{ id: 'b4', environment: 'env-2', kind: 'daily', startedAt: '2026-12-12T03:00:00+01:00', result: 'succeeded' },
	]

	// Scenario: A restore becomes a ticket needs the last back-up: it is shown newest first.
	const runs = backupRuns(rows, '')
	assert.deepEqual(runs.map((row) => row.id), ['b1', 'b2', 'b3'], 'newest first, one environment')
	const shown = backupItems(runs, 5, tr, (value) => value.slice(0, 10), 'nl')
	assert.deepEqual(shown.runs.map((item) => [item.kind, item.when, item.result, item.tone, item.size]), [
		['Daily back-up', '2026-12-12', 'Succeeded', 'success', '418 GB'],
		['Daily back-up', '2026-12-11', 'Failed', 'error', ''],
	], 'the restore test is not a back-up row')
	assert.deepEqual([shown.restoreTest.when, shown.restoreTest.result], ['2026-11-20', 'Succeeded'], 'the last restore test stands apart')
	assert.equal(backupItems(runs, 1, tr, (value) => value).runs.length, 1, 'the limit holds')
	assert.equal(backupItems([], 5, tr, (value) => value).restoreTest, null, 'no restore test, none shown')
	assert.deepEqual(backupRuns(rows, 'env-of-another-organisation'), [], 'another organisation\'s environment finds nothing (REQ-CES-001)')
	assert.equal(bigSize(1800000000000, 'nl'), '1,8 TB')
	assert.equal(bigSize(1800000000000, 'en'), '1.8 TB')
	assert.equal(bigSize(1800000000000, 'de'), '1,8 TB', 'German reads its own mark, not Dutch by default')
	assert.equal(bigSize(1800000000000, 'en-GB'), '1.8 TB')
	assert.equal(bigSize(418000000000, 'fr'), '418 GB')
	assert.equal(bigSize(0, 'nl'), '')
})

test('the own domain block lists the address, certificate end and sign-in settings, leaving out what is missing (REQ-CES-010)', async () => {
	const { domainItems, domainRecord } = await import('../src/site/widgets/nlOwnDomain/domain.js')
	const tr = (key) => key
	const day = (value) => (typeof value === 'string' ? value.slice(0, 10) : '')
	const rows = [
		{ id: 'env-1', domain: 'werkplek.noorderwaard.nl', aliases: ['www.noorderwaard.nl'], certificateEnds: '2027-03-01T00:00:00Z', identityProvider: 'Entra ID', adminSecondStep: true },
		{ id: 'env-2', domain: 'andere.example' },
	]

	const items = domainItems(domainRecord(rows, ''), tr, day)
	assert.deepEqual(items.map((item) => item.key), ['domain', 'aliases', 'certificateEnds', 'identityProvider', 'adminSecondStep'])
	assert.equal(items[0].value, 'werkplek.noorderwaard.nl')
	assert.equal(items.at(-1).value, 'Required')
	assert.equal(domainItems({ adminSecondStep: false }, tr, day)[0].value, 'Not required')
	assert.deepEqual(domainItems(null, tr, day), [])
	assert.deepEqual(domainItems({ domain: '' }, tr, day), [], 'an empty value is never shown as an example')
})

test('the own usage block shows storage and users against the contract, above 90% almost full with a link to extend (REQ-CES-006)', async () => {
	const { contractedFigures, extendHref, usageEnvironment, usageLines } = await import('../src/site/widgets/nlOwnUsage/usage.js')
	const tr = (key, vars = {}) => Object.entries(vars).reduce((text, [name, value]) => text.split(`{${name}}`).join(String(value)), key)
	const environments = [
		{ id: 'env-1', subscription: 'sub-1', storageUsedBytes: 1840000000000, usersTotal: 212 },
		{ id: 'env-2', subscription: 'sub-2', storageUsedBytes: 612000000000, usersTotal: 40 },
	]
	const subscriptions = [
		{ id: 'sub-1', storageBytes: 2000000000000, licences: 250 },
		{ id: 'sub-2', storageBytes: 1000000000000, licences: 50 },
	]
	const fields = { storageField: 'storageBytes', licencesField: 'licences' }

	// Scenario: Storage is almost full: 1,84 TB of 2 TB is 92% in the warning tone.
	const environment = usageEnvironment(environments, '')
	const lines = usageLines(environment, contractedFigures(subscriptions, environment, fields), tr, 'nl')
	assert.deepEqual(lines.map((line) => [line.key, line.figure, line.percent, line.warning]), [
		['storage', '1,8 TB of 2,0 TB', '92%', true],
		['users', '212 of 250', '85%', false],
	])
	assert.equal(lines[0].share, 0.92)

	// The route's environment reads its own subscription.
	const second = usageEnvironment(environments, 'env-2')
	assert.deepEqual(usageLines(second, contractedFigures(subscriptions, second, fields), tr, 'en').map((line) => [line.figure, line.warning]), [
		['612 GB of 1.0 TB', false],
		['40 of 50', false],
	])

	// No contracted figure: the number in use only, no share, never a warning (REQ-CES-011).
	const bare = usageLines(environment, contractedFigures(null, environment, fields), tr, 'nl')
	assert.deepEqual(bare.map((line) => [line.figure, line.percent, line.share, line.warning]), [
		['1,8 TB in use', '', null, false],
		['212 in use', '', null, false],
	])
	assert.deepEqual(contractedFigures(subscriptions, { subscription: 'sub-of-another-organisation' }, fields), { storage: null, licences: null }, 'a subscription that is not the visitor\'s finds nothing')
	assert.deepEqual(contractedFigures([subscriptions[0]], { id: 'env-x' }, fields), { storage: 2000000000000, licences: 250 }, 'without a link the only subscription counts')
	assert.deepEqual(contractedFigures(subscriptions, { id: 'env-x' }, fields), { storage: null, licences: null }, 'without a link, two subscriptions are not guessed between')
	assert.deepEqual(contractedFigures(subscriptions, environment, {}), { storage: null, licences: null }, 'no field names, no contracted figures')

	assert.equal(usageEnvironment(environments, 'env-of-another-organisation'), null, 'another organisation\'s environment finds nothing (REQ-CES-001)')
	assert.deepEqual(usageLines(null, { storage: null, licences: null }, tr), [])
	assert.deepEqual(usageLines({ id: 'env-3', usersTotal: 3 }, { storage: 10, licences: null }, tr, 'nl').map((line) => line.key), ['users'], 'a line without an in-use figure is left out')

	assert.equal(extendHref('/bestellen'), '/bestellen')
	assert.equal(extendHref('https://mijn.example.nl/bestellen'), 'https://mijn.example.nl/bestellen')
	assert.equal(extendHref('javascript:alert(1)'), '')
	assert.equal(extendHref('//elsewhere.example'), '')
})

test('the own team block lists the people with role, last activity and seats in use (REQ-COU-002)', async () => {
	const { lastActive, seatsText, teamLines } = await import('../src/site/widgets/nlOwnTeam/team.js')
	const tr = (key, vars = {}) => Object.entries(vars).reduce((text, [name, value]) => text.split(`{${name}}`).join(String(value)), key)
	const team = {
		people: [
			{ subjectRef: 'a1', name: 'Sanne de Wit', email: 's.dewit@example.nl', role: 'administrator', lastActive: '2026-12-10T09:30:00Z' },
			{ subjectRef: 'b2', name: 'Jaap Bakker', role: 'member', lastActive: '' },
		],
		seats: { inUse: 2, limit: 5 },
	}

	// Scenario: the administrator sees every person with a role and the seats.
	const lines = teamLines(team, tr, 'en')
	assert.deepEqual(lines.map((line) => [line.key, line.name, line.role]), [
		['a1', 'Sanne de Wit', 'Administrator'],
		['b2', 'Jaap Bakker', 'Member'],
	])
	assert.notEqual(lines[0].active, '')
	assert.equal(lines[1].active, '', 'a person who never signed in shows no date')
	assert.equal(seatsText(team, tr), '2 of 5 seats in use')

	// An unknown limit shows the seats in use only, never a made-up limit.
	assert.equal(seatsText({ people: [], seats: { inUse: 3, limit: null } }, tr), '3 seats in use')
	// One person in use reads in the singular (portaliq#6037).
	assert.equal(seatsText({ people: [], seats: { inUse: 1, limit: null } }, tr), '1 seat in use')
	assert.equal(seatsText({ people: [], seats: { inUse: 1, limit: 5 } }, tr), '1 of 5 seats in use')
	const { default: mijnStrings } = await import('../src/site/components/mijn/strings.js')
	const trNl = (key, vars = {}) => tr(mijnStrings.nl[key] ?? key, vars)
	assert.equal(seatsText({ people: [], seats: { inUse: 1, limit: null } }, trNl), '1 plek in gebruik')
	assert.equal(seatsText({ people: [], seats: { inUse: 2, limit: null } }, trNl), '2 plekken in gebruik')
	assert.equal(seatsText(null, tr), '')
	assert.deepEqual(teamLines(null, tr, 'nl'), [])
	assert.equal(lastActive('not a date', 'nl'), '')

	// Board conduction/PtTeam: each person's initials in the mark before the name.
	assert.deepEqual(lines.map((line) => line.initials), ['SW', 'JB'])

	// Board conduction/PtTeam: the address under the name and what each role may.
	assert.deepEqual(lines.map((line) => line.email), ['s.dewit@example.nl', ''])
	assert.deepEqual(lines.map((line) => line.may), ['Everything, the team too', 'Everything except the team'])

	// Board conduction/PtTeam: the visitor's own row is marked, only when the reader says so.
	assert.deepEqual(lines.map((line) => line.self), [false, false])
	const own = teamLines({ people: [{ subjectRef: 'a1', name: 'Sanne', self: true }, { subjectRef: 'b2', self: 'yes' }] }, tr, 'en')
	assert.deepEqual(own.map((line) => line.self), [true, false])
})

test('the own team block counts its people under the heading (board conduction/PtTeam)', async () => {
	const { teamLede } = await import('../src/site/widgets/nlOwnTeam/team.js')
	const tr = (key, vars = {}) => Object.entries(vars).reduce((text, [name, value]) => text.split(`{${name}}`).join(String(value)), key)
	const team = {
		people: [
			{ subjectRef: 'a1', name: 'Fatima el Idrissi', role: 'administrator' },
			{ subjectRef: 'b2', name: 'Bram Kok', role: 'member' },
			{ subjectRef: 'c3', name: 'Daan Mulder' },
		],
	}

	// The counted line under the heading.
	assert.equal(teamLede(team, tr), '3 people from your organisation. An administrator invites and assigns roles.')
	assert.equal(teamLede({ people: [team.people[0]] }, tr), 'One person from your organisation. An administrator invites and assigns roles.')
	assert.equal(teamLede({ people: [] }, tr), '')
	assert.equal(teamLede(null, tr), '')

})

test('the own team block counts the people per role (board conduction/PtTeam)', async () => {
	const { roleSummary, teamLines } = await import('../src/site/widgets/nlOwnTeam/team.js')
	const tr = (key) => key
	const lines = teamLines({ people: [
		{ subjectRef: 'a', name: 'A', role: 'administrator' },
		{ subjectRef: 'b', name: 'B', role: 'member' },
		{ subjectRef: 'c', name: 'C', role: 'member' },
		{ subjectRef: 'd', name: 'D', role: 'unknown' },
	] }, tr, 'en')
	assert.deepEqual(roleSummary(lines, tr).map((r) => [r.key, r.label, r.count]), [['administrator', 'Administrator', 1], ['member', 'Member', 3]])
	assert.equal(roleSummary(lines, tr)[0].text, 'Everything, the team too')
	assert.deepEqual(roleSummary([], tr).map((r) => r.count), [0, 0])
})

test('the own team block marks a person with their initials (board conduction/PtTeam)', async () => {
	const { initialsOf } = await import('../src/site/widgets/nlOwnTeam/team.js')
	assert.equal(initialsOf('Fatima el Idrissi'), 'FI')
	assert.equal(initialsOf('  bram  '), 'B')
	assert.equal(initialsOf('Özlem  Çelik'), 'ÖÇ')
	assert.equal(initialsOf('Jan (extern)'), 'JE')
	assert.equal(initialsOf('- Anna -'), 'A')
	assert.equal(initialsOf(''), '')
	assert.equal(initialsOf(null), '')
})

test('the own team block says what came of an invitation (REQ-COU-003)', async () => {
	const { inviteMessage } = await import('../src/site/widgets/nlOwnTeam/team.js')
	const tr = (key) => key
	assert.deepEqual(inviteMessage('invited', tr), { ok: true, text: 'The invitation has been sent.' })
	assert.deepEqual(inviteMessage('no_seat', tr), { ok: false, text: 'There is no free seat for another colleague.' })
	assert.equal(inviteMessage('forbidden', tr).text, 'Only an administrator invites colleagues.')
	assert.equal(inviteMessage('invalid_email', tr).text, 'Enter a valid e-mail address.')
	assert.equal(inviteMessage('mail_not_sent', tr).ok, false)
	assert.deepEqual(inviteMessage('', tr), { ok: false, text: 'The invitation could not be sent.' }, 'an unknown answer never reads as sent')
})

test('the overview tiles read each number from the app that owns it, in the order the site configures, and a silent source says so (REQ-CES-013)', async () => {
	const { authoredTiles, tileItems, tileSources, MAX_TILES } = await import('../src/site/widgets/nlOwnTiles/tiles.js')
	const tr = (key) => key
	const conduction = authoredTiles([
		{ label: 'Omgeving', app: 'stackiq', collection: 'clientEnvironments', value: 'availability', stateField: 'state', note: 'Beschikbaarheid deze maand', href: '/omgeving' },
		{ label: 'Tickets', app: 'pipelinq', collection: 'clientRequests', where: { status: 'open' }, state: 'Open', note: 'Wachten op ons', href: '/tickets' },
		{ label: 'Facturen', app: 'shillinq', collection: 'clientInvoices', where: { paid: false }, note: 'Nog te betalen', href: '/facturen' },
		{ label: '', app: 'x', collection: 'y' },
		{ label: 'No source', note: 'dropped' },
	])
	const commonground = authoredTiles([
		{ label: 'Tickets', app: 'pipelinq', collection: 'clientRequests', where: { status: 'open' }, href: '/tickets' },
		{ label: 'Omgeving', app: 'stackiq', collection: 'clientEnvironments', value: 'availability', href: 'javascript:alert(1)' },
	])

	// Scenario: Two portals, two rows of tiles, one code path.
	assert.deepEqual(conduction.map((tile) => tile.label), ['Omgeving', 'Tickets', 'Facturen'], 'a tile without label or source is left out')
	assert.deepEqual(commonground.map((tile) => tile.label), ['Tickets', 'Omgeving'], 'each portal keeps its own order')
	assert.deepEqual(tileSources([...conduction, ...commonground]).map((source) => source.id), ['stackiq:clientEnvironments', 'pipelinq:clientRequests', 'shillinq:clientInvoices'], 'each source is read once')

	const answers = {
		'stackiq:clientEnvironments': [{ id: 'env-1', availability: 99.95, state: 'Draait' }],
		'pipelinq:clientRequests': [{ status: 'open' }, { status: 'closed' }, { status: 'open' }, { status: 'open' }],
		// shillinq did not answer.
	}
	const items = tileItems(conduction, answers, tr, 'nl')
	assert.deepEqual(items.map((item) => [item.label, item.state, item.number, item.note, item.absent]), [
		['Omgeving', 'Draait', '99,95', 'Beschikbaarheid deze maand', false],
		['Tickets', 'Open', '3', 'Wachten op ons', false],
		['Facturen', '', '', 'Not available right now.', true],
	])
	assert.equal(items[2].route, '/facturen', 'a silent tile keeps its link')
	assert.equal(items[0].route, '/omgeving')
	assert.equal(tileItems(commonground, answers, tr, 'en')[1].href, '', 'an unsafe address is no link')
	assert.equal(tileItems(commonground, answers, tr, 'en')[0].number, '3')
	assert.equal(tileItems(conduction, { ...answers, 'pipelinq:clientRequests': [] }, tr, 'nl')[1].number, '0', 'no rows is zero, not absent')
	assert.equal(tileItems(conduction, { ...answers, 'pipelinq:clientRequests': null }, tr, 'nl')[1].absent, true, 'a failed read is absent')

	assert.deepEqual(authoredTiles(null), [])
	assert.equal(authoredTiles(Array.from({ length: 12 }, (_, index) => ({ label: `T${index}`, app: 'a', collection: 'c' }))).length, MAX_TILES)
})
