// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The client portal boards draw every own-area page with an eyebrow above
// its title and a lede under it (conduction/PtDocuments, PtMessages,
// commonground/PtInvoices). A portal words them in `pageHeads`.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	countedTabs,
	drawableHeadButtons,
	filledHead,
	headActions,
	headHostHref,
	headIconPath,
	headOpensBehindButton,
	headRows,
	headTabs,
	hostHeadButtons,
	listHeadOf,
	pageHeadFor,
	sizeWord,
	tabRowMenuRoute,
} from '../src/site/lib/pageHead.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const heads = {
	inbox: {
		eyebrow: 'Berichten',
		lede: 'Gesprekken met je team.',
		translations: { en: { lede: 'Conversations with your team.' } },
	},
	'pipelinq:contracts': { lede: 'Je contract.' },
	empty: { eyebrow: '  ' },
}

test('a special section finds its head by its section, an app page by its key', () => {
	assert.deepEqual(
		pageHeadFor(heads, { key: '__inbox__', special: 'inbox' }, 'nl'),
		{ eyebrow: 'Berichten', lede: 'Gesprekken met je team.' },
	)
	assert.deepEqual(pageHeadFor(heads, { key: 'pipelinq:contracts' }, 'nl'), {
		eyebrow: '',
		lede: 'Je contract.',
	})
})

test('the page language wins per word, by locale or by language', () => {
	assert.deepEqual(pageHeadFor(heads, { special: 'inbox' }, 'en-GB'), {
		eyebrow: 'Berichten',
		lede: 'Conversations with your team.',
	})
})

test('a head button may name an icon: a known name draws its path, anything else nothing', () => {
	const actions = pageHeadFor(
		{
			t: {
				actions: [
					{ action: 'export', label: 'Exporteren', icon: 'Upload' },
					{
						action: 'createRequest',
						label: 'Nieuw ticket',
						icon: 'Plus',
						tone: 'primary',
					},
					{ action: 'a', label: 'A', icon: 'not-a-name' },
					{ action: 'b', label: 'B', icon: 'Unknown' },
				],
			},
		},
		{ key: 't' },
		'nl',
	).actions
	assert.deepEqual(
		actions.map((one) => one.icon),
		['Upload', 'Plus', undefined, 'Unknown'],
	)
	assert.match(headIconPath(actions[0]), /^M9,16V10H5L12,3/)
	assert.match(headIconPath(actions[1]), /^M19,13H13V19/)
	assert.equal(headIconPath(actions[2]), '')
	assert.equal(headIconPath(actions[3]), '')
	assert.equal(headIconPath({ icon: 'constructor' }), '')
	assert.equal(headIconPath(null), '')
})

test('no heads, no entry, an unknown page or only blanks give null', () => {
	assert.equal(pageHeadFor(null, { special: 'inbox' }, 'nl'), null)
	assert.equal(pageHeadFor(heads, null, 'nl'), null)
	assert.equal(pageHeadFor(heads, { key: 'shillinq:salesInvoices' }, 'nl'), null)
	assert.equal(pageHeadFor(heads, { key: 'empty' }, 'nl'), null)
})

test('a head carries its buttons in the page language, a known tone, none without action or words', () => {
	const own = {
		eyebrow: 'Tickets',
		actions: [
			{
				action: 'createRequest',
				label: 'Storing melden',
				labels: { en: 'Report an outage' },
				tone: 'danger',
			},
			{ action: 'createRequest', label: 'Ticket aanmaken', tone: 'loud' },
			{ action: '', label: 'No action' },
			{ action: 'createRequest', label: '  ' },
			null,
		],
	}
	assert.deepEqual(
		pageHeadFor({ 'pipelinq:x': own }, { key: 'pipelinq:x' }, 'en-GB').actions,
		[
			{ action: 'createRequest', label: 'Report an outage', tone: 'danger' },
			{ action: 'createRequest', label: 'Ticket aanmaken', tone: 'secondary' },
		],
	)
	assert.deepEqual(
		pageHeadFor(
			{ only: { actions: [{ action: 'a', label: 'A', tone: 'primary' }] } },
			{ key: 'only' },
			'nl',
		),
		{
			eyebrow: '',
			lede: '',
			actions: [{ action: 'a', label: 'A', tone: 'primary' }],
		},
	)
	assert.deepEqual(headActions('not a list', 'nl'), [])
	assert.equal('actions' in pageHeadFor(heads, { special: 'inbox' }, 'nl'), false)
})

test('AccountArea draws the head buttons beside the words, opening the page call to action', () => {
	const vue = read('src/site/components/AccountArea.vue')
	const words = vue.indexOf('class="pq-account__head-words"')
	const lede = vue.indexOf('data-testid="site-account-lede"', words)
	const buttons = vue.indexOf('data-testid="site-account-head-actions"', lede)
	assert.ok(words > 0 && lede > words && buttons > lede)
	assert.match(vue, /page\.openFromAction\(action(, null, button)?\)/)
	assert.match(vue, /ref="page"/)
})

test('AccountArea draws the eyebrow above the title and the lede under it', () => {
	const vue = read('src/site/components/AccountArea.vue')
	const eyebrow = vue.indexOf('data-testid="site-account-eyebrow"')
	const title = vue.indexOf('data-testid="site-account-title"', eyebrow)
	const lede = vue.indexOf('data-testid="site-account-lede"', title)
	assert.ok(eyebrow > 0 && title > eyebrow && lede > title)
})

const formal = /(^|[^\p{L}])(u|uw|U|Uw)(?=[^\p{L}]|$)/u
for (const [site, keys] of [
	[
		'mijn-conduction',
		[
			'inbox',
			'pipelinq:contracts',
			'shillinq:salesInvoices',
			'pipelinq:organisationRequests',
			'stackiq:clientEnvironments',
			'keepiq:credentialHandovers',
		],
	],
	[
		'mijn-commonground',
		[
			'shillinq:salesInvoices',
			'pipelinq:organisationRequests',
			'stackiq:environment',
			'stackiq:clientEnvironments',
			'stackiq:clientMaintenance',
			'keepiq:credentialHandovers',
			'pipelinq:contracts',
		],
	],
]) {
	test(`${site} words its page heads with "je", in Dutch and English`, () => {
		const own = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal
			.pageHeads
		assert.deepEqual(Object.keys(own), keys)
		for (const head of Object.values(own)) {
			// A head may leave the lede out when the page writes its own
			// counted line under the title (PtTickets, #4784); a lede it
			// does carry stands in both languages.
			assert.equal(Boolean(head.lede), Boolean(head.translations?.en?.lede))
			if (!head.lede) {
				continue
			}
			assert.doesNotMatch(head.lede, formal)
			assert.doesNotMatch(head.lede, /—/)
		}
	})
}

test('an own-area eyebrow names the signed-in organisation as the boards draw it', () => {
	const vue = readFileSync(
		new URL('../src/site/components/AccountArea.vue', import.meta.url),
		'utf8',
	)
	assert.match(
		vue,
		/organisationName: session\.organisationName[\s\S]*eyebrowLine\(head\.eyebrow, this\.eyebrowNames\)/,
	)
	const conduction = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	).portal.pageHeads
	assert.equal(conduction.inbox.eyebrow, 'Berichten · {organisationName}')
	assert.equal(
		conduction['pipelinq:contracts'].eyebrow,
		'Documenten · {organisationName}',
	)
	assert.equal(
		conduction['shillinq:salesInvoices'].eyebrow,
		'Facturen · {organisationName}',
	)
	assert.equal(
		conduction['pipelinq:organisationRequests'].eyebrow,
		'Support · {organisationName}',
	)
	const commonground = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	).portal.pageHeads
	assert.equal(commonground['pipelinq:organisationRequests'].eyebrow, 'Tickets')
	// Board commonground/PtEnvironment: the environment page's eyebrow.
	assert.equal(
		commonground['stackiq:clientEnvironments'].eyebrow,
		'Omgeving en apps',
	)
	assert.equal(
		commonground['stackiq:clientEnvironments'].translations.en.eyebrow,
		'Environment and apps',
	)
})

test('a button without a call to action opens a page of the site by its route', () => {
	assert.deepEqual(
		headActions(
			[
				{
					route: ' /bestellen ',
					label: 'Pakket wijzigen',
					labels: { en: 'Change package' },
					tone: 'primary',
				},
				{ action: 'createRequest', route: '/bestellen', label: 'Ticket' },
				{ route: 'https://example.com', label: 'Away' },
				{ route: '//example.com', label: 'Protocol relative' },
				{ route: 'javascript:alert(1)', label: 'Script' },
				{ route: '/bestellen', label: ' ' },
			],
			'en',
		),
		[
			{
				action: '',
				route: '/bestellen',
				label: 'Change package',
				tone: 'primary',
			},
			{ action: 'createRequest', label: 'Ticket', tone: 'secondary' },
		],
	)
})

// Board commonground/PtInvoices: Factuurgegevens wijzigen (secondary) before Pakket wijzigen.
test('mijn-commonground words Pakket wijzigen on its invoices head as a route to the order page', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const buttons = headActions(
		site.portal.pageHeads['shillinq:salesInvoices'].actions,
		'nl',
	)
	assert.deepEqual(buttons, [
		{
			action: '',
			route: '/mijn/details',
			label: 'Factuurgegevens wijzigen',
			tone: 'secondary',
		},
		{
			action: '',
			route: '/bestellen',
			label: 'Pakket wijzigen',
			tone: 'primary',
		},
	])
	assert.ok(site.pages.some((page) => page.route === '/bestellen'))
})

// Mijn Conduction names each client's own payment term (shillinq myBilling,
// default 14 days), never a number written in the site file.
test("mijn-conduction fills the invoices lede with the client's own payment term", () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	assert.doesNotMatch(
		JSON.stringify(site),
		/(Betaaltermijn|Payment term) \d+ (dagen|days)/,
	)
	const heads = site.portal.pageHeads
	const entry = { key: 'shillinq:salesInvoices' }
	const nl = pageHeadFor(heads, entry, 'nl')
	assert.deepEqual(nl.rows, [{ app: 'shillinq', collection: 'myBilling' }])
	assert.equal(
		filledHead(nl, [[{ paymentTermDays: 14 }]], 'nl').lede,
		'Betaaltermijn 14 dagen. Op factuur, geen automatische incasso.',
	)
	assert.equal(
		filledHead(
			pageHeadFor(heads, entry, 'en'),
			[[{ paymentTermDays: 21 }]],
			'en',
		).lede,
		'Payment term 21 days. By invoice, no direct debit.',
	)
	// Without a term the head keeps its plain lede.
	assert.equal(filledHead(nl, [null], 'nl').lede, '')
	assert.equal(nl.lede, 'Op factuur, geen automatische incasso.')
})

// Board conduction/PtEnvironment: "Nextcloud 31.0.4 met zeven apps van Conduction.
// Gehost in Nederland, door Procolix." and "Vraag een app aan" beside the title.
test("mijn-conduction fills the environment lede from the client's own environment", () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const heads = site.portal.pageHeads
	const entry = { key: 'stackiq:clientEnvironments' }
	const nl = pageHeadFor(heads, entry, 'nl')
	const env = {
		nextcloudVersion: '31.0.4',
		hostingLocation: 'NL',
		hostingParty: 'Procolix',
	}
	assert.equal(
		filledHead(nl, [[env]], 'nl').lede,
		'Nextcloud 31.0.4 met de apps van Conduction. Gehost in Nederland, door Procolix.',
	)
	assert.equal(
		filledHead(pageHeadFor(heads, entry, 'en'), [[env]], 'en').lede,
		'Nextcloud 31.0.4 with the apps of Conduction. Hosted in the Netherlands, by Procolix.',
	)
	// Hosted elsewhere, or without a party, it never claims what it does not know.
	assert.equal(
		filledHead(nl, [[{ ...env, hostingLocation: 'EU' }]], 'nl').lede,
		'Nextcloud 31.0.4 met de apps van Conduction.',
	)
	assert.equal(
		filledHead(nl, [[{ ...env, hostingParty: '' }]], 'nl').lede,
		'Nextcloud 31.0.4 met de apps van Conduction. Gehost in Nederland.',
	)
	// Without an environment the plain lede stays.
	assert.equal(filledHead(nl, [null], 'nl').lede, '')
	assert.deepEqual(nl.actions, [
		{
			action: '',
			hostField: 'host',
			label: 'Open de omgeving',
			tone: 'secondary',
			icon: 'OpenInNew',
		},
		{
			action: '',
			route: '/aanvragen',
			label: 'Vraag een app aan',
			tone: 'primary',
			icon: 'Plus',
		},
	])
})

// A form behind a button whose action the page head carries is opened from the head only
// (board conduction/PtTickets: "Nieuw ticket" beside the title, not again under the card).
// @spec openspec/changes/head-opens-behind-button/specs/portal-contribution-contract/spec.md#requirement-a-behind-button-form-whose-action-the-page-head-carries-draws-no-button-of-its-own
test('the head opens a behind-button form whose action it carries', () => {
	const block = { type: 'action', action: 'createRequest', behindButton: true }
	assert.equal(headOpensBehindButton(block, ['export', 'createRequest']), true)
	assert.equal(headOpensBehindButton(block, ['export']), false)
	assert.equal(headOpensBehindButton(block, undefined), false)
	assert.equal(
		headOpensBehindButton({ ...block, behindButton: false }, ['createRequest']),
		false,
	)
	assert.equal(
		headOpensBehindButton({ type: 'action', behindButton: true }, ['']),
		false,
	)
	assert.equal(headOpensBehindButton(null, ['createRequest']), false)

	const vue = readFileSync(
		new URL('../src/site/components/c/ActionBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(vue, /v-if="block\.behindButton && !block\.headOpens"/)
	const page = readFileSync(
		new URL(
			'../src/site/pages/collections/ContributionPage.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(page, /headOpensBehindButton\(block, this\.pageHeadActions\)/)

	// Mijn Conduction's tickets page carries "Nieuw ticket" in its head and keeps the form behind a button.
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const head = site.portal.pageHeads['pipelinq:organisationRequests'].actions.map(
		(one) => one.action,
	)
	assert.ok(head.includes('createRequest'))
	assert.ok(
		site.portal.blockLayout.some(
			(entry) =>
				entry.page === 'organisationRequests' && entry.behindButton === true,
		),
	)
})

test("a head fills its title and lede from the visitor's own rows (board commonground/PtInvoices)", () => {
	const invoices = {
		lede: 'Je factuur komt op de eerste werkdag van de maand.',
		filledTitle: '€ {valuePerInterval} per maand',
		filledLede:
			'Je factuur komt op de eerste werkdag van de maand, naar {email}.',
		rows: [
			{ app: 'pipelinq', collection: 'clientContracts' },
			{ app: 'pipelinq', collection: 'clientOrganisation' },
		],
		translations: { en: { filledTitle: '€ {valuePerInterval} a month' } },
	}
	const head = pageHeadFor(
		{ 'shillinq:salesInvoices': invoices },
		{ key: 'shillinq:salesInvoices' },
		'nl',
	)
	assert.deepEqual(head.rows, invoices.rows)
	const read = [
		[{ valuePerInterval: 1340, email: 'contract@x.nl' }],
		[{ name: 'Gemeente Noorderwaard', email: 'crediteuren@noorderwaard.nl' }],
	]
	assert.deepEqual(filledHead(head, read, 'nl'), {
		eyebrow: '',
		title: '€ 1.340 per maand',
		lede: 'Je factuur komt op de eerste werkdag van de maand, naar contract@x.nl.',
	})
	// An earlier collection wins a field both carry; without the contract the organisation's e-mail fills.
	assert.equal(
		filledHead(head, [null, read[1]], 'nl').lede,
		'Je factuur komt op de eerste werkdag van de maand, naar crediteuren@noorderwaard.nl.',
	)
	assert.equal(filledHead(head, [null, read[1]], 'nl').title, '')
	const en = pageHeadFor(
		{ 'shillinq:salesInvoices': invoices },
		{ key: 'shillinq:salesInvoices' },
		'en',
	)
	assert.equal(filledHead(en, read, 'en').title, '€ 1,340 a month')
})

test('a head without rows, or rows without a template, fills nothing', () => {
	assert.deepEqual(filledHead(null, [], 'nl'), {
		eyebrow: '',
		title: '',
		lede: '',
	})
	assert.deepEqual(filledHead({ filledTitle: '{x}' }, [[]], 'nl'), {
		eyebrow: '',
		title: '',
		lede: '',
	})
	const onlyRows = pageHeadFor(
		{ a: { rows: [{ app: 'pipelinq', collection: 'clientContracts' }] } },
		{ key: 'a' },
		'nl',
	)
	assert.equal(onlyRows, null)
	const onlyTemplate = pageHeadFor(
		{ a: { filledTitle: '{x}' } },
		{ key: 'a' },
		'nl',
	)
	assert.equal(onlyTemplate, null)
})

test('head rows keep at most three app and collection ids', () => {
	assert.deepEqual(headRows('pipelinq'), [])
	assert.deepEqual(
		headRows([
			{ app: 'pipelinq', collection: 'clientContracts' },
			{ app: 'Bad App', collection: 'x' },
			{ app: 'pipelinq', collection: '../etc' },
			null,
			{ app: ' shillinq ', collection: 'salesInvoices' },
			{ app: 'stackiq', collection: 'clientEnvironments' },
			{ app: 'keepiq', collection: 'credentialHandovers' },
		]),
		[
			{ app: 'pipelinq', collection: 'clientContracts' },
			{ app: 'shillinq', collection: 'salesInvoices' },
			{ app: 'stackiq', collection: 'clientEnvironments' },
		],
	)
})

test('the account area titles and ledes the page from the filled head', () => {
	const area = read('src/site/components/AccountArea.vue')
	assert.match(area, /\{\{ headTitle \}\}/)
	assert.match(area, /\{\{ headLede \}\}/)
	assert.match(
		area,
		/filledHead\(this\.pageHead, this\.headRowsRead, this\.locale\)/,
	)
})

test('a head says what holds for every own row, and tries its templates in order (board commonground/PtInvoices "alles betaald")', () => {
	const heads = {
		inv: {
			filledTitle: [
				'€ {valuePerInterval} per maand, {allPaid}',
				'€ {valuePerInterval} per maand',
			],
			rows: [
				{ app: 'pipelinq', collection: 'clientContracts' },
				{
					app: 'shillinq',
					collection: 'salesInvoices',
					every: {
						field: 'lifecycleState',
						values: ['paid'],
						as: 'allPaid',
						word: 'alles betaald',
						words: { en: 'all paid' },
					},
				},
			],
			translations: {
				en: {
					filledTitle: [
						'€ {valuePerInterval} a month, {allPaid}',
						'€ {valuePerInterval} a month',
					],
				},
			},
		},
	}
	const nl = pageHeadFor(heads, { key: 'inv' }, 'nl')
	const contract = [{ valuePerInterval: 1340 }]
	const paid = [{ lifecycleState: 'paid' }, { lifecycleState: 'paid' }]
	const open = [{ lifecycleState: 'paid' }, { lifecycleState: 'issued' }]
	assert.equal(
		filledHead(nl, [contract, paid], 'nl').title,
		'€ 1.340 per maand, alles betaald',
	)
	assert.equal(filledHead(nl, [contract, open], 'nl').title, '€ 1.340 per maand')
	assert.equal(filledHead(nl, [contract, []], 'nl').title, '€ 1.340 per maand')
	const en = pageHeadFor(heads, { key: 'inv' }, 'en')
	assert.equal(
		filledHead(en, [contract, paid], 'en').title,
		'€ 1,340 a month, all paid',
	)
})

test('an every rule without a field, values or a word is left out', () => {
	const kept = headRows([
		{
			app: 'shillinq',
			collection: 'salesInvoices',
			every: { field: 'state', values: [], as: 'x', word: 'w' },
		},
		{
			app: 'shillinq',
			collection: 'salesInvoices',
			every: { field: 'bad field', values: ['a'], as: 'x', word: 'w' },
		},
		{
			app: 'shillinq',
			collection: 'salesInvoices',
			every: { field: 'state', values: ['a', 3], as: 'x', word: ' w ' },
		},
	])
	assert.equal(kept[0].every, undefined)
	assert.equal(kept[1].every, undefined)
	assert.deepEqual(kept[2].every, {
		field: 'state',
		values: ['a'],
		as: 'x',
		word: 'w',
		words: {},
	})
})

test('a head counts the own rows per state into its title (board commonground/PtTickets "4 open, 1 wacht op jou")', () => {
	const heads = {
		tickets: {
			filledTitle: [
				'{openCount} open, {waitingCount} wacht op jou',
				'{openCount} open',
			],
			rows: [
				{
					app: 'pipelinq',
					collection: 'clientRequests',
					counts: [
						{
							field: 'status',
							values: ['new', 'open', 'awaiting_customer'],
							as: 'openCount',
						},
						{
							field: 'status',
							values: ['awaiting_customer'],
							as: 'waitingCount',
						},
					],
				},
			],
			translations: {
				en: {
					filledTitle: [
						'{openCount} open, {waitingCount} waiting for you',
						'{openCount} open',
					],
				},
			},
		},
	}
	const rows = [
		{ status: 'open' },
		{ status: 'new' },
		{ status: 'awaiting_customer' },
		{ status: 'open' },
		{ status: 'closed' },
	]
	const nl = pageHeadFor(heads, { key: 'tickets' }, 'nl')
	assert.equal(filledHead(nl, [rows], 'nl').title, '4 open, 1 wacht op jou')
	const none = rows.filter((row) => row.status !== 'awaiting_customer')
	assert.equal(filledHead(nl, [none], 'nl').title, '3 open')
	assert.equal(filledHead(nl, [[{ status: 'closed' }]], 'nl').title, '')
	assert.equal(filledHead(nl, [[]], 'nl').title, '')
	const en = pageHeadFor(heads, { key: 'tickets' }, 'en')
	assert.equal(filledHead(en, [rows], 'en').title, '4 open, 1 waiting for you')
})

test('a count rule without a field, values or as is left out, at most three are kept', () => {
	const [row] = headRows([
		{
			app: 'pipelinq',
			collection: 'clientRequests',
			counts: [
				{ field: 'status', values: [], as: 'a' },
				{ field: 'bad field', values: ['x'], as: 'b' },
				{ field: 'status', values: ['x', 3, ' '], as: '' },
				{ field: 'status', values: [' x ', 3], as: 'c' },
				{ field: 'status', values: ['y'], as: 'd' },
				{ field: 'status', values: ['z'], as: 'e' },
				{ field: 'status', values: ['w'], as: 'f' },
			],
		},
		{ app: 'pipelinq', collection: 'clientRequests', counts: 'all' },
	])
	assert.deepEqual(row.counts, [
		{ field: 'status', values: ['x'], as: 'c' },
		{ field: 'status', values: ['y'], as: 'd' },
		{ field: 'status', values: ['z'], as: 'e' },
	])
	assert.equal(
		headRows([
			{ app: 'pipelinq', collection: 'clientRequests', counts: 'all' },
		])[0].counts,
		undefined,
	)
})

test('a page that owns its heading titles its list with the filled title, else the entry label', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(
		page,
		/\{\{ listHead\.title \|\| \(entry \? entry\.label : ''\) \}\}/,
	)
	const area = read('src/site/components/AccountArea.vue')
	assert.match(
		area,
		/listHeadOf\(\s*withHostButtons\(head, this\.headRowsRead\),\s*this\.headLede,\s*this\.headFilled\.title/,
	)
})

test('mijn-commonground titles its tickets page with the open and waiting counts', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const head = site.portal.pageHeads['pipelinq:organisationRequests']
	assert.deepEqual(head.filledTitle, [
		'{openCount} open, {waitingCount} wacht op jou',
		'{openCount} open',
	])
	assert.deepEqual(
		head.rows[0].counts.map((rule) => rule.as),
		['openCount', 'waitingCount'],
	)
})

test('a page that owns its heading draws the portal head around its list title (board conduction/PtTickets)', () => {
	const area = read('src/site/components/AccountArea.vue')
	// The shell hands the head to a page whose record's name is the h1.
	assert.match(area, /listHead: this\.ownedListHead/)
	assert.match(
		area,
		/this\.ownsHeading && !this\.pageTitled \? this\.pageHead : null/,
	)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	// While it lists: eyebrow, title, lede and the buttons, opening the call to action.
	assert.match(page, /v-if="recordHeads && !activeRecord && listHead"/)
	assert.match(page, /data-testid="site-account-eyebrow"/)
	assert.match(page, /@click="pressListHeadButton\(button\)"/)
	assert.match(
		page,
		/pressListHeadButton\(button\) \{\s*if \(button\.href\) \{[^}]*\}\s*if \(button\.action\) \{\s*this\.openFromAction\(button\.action\)/,
	)
	// Its buttons count as the head's: the table's export and the form
	// behind a button are not drawn a second time.
	assert.match(page, /exportOverTable\(item, pageHeadActions\)/)
	assert.match(page, /headOpensBehindButton\(block, this\.pageHeadActions\)/)
	// An open record keeps its own head: no list head buttons then.
	assert.match(
		page,
		/this\.recordHeads && !this\.activeRecord\s*\? drawableHeadButtons\(this\.listHead\)\s*: \[\]/,
	)
})

test('a list head carries eyebrow, lede and only the buttons it can draw', () => {
	assert.deepEqual(
		listHeadOf(
			{
				eyebrow: 'Support',
				actions: [{ action: 'export', label: 'Exporteren' }],
			},
			'Lede',
		),
		{
			eyebrow: 'Support',
			lede: 'Lede',
			title: '',
			actions: [{ action: 'export', label: 'Exporteren' }],
		},
	)
	assert.deepEqual(listHeadOf({}, undefined), {
		eyebrow: '',
		lede: '',
		title: '',
		actions: [],
	})
	assert.equal(
		listHeadOf({}, '', '4 open, 1 wacht op jou').title,
		'4 open, 1 wacht op jou',
	)
	assert.deepEqual(
		drawableHeadButtons({
			actions: [
				{ action: 'export', label: 'Exporteren' },
				{ route: '/bestellen', label: 'Bestellen' },
				{ action: 'createRequest', label: '' },
				{ label: 'Nergens heen' },
				null,
			],
		}).map((button) => button.label),
		['Exporteren', 'Bestellen'],
	)
	assert.deepEqual(drawableHeadButtons(null), [])
})

test('a head draws tabs to its sibling pages, the page on screen current', () => {
	const tabs = [
		{
			route: ' /mijn/shillinq/salesInvoices ',
			label: 'Facturen',
			labels: { en: 'Invoices' },
		},
		{ route: '/mijn/pipelinq/contracts', label: 'Contract en afspraken' },
		{ route: 'https://example.com', label: 'Away' },
		{ route: '//example.com', label: 'Protocol relative' },
		{ route: '/mijn/usage', label: '' },
		'not a tab',
	]
	assert.deepEqual(headTabs(tabs, 'nl', { key: 'shillinq:salesInvoices' }), [
		{ route: '/mijn/shillinq/salesInvoices', label: 'Facturen', current: true },
		{
			route: '/mijn/pipelinq/contracts',
			label: 'Contract en afspraken',
			current: false,
		},
	])
	assert.equal(
		headTabs(tabs, 'en-GB', { key: 'pipelinq:contracts' })[0].label,
		'Invoices',
	)
	assert.equal(
		headTabs(tabs, 'en', { key: 'pipelinq:contracts' })[1].current,
		true,
	)
	assert.equal(
		headTabs([{ route: '/mijn/details', label: 'Details' }], 'nl', {
			special: 'details',
		})[0].current,
		true,
	)
	assert.deepEqual(headTabs('nope', 'nl', null), [])
	const many = Array.from({ length: 8 }, (_, i) => ({
		route: `/p${i}`,
		label: `P${i}`,
	}))
	assert.equal(headTabs(many, 'nl', null).length, 6)
})

test('a tab shows the count of the head rows it names (board conduction/PtEnvironment)', () => {
	const tabs = headTabs(
		[
			{ route: '/mijn/stackiq/clientEnvironments', label: 'Overzicht' },
			{
				route: '/mijn/keepiq/credentialHandovers',
				label: 'Toegangsgegevens',
				count: 'openHandovers',
			},
			{ route: '/mijn/x', label: 'Bad', count: 'not a name' },
		],
		'nl',
		{ key: 'stackiq:clientEnvironments' },
	)
	assert.equal(tabs[1].count, 'openHandovers')
	assert.equal('count' in tabs[2], false)
	const head = {
		rows: [
			{ app: 'stackiq', collection: 'clientEnvironments' },
			{
				app: 'keepiq',
				collection: 'credentialHandovers',
				counts: [
					{
						field: 'status',
						values: ['sent', 'shown'],
						as: 'openHandovers',
					},
				],
			},
		],
	}
	const rows = [
		[{ host: 'a.example' }],
		[{ status: 'sent' }, { status: 'shown' }, { status: 'confirmed' }],
	]
	const counted = countedTabs(tabs, { head, rows })
	assert.equal(counted[1].number, '2')
	assert.equal('count' in counted[1], false)
	assert.equal('number' in counted[0], false)
	// Nought, or rows not read yet, shows no number.
	assert.equal(
		'number' in countedTabs(tabs, { head, rows: [[], [{ status: 'confirmed' }]] })[1],
		false,
	)
	assert.equal('number' in countedTabs(tabs, { head, rows: [] })[1], false)
	assert.deepEqual(countedTabs(null, { head, rows }), [])
})

test('Mijn Conduction draws Overzicht and Toegangsgegevens under the environment and credentials heads', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	for (const key of ['stackiq:clientEnvironments', 'keepiq:credentialHandovers']) {
		const head = pageHeadFor(site.portal.pageHeads, { key }, 'nl')
		assert.deepEqual(
			head.tabs.map((tab) => [tab.route, tab.label, tab.current]),
			[
				[
					'/mijn/stackiq/clientEnvironments',
					'Overzicht',
					key === 'stackiq:clientEnvironments',
				],
				[
					'/mijn/keepiq/credentialHandovers',
					'Toegangsgegevens',
					key === 'keepiq:credentialHandovers',
				],
			],
			key,
		)
		assert.equal(head.tabs[1].count, 'openHandovers', key)
		assert.ok(
			head.rows.some(
				(row) =>
					row.app === 'keepiq'
					&& row.counts?.some((rule) => rule.as === 'openHandovers'),
			),
			key,
		)
		const en = pageHeadFor(site.portal.pageHeads, { key }, 'en')
		assert.deepEqual(
			en.tabs.map((tab) => tab.label),
			['Overview', 'Access details'],
		)
	}
})

test('Mijn Commonground counts the open handovers on the Toegangsgegevens tab of every environment head', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const keys = [
		'stackiq:clientEnvironments',
		'stackiq:clientMaintenance',
		'keepiq:credentialHandovers',
	]
	const tabsOf = (key) =>
		pageHeadFor(site.portal.pageHeads, { key }, 'nl').tabs.map((tab) => [
			tab.route,
			tab.label,
			tab.count ?? null,
		])
	for (const key of keys) {
		const head = pageHeadFor(site.portal.pageHeads, { key }, 'nl')
		assert.equal(head.tabs[2].label, 'Toegangsgegevens', key)
		assert.equal(head.tabs[2].count, 'openHandovers', key)
		assert.ok(
			head.rows.some(
				(row) =>
					row.app === 'keepiq'
					&& row.collection === 'credentialHandovers'
					&& row.counts?.some(
						(rule) =>
							rule.as === 'openHandovers'
							&& rule.field === 'status'
							&& rule.values.join() === 'sent,shown',
					),
			),
			key,
		)
		// Every environment head draws the same tabs, so the number stays put when the visitor moves between them.
		assert.deepEqual(tabsOf(key), tabsOf(keys[0]), key)
		assert.equal(
			pageHeadFor(site.portal.pageHeads, { key }, 'en').tabs[2].label,
			'Access details',
			key,
		)
		// Two sent handovers and an expired one put 2 on the tab.
		const numbered = countedTabs(head.tabs, {
			head,
			rows: head.rows.map((row) =>
				row.app === 'keepiq'
					? [{ status: 'sent' }, { status: 'sent' }, { status: 'expired' }]
					: [],
			),
		})
		assert.equal(
			numbered.find((one) => one.route === '/mijn/keepiq/credentialHandovers').number,
			'2',
			key,
		)
	}
})

test('a head with only tabs is still a head', () => {
	const head = pageHeadFor(
		{
			'pipelinq:contracts': {
				tabs: [{ route: '/mijn/pipelinq/contracts', label: 'Contract' }],
			},
		},
		{ key: 'pipelinq:contracts' },
		'nl',
	)
	assert.deepEqual(head.tabs, [
		{ route: '/mijn/pipelinq/contracts', label: 'Contract', current: true },
	])
})

test('Mijn commonground.nu draws Facturen and Contract en afspraken under both heads', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	for (const key of ['shillinq:salesInvoices', 'pipelinq:contracts']) {
		const [app, page] = key.split(':')
		const tabs = headTabs(site.portal.pageHeads[key].tabs, 'nl', { key })
		assert.deepEqual(
			tabs.map((tab) => tab.label),
			['Facturen', 'Contract en afspraken'],
		)
		assert.equal(tabs.find((tab) => tab.current).route, `/mijn/${app}/${page}`)
	}
})

test("a tab of a head row keeps the row's own menu item marked", () => {
	const row = [
		{ route: '/mijn/shillinq/salesInvoices', label: 'Facturen' },
		{ route: '/mijn/pipelinq/contracts', label: 'Contract en afspraken' },
	]
	const heads = {
		'shillinq:salesInvoices': { tabs: row },
		'pipelinq:contracts': { tabs: row },
	}
	assert.equal(
		tabRowMenuRoute('/mijn/pipelinq/contracts', heads),
		'/mijn/shillinq/salesInvoices',
	)
	assert.equal(
		tabRowMenuRoute('/mijn/shillinq/salesInvoices', heads),
		'/mijn/shillinq/salesInvoices',
	)
	assert.equal(tabRowMenuRoute('/mijn/tickets', heads), '/mijn/tickets')
	// One tab is no row: nothing to keep marked.
	assert.equal(
		tabRowMenuRoute('/mijn/pipelinq/contracts', {
			x: { tabs: [{ route: '/mijn/pipelinq/contracts', label: 'Contract' }] },
		}),
		'/mijn/pipelinq/contracts',
	)
	assert.equal(
		tabRowMenuRoute('/mijn/pipelinq/contracts', null),
		'/mijn/pipelinq/contracts',
	)
	assert.equal(tabRowMenuRoute('', heads), '')
})

test("a head fills its eyebrow from the visitor's own rows (board conduction/PtEnvironment)", () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const heads = site.portal.pageHeads
	const entry = { key: 'stackiq:clientEnvironments' }
	const environment = [
		{
			host: 'zuiddrecht.conduction.cloud',
			nextcloudVersion: '31.0.4',
			hostingLocation: 'NL',
			hostingParty: 'Procolix',
		},
	]
	const nl = pageHeadFor(heads, entry, 'nl')
	assert.equal(
		filledHead(nl, [environment], 'nl').eyebrow,
		'Omgeving · zuiddrecht.conduction.cloud',
	)
	const en = pageHeadFor(heads, entry, 'en')
	assert.equal(
		filledHead(en, [environment], 'en').eyebrow,
		'Environment · zuiddrecht.conduction.cloud',
	)
	// Without a host the filled eyebrow is empty, so the plain one stays.
	assert.equal(
		filledHead(nl, [[{ nextcloudVersion: '31.0.4' }]], 'nl').eyebrow,
		'',
	)
	assert.equal(nl.eyebrow, 'Omgeving · {organisationName}')
})

test("a head button opens the host the visitor's own row holds (board conduction/PtEnvironment)", () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const head = pageHeadFor(
		site.portal.pageHeads,
		{ key: 'stackiq:clientEnvironments' },
		'nl',
	)
	const button = head.actions.find((one) => one.hostField)
	assert.equal(button.label, 'Open de omgeving')
	assert.equal(
		headHostHref(button, [[{ host: 'zuiddrecht.conduction.cloud' }]]),
		'https://zuiddrecht.conduction.cloud',
	)
	assert.equal(
		headHostHref(button, [[{ host: 'cloud.example.nl:8443' }]]),
		'https://cloud.example.nl:8443',
	)
	assert.equal(
		headHostHref(button, [
			[{ host: 'https://zuiddrecht.conduction.cloud/apps/files' }],
		]),
		'https://zuiddrecht.conduction.cloud/apps/files',
	)
	assert.deepEqual(
		hostHeadButtons(
			[button, { action: 'x', label: 'X' }],
			[[{ host: 'a.nl' }]],
		).map((one) => one.href),
		['https://a.nl', undefined],
	)
	assert.equal(hostHeadButtons([button], [[{ host: 'javascript:x' }]]).length, 0)
	assert.equal(
		drawableHeadButtons({
			actions: hostHeadButtons([button], [[{ host: 'a.nl' }]]),
		}).length,
		1,
	)
	for (const host of [
		'',
		'javascript:alert(1)',
		'http://x.nl',
		'data:text/html,hi',
		'https://user:pw@x.nl',
		'//x.nl',
		'a.nl/path',
		'a b.nl',
		'-a.nl',
	]) {
		assert.equal(headHostHref(button, [[{ host }]]), '', host)
	}
	assert.equal(headHostHref(button, [null]), '')
	assert.equal(
		headHostHref({ hostField: 'bad field' }, [[{ 'bad field': 'a.nl' }]]),
		'',
	)
	const en = pageHeadFor(
		site.portal.pageHeads,
		{ key: 'stackiq:clientEnvironments' },
		'en',
	)
	assert.equal(
		en.actions.find((one) => one.hostField).label,
		'Open the environment',
	)
})

test('a head names how many items a list of the own row holds, spelled (board conduction/PtEnvironment "met zeven apps")', () => {
	const heads = {
		env: {
			filledLede: [
				'Nextcloud {nextcloudVersion} met {appCount} apps van Conduction.',
				'Nextcloud {nextcloudVersion} met de apps van Conduction.',
			],
			rows: [
				{
					app: 'stackiq',
					collection: 'clientEnvironments',
					sizes: [{ field: 'apps', as: 'appCount', spelled: true }],
				},
			],
			translations: {
				en: {
					filledLede: [
						'Nextcloud {nextcloudVersion} with {appCount} apps of Conduction.',
						'Nextcloud {nextcloudVersion} with the apps of Conduction.',
					],
				},
			},
		},
	}
	const apps = ['a', 'b', 'c', 'd', 'e', 'f', 'g']
	const row = { nextcloudVersion: '31.0.4', apps }
	const nl = pageHeadFor(heads, { key: 'env' }, 'nl')
	assert.equal(
		filledHead(nl, [[row]], 'nl').lede,
		'Nextcloud 31.0.4 met zeven apps van Conduction.',
	)
	const en = pageHeadFor(heads, { key: 'env' }, 'en')
	assert.equal(
		filledHead(en, [[row]], 'en').lede,
		'Nextcloud 31.0.4 with seven apps of Conduction.',
	)
	assert.equal(
		filledHead(nl, [[{ nextcloudVersion: '31.0.4', apps: [] }]], 'nl').lede,
		'Nextcloud 31.0.4 met de apps van Conduction.',
	)
	assert.equal(
		filledHead(nl, [[{ nextcloudVersion: '31.0.4', apps: 'x' }]], 'nl').lede,
		'Nextcloud 31.0.4 met de apps van Conduction.',
	)
})

test('a list of one item fills asOne, so the lede reads in the singular (board conduction/PtEnvironment "met één app")', () => {
	const heads = {
		env: {
			filledLede: [
				'Nextcloud {nextcloudVersion} met {appCount} apps van Conduction. {hosted}.',
				'Nextcloud {nextcloudVersion} met {appCount} apps van Conduction.',
				'Nextcloud {nextcloudVersion} met {appOne} app van Conduction.',
				'Nextcloud {nextcloudVersion} met de apps van Conduction.',
			],
			rows: [
				{
					app: 'stackiq',
					collection: 'clientEnvironments',
					sizes: [
						{
							field: 'apps',
							as: 'appCount',
							asOne: 'appOne',
							spelled: true,
						},
					],
				},
			],
		},
	}
	const nl = pageHeadFor(heads, { key: 'env' }, 'nl')
	assert.equal(nl.filledLede.length, 4)
	assert.equal(
		filledHead(nl, [[{ nextcloudVersion: '31.0.4', apps: ['a'] }]], 'nl').lede,
		'Nextcloud 31.0.4 met één app van Conduction.',
	)
	assert.equal(
		filledHead(nl, [[{ nextcloudVersion: '31.0.4', apps: ['a', 'b'] }]], 'nl')
			.lede,
		'Nextcloud 31.0.4 met twee apps van Conduction.',
	)
	const [row] = headRows([
		{
			app: 'stackiq',
			collection: 'clientEnvironments',
			sizes: [
				{ field: 'apps', as: 'appCount', asOne: ' appOne ' },
				{ field: 'apps', as: 'other', asOne: 'bad one' },
			],
		},
	])
	assert.deepEqual(row.sizes, [
		{ field: 'apps', as: 'appCount', spelled: false, asOne: 'appOne' },
		{ field: 'apps', as: 'other', spelled: false },
	])
})

test('a size is a word up to twelve when spelled, else digits', () => {
	assert.equal(sizeWord(1, { spelled: true, locale: 'nl' }), 'één')
	assert.equal(sizeWord(12, { spelled: true, locale: 'en' }), 'twelve')
	assert.equal(sizeWord(13, { spelled: true, locale: 'nl' }), '13')
	assert.equal(sizeWord(7, { spelled: false, locale: 'nl' }), '7')
	assert.equal(sizeWord(7, { spelled: true, locale: 'fr' }), '7')
	assert.equal(sizeWord(7, { spelled: true, locale: 'en-GB' }), 'seven')
})

test('a size rule without a field or as is left out, at most three are kept', () => {
	const [row] = headRows([
		{
			app: 'stackiq',
			collection: 'clientEnvironments',
			sizes: [
				{ field: 'apps' },
				{ field: 'bad field', as: 'b' },
				'no rule',
				{ field: ' apps ', as: 'c', spelled: true },
				{ field: 'apps', as: 'd', spelled: 'yes' },
				{ field: 'apps', as: 'e' },
				{ field: 'apps', as: 'f' },
			],
		},
	])
	assert.deepEqual(row.sizes, [
		{ field: 'apps', as: 'c', spelled: true },
		{ field: 'apps', as: 'd', spelled: false },
		{ field: 'apps', as: 'e', spelled: false },
	])
	assert.equal(
		headRows([
			{ app: 'stackiq', collection: 'clientEnvironments', sizes: 'all' },
		])[0].sizes,
		undefined,
	)
})

test('mijn-conduction counts the apps of the environment in its lede', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const head = site.portal.pageHeads['stackiq:clientEnvironments']
	assert.deepEqual(head.rows[0].sizes, [
		{ field: 'apps', as: 'appCount', asOne: 'appOne', spelled: true },
	])
	assert.match(head.filledLede[0], /met \{appCount\} apps van Conduction/)
	assert.match(head.filledLede[1], /met \{appOne\} app van Conduction/)
	assert.match(
		head.translations.en.filledLede[0],
		/with \{appCount\} apps of Conduction/,
	)
	assert.match(
		head.translations.en.filledLede[1],
		/with \{appOne\} app of Conduction/,
	)
	assert.ok(head.filledLede.length <= 4)
})
