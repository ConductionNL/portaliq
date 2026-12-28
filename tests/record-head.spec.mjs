// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own head over an open record (recordHeads): board
// rijkshuisstijl/PtCase's status badge, meta line and intro.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { momentWords } from '../src/site/components/mijn/template.js'
import {
	filledAddress,
	filledHead,
	headAttachedActions,
	headButtons,
	headButtonsFor,
	headLinks,
	headStepAction,
	recordHeadFor,
	trailCurrentOf,
	withoutHeadActions,
} from '../src/site/lib/recordHead.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const HEAD = {
	collection: 'mijnZaken',
	app: 'dossiq',
	badgeField: 'statusPublicLabel',
	meta: 'Ministerie van Voorbeeldzaken · zaaknummer {identifier} · {caseTypeTitle}',
	intro: 'Ingediend op {startDate}. De termijn staat stil: {termNote}. U krijgt uiterlijk {deadline} een besluit.',
	translations: {
		en: {
			meta: 'Ministry of Example Affairs · case number {identifier}',
			intro: 'Submitted on {startDate}.',
		},
	},
}

const CASE = {
	identifier: 'MVZ-2026-1187',
	statusPublicLabel: 'In behandeling',
	startDate: '2026-11-04T16:12:00+01:00',
	deadline: '2026-12-30',
}

test('the head for its page, named by collection and app', () => {
	assert.equal(
		recordHeadFor([HEAD], { app: 'dossiq', collection: 'mijnZaken' }),
		HEAD,
	)
	assert.equal(
		recordHeadFor([HEAD], { app: 'pipelinq', collection: 'mijnZaken' }),
		null,
	)
	assert.equal(
		recordHeadFor([HEAD], { app: 'dossiq', collection: 'berichten' }),
		null,
	)
	assert.equal(recordHeadFor(null, { collection: 'mijnZaken' }), null)
})

test('filled from the record, a part or sentence without its value left out', () => {
	assert.deepEqual(filledHead(HEAD, CASE, 'nl'), {
		badge: 'In behandeling',
		badges: ['In behandeling'],
		chips: [
			{
				field: 'statusPublicLabel',
				value: 'In behandeling',
				text: 'In behandeling',
			},
		],
		meta: 'Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187',
		intro: [
			'Ingediend op 4 november 2026.',
			'U krijgt uiterlijk 30 december 2026 een besluit.',
		],
	})
})

test('in English', () => {
	assert.deepEqual(filledHead(HEAD, CASE, 'en-GB'), {
		badge: 'In behandeling',
		badges: ['In behandeling'],
		chips: [
			{
				field: 'statusPublicLabel',
				value: 'In behandeling',
				text: 'In behandeling',
			},
		],
		meta: 'Ministry of Example Affairs · case number MVZ-2026-1187',
		intro: ['Submitted on 4 November 2026.'],
	})
})

test('no record, or nothing to show, draws no head', () => {
	assert.equal(filledHead(HEAD, null, 'nl'), null)
	assert.equal(filledHead(null, CASE, 'nl'), null)
	assert.equal(
		filledHead(
			{ collection: 'mijnZaken', meta: 'zaaknummer {identifier}' },
			{},
			'nl',
		),
		null,
	)
})

test('the ministry portal words its case head, nl and en, and the page draws it', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const head = recordHeadFor(site.portal.recordHeads, {
		app: 'dossiq',
		collection: 'mijnZaken',
	})
	assert.equal(head.badgeField, 'statusPublicLabel')
	// The organisation is the case's own (dossiq organisationPublicName), so a case at another organisation names that one.
	assert.equal(
		filledHead(
			head,
			{ ...CASE, organisationPublicName: 'Ministerie van Voorbeeldzaken' },
			'nl',
		).meta,
		'Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187',
	)
	assert.equal(
		filledHead(
			head,
			{ ...CASE, organisationPublicName: 'Gemeente Zuiddrecht' },
			'en',
		).meta,
		'Gemeente Zuiddrecht · case number MVZ-2026-1187',
	)
	// The case type ends the line as board PtCase (dossiq caseTypeName); a case without one leaves the part out.
	assert.equal(
		filledHead(
			head,
			{
				...CASE,
				organisationPublicName: 'Ministerie van Voorbeeldzaken',
				caseTypeName: 'Woo-verzoek',
			},
			'nl',
		).meta,
		'Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187 · Woo-verzoek',
	)
	assert.equal(
		filledHead(
			head,
			{
				...CASE,
				organisationPublicName: 'Ministerie van Voorbeeldzaken',
				caseTypeName: 'Woo-verzoek',
			},
			'en',
		).meta,
		'Ministerie van Voorbeeldzaken · case number MVZ-2026-1187 · Woo-verzoek',
	)
	// A case that names none reads its number alone.
	assert.equal(filledHead(head, CASE, 'nl').meta, 'zaaknummer MVZ-2026-1187')
	assert.equal(
		filledHead(head, CASE, 'en').intro.join(' '),
		'Submitted on 4 November 2026. You will get a decision by 30 December 2026.',
	)
	assert.ok(!JSON.stringify(site.portal.recordHeads).includes('—'), 'no em-dash')
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /data-testid="record-head-badge"/)
	assert.match(page, /data-testid="record-head-intro"/)
	assert.match(page, /recordHeadFor\(this\.portal\?\.recordHeads/)
})

test('head buttons: only for an action a call to action of the page runs, the first primary, in the page language', () => {
	const head = {
		collection: 'mijnZaken',
		buttons: [
			{
				action: 'replyToMessage',
				label: 'Vraag stellen',
				preset: { subject: 'Vraag' },
				translations: {
					en: { label: 'Ask a question', preset: { subject: 'Question' } },
				},
			},
			{ action: 'createKlacht', label: 'Klacht indienen' },
			{ action: 'replyToMessage', label: 'Verzoek aanvullen' },
		],
	}
	const nl = headButtons(head, 'nl', ['replyToMessage'])
	assert.deepEqual(
		nl.map((b) => [b.label, b.primary, b.preset]),
		[
			['Vraag stellen', true, { subject: 'Vraag' }],
			['Verzoek aanvullen', false, {}],
		],
	)
	assert.notEqual(nl[0].key, nl[1].key)
	assert.deepEqual(headButtons(head, 'en-GB', ['replyToMessage'])[0].preset, {
		subject: 'Question',
	})
	assert.equal(
		headButtons(head, 'en', ['replyToMessage'])[0].label,
		'Ask a question',
	)
	// A case read under a mandate offers no call to action: no buttons.
	assert.deepEqual(headButtons(head, 'nl', []), [])
	assert.deepEqual(headButtons(null, 'nl', ['replyToMessage']), [])
})

test('head buttons: a row action the open record offers runs on the record (board conduction/PtTicket "Zet op opgelost")', () => {
	const head = {
		collection: 'clientRequests',
		buttons: [
			{
				action: 'resolveRequest',
				label: 'Zet op opgelost',
				translations: { en: { label: 'Mark as resolved' } },
				secondary: true,
			},
			{ action: 'replyToRequest', label: 'Antwoorden' },
		],
	}
	const both = headButtons(head, 'nl', ['replyToRequest'], ['resolveRequest'])
	assert.deepEqual(
		both.map((b) => [b.label, b.row, b.primary]),
		[
			['Zet op opgelost', true, false],
			['Antwoorden', false, true],
		],
	)
	assert.equal(
		headButtons(head, 'en', [], ['resolveRequest'])[0].label,
		'Mark as resolved',
	)
	// A record that does not offer the action (already resolved) draws no button.
	assert.deepEqual(headButtons(head, 'nl', [], []), [])
	// Without the fourth argument the head reads as before.
	assert.deepEqual(
		headButtons(head, 'nl', ['replyToRequest']).map((b) => b.row),
		[false],
	)
})

test('head step: the step a head button opens is headed in the page language (ConductionNL/portaliq#5343)', () => {
	const head = {
		collection: 'clientRequests',
		buttons: [
			{
				action: 'resolveRequest',
				label: 'Zet op opgelost',
				translations: { en: { label: 'Mark as resolved' } },
			},
		],
	}
	const action = {
		id: 'resolveRequest',
		type: 'endpoint',
		label: 'Zet op opgelost',
	}
	const [en] = headButtons(head, 'en', [], ['resolveRequest'])
	assert.equal(headStepAction(en, action).label, 'Mark as resolved')
	assert.equal(headStepAction(en, action).id, 'resolveRequest')
	const [nl] = headButtons(head, 'nl', [], ['resolveRequest'])
	assert.equal(headStepAction(nl, action).label, 'Zet op opgelost')
	// The action itself is left as it is.
	assert.equal(action.label, 'Zet op opgelost')
	// A button without a label keeps the action's own.
	assert.equal(headStepAction({ label: '' }, action), action)
	// The head reads the step's heading from the action it is handed.
	assert.match(
		read('src/site/pages/collections/ContributionPage.vue'),
		/action: headStepAction\(button, action\)/,
	)
})

test('an action attached to the open record runs from the head and leaves the detail card (board conduction/PtTicket)', () => {
	const resolve = {
		app: 'pipelinq',
		id: 'resolveRequest',
		label: 'Zet op opgelost',
		successMessage: 'Je ticket staat op opgelost.',
		rowWhen: { field: 'status', in: ['in_progress', 'awaiting_customer'] },
	}
	const collection = { id: 'clientRequests', attachedActions: [resolve] }
	const open = headAttachedActions(collection, {
		id: 't1',
		status: 'awaiting_customer',
	})
	assert.deepEqual(
		open.map((a) => [a.id, a.actionApp, a.successText]),
		[['resolveRequest', 'pipelinq', 'Je ticket staat op opgelost.']],
	)
	// A resolved ticket does not offer it, and nothing without a record.
	assert.deepEqual(
		headAttachedActions(collection, { id: 't1', status: 'resolved' }),
		[],
	)
	assert.deepEqual(headAttachedActions(collection, null), [])
	assert.deepEqual(headAttachedActions(null, { id: 't1' }), [])
	// The head's button names it as one of the record's row actions.
	const head = {
		buttons: [
			{ action: 'resolveRequest', label: 'Zet op opgelost', secondary: true },
		],
	}
	assert.deepEqual(
		headButtons(
			head,
			'nl',
			[],
			open.map((a) => a.id),
		).map((b) => [b.action, b.row]),
		[['resolveRequest', true]],
	)
	// The detail card of that collection leaves out what the head runs.
	assert.deepEqual(
		withoutHeadActions(collection, 'clientRequests', ['resolveRequest'])
			.attachedActions,
		[],
	)
	// Another collection, or a head that runs nothing, keeps its own.
	assert.equal(
		withoutHeadActions(collection, 'clientComplaints', ['resolveRequest']),
		collection,
	)
	assert.equal(withoutHeadActions(collection, 'clientRequests', []), collection)
	assert.equal(
		withoutHeadActions(collection, 'clientRequests', ['other']),
		collection,
	)
})

test("the ministry case head carries board PtCase's two buttons, and a head button opens the call to action in place", () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const head = recordHeadFor(site.portal.recordHeads, {
		app: 'dossiq',
		collection: 'mijnZaken',
	})
	assert.deepEqual(
		headButtons(head, 'nl', ['replyToMessage']).map((b) => b.label),
		['Vraag stellen', 'Verzoek aanvullen'],
	)
	assert.deepEqual(
		headButtons(head, 'en', ['replyToMessage']).map((b) => b.label),
		['Ask a question', 'Add to your request'],
	)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /data-testid="record-head-actions"/)
	assert.match(
		page,
		/:opening="\s*item\.kind\s*===\s*'cta'(?:\s*\|\|\s*\(\s*item\.block\s*&&\s*item\.block\.behindButton,?\s*\))?\s*\?\s*openingFor\(\s*item,?\s*\)\s*:\s*null\s*"/,
	)
	assert.match(page, /headOpens: true/)
	const block = read('src/site/components/c/ActionBlock.vue')
	assert.match(block, /v-if="!block\.headOpens(?: && !alwaysOpen)?"/)
	assert.match(block, /:preset="formPreset"/)
	assert.match(block, /\$emit\('closed'\)/)
})

// board zuidwaard/PtQuoteAccept: a record page whose record is its heading
// and that has no head buttons read the record's name twice (h1, then an h2
// as the v-else of the buttons).
test('the record name is not repeated as an h2 when it is the page heading', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	const h2 = page.slice(
		page.indexOf('class="utrecht-heading-2 pq-record__title"\n') - 200,
		page.indexOf('class="utrecht-heading-2 pq-record__title"\n'),
	)
	assert.match(h2, /v-else-if="!recordHeads"/)
})

// board kvk/PtStatus: "Vraag stellen" is outlined although it is the head's
// only button; the first button that does not say `secondary` is primary.
test('a head button may be outlined even when it comes first (record-cards)', () => {
	const head = {
		buttons: [
			{ action: 'a', label: 'One', secondary: true },
			{ action: 'b', label: 'Two' },
			{ action: 'c', label: 'Three' },
		],
	}
	assert.deepEqual(
		headButtons(head, 'nl', ['a', 'b', 'c']).map((b) => [b.label, b.primary]),
		[
			['One', false],
			['Two', true],
			['Three', false],
		],
	)
	const site = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	const kvk = recordHeadFor(site.portal.recordHeads, {
		app: 'dossiq',
		collection: 'mijnZaken',
	})
	assert.deepEqual(
		headButtons(kvk, 'nl', ['replyToMessage']).map((b) => [b.label, b.primary]),
		[['Vraag stellen', false]],
	)
	// Without `secondary` the first button stays the primary one.
	const plain = {
		buttons: [
			{ action: 'a', label: 'One' },
			{ action: 'b', label: 'Two' },
		],
	}
	assert.deepEqual(
		headButtons(plain, 'nl', ['a', 'b']).map((b) => b.primary),
		[true, false],
	)
})

// board kvk/PtStatus: "Mijn KVK > Mijn zaken > HR-2026-0412" over the case,
// "Terug naar het overzicht" under it (record-head-trail-and-foot).
test('a head carries a trail and a foot of in-site links, in the page language', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	const head = recordHeadFor(site.portal.recordHeads, {
		app: 'dossiq',
		collection: 'mijnZaken',
	})
	assert.deepEqual(headLinks(head, 'trail', 'nl'), [
		{ label: 'Mijn KVK', route: '/mijn' },
		{ label: 'Mijn zaken', route: '/mijn/cases' },
	])
	assert.equal(headLinks(head, 'trail', 'en')[1].label, 'My cases')
	assert.equal(
		trailCurrentOf(head, { identifier: 'HR-2026-0412' }, 'nl'),
		'HR-2026-0412',
	)
	assert.deepEqual(headLinks(head, 'foot', 'nl'), [
		{ label: 'Terug naar het overzicht', route: '/mijn' },
	])
	// A link out of the site is no link here.
	assert.deepEqual(
		headLinks(
			{
				trail: [
					{ label: 'x', route: '//example.com' },
					{ label: 'y', route: 'https://example.com' },
				],
			},
			'trail',
			'nl',
		),
		[],
	)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /data-testid="record-trail"/)
	assert.match(page, /data-testid="record-foot"/)
	// The portal's foot is the way back: the head's own back button stays out.
	assert.match(
		page,
		/v-if="\s*recordRows\.length\s*>\s*1\s*&&\s*!switching\s*&&\s*ownFoot\.length\s*===\s*0\s*&&\s*ownBack\s*"/,
	)
	// A head may say its trail is the way back (`back: false`, board rijkshuisstijl/PtCase).
	assert.match(page, /return !\(head && head\.back === false\)/)
	const ministry = JSON.parse(
		readFileSync(
			new URL(
				'../lib/Settings/sites/mijnoverheid-voorbeeld.json',
				import.meta.url,
			),
			'utf8',
		),
	)
	const caseHead = ministry.portal.recordHeads.find(
		(head) => head.collection === 'mijnZaken',
	)
	assert.equal(caseHead.back, false)
	assert.deepEqual(
		headLinks(caseHead, 'trail', 'en').map((link) => link.label),
		['Overview', 'Open cases'],
	)
})

test('a link button opens its address filled from the open record (board commonground/PtEnvironment)', () => {
	const head = {
		collection: 'clientEnvironments',
		buttons: [
			{
				href: 'https://{testHost}',
				label: 'Open de testomgeving',
				secondary: true,
			},
			{
				href: 'https://{host}',
				label: 'Open de werkplek',
				translations: { en: { label: 'Open the workplace' } },
			},
		],
	}
	const record = {
		host: 'noorderwaard.commonground.nu',
		testHost: 'test.noorderwaard.commonground.nu',
	}
	const buttons = headButtonsFor(head, { locale: 'en', actions: [], record })
	assert.deepEqual(
		buttons.map((b) => [b.href, b.label, b.primary]),
		[
			[
				'https://test.noorderwaard.commonground.nu',
				'Open de testomgeving',
				false,
			],
			['https://noorderwaard.commonground.nu', 'Open the workplace', true],
		],
	)
})

test('a link button whose field is empty, or whose address is unsafe, is left out', () => {
	assert.equal(filledAddress('https://{testHost}', { host: 'a.nl' }), '')
	assert.equal(
		filledAddress('https://{host}', { host: 'evil.nl/x?y=1' }),
		'https://evil.nl/x%3Fy=1',
	)
	assert.equal(filledAddress('{host}', { host: 'javascript:alert(1)' }), '')
	assert.equal(filledAddress('//{host}', { host: 'a.nl' }), '')
	assert.equal(
		filledAddress('/mijn/stackiq/environment/{id}', { id: 'abc' }),
		'/mijn/stackiq/environment/abc',
	)
	assert.deepEqual(
		headButtonsFor(
			{ buttons: [{ href: 'https://{testHost}', label: 'Test' }] },
			{ locale: 'nl', actions: [], record: { host: 'a.nl' } },
		),
		[],
	)
})

test('a head may carry an eyebrow over the title in the page language (board commonground/PtEnvironment)', () => {
	const head = {
		collection: 'clientEnvironments',
		eyebrow: 'Omgeving en apps',
		meta: 'Nextcloud {nextcloudVersion}',
		translations: { en: { eyebrow: 'Environment and apps' } },
	}
	const record = { nextcloudVersion: '33.0.1' }
	assert.equal(filledHead(head, record, 'nl').eyebrow, 'Omgeving en apps')
	assert.equal(filledHead(head, record, 'en').eyebrow, 'Environment and apps')
	assert.equal(
		filledHead({ collection: 'x', eyebrow: 'Alleen dit' }, {}, 'nl').eyebrow,
		'Alleen dit',
	)
	assert.equal(
		filledHead({ collection: 'x', meta: 'Nextcloud' }, {}, 'nl').eyebrow,
		undefined,
	)
})

test('on a phone a head button that runs an action on the record stays (board conduction/PtTicket)', () => {
	const css = read('css/site-theme.css')
	const page = read('src/site/pages/collections/ContributionPage.vue')
	// The phone rule of board MobileCase hides the head's buttons, but not one
	// that runs an action on the record: nothing else on the page offers it.
	assert.match(
		css,
		/\.pq-record__head\s+\.utrecht-button:not\(\.pq-record__run\)\s*\{\s*display: none;/,
	)
	assert.doesNotMatch(
		css,
		/\.pq-record__head \.utrecht-button \{\s*display: none;/,
	)
	assert.match(page, /'pq-record__run': button\.row/)
})

// A local date-time (no offset), so the time reads the same in every time zone.
const THIS_YEAR = new Date().getFullYear()

test('a head writes its moments fields as a moment (board conduction/PtTicket "op 9 december, 11:20")', () => {
	const head = {
		collection: 'clientRequests',
		meta: '{reference} · {occurredAt}',
		intro: 'Gemeld door {reporterName} op {occurredAt}. Behandeld door {handlerName}. Aangepast {updatedAt}.',
		moments: ['occurredAt', 7],
	}
	const ticket = {
		reference: 'T-2026-0871',
		reporterName: 'Fatima el Idrissi',
		occurredAt: `${THIS_YEAR}-12-09T11:20:00`,
		handlerName: 'Jules Bakker',
		updatedAt: `${THIS_YEAR}-12-10T16:12:00`,
	}
	const drawn = filledHead(head, ticket, 'nl')
	assert.equal(drawn.meta, 'T-2026-0871 · 9 december, 11:20')
	assert.deepEqual(drawn.intro, [
		'Gemeld door Fatima el Idrissi op 9 december, 11:20.',
		'Behandeld door Jules Bakker.',
		`Aangepast 10 december ${THIS_YEAR}.`,
	])
	const lastYear = { ...ticket, occurredAt: `${THIS_YEAR - 1}-12-09T11:20:00` }
	assert.equal(
		filledHead(head, lastYear, 'nl').intro[0],
		`Gemeld door Fatima el Idrissi op 9 december ${THIS_YEAR - 1}, 11:20.`,
	)
	assert.equal(
		filledHead(head, ticket, 'en').intro[0],
		'Gemeld door Fatima el Idrissi op 9 December, 11:20.',
	)
	const noMoments = { ...head, moments: undefined }
	assert.equal(
		filledHead(noMoments, ticket, 'nl').intro[0],
		`Gemeld door Fatima el Idrissi op 9 december ${THIS_YEAR}.`,
	)
})

test('a moment without a time reads as its date; another year keeps its year', () => {
	const now = new Date(2026, 11, 21)
	assert.equal(momentWords('2026-12-09', 'nl', now), '9 december 2026')
	assert.equal(momentWords('2026-12-09T07:05:00', 'nl', now), '9 december, 07:05')
	assert.equal(
		momentWords('2025-03-01T18:30:00', 'nl', now),
		'1 maart 2025, 18:30',
	)
})

test("mijn-conduction names the ticket head's occurredAt as a moment", () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const head = site.portal.recordHeads.find(
		(one) => one.collection === 'clientRequests',
	)
	assert.deepEqual(head.moments, ['occurredAt'])
	assert.match(head.intro, /\{occurredAt\}/)
})

// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-follows-and-answers-a-ticket-req-csp-002
test('the client marks an answered ticket as solved from its head, and the page keeps its timeline (REQ-CSP-002)', async () => {
	const { headButtons, recordHeadFor } =
		await import('../src/site/lib/recordHead.js')
	const portal = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	const head = recordHeadFor(portal.recordHeads, {
		app: 'pipelinq',
		collection: 'clientRequests',
	})
	const [solve] = headButtons(head, 'nl', [], ['resolveRequest'])
	assert.equal(solve.label, 'Zet op opgelost')
	assert.equal(
		headButtons(head, 'en', [], ['resolveRequest'])[0].label,
		'Mark as resolved',
	)
	assert.deepEqual(
		headButtons(head, 'nl', [], []),
		[],
		'no button while pipelinq offers no solve on this ticket',
	)
	const timeline = portal.blockLayout.find(
		(block) =>
			block.type === 'timeline'
			&& block.collection === 'clientRequests'
			&& block.page === 'organisationRequests',
	)
	assert.ok(timeline, 'the ticket page shows the steps, her step included')
})
