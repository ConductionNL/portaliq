// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The overview inbox by sender (board conduction/PtHome "Berichten"): each
// message as the sender's initials in a mark, the sender and the day, the
// subject and the first line of the text, the whole row opening the message.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-overview-inbox-may-list-its-messages-by-sender

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { senderInitials } from '../src/site/components/mijn/rows.js'
import { instance } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const InboxBlock = await loadSfc('src/site/components/mijn/InboxBlock.vue')
const ContributionPage = await loadSfc(
	'src/site/pages/collections/ContributionPage.vue',
)
const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

/** Monday 21 December 2026. */
const TODAY = new Date(2026, 11, 21, 12, 0, 0)

const MESSAGES = [
	{
		id: 'm1',
		subject: 'Plan voor de upgrade naar Nextcloud 32',
		senderRole: 'Noor de Vries',
		body: '<p>Hoi Fatima, hierbij het draaiboek voor 18 december.</p>',
		receivedAt: '2026-12-21T09:10:00',
		read: false,
	},
	{
		id: 'm2',
		subject: 'Kwartaalgesprek Q1 2027',
		senderRole: 'Fenna Smit',
		body: 'Zullen we het kwartaalgesprek in januari plannen?',
		receivedAt: '2026-12-09T10:00:00',
		read: true,
	},
]

test('initials are the first letters of the first and the last word', () => {
	assert.equal(senderInitials('Noor de Vries'), 'NV')
	assert.equal(senderInitials('Conduction support'), 'CS')
	assert.equal(senderInitials('  fenna   smit '), 'FS')
	assert.equal(senderInitials('Gemeente'), 'G')
	assert.equal(senderInitials('(Zoë) van Dijk-Smit'), 'ZD')
	assert.equal(senderInitials(''), '')
	assert.equal(senderInitials(null), '')
})

test('display senders draws a row per message by its sender, unread first in weight', async () => {
	const html = await renderComponent(InboxBlock, {
		block: { type: 'inbox', display: 'senders', label: 'Berichten' },
		initialMessages: MESSAGES,
		locale: 'nl',
		today: TODAY,
	})
	// "Alle berichten" stands beside the heading, as in the plain list.
	assert.match(html, /data-testid="mijn-inbox-all"[^>]*>Alle berichten</)
	assert.equal(
		(html.match(/data-testid="mijn-inbox-sender-row"/g) || []).length,
		2,
	)
	assert.match(
		html,
		/pq-inbox-block__sender-mark" aria-hidden="true">NV<[\s\S]*?>Noor de Vries<[\s\S]*?pq-inbox-block__sender-day">vandaag</,
	)
	assert.match(html, /aria-hidden="true">FS</)
	// The first line of the text, without markup.
	assert.match(
		html,
		/mijn-inbox-sender-preview">Hoi Fatima, hierbij het draaiboek voor 18 december\.</,
	)
	// Only the unread row carries the unread class and its spoken "Nieuw".
	assert.equal(
		(html.match(/pq-inbox-block__sender-link--unread/g) || []).length,
		1,
	)
	assert.equal((html.match(/class="sr-only">/g) || []).length, 1)
	assert.doesNotMatch(html, /denhaag-action|pq-inbox-block__plain-row/)
})

test('without display senders the block keeps its own rows', async () => {
	const html = await renderComponent(InboxBlock, {
		block: { type: 'inbox', label: 'Berichten' },
		initialMessages: MESSAGES,
		locale: 'nl',
		today: TODAY,
	})
	assert.doesNotMatch(html, /mijn-inbox-sender-row/)
})

test('mijn-conduction lists its messages by sender in hexagons', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const inbox = site.portal.overview.find((block) => block.type === 'inbox')
	assert.equal(inbox.display, 'senders')
	assert.equal(inbox.limit, 3)
	assert.equal(
		site.portal.tokens['--nldesign-website-inbox-sender-mark-clip-path'],
		'polygon(50% 0, 100% 25%, 100% 75%, 50% 100%, 0 75%, 0 25%)',
	)
	assert.equal(
		site.portal.tokens['--nldesign-website-inbox-sender-mark-background'],
		'#21468b',
	)
	assert.equal(
		site.portal.tokens['--nldesign-website-inbox-sender-mark-read-background'],
		'#dce3f0',
	)
})

// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-link-to-its-page-beside-its-heading
test('a table links to its page beside its heading only when the visitor is offered it', () => {
	const nav = [
		{
			key: 'pipelinq:organisationRequests',
			contribution: { app: 'pipelinq' },
			page: { id: 'organisationRequests' },
		},
	]
	const block = {
		type: 'collection',
		app: 'pipelinq',
		headLink: { label: 'Alle tickets', page: 'organisationRequests' },
	}
	const page = instance(ContributionPage, { nav, t: null, locale: 'nl' })
	const link = page.tableHeadLinkOf({ block })
	assert.equal(link.label, 'Alle tickets')
	assert.match(link.href, /organisationRequests/)
	const elsewhere = instance(ContributionPage, { nav: [], t: null, locale: 'nl' })
	assert.equal(elsewhere.tableHeadLinkOf({ block }), null)
	assert.equal(page.tableHeadLinkOf({ block: { ...block, headLink: null } }), null)
	// A plain click stays in the site; a click with a modifier is the browser's.
	let prevented = false
	const plain = { button: 0, preventDefault: () => (prevented = true) }
	page.followTableHeadLink(plain, link)
	assert.equal(prevented, true)
	assert.deepEqual(page.emitted, [['navigate', link.route]])
	page.followTableHeadLink({ button: 0, metaKey: true, preventDefault() {} }, link)
	assert.equal(page.emitted.length, 1)
})

test('mijn-conduction links "Open tickets" to the tickets page', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const tickets = site.portal.overview.find(
		(block) => block.collection === 'clientRequests',
	)
	assert.deepEqual(tickets.headLink, {
		label: 'Alle tickets',
		page: 'organisationRequests',
	})
	assert.equal(site.portal.texts.en['Alle tickets'], 'All tickets')
	const vue = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(vue, /data-testid="contribution-page-table-head-link"/)
})

test('mijn-commonground links "Open tickets" to the tickets page (board commonground/PtStart)', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const tickets = site.portal.overview.find(
		(block) => block.collection === 'clientRequests',
	)
	assert.deepEqual(tickets.headLink, {
		label: 'Alle tickets',
		page: 'organisationRequests',
	})
	assert.equal(site.portal.texts.en['Alle tickets'], 'All tickets')
	const health = site.portal.overview.find(
		(block) => block.collection === 'clientEnvironmentChecks',
	)
	assert.deepEqual(health.headLink, {
		label: 'Naar de omgeving',
		page: 'clientEnvironments',
	})
	assert.equal(site.portal.texts.en['Naar de omgeving'], 'Go to your environment')
	assert.match(
		JSON.stringify(site),
		/"pipelinq:organisationRequests"/,
		'the tickets page the link opens is part of the site',
	)
})

test('every head link reads the shared head-link tokens; mijn-commonground sets them as its board draws them', () => {
	for (const file of [
		'src/site/pages/collections/ContributionPage.vue',
		'src/site/widgets/WidgetHeading.vue',
		'src/site/components/mijn/DateRows.vue',
		'src/site/widgets/nlOwnApps/NlOwnApps.vue',
		'src/site/components/mijn/InboxBlock.vue',
	]) {
		const vue = read(file)
		for (const token of ['font-size', 'font-weight', 'text-decoration']) {
			assert.match(
				vue,
				new RegExp(`--nldesign-website-head-link-${token}`),
				`${file} reads --nldesign-website-head-link-${token}`,
			)
		}
	}
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	assert.deepEqual(
		{
			size: site.portal.tokens['--nldesign-website-head-link-font-size'],
			weight: site.portal.tokens['--nldesign-website-head-link-font-weight'],
			line: site.portal.tokens['--nldesign-website-head-link-text-decoration'],
		},
		{ size: '0.875rem', weight: '600', line: 'none' },
	)
})

test('mijn-conduction draws its head links and card rules as board conduction/PtHome does', () => {
	// PtHome: "Alles over je omgeving" and "Alle berichten" are 14px, weight 600,
	// not underlined (.cn-more); a card's rules are the card border #b6c2dd,
	// not the ink colour the rule falls back to without a token.
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const tokens = site.portal.tokens
	assert.deepEqual(
		{
			size: tokens['--nldesign-website-head-link-font-size'],
			weight: tokens['--nldesign-website-head-link-font-weight'],
			line: tokens['--nldesign-website-head-link-text-decoration'],
			rule: tokens['--nldesign-website-record-pairs-rule-color'],
		},
		{ size: '0.875rem', weight: '600', line: 'none', rule: '#b6c2dd' },
	)
	assert.equal(
		tokens['--nldesign-website-record-pairs-rule-color'],
		tokens['--nldesign-website-account-figure-border-color'],
		'the rules match the border of the figure cards above them',
	)
})
