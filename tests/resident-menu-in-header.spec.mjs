#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// resident-menu-in-header.spec.mjs: a portal may draw the resident menu in the
// header bar (`residentMenu.inHeader`, board rijkshuisstijl/PtHeader): each
// group one entry named by its title, a one-item group keeps its count, a
// larger group opens its items; the side column then stays empty.
//
// Usage:
//   node --test tests/resident-menu-in-header.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	badgeRows,
	descriptionOf,
	residentBarMenu,
	summaryOf,
	withDescriptions,
	withPortalBadges,
	withSummaries,
} from '../src/site/lib/residentMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (...parts) => readFileSync(join(ROOT, ...parts), 'utf8')

function item(key, name, link, extra = {}) {
	return {
		key,
		name,
		link,
		href: `/apps/portaliq${link}`,
		...extra,
	}
}

const GROUPS = [
	{
		key: 'g1',
		title: 'Overzicht',
		items: [item('overview', 'Mijn overzicht', '/mijn')],
	},
	{
		key: 'g2',
		title: 'Berichtenbox',
		items: [
			item('inbox', 'Berichten', '/mijn/berichten', {
				badge: '2',
				badgeLabel: '2 nieuw',
			}),
		],
	},
	{
		key: 'g3',
		title: 'Lopende zaken',
		items: [
			item('cases', 'Mijn zaken', '/mijn/zaken'),
			item('tasks', 'Mijn taken', '/mijn/taken', { badge: '1' }),
		],
	},
	{ key: 'g4', title: 'Leeg', items: [] },
]

test('each group is one bar entry named by its title', () => {
	const bar = residentBarMenu(GROUPS, 'MijnOverheid')
	assert.equal(bar.title, 'MijnOverheid')
	assert.deepEqual(
		bar.items.map((entry) => entry.name),
		['Overzicht', 'Berichtenbox', 'Lopende zaken'],
	)
	assert.equal(bar.items[0].link, '/mijn')
	assert.equal(bar.items[0].href, '/apps/portaliq/mijn')
})

test('a one-item group keeps its count, beside Berichtenbox', () => {
	const inbox = residentBarMenu(GROUPS, 'x').items[1]
	assert.equal(inbox.badge, '2')
	assert.equal(inbox.badgeLabel, '2 nieuw')
	assert.equal(inbox.items, undefined)
})

test('a larger group leads to its first item and opens the rest', () => {
	const cases = residentBarMenu(GROUPS, 'x').items[2]
	assert.equal(cases.link, '/mijn/zaken')
	assert.deepEqual(
		cases.items.map((child) => child.name),
		['Mijn zaken', 'Mijn taken'],
	)
	// Each item keeps its own count in the dropdown.
	assert.equal(cases.items[0].badge, undefined)
	assert.equal(cases.items[1].badge, '1')
})

test('a larger group title carries the sum of its items counts (board conduction/PtHeader)', () => {
	const one = residentBarMenu(GROUPS, 'x').items[2]
	assert.equal(one.badge, '1')
	assert.equal(
		one.badgeLabel,
		'1',
		'one counted item reads its own label, here none',
	)
	const [tickets] = residentBarMenu(
		[
			{
				key: 't',
				title: 'Tickets',
				items: [
					item('a', 'Tickets', '/mijn/a', {
						badge: '3',
						badgeLabel: '3 open',
					}),
					item('b', 'Aanvragen', '/mijn/b', {
						badge: '2',
						badgeLabel: '2 open',
					}),
					item('c', 'Nieuw', '/aanvragen'),
				],
			},
		],
		'x',
	).items
	assert.equal(tickets.badge, '5')
	assert.equal(tickets.badgeLabel, '5')
	const [quiet] = residentBarMenu(
		[
			{
				key: 'q',
				title: 'Documenten',
				items: [item('a', 'A', '/a'), item('b', 'B', '/b')],
			},
		],
		'x',
	).items
	assert.equal(quiet.badge, undefined, 'no counted item, no count on the title')
})

test('a portal counts a contributed page its app gives no count (residentMenu.badges)', () => {
	const contributions = [
		{
			app: 'pipelinq',
			pages: [
				{ id: 'organisationRequests', route: '/tickets' },
				{ id: 'contracts', route: '/contracten' },
				{ id: 'owned', badge: { collection: 'own' } },
			],
			collections: [{ id: 'clientRequests' }, { id: 'own' }],
		},
		{ app: 'shillinq', pages: [{ id: 'organisationRequests' }] },
	]
	const badges = {
		'pipelinq:organisationRequests': {
			collection: 'clientRequests',
			where: { status: ['open', 'awaiting_customer'] },
		},
		'pipelinq:owned': { collection: 'clientRequests' },
		'pipelinq:contracts': { where: { status: ['open'] } },
	}
	const out = withPortalBadges(contributions, badges)
	assert.deepEqual(out[0].pages[0].badge, badges['pipelinq:organisationRequests'])
	assert.notEqual(
		out[0].pages[0].badge,
		badges['pipelinq:organisationRequests'],
		'a copy',
	)
	assert.equal(out[0].pages[1].badge, undefined, 'no collection, no count')
	assert.deepEqual(
		out[0].pages[2].badge,
		{ collection: 'own' },
		'the app badge wins',
	)
	assert.equal(
		out[1],
		contributions[1],
		'another app with the same page id is untouched',
	)
	assert.equal(
		contributions[0].pages[0].badge,
		undefined,
		'the input is not changed',
	)
	assert.equal(withPortalBadges(contributions, null), contributions)
	assert.equal(withPortalBadges(null, badges), null)

	// The counted rows, as the menu reads them.
	const entry = { contribution: { app: 'pipelinq' }, page: out[0].pages[0] }
	const rows = {
		'pipelinq:clientRequests': [
			{ status: 'open' },
			{ status: 'awaiting_customer' },
			{ status: 'resolved' },
		],
	}
	assert.equal(badgeRows(entry, rows).length, 2)
})

test('both client portals count the open tickets beside Tickets', () => {
	for (const site of ['mijn-conduction', 'mijn-commonground']) {
		const config = JSON.parse(read('lib/Settings/sites', `${site}.json`))
		const badge =
			config.portal.residentMenu.badges['pipelinq:organisationRequests']
		assert.equal(badge.collection, 'clientRequests', site)
		assert.deepEqual(
			badge.where.status,
			['new', 'open', 'in_progress', 'awaiting_customer'],
			site,
		)
	}
})

test('the shell applies the portal counts to the menu and to the rows it loads', () => {
	const app = read('src/site/App.vue')
	assert.equal(
		app.match(
			/withPortalBadges\(\n\t+(this\.account\.contributions\.contributions|contributions\?\.contributions),\n\t+this\.site\?\.residentMenu\?\.badges,/g,
		)?.length,
		2,
	)
	const menu = read('src/site/components/SiteMenu.vue')
	assert.match(menu, /v-if="child\.badge"/)
})

test('no groups, no bar menu', () => {
	assert.equal(residentBarMenu([], 'x'), null)
	assert.equal(residentBarMenu(null, 'x'), null)
})

test('the shell puts the bar menu in the header and empties the side column', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /site\?\.residentMenu\?\.inHeader === true/)
	assert.match(
		app,
		/if \(this\.residentMenuInHeader\) \{\n\t+return \[\]\n\t+\}\n\t+const lib = this\.residentMenuLib\n\t+if \(!lib \|\| !lib\.showsResidentMenu/,
	)
	assert.match(
		app,
		/ownBarMenu\(\) \{\n\t+const lib = this\.residentMenuInHeader \? this\.residentMenuLib : null\n\t+if \(!lib\) \{\n\t+return null/,
	)
})

test('Mijn Lindenmark draws its resident menu and the chooser in the bar', () => {
	const portal = JSON.parse(read('lib/Settings/sites/mijn-lindenmark.json')).portal
	assert.equal(portal.residentMenu.inHeader, true)
	assert.equal(portal.residentMenu.actingForInHeader, true)
})

test('MijnOverheid (voorbeeld) draws its resident menu in the bar', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const portal = site.portal || site
	assert.equal(portal.residentMenu.inHeader, true)
	// The acting-for chooser too, beside Esther's name (board rijkshuisstijl/PtOverview).
	assert.equal(portal.residentMenu.actingForInHeader, true)
})

test('the shell puts the acting-for chooser in the header and the overview leaves its bar out', () => {
	const app = read('src/site/App.vue')
	assert.match(
		app,
		/site\?\.residentMenu\?\.actingForInHeader === true\n\t+&& Boolean\(this\.session\)/,
	)
	assert.match(
		app,
		/<template v-if="actingForInHeader" #account>\n\t+<ActingForBar\n\t+compact/,
	)
	// A designed header draws the chooser too, with or without a utility line
	// (board frankendesk/PtHeader), not only the plain one.
	const header = read('src/site/components/BrandHeader.vue')
	assert.equal(
		header.match(/<slot v-if="session" name="account" \/>\n\t+<HeaderTools/g)
			?.length,
		2,
	)
	const area = read('src/site/components/AccountArea.vue')
	assert.match(area, /<ActingForBar\n\t+v-if="isHome && !actingForInHeader"/)
	assert.match(area, /this\.portal\?\.residentMenu\?\.actingForInHeader === true/)
})

test('the overview marks only its own page, not the pages below it', () => {
	const [overview, inbox] = residentBarMenu(GROUPS, 'x').items
	assert.equal(overview.exact, true)
	assert.equal(inbox.exact, undefined)
	assert.match(
		read('src/site/components/SiteMenu.vue'),
		/exact && current !== 'page' \? undefined : current/,
	)
})

test('a counted bar item draws its count beside its name, on one row', () => {
	const menu = readFileSync(
		join(ROOT, 'src', 'site', 'components', 'SiteMenu.vue'),
		'utf8',
	)
	// Both the bar item and a dropdown child mark themselves when they carry a count.
	assert.equal(
		(menu.match(/'pq-menu__link--counted': (item|child)\.badge/g) || []).length,
		2,
	)
	const rule = menu.match(/\.pq-menu__link--counted \{([^}]*)\}/)
	assert.ok(rule, 'the counted link has its own rule')
	assert.match(rule[1], /display: flex;/)
	assert.match(rule[1], /align-items: center;/)
})

test("a dropdown item carries the portal's one-line description in the page language (PtChrome)", () => {
	const describe = {
		locale: 'en-GB',
		descriptions: {
			cases: { nl: 'Je lopende zaken', en: 'Your open cases' },
			'/mijn/taken': { nl: 'Wat je nog moet doen' },
		},
	}
	const menu = withDescriptions(residentBarMenu(GROUPS, 'Mijn omgeving'), describe)
	const group = menu.items.find((entry) => Array.isArray(entry.items))
	const [cases, tasks] = group.items
	assert.equal(cases.description, 'Your open cases')
	// No English text for tasks: no description rather than another language.
	assert.equal(Object.hasOwn(tasks, 'description'), false)
	assert.equal(
		descriptionOf(
			{ key: 'x', link: '/mijn/taken' },
			{ ...describe, locale: 'nl' },
		),
		'Wat je nog moet doen',
	)
	assert.equal(descriptionOf({ key: 'cases' }, null), '')
	// Without descriptions the menu is as before.
	assert.deepEqual(
		residentBarMenu(GROUPS, 'Mijn omgeving'),
		withDescriptions(residentBarMenu(GROUPS, 'Mijn omgeving'), {
			descriptions: {},
		}),
	)
})

test("the dropdown draws the description under the child's name", () => {
	const vue = read('src', 'site', 'components', 'SiteMenu.vue')
	assert.match(
		vue,
		/v-if="child\.description"[\s\S]*data-testid="site-menu-description"/,
	)
	const app = read('src', 'site', 'App.vue')
	assert.match(app, /descriptions: menu\.descriptions/)
})

test('mijn-conduction describes its Tickets dropdown in nl and en', () => {
	const site = JSON.parse(read('lib', 'Settings', 'sites', 'mijn-conduction.json'))
	const descriptions = site.portal.residentMenu.descriptions
	for (const name of ['pipelinq:organisationRequests', '/aanvragen']) {
		assert.ok(descriptions[name].nl, name)
		assert.ok(descriptions[name].en, name)
	}
})

test('a dropdown carries the portal summary line of its counted item (PtChrome)', () => {
	const groups = [
		{
			key: 'g1',
			title: 'Tickets',
			items: [
				item('pipelinq:organisationRequests', 'Tickets', '/mijn/tickets'),
				item('/aanvragen', 'Aanvragen', '/aanvragen'),
			],
		},
	]
	const describe = {
		locale: 'en-GB',
		badges: {
			'pipelinq:organisationRequests': {
				collection: 'clientRequests',
				where: { status: ['open', 'awaiting_customer'] },
			},
		},
		summaries: {
			'pipelinq:organisationRequests': {
				counts: { waiting: { status: ['awaiting_customer'] } },
				texts: {
					nl: '{count} open, {waiting} wachten op jou',
					en: '{count} open, {waiting} waiting for you {other}',
				},
			},
		},
		recordRows: {
			'pipelinq:clientRequests': [
				{ status: 'open' },
				{ status: 'open' },
				{ status: 'awaiting_customer' },
				{ status: 'resolved' },
			],
		},
	}
	const [tickets] = withSummaries(residentBarMenu(groups, 'Mijn omgeving'), {
		...describe,
	}).items
	assert.equal(tickets.summary, '3 open, 1 waiting for you {other}')
	assert.equal(
		summaryOf(groups[0].items, { ...describe, locale: 'nl' }),
		'3 open, 1 wachten op jou',
	)
	// Nothing counted, no other language, or no summaries: no line.
	assert.equal(summaryOf(groups[0].items, { ...describe, recordRows: {} }), '')
	assert.equal(summaryOf(groups[0].items, { ...describe, locale: 'de' }), '')
	assert.equal(summaryOf(groups[0].items, null), '')
	assert.equal(
		Object.hasOwn(
			withSummaries(residentBarMenu(groups, 'Mijn omgeving'), {
				...describe,
				summaries: {},
			}).items[0],
			'summary',
		),
		false,
	)
})

test('a summary text with a singular and a plural form follows the count it names', () => {
	const groups = [
		{
			key: 'g1',
			title: 'Tickets',
			items: [item('pipelinq:organisationRequests', 'Tickets', '/mijn/tickets')],
		},
	]
	const describeWith = (statuses, texts) => ({
		locale: 'nl',
		badges: {
			'pipelinq:organisationRequests': {
				collection: 'clientRequests',
				where: { status: ['open', 'awaiting_customer'] },
			},
		},
		summaries: {
			'pipelinq:organisationRequests': {
				counts: { waiting: { status: ['awaiting_customer'] } },
				texts,
			},
		},
		recordRows: {
			'pipelinq:clientRequests': statuses.map((status) => ({ status })),
		},
	})
	const plural = {
		nl: {
			by: 'waiting',
			one: '{count} open, waarvan {waiting} wacht op jou',
			other: '{count} open, waarvan {waiting} wachten op jou',
		},
	}
	assert.equal(
		summaryOf(groups[0].items, describeWith(['open', 'open', 'awaiting_customer'], plural)),
		'3 open, waarvan 1 wacht op jou',
	)
	assert.equal(
		summaryOf(groups[0].items, describeWith(['open', 'awaiting_customer', 'awaiting_customer'], plural)),
		'3 open, waarvan 2 wachten op jou',
	)
	// Without `by` the counted rows decide.
	const byCount = { nl: { one: '{count} ticket', other: '{count} tickets' } }
	assert.equal(summaryOf(groups[0].items, describeWith(['open'], byCount)), '1 ticket')
	assert.equal(summaryOf(groups[0].items, describeWith(['open', 'open'], byCount)), '2 tickets')
	// A plain string reads as before.
	assert.equal(
		summaryOf(groups[0].items, describeWith(['open'], { nl: '{count} open' })),
		'1 open',
	)
})

test('a summary with placement item stands under its own item, not at the foot (PtChrome)', () => {
	const groups = [
		{
			key: 'g1',
			title: 'Tickets',
			items: [
				item('pipelinq:organisationRequests', 'Mijn tickets', '/mijn/tickets'),
				item('/aanvragen', 'Aanvragen', '/aanvragen'),
			],
		},
	]
	const describe = {
		locale: 'nl',
		badges: { 'pipelinq:organisationRequests': { collection: 'clientRequests', where: { status: ['open', 'awaiting_customer'] } } },
		summaries: {
			'pipelinq:organisationRequests': {
				placement: 'item',
				counts: { waiting: { status: ['awaiting_customer'] } },
				texts: { nl: '{count} open, waarvan {waiting} wacht op jou' },
			},
		},
		recordRows: { 'pipelinq:clientRequests': [{ status: 'open' }, { status: 'open' }, { status: 'awaiting_customer' }] },
	}
	const described = withDescriptions(residentBarMenu(groups, 'Mijn omgeving'), {
		locale: 'nl',
		descriptions: { 'pipelinq:organisationRequests': { nl: 'Je meldingen volgen' } },
	})
	const [tickets] = withSummaries(described, describe).items
	assert.equal(Object.hasOwn(tickets, 'summary'), false, 'no line at the foot')
	const first = tickets.items.find((one) => one.key === 'pipelinq:organisationRequests')
	assert.equal(first.description, '3 open, waarvan 1 wacht op jou')
	assert.equal(tickets.items.find((one) => one.key === '/aanvragen').description, undefined)
	// Nothing counted: the item keeps its own description.
	const [quiet] = withSummaries(described, { ...describe, recordRows: {} }).items
	assert.equal(quiet.items.find((one) => one.key === 'pipelinq:organisationRequests').description, 'Je meldingen volgen')
})

test('the dropdown draws the summary line and mijn-conduction declares it', () => {
	const vue = read('src', 'site', 'components', 'SiteMenu.vue')
	assert.match(vue, /v-if="item\.summary"[\s\S]*data-testid="site-menu-summary"/)
	const app = read('src', 'site', 'App.vue')
	assert.match(app, /summaries: menu\.summaries/)
	const site = JSON.parse(read('lib', 'Settings', 'sites', 'mijn-conduction.json'))
	const summary =
		site.portal.residentMenu.summaries['pipelinq:organisationRequests']
	assert.ok(site.portal.residentMenu.badges['pipelinq:organisationRequests'])
	assert.equal(summary.texts.nl.by, 'waiting')
	assert.match(summary.texts.nl.one, /\{count\}.*waarvan \{waiting\} wacht op jou/)
	assert.match(summary.texts.nl.other, /\{count\}.*waarvan \{waiting\} wachten op jou/)
	assert.match(summary.texts.en.one, /\{count\}.*\{waiting\}/)
	assert.match(summary.texts.en.other, /\{count\}.*\{waiting\}/)
	assert.deepEqual(summary.counts.waiting, { status: ['awaiting_customer'] })
})
