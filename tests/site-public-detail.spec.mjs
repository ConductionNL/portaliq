// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A provider item on a page of its own: facts, sections, date cards with
// their places, and an action that asks for sign-in first with the choices
// kept (public-detail-page-for-a-provider-item).
//
// @spec openspec/changes/archive/2026-12-02-public-detail-page-for-a-provider-item/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { signInRoutes } from '../src/site/lib/authApi.js'
import { fetchCatalogueDetail } from '../src/site/lib/publicCatalogue.js'
import {
	audienceRefused,
	clampCount,
	isChoosable,
	keepChoice,
	placesLine,
	takeChoice,
} from '../src/site/widgets/nlPublicDetail/detail.js'
import strings from '../src/site/widgets/nlPublicDetail/strings.js'
import { instance, inState } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const NlPublicDetail = await loadSfc('src/site/widgets/nlPublicDetail/NlPublicDetail.vue', {
	'@conduction/nextcloud-vue': 'export const cnRenderMarkdown = (source) => source\n',
})

// MarkdownBlock tags the markup through DOMParser; node has none.
globalThis.DOMParser = class {
	parseFromString(html) {
		return { body: { innerHTML: html, querySelectorAll: () => [] } }
	}
}

const DETAIL = {
	title: 'F-gassen, herhaling en examen',
	facts: [{ label: 'Certificaat', value: 'F-gassen' }, { label: 'Duur', value: '1 dag' }],
	sections: [{ heading: 'Programma', markdown: 'Theorie en praktijk.' }, { heading: 'Meenemen', markdown: 'Legitimatie.' }],
	dates: [
		{ id: 'd1', date: '2026-10-22', places: 7 },
		{ id: 'd2', date: '2026-11-05', places: 1 },
		{ id: 'd3', date: '2026-11-19', places: 0 },
		{ id: 'd4', date: '2026-12-03', placesLine: 'Bijna vol' },
	],
	documents: [{ label: 'Brochure', href: '/media/1' }],
	secondaryLink: { label: 'Incompany aanvragen', href: '/incompany' },
	action: { id: 'enrol', label: 'Deelnemers inschrijven', requiresSignIn: true, countLabel: 'Aantal deelnemers', countMax: 10 },
}

const WAYS = [{ id: 'eherkenning', label: 'Inloggen', href: '/index.php/apps/portaliq/auth/session/oidc/start?provider=eherkenning&returnTo=%2Fcursusaanbod%2Ff-gassen' }]

function render (props = {}, state = {}) {
  return renderComponent(inState(NlPublicDetail, { state: 'ready', detail: DETAIL, item: { title: 'F-gassen' }, ...state }), {
		app: 'learniq',
		kind: 'course',
		portal: 'academie',
		routeParam: 'f-gassen',
		ways: WAYS,
		...props,
	})
}

function memory () {
	const data = new Map()
	return {
		getItem: (key) => (data.has(key) ? data.get(key) : null),
		setItem: (key, value) => data.set(key, String(value)),
		removeItem: (key) => data.delete(key),
	}
}

test('the page shows the facts, the sections and the date cards with their places', async () => {
	const html = await render()
	assert.match(html, /<h1[^>]*>F-gassen, herhaling en examen<\/h1>/)
	assert.match(html, /<dt>Certificaat<\/dt><dd>F-gassen<\/dd>/)
	assert.match(html, /Programma[\s\S]*Meenemen/)
	assert.match(html, /Op deze dag zijn 7 plekken vrij/)
	assert.match(html, /Op deze dag is nog 1 plek vrij/)
	assert.match(html, /Deze dag is vol/)
	assert.match(html, /Bijna vol/, "the app's own places line wins")
	assert.match(html, /Brochure/)
	assert.match(html, /data-testid="nl-public-detail-secondary"[^>]*>Incompany aanvragen/)
})

test('a full day cannot be chosen', () => {
	assert.equal(isChoosable({ places: 0 }), false)
	assert.equal(isChoosable({ places: 3 }), true)
	assert.equal(isChoosable({}), true, 'a date that says nothing of places can be chosen')
	assert.equal(placesLine({}, () => 'x'), '')
})

test('signed out, the action shows its fields and a sign-in button, not a submit', async () => {
	const html = await render()
	assert.match(html, /Aantal deelnemers/)
	assert.match(html, /Je logt eerst in bij Mijn Academie\./)
	assert.match(html, /href="[^"]*eherkenning[^"]*"[^>]*>Inloggen om in te schrijven/)
	assert.doesNotMatch(html, />Deelnemers inschrijven</)
})

test('signed in, the action card carries the action and no sign-in line', async () => {
	const html = await render({ signedIn: true })
	assert.doesNotMatch(html, /Je logt eerst in/)
	assert.match(html, /data-testid="nl-public-detail-action-button"[^>]*>Deelnemers inschrijven/)
})

test('the choices wait while the visitor signs in and come back once', () => {
	const storage = memory()
	keepChoice(storage, '/cursusaanbod/f-gassen', { date: 'd1', count: 3 })
	assert.deepEqual(takeChoice(storage, '/cursusaanbod/f-gassen', DETAIL.dates, 10), { date: 'd1', count: 3 })
	assert.equal(takeChoice(storage, '/cursusaanbod/f-gassen', DETAIL.dates, 10), null, 'taken once')

	keepChoice(storage, '/p', { date: 'd3', count: 99 })
	assert.deepEqual(takeChoice(storage, '/p', DETAIL.dates, 10), { date: '', count: 10 }, 'a day that filled up meanwhile is not chosen, a count is capped')
	assert.equal(takeChoice(null, '/p', DETAIL.dates), null)
	assert.equal(clampCount('abc'), 1)
	assert.equal(clampCount(0), 1)
	assert.equal(clampCount(7.9, 10), 7)
})

test('pressing the sign-in button keeps the date and count', () => {
	const storage = memory()
	globalThis.window = { sessionStorage: storage, location: { pathname: '/cursusaanbod/f-gassen', origin: 'https://x.example' } }
	try {
		const page = instance(NlPublicDetail, { app: 'learniq', kind: 'course', ways: WAYS })
		page.detail = DETAIL
		page.chosenDate = 'd2'
		page.count = 3
		page.openAction({ button: 0 })
		assert.deepEqual(JSON.parse(storage.getItem('portaliq.detailChoice:/cursusaanbod/f-gassen')), { date: 'd2', count: 3 })
	} finally {
		delete globalThis.window
	}
})

test('signed out, the sign-in button leads to a way in that returns to this page', async () => {
	globalThis.window = { location: { pathname: '/cursusaanbod/f-gassen', search: '', origin: 'https://x.example' } }
	let ways
	try {
		ways = signInRoutes(
			{ slug: 'academie', authentication: { modes: ['eherkenning'] } },
			{ authBase: '/index.php/apps/portaliq/auth' },
		).map((route) => ({ id: route.key, label: route.label, href: route.href }))
	} finally {
		delete globalThis.window
	}
	const html = await render({ ways })
	const button = html.match(/<a[^>]*data-testid="nl-public-detail-action-button"[^>]*>/)[0]
	const link = button.match(/href="([^"]*)"/)[1].replaceAll('&amp;', '&')
	assert.equal(new URL(link, 'https://x.example').searchParams.get('returnTo'), '/cursusaanbod/f-gassen')
	assert.match(html, />Inloggen om in te schrijven</)
})

test('back from the sign-in, the page reads the item and restores the date and count once', async () => {
	const storage = memory()
	keepChoice(storage, '/cursusaanbod/f-gassen', { date: 'd1', count: 3 })
	globalThis.document = { getElementById: () => null, querySelector: () => null }
	globalThis.window = {
		sessionStorage: storage,
		localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
		location: { pathname: '/cursusaanbod/f-gassen', origin: 'https://x.example', search: '', hash: '' },
	}
	globalThis.fetch = async () => ({ ok: true, status: 200, json: async () => ({ item: { title: 'F-gassen' }, detail: DETAIL }) })
	try {
		const page = instance(NlPublicDetail, { app: 'learniq', kind: 'course', portal: 'academie', routeParam: 'f-gassen', signedIn: true, ways: WAYS })
		await page.load()
		assert.equal(page.state, 'ready')
		assert.equal(page.chosenDate, 'd1')
		assert.equal(page.count, 3)

		const again = instance(NlPublicDetail, { app: 'learniq', kind: 'course', portal: 'academie', routeParam: 'f-gassen', signedIn: true })
		await again.load()
		assert.equal(again.chosenDate, '', 'the kept choice is taken once')
		assert.equal(again.count, 1)
	} finally {
		delete globalThis.window
		delete globalThis.fetch
	}
})

test('signed in with an audience the action does not name, the page says why and offers no action', async () => {
	const forEmployers = { ...DETAIL, action: { ...DETAIL.action, audiences: ['employer'], audienceLabel: 'een werkgever' } }
	const html = await render({ signedIn: true, audience: 'resident' }, { detail: forEmployers })
	assert.match(html, /data-testid="nl-public-detail-refused"[^>]*>\s*Dit kan alleen een werkgever\. Je bent op een andere manier ingelogd/)
	assert.doesNotMatch(html, /nl-public-detail-action-button/)
	assert.doesNotMatch(html, /nl-public-detail-count/)

	const unnamed = { ...DETAIL, action: { ...DETAIL.action, audiences: ['employer'] } }
	assert.match(await render({ signedIn: true, audience: '' }, { detail: unnamed }), /Je bent ingelogd op een manier waarmee je dit niet kunt doen/)

	const allowed = await render({ signedIn: true, audience: 'employer' }, { detail: forEmployers })
	assert.doesNotMatch(allowed, /nl-public-detail-refused/)
	assert.match(allowed, /data-testid="nl-public-detail-action-button"[^>]*>Deelnemers inschrijven/)

	assert.equal(audienceRefused(forEmployers.action, false, ''), false, 'a visitor who is not signed in is asked to sign in, not refused')
	assert.equal(audienceRefused(DETAIL.action, true, 'resident'), false, 'an action that names no audience is open to every session')
	assert.equal(audienceRefused(forEmployers.action, true, ' Employer '), false)
})

test('an item the index does not return reads as not found, and a failed read as failed', async () => {
	const stub = (status, body) => {
		globalThis.document = { getElementById: () => null, querySelector: () => null }
		globalThis.window = { location: { origin: 'https://x.example', search: '', hash: '' }, localStorage: { getItem: () => null, setItem() {}, removeItem() {} } }
		globalThis.fetch = async () => ({ ok: status < 300, status, json: async () => body })
	}
	stub(404, {})
	assert.equal(await fetchCatalogueDetail('academie', { app: 'learniq', kind: 'course', slug: 'x' }), null)
	stub(200, { item: { id: 'learniq:c1' }, detail: DETAIL })
	assert.equal((await fetchCatalogueDetail('academie', { app: 'learniq', kind: 'course', slug: 'x' })).detail.title, DETAIL.title)
	stub(500, {})
	await assert.rejects(fetchCatalogueDetail('academie', { app: 'learniq', kind: 'course', slug: 'x' }))

	const html = await renderComponent(inState(NlPublicDetail, { state: 'missing' }), { backHref: '/cursusaanbod' })
	assert.match(html, /nl-public-detail-missing/)
	delete globalThis.window
})

test('every string says the same in both languages', () => {
	assert.deepEqual(Object.keys(strings.nl).sort(), Object.keys(strings.en).sort())
})
