#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// case-withdraw-screen.spec.mjs: a resident withdraws their own request from
// the portal case screen (case-actions-withdraw-screen). The API posts only
// the reason, with the bearer, to the existing withdraw route; the screen
// shows exactly what the server declares (nothing, a button, or the closed
// reason); the confirmation step sends nothing until the resident confirms;
// a withdrawn request shows when and why, and no control to undo it.
//
// Usage:
//   node --test tests/case-withdraw-screen.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'
import { createPortalApi } from '../src/shared/portalApi.js'

// The caller hands the adapter the store that keeps the bearer (the site keeps
// it per tab); the adapter has no default store since the legacy localStorage
// bearer was removed. This one reads the window stub each test sets up.
const bearerStore = {
	getToken: () => globalThis.window.localStorage.getItem('portaliq_token'),
	setToken: (token) =>
		token
			? globalThis.window.localStorage.setItem('portaliq_token', token)
			: globalThis.window.localStorage.removeItem('portaliq_token'),
}

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const { withdrawalView, caseFieldNames, caseHasEnded } = await import(
	pathToFileURL(join(ROOT, 'src', 'shared', 'withdrawal.js')).href
)

/**
 * A translator that only fills placeholders.
 *
 * @param {string} key The string.
 * @param {object} vars The placeholder values.
 * @return {string} The filled string.
 */
function t(key, vars = {}) {
	return key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name] ?? ''))
}
const COLLECTION = { id: 'mijnAanvragen', register: 'dossiq', schema: 'aanvraag' }

test('withdrawCitizenCase posts only the reason, with the bearer, to the withdraw route', async () => {
	const calls = []
	globalThis.window = {
		localStorage: { getItem: () => 'token-1', setItem() {}, removeItem() {} },
	}
	globalThis.fetch = async (url, init) => {
		calls.push({ url, init })
		return {
			ok: true,
			status: 200,
			json: async () => ({
				case: { id: 'c 1', status: 'ingetrokken' },
				withdrawal: { declared: true, open: false },
			}),
		}
	}
	const api = createPortalApi(
		{ apiBase: '/apps/portaliq/portal/api' },
		bearerStore,
	)

	const result = await api.withdrawCitizenCase(
		COLLECTION,
		'c 1',
		'Ik ben toch niet verhuisd.',
	)

	assert.equal(calls.length, 1)
	assert.equal(
		calls[0].url,
		'/apps/portaliq/portal/api/citizen/cases/dossiq/aanvraag/c%201/withdraw',
	)
	assert.equal(calls[0].init.method, 'POST')
	assert.equal(calls[0].init.headers.Authorization, 'Bearer token-1')
	assert.deepEqual(JSON.parse(calls[0].init.body), {
		reason: 'Ik ben toch niet verhuisd.',
	})
	assert.equal(result.ok, true)
	assert.equal(result.case.status, 'ingetrokken')
	assert.deepEqual(result.withdrawal, { declared: true, open: false })
})

test('a refusal comes back with the server sentence', async () => {
	globalThis.fetch = async () => ({
		ok: false,
		status: 409,
		json: async () => ({
			error: 'withdrawal-not-open',
			message: 'Deze aanvraag is al besloten.',
		}),
	})
	const api = createPortalApi(
		{ apiBase: '/apps/portaliq/portal/api' },
		bearerStore,
	)

	const result = await api.withdrawCitizenCase(COLLECTION, 'c1', '')

	assert.deepEqual(result, {
		ok: false,
		status: 409,
		message: 'Deze aanvraag is al besloten.',
		error: 'withdrawal-not-open',
	})
})

test('the screen shows exactly what the server declares', () => {
	assert.deepEqual(
		withdrawalView(
			{
				declared: false,
				open: false,
				reason: 'This request cannot be withdrawn from the portal.',
			},
			{},
		),
		{ kind: 'none' },
	)
	assert.deepEqual(withdrawalView(undefined, {}), { kind: 'none' })
	assert.deepEqual(
		withdrawalView(
			{
				declared: true,
				open: true,
				confirmText: 'Wij stoppen de behandeling.',
			},
			{},
		),
		{ kind: 'button', confirmText: 'Wij stoppen de behandeling.' },
	)
	assert.deepEqual(
		withdrawalView(
			{ declared: true, open: false, reason: 'Deze aanvraag is al besloten.' },
			{},
		),
		{ kind: 'closed', reason: 'Deze aanvraag is al besloten.' },
	)
	assert.deepEqual(
		withdrawalView(
			{
				declared: true,
				open: false,
				reason: 'This request has already been withdrawn.',
			},
			{
				withdrawnAt: '2026-09-29T10:00:00+00:00',
				withdrawalReason: 'Ik ben toch niet verhuisd.',
			},
		),
		{
			kind: 'withdrawn',
			withdrawnAt: '2026-09-29T10:00:00+00:00',
			reason: 'Ik ben toch niet verhuisd.',
		},
	)
})

const CASE_ROW = {
	'@self': {},
	_files: [],
	naam: 'Jansen',
	withdrawnAt: 'x',
	withdrawalReason: 'y',
	adres: 'Straat 1',
	status: '3c0f5a00-0000-4000-a000-00000000b001',
	identifier: '2026-0004',
}

test('the withdrawal fields are not listed as ordinary answers', () => {
	assert.deepEqual(
		caseFieldNames(CASE_ROW, {
			fields: {
				naam: { writable: true },
				withdrawnAt: { writable: false },
				adres: { writable: false, reason: 'Dicht.' },
			},
		}),
		['naam', 'adres'],
	)
})

test('the case screen lists only the answers the writable set names', () => {
	// The status uuid and the case number are on the row, but they are not
	// answers the resident gave (citizen-case-shows-only-its-fields).
	assert.deepEqual(
		caseFieldNames(CASE_ROW, { fields: { naam: { writable: true } } }),
		['naam'],
	)
	// A case type that names no answer lists none, whatever the row carries.
	assert.deepEqual(caseFieldNames(CASE_ROW, { fields: [] }), [])
	assert.deepEqual(caseFieldNames(CASE_ROW, {}), [])
	assert.deepEqual(caseFieldNames(CASE_ROW, undefined), [])
	assert.deepEqual(caseFieldNames(null, { fields: { naam: {} } }), [])
})

test('site: the case screen uses them, and both locales carry the strings', () => {
	const screen = readFileSync(
		join(ROOT, 'src', 'site', 'components', 'e', 'CitizenCase.vue'),
		'utf8',
	)
	assert.match(screen, /withdrawalView\(this\.data\?\.withdrawal, this\.caseRow\)/)
	assert.match(screen, /caseFieldNames\(this\.caseRow, this\.writableSet\)/)
	assert.match(screen, /<WithdrawCaseConfirm/)
	assert.match(screen, /this\.api\.withdrawCitizenCase\(/)
	assert.doesNotMatch(screen, /undo|reopen/i)
	const nl = {
		'Withdraw this request': 'Aanvraag intrekken',
		'Withdraw this request?': 'Wilt u deze aanvraag intrekken?',
		'If you withdraw, we stop handling your request. You cannot undo this.':
			'Als u intrekt, stoppen wij met de behandeling. U kunt dit niet terugdraaien.',
		'Why are you withdrawing? (optional)': 'Waarom trekt u in? (niet verplicht)',
		'Withdraw request': 'Aanvraag intrekken',
		'Keep my request': 'Aanvraag houden',
		'Your request has been withdrawn.': 'Uw aanvraag is ingetrokken.',
		'Withdrawn on {date}.': 'Ingetrokken op {date}.',
		'Your reason: {reason}': 'Uw reden: {reason}',
	}
	for (const locale of ['en', 'nl']) {
		const bundle = JSON.parse(
			readFileSync(
				join(ROOT, 'src', 'shared', 'i18n', `${locale}.json`),
				'utf8',
			),
		)
		for (const [key, dutch] of Object.entries(nl)) {
			assert.equal(
				bundle[key],
				locale === 'nl' ? dutch : key,
				`${locale}: ${key}`,
			)
		}
	}
})

// The Vue port on the site (site-reaches-portal-parity T21, REQ-SRP-043).

const { renderSfc, loadSfc } = await import('./support/render-sfc.mjs')
const SITE_CASE = 'src/site/components/e/CitizenCase.vue'
const SITE_CONFIRM = 'src/site/modals/e/WithdrawCaseConfirm.vue'

test('site: the confirmation is a modal that says what withdrawing means, asks an optional reason, and offers both ways out', async () => {
	const html = await renderSfc(SITE_CONFIRM, { t, busy: false })
	assert.match(html, /^<dialog[^>]*aria-labelledby="pq-withdraw-title"/)
	assert.match(
		html,
		/<h2 id="pq-withdraw-title"[^>]*tabindex="-1"[^>]*>Withdraw this request\?<\/h2>/,
	)
	assert.match(
		html,
		/If you withdraw, we stop handling your request\. You cannot undo this\./,
	)
	assert.match(
		html,
		/<label for="pq-withdraw-reason"[^>]*>Why are you withdrawing\? \(optional\)<\/label>/,
	)
	assert.match(html, /<textarea id="pq-withdraw-reason"/)
	assert.match(html, />Withdraw request<\/button>/)
	assert.match(html, />Keep my request<\/button>/)
	// Keep first, then withdraw in the danger tone (board WithdrawCase).
	assert.ok(html.indexOf('Keep my request') < html.indexOf('Withdraw request<'))
	assert.match(html, /utrecht-button--danger" data-testid="case-withdraw-submit"/)

	const own = await renderSfc(SITE_CONFIRM, {
		t,
		confirmText: 'Wij stoppen de behandeling.',
		busy: true,
	})
	assert.match(own, /Wij stoppen de behandeling\./)
	assert.doesNotMatch(own, /You cannot undo this/)
	assert.match(own, /<button[^>]*disabled[^>]*>Withdraw request<\/button>/)
})

test('site: the modal opens with focus on its heading and sends the trimmed reason only on confirm', async () => {
	const confirm = await loadSfc(SITE_CONFIRM)
	const events = []
	let focused = false
	let modal = false
	const vm = {
		reason: '  Ik ben toch niet verhuisd.  ',
		$refs: {
			dialog: {
				showModal() {
					modal = true
				},
			},
			heading: {
				focus() {
					focused = true
				},
			},
		},
		$emit: (...args) => events.push(args),
	}
	confirm.mounted.call(vm)
	assert.equal(modal, true)
	assert.equal(focused, true)
	assert.deepEqual(events, [], 'opening sends nothing')
	confirm.methods.submit.call(vm)
	assert.deepEqual(events, [['confirm', 'Ik ben toch niet verhuisd.']])
	assert.deepEqual(confirm.emits, ['confirm', 'cancel'])
})

test('site: the case offers withdrawal exactly as the server declares, and shows the withdrawn state', async () => {
	const base = {
		case: { naam: 'Jansen' },
		writableSet: { fields: {} },
		documents: [],
	}
	const button = await renderSfc(SITE_CASE, {
		api: {},
		t,
		collection: COLLECTION,
		row: { id: 'c1' },
		initialData: { ...base, withdrawal: { declared: true, open: true } },
	})
	assert.match(button, /data-testid="case-withdraw"[^>]*>Withdraw request</)
	assert.doesNotMatch(button, /<dialog/)
	const closed = await renderSfc(SITE_CASE, {
		api: {},
		t,
		collection: COLLECTION,
		row: { id: 'c1' },
		initialData: {
			...base,
			withdrawal: {
				declared: true,
				open: false,
				reason: 'Deze aanvraag is al besloten.',
			},
		},
	})
	assert.match(
		closed,
		/data-testid="case-withdraw-closed"[^>]*>Deze aanvraag is al besloten\.</,
	)
	assert.doesNotMatch(closed, /case-withdraw"/)
	const none = await renderSfc(SITE_CASE, {
		api: {},
		t,
		collection: COLLECTION,
		row: { id: 'c1' },
		initialData: { ...base, withdrawal: { declared: false } },
	})
	assert.doesNotMatch(none, /Withdraw/)
	const withdrawn = await renderSfc(SITE_CASE, {
		api: {},
		t,
		locale: 'nl',
		collection: COLLECTION,
		row: { id: 'c1' },
		initialData: {
			...base,
			case: {
				naam: 'Jansen',
				withdrawnAt: '2026-09-29T10:00:00+00:00',
				withdrawalReason: 'Ik ben toch niet verhuisd.',
			},
			withdrawal: { declared: true, open: false },
		},
	})
	assert.match(withdrawn, /Withdrawn on 29-09-2026\./)
	assert.match(withdrawn, /Your reason: Ik ben toch niet verhuisd\./)
	assert.doesNotMatch(
		withdrawn,
		/case-field-withdrawnAt/,
		'the withdrawal fields are not ordinary answers',
	)
	const open = await renderSfc(SITE_CASE, {
		api: {},
		t,
		collection: COLLECTION,
		row: { id: 'c1' },
		initialConfirming: true,
		initialData: {
			...base,
			withdrawal: { declared: true, open: true, confirmText: 'Wij stoppen.' },
		},
	})
	assert.match(open, /<dialog[\s\S]*Wij stoppen\./)
})

test('a withdrawn or closed case has ended; a running one has not', () => {
	assert.equal(caseHasEnded({ ended: true }, { kind: 'none' }), true)
	assert.equal(caseHasEnded({}, { kind: 'withdrawn' }), true)
	assert.equal(caseHasEnded({ ended: false }, { kind: 'closed' }), false)
	assert.equal(caseHasEnded(undefined, undefined), false)
})

test('site: an ended case shows its state, never an invitation to add to it', async () => {
	// What dossiq's Woo case type says once its windows close, as the server
	// sent it on a withdrawn case before it marked the case ended.
	const AMEND =
		'Uw verzoek is al in behandeling. Wilt u iets aanvullen? Stuur ons een bericht.'
	const DOCS =
		'Wij beoordelen de documenten al. Stuur ons een bericht als u nog iets heeft.'
	const WITHDRAW =
		'Uw verzoek is al in behandeling en kan niet meer online worden ingetrokken.'
	const sentences = (ended) => ({
		fields: { omschrijving: { writable: false, reason: AMEND } },
		writable: [],
		window: { open: false, reason: AMEND },
		documents: { open: false, reason: DOCS },
		status: { label: 'Afgehandeld' },
		ended,
	})
	const render = (caseRow, writableSet, withdrawal) =>
		renderSfc(SITE_CASE, {
			api: {},
			t,
			locale: 'nl',
			collection: COLLECTION,
			row: { id: 'c1' },
			initialData: { case: caseRow, writableSet, documents: [], withdrawal },
		})

	const withdrawn = await render(
		{ omschrijving: 'de stukken', withdrawnAt: '2026-10-02T20:00:24+00:00' },
		sentences(true),
		{
			declared: true,
			open: false,
			reason: 'This request has already been withdrawn.',
		},
	)
	assert.match(withdrawn, /Withdrawn on 02-10-2026\./)
	assert.match(withdrawn, /Afgehandeld/)
	assert.match(withdrawn, /data-testid="case-value-omschrijving"[^>]*>de stukken</)
	for (const testid of [
		'case-window-closed',
		'case-documents-closed',
		'case-withdraw-closed',
		'case-reason-omschrijving',
	]) {
		assert.doesNotMatch(withdrawn, new RegExp(`data-testid="${testid}"`), testid)
	}
	assert.doesNotMatch(withdrawn, /Stuur ons een bericht|al in behandeling/)

	// Withdrawn on an older server that does not say `ended` yet.
	const older = await render(
		{ omschrijving: 'de stukken', withdrawnAt: '2026-10-02T20:00:24+00:00' },
		sentences(undefined),
		{ declared: true, open: false },
	)
	assert.doesNotMatch(older, /Stuur ons een bericht|al in behandeling/)

	// Closed by staff, never withdrawn: no sentence about withdrawing either.
	const closed = await render({ omschrijving: 'de stukken' }, sentences(true), {
		declared: true,
		open: false,
		reason: WITHDRAW,
	})
	assert.doesNotMatch(closed, /Stuur ons een bericht|al in behandeling/)
	assert.doesNotMatch(closed, /case-withdraw"/)

	// A running case whose windows closed still says why.
	const running = await render({ omschrijving: 'de stukken' }, sentences(false), {
		declared: true,
		open: false,
		reason: WITHDRAW,
	})
	assert.match(
		running,
		/data-testid="case-window-closed"[^>]*>\s*Uw verzoek is al in behandeling\. Wilt u/,
	)
	assert.match(
		running,
		/data-testid="case-documents-closed"[^>]*>\s*Wij beoordelen/,
	)
	assert.match(
		running,
		/data-testid="case-withdraw-closed"[^>]*>\s*Uw verzoek is al in behandeling en kan/,
	)
	assert.match(running, /data-testid="case-reason-omschrijving"/)
})

test('site: cancelling sends nothing and puts focus back on the withdraw button; confirming withdraws and reads the case again', async () => {
	const screen = await loadSfc(SITE_CASE)
	const sent = []
	let focused = false
	const vm = {
		t,
		collection: COLLECTION,
		caseId: 'c1',
		confirming: true,
		busy: false,
		notice: 'old',
		$refs: {
			withdrawButton: {
				focus() {
					focused = true
				},
			},
		},
		$nextTick: (fn) => fn(),
		load() {
			this.loaded = true
		},
		api: {
			withdrawCitizenCase: async (c, id, reason) => {
				sent.push([id, reason])
				return { ok: true }
			},
		},
	}
	screen.methods.closeWithdraw.call(vm)
	assert.equal(vm.confirming, false)
	assert.equal(focused, true)
	assert.deepEqual(sent, [])

	screen.methods.openWithdraw.call(vm)
	assert.equal(vm.confirming, true)
	assert.equal(vm.notice, '')
	await screen.methods.onWithdraw.call(vm, 'Verhuisd')
	assert.deepEqual(sent, [['c1', 'Verhuisd']])
	assert.equal(vm.confirming, false)
	assert.equal(vm.notice, 'Your request has been withdrawn.')
	assert.equal(vm.loaded, true)

	vm.api = {
		withdrawCitizenCase: async () => ({
			ok: false,
			message: 'Deze aanvraag is al besloten.',
		}),
	}
	await screen.methods.onWithdraw.call(vm, '')
	assert.equal(vm.notice, 'Deze aanvraag is al besloten.')
})

test('site: a refused withdrawal shows the server sentence and leaves the request as it was', async () => {
	const screen = await loadSfc(SITE_CASE)
	let loads = 0
	const vm = {
		t,
		collection: COLLECTION,
		caseId: 'c1',
		confirming: true,
		busy: false,
		notice: '',
		load() {
			loads += 1
		},
		api: {
			withdrawCitizenCase: async () => ({
				ok: false,
				status: 409,
				message: 'Deze aanvraag is al besloten.',
			}),
		},
	}
	await screen.methods.onWithdraw.call(vm, 'Verhuisd')
	assert.equal(vm.notice, 'Deze aanvraag is al besloten.')
	assert.equal(vm.confirming, false)
	assert.equal(vm.busy, false)
	assert.equal(
		loads,
		0,
		'a refusal changes nothing, so the case is not read again',
	)
})

// @spec openspec/specs/withdrawing-your-own-case/spec.md#scenario-the-portal-offers-no-undo
test('a withdrawn case offers no way to reverse it: no withdraw button, no closed notice, no dialog', async () => {
	const withdrawn = await renderSfc(SITE_CASE, {
		api: {},
		t,
		collection: COLLECTION,
		row: { id: 'c1' },
		initialConfirming: true,
		initialData: {
			case: {
				naam: 'Jansen',
				withdrawnAt: '2026-09-29T10:00:00+00:00',
				withdrawalReason: 'Ik ben toch niet verhuisd.',
			},
			writableSet: { fields: {} },
			documents: [],
			withdrawal: { declared: true, open: true },
		},
	})
	assert.match(withdrawn, /Withdrawn on 29-09-2026\./)
	assert.doesNotMatch(withdrawn, /case-withdraw"/)
	assert.doesNotMatch(withdrawn, /<dialog/)
	assert.doesNotMatch(withdrawn, /Withdraw request/)
	assert.doesNotMatch(withdrawn, /undo|reopen|restore/i)
})
