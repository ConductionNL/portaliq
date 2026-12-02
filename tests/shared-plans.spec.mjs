#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// shared-plans.spec.mjs: "Samenwerken", the plans a resident works on with
// their contacts (shared-plans-with-a-caseworker REQ-SPL-001 to REQ-SPL-005):
// the rules of the cards, the api calls, the menu entry and what each page
// sends. The server decides who may do what; these tests cover what the pages
// offer and send.
//
// Usage:
//   node --test tests/shared-plans.spec.mjs
//
// @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { plansApi } from '../src/shared/areaApi.js'
import { createPortalApi } from '../src/shared/portalApi.js'
import { buildNav, shellSections } from '../src/shared/portalNav.js'
import { accountCrumbs } from '../src/site/lib/accountArea.js'
import { chipCount, daysLine, endingSoon, filesIntro, fill, isPdf, metaParts, nameList, personLine, personSub, plansOfChip, planWords, runningSummary, sizeText, templateHint, versionLine } from '../src/site/lib/plans.js'
import { sitePageLoader } from '../src/site/pages/registry.js'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

const PLANS = 'src/site/pages/e/PlansPage.vue'
const PLAN = 'src/site/pages/e/PlanPage.vue'
const MODAL = 'src/site/modals/e/PlanStartModal.vue'
const t = (key) => key

/**
 * An api whose `request` decodes the plan routes back into the call that was
 * made, so a test can watch what a page asks for.
 *
 * @param {(action: string, args: object) => object} handler Answers a call with `{ok, status, error, id}`.
 * @return {{request: Function}} The api.
 */
function apiFor(handler) {
	return {
		request: async (method, path, body) => {
			const parts = path.split('/').filter(Boolean).map(decodeURIComponent)
			let call = ['', {}]
			if (method === 'POST' && parts.length === 1) {
				call = ['start', { data: body }]
			} else if (method === 'PATCH' && parts.length === 2) {
				call = ['update', { id: parts[1], data: body }]
			} else if (method === 'DELETE' && parts.length === 2) {
				call = ['delete', { id: parts[1] }]
			} else if (parts[2] === 'participants') {
				call = method === 'POST' ? ['addParticipants', { id: parts[1], data: body }] : ['removeParticipant', { id: parts[1], ref: parts[3] }]
			} else if (parts[2] === 'actions') {
				call = method === 'POST' ? ['addAction', { id: parts[1], data: body }] : ['updateAction', { id: parts[1], actionId: parts[3], data: body }]
			}
			const answer = handler(call[0], call[1])
			return { ok: answer.ok, status: answer.status, json: { error: answer.error, id: answer.id } }
		},
	}
}

const CARDS = [
	{ id: 'p1', title: 'Schuldhulp op orde', state: 'action', role: 'owner', daysLeft: 12, openActions: 3, doneActions: 2, totalActions: 5 },
	{ id: 'p2', title: 'Terug naar werk', state: 'running', role: 'participant', sharedBy: 'Linda Smit', daysLeft: 150, openActions: 1, doneActions: 0, totalActions: 1 },
	{ id: 'p3', title: 'Verhuizing', state: 'done', role: 'owner', daysLeft: -30, openActions: 0, doneActions: 2, totalActions: 2 },
]

test('the chips count and filter the plans, and a plan that needs action still runs', () => {
	const counts = { running: 1, action: 1, done: 1 }
	assert.deepEqual(['all', 'running', 'action', 'done'].map((chip) => chipCount(counts, chip)), [3, 2, 1, 1])
	assert.deepEqual(plansOfChip(CARDS, 'running').map((p) => p.id), ['p1', 'p2'])
	assert.deepEqual(plansOfChip(CARDS, 'action').map((p) => p.id), ['p1'])
	assert.deepEqual(plansOfChip(CARDS, 'done').map((p) => p.id), ['p3'])
	assert.equal(plansOfChip(CARDS, 'all').length, 3)
	assert.deepEqual(plansOfChip(null, 'all'), [])
	assert.equal(chipCount(null, 'all'), 0)
})

test('the words are Dutch and English with the same keys, and no em-dash', () => {
	const nl = planWords('nl')
	const en = planWords('en-GB')
	assert.deepEqual(Object.keys(nl).sort(), Object.keys(en).sort())
	for (const text of [...Object.values(nl), ...Object.values(en)]) {
		assert.doesNotMatch(text, /—/)
	}
	assert.equal(planWords('').title, 'Samenwerken')
	assert.equal(fill(nl.progress, { done: 2, total: 5 }), '2 van 5 acties klaar')
	assert.equal(fill(nl.sharedBy, { name: 'Linda Smit' }), 'Door Linda Smit met u gedeeld')
	assert.equal(daysLine(12, nl), 'Loopt over 12 dagen af')
	assert.equal(daysLine(1, nl), 'Loopt morgen af')
	assert.equal(daysLine(0, nl), 'Loopt vandaag af')
	assert.equal(daysLine(-2, nl), 'Einddatum verstreken')
	assert.equal(daysLine(null, nl), '')
	assert.equal(personLine({ ref: 'sanne', displayName: 'Sanne', isOwner: true }, 'sanne', nl), 'U, maker van het plan')
	assert.equal(personLine({ ref: 'mark', displayName: 'Mark Jansen', isOwner: false }, 'sanne', nl), 'Mark Jansen')
})

test('the menu entry is Samenwerken under /mijn/samenwerken, only when the portal switched plans on', () => {
	const session = { subjectRef: 'a' }
	const areaPages = [{ special: 'samenwerken', label: 'My plans', icon: 'ClipboardCheckOutline' }]
	const entry = buildNav([], t, shellSections({ session, contributions: { contributions: [], areaPages }, threads: [], news: [] })).find((e) => e.special === 'samenwerken')
	assert.equal(entry.key, '__samenwerken__')
	assert.equal(typeof sitePageLoader(entry), 'function', 'the entry opens the plans page')
	assert.equal(buildNav([], t, shellSections({ session, contributions: { contributions: [], areaPages: [] }, threads: [], news: [] })).some((e) => e.special === 'samenwerken'), false)
})

test('the breadcrumb names the plans page Samenwerken, as the Plannen and Plan boards draw, while the menu says Mijn plannen', () => {
	const session = { subjectRef: 'a' }
	const areaPages = [{ special: 'samenwerken', label: 'My plans', crumb: 'Collaborate', icon: 'ClipboardCheckOutline' }]
	const nl = (key) => ({ 'My plans': 'Mijn plannen', Collaborate: 'Samenwerken', Home: 'Home', 'My area': 'Mijn omgeving' })[key] || key
	const entry = buildNav([], nl, shellSections({ session, contributions: { contributions: [], areaPages }, threads: [], news: [] })).find((e) => e.special === 'samenwerken')
	assert.equal(entry.label, 'Mijn plannen', 'the menu keeps its words')
	assert.deepEqual(accountCrumbs(entry, nl, (route) => route).map((crumb) => crumb.label), ['Home', 'Mijn omgeving', 'Samenwerken'])
	const contacts = buildNav([], nl, shellSections({ session, contributions: { contributions: [], areaPages: [{ special: 'contacts', label: 'My contacts', icon: 'A' }] }, threads: [], news: [] })).find((e) => e.special === 'contacts')
	assert.equal(accountCrumbs(contacts, nl, (route) => route).pop().label, 'My contacts', 'a page without its own crumb word keeps the menu word')
	assert.match(readFileSync('lib/Controller/ContributionController.php', 'utf8'), /'special' => 'samenwerken', 'label' => 'My plans', 'crumb' => 'Collaborate'/)
})

test('the api reaches the plan routes with the right verbs and the bearer', async () => {
	const asked = []
	globalThis.fetch = async (url, init = {}) => {
		asked.push({ url, method: init.method || 'GET', body: init.body, auth: init.headers?.Authorization })
		return { ok: true, status: 200, json: async () => ({ plans: [], templates: [{ id: 't' }], id: 'p9', ok: true }) }
	}
	try {
		const api = plansApi(createPortalApi({ apiBase: '/portal/api' }, { getToken: () => 'tok', setToken: () => {} }))
		await api.fetchPlans()
		await api.fetchPlan('a b')
		assert.deepEqual(await api.fetchPlanTemplates(), [{ id: 't' }])
		assert.equal((await api.planAction('start', { data: { templateId: 't' } })).id, 'p9')
		await api.planAction('update', { id: 'p1', data: { goal: 'g' } })
		await api.planAction('delete', { id: 'p1' })
		await api.planAction('addParticipants', { id: 'p1', data: { contactIds: ['c'] } })
		await api.planAction('removeParticipant', { id: 'p1', ref: 'mark' })
		await api.planAction('addAction', { id: 'p1', data: { title: 'x' } })
		await api.planAction('updateAction', { id: 'p1', actionId: 'a1', data: { status: 'done' } })
		assert.deepEqual(await api.planAction('nope'), { ok: false, status: 0, error: 'unknown', id: '' })
	} finally {
		delete globalThis.fetch
	}
	assert.deepEqual(
		asked.map((a) => `${a.method} ${a.url}`),
		[
			'GET /portal/api/plans',
			'GET /portal/api/plans/a%20b',
			'GET /portal/api/plans/templates',
			'POST /portal/api/plans',
			'PATCH /portal/api/plans/p1',
			'DELETE /portal/api/plans/p1',
			'POST /portal/api/plans/p1/participants',
			'DELETE /portal/api/plans/p1/participants/mark',
			'POST /portal/api/plans/p1/actions',
			'PATCH /portal/api/plans/p1/actions/a1',
		],
	)
	assert.equal(JSON.parse(asked[3].body).templateId, 't')
	assert.equal(asked[5].body, undefined)
	assert.ok(asked.every((a) => a.auth === 'Bearer tok'))
})

test('the list shows a card per plan under the chosen chip, in words', async () => {
	const page = await loadSfc(PLANS)
	const words = planWords('nl')
	const vm = { words, overview: { plans: CARDS, counts: { running: 1, action: 1, done: 1 } }, chipChosen: 'all' }
	assert.equal(page.computed.shown.call(vm).length, 3)
	vm.chipChosen = 'done'
	assert.deepEqual(page.computed.shown.call(vm).map((p) => p.id), ['p3'])
	assert.equal(page.methods.count.call(vm, 'running'), 2)
	assert.equal(page.methods.sharedText.call(vm, CARDS[0]), 'Door u gemaakt')
	assert.equal(page.methods.sharedText.call(vm, CARDS[1]), 'Door Linda Smit met u gedeeld')
	assert.equal(page.methods.daysText.call(vm, CARDS[0]), 'Loopt over 12 dagen af')
	assert.equal(page.methods.daysText.call(vm, CARDS[2]), '', 'a done plan has no days left')

	const refused = { words, overview: { plans: [], counts: {} }, loading: true, problem: '', api: { request: async () => ({ ok: false, status: 500, json: {} }) } }
	await page.methods.load.call(refused)
	assert.equal(refused.problem, words.failed)
	assert.equal(refused.loading, false)
	const html = await renderSfc(PLANS, { api: {}, locale: 'nl' })
	assert.match(html, /Samenwerken/)
	assert.match(html, /Nieuw plan/)
})

test('starting a plan sends the template and the chosen contacts, and tells a refusal in words', async () => {
	const modal = await loadSfc(MODAL)
	const sent = []
	const emitted = []
	const make = (answer) => ({
		words: planWords('nl'),
		templateId: 't1',
		title: ' ',
		chosen: ['c-mark'],
		problem: '',
		busy: false,
		api: apiFor((action, args) => { sent.push([action, args]); return answer }),
		$emit: (...a) => emitted.push(a),
	})
	const refused = make({ ok: false, status: 403, error: 'forbidden', id: '' })
	await modal.methods.submit.call(refused)
	assert.deepEqual(sent[0], ['start', { data: { templateId: 't1', title: '', contactIds: ['c-mark'] } }])
	assert.equal(refused.problem, planWords('nl').failed)
	assert.deepEqual(emitted, [])
	await modal.methods.submit.call(make({ ok: true, status: 201, error: '', id: 'p9' }))
	assert.deepEqual(emitted, [['started', 'p9']])
	assert.match(await renderSfc(MODAL, { api: {}, locale: 'nl' }), /Een nieuw plan starten/)
})

test('the plan page offers what the viewer may do and sends each change to the right call', async () => {
	const page = await loadSfc(PLAN)
	const calls = []
	const base = {
		planId: 'p1',
		words: planWords('nl'),
		problem: '',
		notice: '',
		editing: '',
		draft: '',
		endDraft: '2026-10-27',
		newPerson: '',
		session: { subjectRef: 'sanne' },
		$emit: () => {},
		load: async () => {},
		api: apiFor((action, args) => { calls.push([action, args]); return { ok: true, status: 200, error: '', id: '' } }),
	}
	const vm = { ...base, run: page.methods.run }
	await page.methods.saveField.call({ ...vm, draft: 'Nieuw doel', run: page.methods.run }, 'goal')
	await page.methods.saveEnd.call(vm)
	await page.methods.finish.call(vm)
	await page.methods.removePerson.call(vm, { ref: 'mark' })
	await page.methods.addPerson.call({ ...vm, newPerson: 'c-mark' })
	assert.deepEqual(calls.map(([action]) => action), ['update', 'update', 'update', 'removeParticipant', 'addParticipants'])
	assert.deepEqual(calls[0][1], { id: 'p1', data: { goal: 'Nieuw doel' } })
	assert.deepEqual(calls[1][1].data, { endDate: '2026-10-27' })
	assert.deepEqual(calls[2][1].data, { status: 'done' })
	assert.deepEqual(calls[3][1], { id: 'p1', ref: 'mark' })
	assert.deepEqual(calls[4][1].data, { contactIds: ['c-mark'] })

	const refused = { ...vm, api: apiFor(() => ({ ok: false, status: 403, error: 'forbidden', id: '' })) }
	assert.equal(await page.methods.run.call(refused, 'update', { data: { endDate: '2026-12-01' } }), false)
	assert.equal(refused.problem, planWords('nl').failed, 'a refusal is told in words')

	const addable = page.computed.addable.call({ plan: { participants: [{ ref: 'sanne' }, { ref: 'mark' }], contacts: [{ id: 'c1', ref: 'mark' }, { id: 'c2', ref: 'bea' }] } })
	assert.deepEqual(addable.map((c) => c.id), ['c2'], 'a person already in the plan is not offered again')
})

test('the note names who changed it last and when, in words, in a card as the Plan board draws', async () => {
	const page = await loadSfc(PLAN)
	const meta = (note, locale = 'nl') => page.computed.noteMeta.call({ plan: { note }, locale, pageLocale: '' })
	assert.equal(meta({ text: 'x', editedBy: 'Mark Jansen', editedAt: '2026-10-06T09:12:00+00:00' }), 'Mark Jansen, 6 oktober 2026')
	assert.equal(meta({ text: 'x', editedBy: 'Mark Jansen', editedAt: '2026-10-06T09:12:00+00:00' }, 'en'), 'Mark Jansen, October 6, 2026', 'English as the end date reads it')
	assert.equal(meta({ text: 'x', editedBy: '', editedAt: '' }), '', 'no editor: no line')
	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /class="pq-plan__note"/, 'the note stands in its own card')
})

test('the line under the title says who made the plan, with whom it is shared and its last change, as the Plan board draws', async () => {
	const nl = planWords('nl')
	const iso = (value) => String(value || '').slice(0, 10)
	const people = [
		{ ref: 'sanne', displayName: 'Sanne de Vries', isOwner: true },
		{ ref: 'mark', displayName: 'Mark Jansen', isOwner: false },
	]
	const history = { createdAt: '2026-09-01T09:00:00+00:00', changedAt: '2026-10-06T10:00:00+00:00', changedBy: 'Mark Jansen' }
	assert.deepEqual(
		metaParts({ role: 'owner', participants: people, history }, 'sanne', nl, iso),
		['Gemaakt door u op 2026-09-01', 'Gedeeld met Mark Jansen', 'Laatst gewijzigd 2026-10-06 door Mark Jansen'],
	)
	assert.deepEqual(
		metaParts({ role: 'participant', participants: [...people, { ref: 'piet', displayName: 'Piet de Boer', isOwner: false }], history: { changedAt: '2026-10-08T12:00:00+00:00', changedBy: '' } }, 'mark', nl, iso),
		['Gemaakt door Sanne de Vries', 'Gedeeld met u en Piet de Boer', 'Laatst gewijzigd 2026-10-08'],
		'a participant sees the maker by name and themselves as u; a change of the plan itself names nobody',
	)
	assert.deepEqual(metaParts({ role: 'owner', participants: [people[0]], history: {} }, 'sanne', nl, () => ''), ['Gemaakt door u'], 'nothing shared, no dates: only the maker')
	assert.deepEqual(metaParts(null, '', nl, iso), [], 'no plan: no line')
	assert.equal(nameList(['A', 'B', 'C'], nl), 'A, B en C')
	assert.equal(nameList(['A', ''], planWords('en')), 'A')

	const page = await loadSfc(PLAN)
	const vm = { plan: { role: 'owner', participants: people, history }, viewer: 'sanne', words: nl, locale: 'nl', pageLocale: '' }
	assert.deepEqual(page.computed.metaLine.call(vm), ['Gemaakt door u op 1 september 2026', 'Gedeeld met Mark Jansen', 'Laatst gewijzigd 6 oktober 2026 door Mark Jansen'], 'dates in words')
	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /data-testid="plan-title"[\s\S]{0,1200}data-testid="plan-meta"/, 'the line stands under the title')
})

test('the participants panel shows initials, the name and how the viewer knows each person, as the Plan board draws', async () => {
	const nl = planWords('nl')
	assert.equal(personSub({ ref: 'sanne', isOwner: true }, 'sanne', nl), 'U, maker van het plan')
	assert.equal(personSub({ ref: 'mark', isOwner: false, role: 'begeleider', line: 'Gemeente Zuiddrecht' }, 'sanne', nl), 'Begeleider, Gemeente Zuiddrecht')
	assert.equal(personSub({ ref: 'sanne', isOwner: true, role: '', line: '' }, 'mark', nl), 'Maker van het plan', 'a participant sees who made the plan')
	assert.equal(personSub({ ref: 'piet', isOwner: false, role: 'contact', line: '' }, 'sanne', nl), '', 'a plain contact has no line')
	assert.equal(personSub({ ref: 'mark', isOwner: false, role: 'begeleider', line: '' }, 'sanne', planWords('en')), 'Caseworker')

	const page = await loadSfc(PLAN)
	assert.equal(page.methods.initials('Sanne de Vries'), 'SV')
	assert.equal(page.methods.personSubLine.call({ viewer: 'sanne', words: nl }, { ref: 'sanne', isOwner: true }), 'U, maker van het plan')
	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /data-testid="plan-person"[\s\S]{0,200}class="pq-plan__initials" aria-hidden="true"/, 'the circle is decoration; the name is read')
})

test('the side column says how the end is announced and offers the plan as a PDF, as the Plan board draws', () => {
	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /data-testid="plan-end"[\s\S]{0,400}v-if="plan\.canEdit && plan\.endDate"[\s\S]{0,200}data-testid="plan-end-notice"/, 'the reminder note stands under the end date of a running plan')
	assert.match(source, /words\.keepTitle[\s\S]{0,300}words\.keepText[\s\S]{0,300}data-testid="plan-keep-pdf"\s+@click="pdf"/, 'Plan bewaren downloads the same PDF')
	for (const locale of ['nl', 'en']) {
		for (const key of ['endNotice', 'keepTitle', 'keepText']) {
			assert.ok(planWords(locale)[key], `${locale} ${key}`)
		}
	}
	assert.equal(planWords('nl').keepTitle, 'Plan bewaren')
})

test('the side column links to My account and, with no contact left to add, to My contacts, as the Plan board draws', () => {
	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /data-testid="plan-end-notice">[\s\S]{0,200}v-if="navigate"[\s\S]{0,200}data-testid="plan-end-settings"\s+@click\.prevent="navigate\('__account__'\)"\s*>\{\{\s*words\.noticeSettings\s*\}\}/, 'Meldingen instellen opens My account')
	// Whitespace collapsed: Prettier may wrap a long v-if or mustache over lines.
	const flat = source.replace(/\s+/g, ' ')
	assert.match(flat, /v-if=" ?plan\.isOwner && plan\.canEdit && addable\.length === 0 && navigate ?"[\s\S]{0,200}data-testid="plan-add-person-contacts" @click\.prevent="navigate\('__contacts__'\)" ?>\{\{ words\.addParticipant \}\}/, 'Deelnemer toevoegen opens My contacts when no contact is left to add')
	assert.match(source, /navigate: \{ type: Function, default: null \}/, 'the plan page takes the shell navigate')
	const plans = readFileSync(PLANS, 'utf8')
	assert.match(plans, /navigate: \{ type: Function, default: null \}/, 'the plans page declares navigate, so the shell hands it over')
	assert.match(plans, /<PlanPage[\s\S]{0,200}:navigate="navigate"/, 'and passes it to the open plan')
	assert.match(source, /\.pq-plan__panel-link \{\s+display: block;/, 'each panel link stands on its own line, also on a phone')
	assert.equal(planWords('nl').noticeSettings, 'Meldingen instellen')
	assert.equal(planWords('en').noticeSettings, 'Notification settings')
})

test('the files say who shares them and each version with its day in words, as the Plan board draws', async () => {
	const nl = planWords('nl')
	const people = [
		{ ref: 'sanne', displayName: 'Sanne de Vries', isOwner: true },
		{ ref: 'mark', displayName: 'Mark Jansen', isOwner: false },
	]
	assert.equal(filesIntro(people, 'sanne', nl), 'U en Mark Jansen zien dezelfde bestanden en versies.')
	assert.equal(filesIntro(people, 'mark', nl), 'U en Sanne de Vries zien dezelfde bestanden en versies.')
	assert.equal(filesIntro([people[0]], 'sanne', nl), '', 'a plan of one person needs no line')
	assert.equal(filesIntro(people, 'sanne', planWords('en')), 'You and Mark Jansen see the same files and versions.')

	const page = await loadSfc(PLAN)
	const line = page.methods.addedLine.call({ words: nl, locale: 'nl', pageLocale: '' }, { addedBy: 'Mark Jansen', addedAt: '2026-10-06T09:00:00+00:00' })
	assert.equal(line, '6 oktober 2026, Mark Jansen')
	assert.equal(page.methods.addedLine.call({ words: nl, locale: 'nl', pageLocale: '' }, { addedBy: 'Mark Jansen', addedAt: 'later' }), 'later, Mark Jansen', 'a date that does not parse is shown as given')
	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /class="pq-plan__version" data-newest="true"/, 'the newest version is a tag')
})

test('Uw plannen offers Lopend, Actie vereist and Afgerond, Lopend first, and says how many plans run, as the Plannen board draws', async () => {
	const nl = planWords('nl')
	const own = { state: 'action', role: 'owner' }
	const shared = { state: 'running', role: 'participant' }
	const done = { state: 'done', role: 'owner' }
	assert.equal(runningSummary([own, shared, done], nl), '2 lopende plannen. U maakte er 1 zelf, 1 is met u gedeeld.')
	assert.equal(runningSummary([own, shared, shared], nl), '3 lopende plannen. U maakte er 1 zelf, 2 zijn met u gedeeld.')
	assert.equal(runningSummary([own], nl), '1 lopend plan.', 'one kind only: no split')
	assert.equal(runningSummary([done], nl), '', 'nothing running: no line')
	assert.equal(runningSummary([own, shared], planWords('en')), '2 running plans. You made 1 yourself, 1 was shared with you.')

	const page = await loadSfc(PLANS)
	const state = page.data.call({})
	assert.deepEqual([state.chips, state.chipChosen], [['running', 'action', 'done'], 'running'])
	assert.equal(page.computed.summary.call({ overview: { plans: [own, shared, done] }, words: nl }), '2 lopende plannen. U maakte er 1 zelf, 1 is met u gedeeld.')
})

test('a card names a begeleider as such after the name, as the Plannen board draws', async () => {
	const page = await loadSfc(PLANS)
	const vm = { words: planWords('nl'), session: { subjectRef: 'sanne' } }
	const plan = {
		participants: [
			{ ref: 'sanne', displayName: 'Sanne de Vries', role: '' },
			{ ref: 'mark', displayName: 'Mark Jansen', role: 'begeleider', line: 'Gemeente Zuiddrecht' },
			{ ref: 'piet', displayName: 'Piet', role: 'contact' },
		],
	}
	assert.equal(page.methods.peopleText.call(vm, plan), 'Sanne de Vries (u), Mark Jansen, begeleider, Piet')
})

test('Een nieuw plan starten stands on Plannen under the plans, as the board draws it; Nieuw plan brings the reader there', async () => {
	const plans = readFileSync(PLANS, 'utf8')
	assert.match(plans, /data-testid="plan-card"[\s\S]*<PlanStartModal\s+ref="start"\s+inline/, 'the form stands under the cards')
	assert.match(plans, /<PlanStartModal[\s\S]{0,200}inline[\s\S]{0,400}data-testid="plans-footnote"/, 'the footnote follows it')
	const page = await loadSfc(PLANS)
	let focused = 0
	const onPage = { $refs: { start: { focus: () => { focused++ } } }, starting: false }
	page.methods.newPlan.call(onPage)
	assert.deepEqual([focused, onPage.starting], [1, false], 'Nieuw plan goes to the form, no dialog')
	const noList = { $refs: {}, starting: false }
	page.methods.newPlan.call(noList)
	assert.equal(noList.starting, true, 'without the list on screen the dialog still opens')

	const modal = readFileSync(MODAL, 'utf8')
	assert.match(modal, /:is="inline \? 'section' : 'dialog'"/)
	assert.match(modal, /v-if="!inline"[\s\S]{0,200}data-testid="plan-start-cancel"/, 'no Annuleren on the page')
	assert.match(modal, /v-if="inline"[\s\S]{0,100}data-testid="plan-start-intro"/)
	const form = await loadSfc(MODAL)
	const vm = { inline: true, templateId: 't1', title: 'x', chosen: ['c'], problem: '', busy: false, words: planWords('nl'), api: apiFor(() => ({ ok: true, status: 201, id: 'p9' })), $emit: () => {} }
	await form.methods.submit.call(vm)
	assert.deepEqual([vm.templateId, vm.title, vm.chosen], ['', '', []], 'the form on the page empties after a start')
	for (const locale of ['nl', 'en']) {
		assert.ok(planWords(locale).startIntro && planWords(locale).startFootnote, locale)
	}
})

test('each choice says what it sets up, as the Plannen board draws the start', async () => {
	const nl = planWords('nl')
	assert.equal(templateHint({ actionCount: 5, durationDays: 56 }, nl), 'Vult het doel in en zet 5 acties klaar. Einddatum na 8 weken.')
	assert.equal(templateHint({ actionCount: 1, durationDays: 10 }, nl), 'Vult het doel in en zet 1 actie klaar. Einddatum na 10 dagen.')
	assert.equal(templateHint({ actionCount: 0, durationDays: 0 }, nl), '')
	assert.equal(templateHint({ actionCount: 4, durationDays: 84 }, planWords('en')), 'Fills in the goal and sets out 4 actions. Ends after 12 weeks.')
	const modal = readFileSync(MODAL, 'utf8')
	assert.match(modal, /words\.emptyPlanHint/, 'Leeg plan says who fills it in')
	const form = await loadSfc(MODAL)
	assert.equal(form.methods.hint.call({ words: nl }, { actionCount: 6, durationDays: 182 }), 'Vult het doel in en zet 6 acties klaar. Einddatum na 26 weken.')
})

test('a card says how many open actions are for the viewer this week, as the Plannen board draws it', async () => {
	const page = await loadSfc(PLANS)
	const vm = { words: planWords('nl') }
	assert.equal(page.methods.openText.call(vm, { openActions: 3, mineThisWeek: 1 }), '3, waarvan 1 voor u deze week')
	assert.equal(page.methods.openText.call(vm, { openActions: 3, mineThisWeek: 0 }), '3')
	assert.equal(page.methods.openText.call(vm, { openActions: 2 }), '2', 'an older answer without the count')
})

test('the owner-only controls show for the owner of a running plan only', () => {
	const source = readFileSync(PLAN, 'utf8')
	for (const control of ['plan-person-remove', 'plan-add-person-submit', 'plan-end-save', 'plan-done', 'plan-delete']) {
		const block = source.slice(source.lastIndexOf('<', source.indexOf(`data-testid="${control}"`)))
		assert.ok(source.includes(`data-testid="${control}"`), control)
		const around = source.slice(Math.max(0, source.indexOf(`data-testid="${control}"`) - 900), source.indexOf(`data-testid="${control}"`))
		assert.match(around, /plan\.isOwner\s*&&\s*plan\.canEdit/, `${control} is for the owner of a plan that is not done`)
		assert.ok(block.length > 0)
	}
	assert.match(source, /v-if="plan\.canEdit"[\s\S]{0,200}data-testid="plan-add-action"/, 'a done plan takes no new action')
	assert.match(source, /plan\.state === 'action'[\s\S]*data-testid="plan-alert"/, 'the alert shows when the plan asks for action')
})

test('plan files: a new file and a new version go as multipart, a version line reads "Versie 2, nieuwste"', async () => {
	const asked = []
	globalThis.fetch = async (url, init = {}) => {
		asked.push({ url, method: init.method || 'GET', body: init.body, headers: init.headers || {} })
		return { ok: true, status: 200, json: async () => ({ ok: true }), blob: async () => new Blob(['x']) }
	}
	try {
		const api = plansApi(createPortalApi({ apiBase: '/portal/api' }, { getToken: () => 'tok', setToken: () => {} }))
		const file = new Blob(['budget'], { type: 'application/pdf' })
		assert.equal((await api.addPlanFile('p1', file)).ok, true)
		await api.addPlanFile('p1', file, 'f1')
	} finally {
		delete globalThis.fetch
	}
	assert.deepEqual(asked.map((a) => `${a.method} ${a.url}`), ['POST /portal/api/plans/p1/files', 'POST /portal/api/plans/p1/files'])
	assert.ok(asked[0].body instanceof FormData)
	assert.equal(asked[0].headers['Content-Type'], undefined, 'the browser sets the multipart boundary')
	assert.equal(asked[0].headers.Authorization, 'Bearer tok')
	assert.equal(asked[0].body.get('previousVersion'), null)
	assert.equal(asked[1].body.get('previousVersion'), 'f1')

	const nl = planWords('nl')
	assert.equal(versionLine({ version: 2 }, true, nl), 'Versie 2, nieuwste')
	assert.equal(versionLine({ version: 1 }, false, nl), 'Versie 1')
	assert.equal(fill(nl.earlier, { count: 1 }), 'Eerdere versies (1)')
	assert.equal(versionLine({ version: 3 }, true, planWords('en')), 'Version 3, newest')
})

test('Stuur Mark een bericht writes to another participant through the viewer\'s own contact row, as the Plan board draws', async () => {
	const page = await loadSfc(PLAN)
	const plan = {
		participants: [
			{ ref: 'sanne', displayName: 'Sanne de Vries', isOwner: true, contactId: '' },
			{ ref: 'mark', displayName: 'Mark Jansen', isOwner: false, contactId: 'c-mark' },
			{ ref: 'bea', displayName: 'Bea Bos', isOwner: false, contactId: '' },
		],
	}
	assert.deepEqual(page.computed.messageable.call({ plan, viewer: 'sanne' }).map((p) => p.ref), ['mark'], 'only a participant the viewer has a contact row for, never the viewer')
	assert.equal(page.methods.firstName('Mark Jansen'), 'Mark')
	assert.equal(fill(planWords('nl').messageTo, { name: 'Mark' }), 'Stuur Mark een bericht')
	assert.ok(planWords('en').messageTo && planWords('en').messageSent)

	const vm = { notice: 'x', problem: 'y', writingTo: null, words: planWords('nl') }
	page.methods.openMessage.call(vm, plan.participants[1])
	assert.deepEqual(vm.writingTo, { id: 'c-mark', displayName: 'Mark Jansen' }, 'the dialog writes to the viewer\'s contact row')
	assert.deepEqual([vm.notice, vm.problem], ['', ''])
	page.methods.messageSent.call(vm)
	assert.equal(vm.writingTo, null)
	assert.equal(vm.notice, planWords('nl').messageSent)

	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /<template v-if="t">[\s\S]{0,200}v-for="person in messageable"[\s\S]{0,300}data-testid="plan-person-message"\s+@click\.prevent="openMessage\(person\)"/, 'the link shows only with the site translator')
	assert.match(source, /<ContactMessageModal\s+v-if="writingTo !== null && t"/, 'the contacts page\'s message dialog')
	assert.match(readFileSync(PLANS, 'utf8'), /<PlanPage[\s\S]{0,300}:t="t"/, 'the plans page hands its translator to the open plan')
})

test('Plan bewerken by the title lets the owner of a running plan change its title', async () => {
	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /data-testid="plan-pdf"[\s\S]{0,200}v-if="plan\.isOwner && plan\.canEdit && editing !== 'title'"[\s\S]{0,200}data-testid="plan-edit"\s+@click="edit\('title', plan\.title\)">\s+\{\{ words\.editPlan \}\}/, 'the button stands by Download als PDF, for the owner only')
	assert.match(source, /v-if="editing === 'title'"[\s\S]{0,400}data-testid="plan-title-input"[\s\S]{0,300}data-testid="plan-title-save"\s+@click="saveField\('title'\)"/, 'the title is edited in place and saved')
	assert.equal(planWords('nl').editPlan, 'Plan bewerken')
	assert.ok(planWords('en').editPlan)
	assert.ok(planWords('nl').planTitle && planWords('en').planTitle)

	const page = await loadSfc(PLAN)
	const sent = []
	const vm = { draft: 'Schulden op een rij', editing: 'title', run: async (action, args) => { sent.push([action, args]); return true } }
	await page.methods.saveField.call(vm, 'title')
	assert.deepEqual(sent, [['update', { data: { title: 'Schulden op een rij' } }]])
	assert.equal(vm.editing, '', 'the form closes once saved')
})

test('a file version reads its size and a PDF its icon, as the Plan board draws the files', async () => {
	assert.equal(sizeText(188416, 'nl'), '184 kB')
	assert.equal(sizeText(300, 'nl'), '1 kB', 'a small file still reads a size')
	assert.equal(sizeText(2.5 * 1024 * 1024, 'nl'), '2,5 MB')
	assert.equal(sizeText(2.5 * 1024 * 1024, 'en'), '2.5 MB')
	assert.equal(sizeText(0, 'nl'), '', 'a file stored before sizes were kept')
	assert.equal(sizeText(undefined, 'nl'), '')
	assert.equal(isPdf('Budgetplan.PDF'), true)
	assert.equal(isPdf('foto.jpg'), false)

	const page = await loadSfc(PLAN)
	const vm = { locale: 'nl', pageLocale: '', words: planWords('nl') }
	assert.equal(page.methods.addedLine.call(vm, { addedBy: 'Mark Jansen', addedAt: '2026-10-06T10:00:00+02:00', size: 188416 }), '6 oktober 2026, Mark Jansen, 184 kB')
	assert.equal(page.methods.addedLine.call(vm, { addedBy: 'Mark Jansen', addedAt: '2026-10-06T10:00:00+02:00' }), '6 oktober 2026, Mark Jansen')
	assert.notEqual(page.methods.fileIcon('a.pdf'), page.methods.fileIcon('a.docx'), 'a PDF has its own icon')

	const source = readFileSync(PLAN, 'utf8')
	assert.match(source, /class="pq-plan__file-icon"[\s\S]{0,200}aria-hidden="true"[\s\S]{0,100}data-testid="plan-file-icon"[\s\S]{0,100}fileIcon\(file\.current\.name\)[\s\S]{0,200}data-testid="plan-file-open"/, 'the icon stands before the name and is decoration')
})

test('the plan page sends a picked file as a new version of the file it was asked for, then forgets it', async () => {
	const page = await loadSfc(PLAN)
	const sent = []
	let loaded = 0
	const api = {
		request: async (method, path, body) => {
			sent.push({ method, path, previousVersion: body?.get?.('previousVersion') ?? null })
			return { ok: true, status: 200, json: {} }
		},
	}
	const input = { files: [new Blob(['b'])], value: 'C:/fakepath/b.pdf' }
	const vm = { planId: 'p1', api, words: planWords('nl'), problem: '', notice: '', versionOf: '', $refs: { fileInput: { click: () => {} } }, $emit: () => {}, load: async () => { loaded++ } }
	page.methods.chooseFile.call(vm, 'f1')
	assert.equal(vm.versionOf, 'f1')
	await page.methods.upload.call(vm, { target: input })
	assert.deepEqual(sent, [{ method: 'POST', path: '/plans/p1/files', previousVersion: 'f1' }])
	assert.equal(vm.versionOf, '', 'the next pick is a new file again')
	assert.equal(input.value, '', 'the picker is cleared')
	assert.equal(vm.notice, planWords('nl').saved)
	assert.equal(loaded, 1)

	await page.methods.upload.call(vm, { target: { files: [] } })
	assert.equal(sent.length, 1, 'nothing picked, nothing sent')

	const refused = { ...vm, api: { request: async () => ({ ok: false, status: 403, json: { error: 'forbidden' } }) } }
	await page.methods.upload.call(refused, { target: { files: [new Blob(['b'])], value: 'x' } })
	assert.equal(refused.problem, planWords('nl').failed)

	const source = readFileSync(PLAN, 'utf8')
	for (const id of ['plan-file-add', 'plan-file-new-version']) {
		const around = source.slice(Math.max(0, source.indexOf(`data-testid="${id}"`) - 400), source.indexOf(`data-testid="${id}"`))
		assert.match(around, /plan\.canEdit/, `${id} is offered only on a plan that is not done`)
	}
})

test('an action of the plan opens the EditAction dialog with the plan, its participants and who may delete it', async () => {
	const page = await loadSfc(PLAN)
	const plan = {
		title: 'Schuldhulp op orde',
		isOwner: false,
		canEdit: true,
		participants: [{ ref: 'sanne', displayName: 'Sanne de Vries', isOwner: true }, { ref: 'mark', displayName: 'Mark Jansen', isOwner: false }],
	}
	const vm = { planId: 'p1', plan, notice: 'x', actionOpen: null, viewer: 'mark' }
	vm.assignees = page.computed.assignees.call(vm)
	page.methods.openAction.call(vm, { id: 'a1', title: 'Budgetcoach bellen', owner: 'mark' })
	const opened = vm.actionOpen.action
	assert.deepEqual([opened.plan, opened.planTitle, opened.role, opened.mayDelete, opened.readOnly], ['p1', 'Schuldhulp op orde', 'member', true, false])
	assert.deepEqual(opened.assignees.map((p) => p.ref), ['sanne', 'mark'])
	page.methods.openAction.call(vm, { id: 'a2', title: 'Ander', owner: 'sanne' })
	assert.equal(vm.actionOpen.action.mayDelete, false, 'a participant deletes only an action they added')
	page.methods.openAction.call(vm, null)
	assert.equal(vm.actionOpen.action, null, 'Actie toevoegen opens the dialog empty')
	assert.equal(vm.notice, '')

	const words = { you: 'u', once: 'Eenmalig', recurring: 'Elke maand', overdue: 'verlopen', today: 'vandaag', dayLeft: 'nog 1 dag', daysLeft: 'nog {days} dagen' }
	assert.equal(page.methods.actionLine.call({ actionWords: words }, { kind: 'recurring', status: 'done', endDate: '2026-10-31' }), 'Elke maand')
	assert.equal(page.methods.whoName.call({ actionWords: words, viewer: 'sanne' }, { assignee: 'sanne', assigneeName: 'Sanne' }), 'Sanne (u)')
})

test('a card warns that its plan ends only in the last 14 days, or after', () => {
	assert.equal(endingSoon(12), true)
	assert.equal(endingSoon(14), true)
	assert.equal(endingSoon(15), false)
	assert.equal(endingSoon(56), false)
	assert.equal(endingSoon(-2), true)
	assert.equal(endingSoon(null), false)
})
