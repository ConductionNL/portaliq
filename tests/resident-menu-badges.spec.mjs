#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// resident-menu-badges.spec.mjs: the resident menu as the school designs draw
// it (resident-menu-badges-and-cards): a per-record page in a group lists each
// row with its subtitle, a page may count the rows of a collection, the phone
// button carries the total, and the menu may open with whom the resident acts for.
//
// Usage:
//   node --test tests/resident-menu-badges.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { buildNav } from '../src/shared/portalNav.js'
import {
	badgeRows,
	groupTitleIn,
	loadPerRecordRows,
	openTaskCount,
	residentMenuGroups,
} from '../src/site/lib/residentMenu.js'
import { t } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const ResidentMenu = await loadSfc('src/site/components/ResidentMenu.vue')
const href = (route) => `?route=${route}`

const LEARNIQ = {
	app: 'learniq',
	label: 'Learniq',
	collections: [
		{ id: 'parentChildren', register: 'learniq', schema: 'learner' },
		{ id: 'conferenceTasks', register: 'learniq', schema: 'task' },
	],
	pages: [
		{
			id: 'child',
			label: 'Mijn kind',
			group: 'Mijn kinderen',
			records: {
				collection: 'parentChildren',
				titleFields: ['givenName'],
				subtitleFields: ['cohortName', 'teacherName'],
			},
			perRecord: 'parentChildren',
			blocks: [{ type: 'richText', markdown: 'x' }],
		},
		{
			id: 'conferences',
			label: 'Oudergesprekken',
			group: 'Regelen',
			badge: { collection: 'conferenceTasks', label: '{count} te plannen' },
			blocks: [{ type: 'collection', collection: 'conferenceTasks' }],
		},
	],
}

const ROWS = {
	'learniq:parentChildren': [
		{
			id: 'vera',
			givenName: 'Vera',
			cohortName: 'Groep 7',
			teacherName: 'Meester Daan',
		},
		{ id: 'sami', givenName: 'Sami', cohortName: 'Groep 4' },
	],
	'learniq:conferenceTasks': [{ id: 't1' }],
}

test('a per-record page in a group lists each row as an item with its subtitle', () => {
	const groups = residentMenuGroups(buildNav([LEARNIQ], t, {}), { t, unread: 0, hrefFor: href, recordRows: ROWS })
	const children = groups.find((group) => group.title === 'Mijn kinderen')
	assert.ok(children, 'one group named after the page group')
	assert.deepEqual(
		children.items.map((item) => [item.name, item.subline]),
		[
			['Vera', 'Groep 7 · Meester Daan'],
			['Sami', 'Groep 4'],
		],
	)
	assert.match(children.items[0].link, /\/vera$/)
	assert.equal(
		groups.some((group) => group.title === 'Vera'),
		false,
		'no group per row',
	)
})

test('without a group a per-record page keeps a group per row, as before', () => {
	const plain = structuredClone(LEARNIQ)
	delete plain.pages[0].group
	const groups = residentMenuGroups(buildNav([plain], t, {}), { t, unread: 0, hrefFor: href, recordRows: ROWS })
	assert.ok(groups.some((group) => group.title === 'Vera'))
	assert.equal(
		groups.find((group) => group.title === 'Vera').items[0].subline,
		undefined,
	)
})

test('a page counts the rows of the collection its badge names, once they are known', () => {
	const counted = residentMenuGroups(buildNav([LEARNIQ], t, {}), { t, unread: 0, hrefFor: href, recordRows: ROWS })
	const item = counted
		.flatMap((group) => group.items)
		.find((entry) => entry.name === 'Oudergesprekken')
	assert.equal(item.badge, '1')
	assert.equal(item.badgeLabel, '1 te plannen')

	const unknown = residentMenuGroups(buildNav([LEARNIQ], t, {}), { t, unread: 0, hrefFor: href, recordRows: {} })
	const none = unknown
		.flatMap((group) => group.items)
		.find((entry) => entry.name === 'Oudergesprekken')
	assert.equal(none.badge, undefined)
})

test('a portal layout places a per-record page with all its rows, in the board order (wilgenboom/MijnMenu)', () => {
	const layout = [
		{ title: 'Mijn Wilgenboom', items: ['overview', 'inbox'] },
		{ title: 'Mijn kinderen', items: ['learniq:child'] },
		{ title: 'Regelen', items: ['learniq:conferences'] },
		{ title: 'Van school', items: ['news'] },
	]
	const groups = residentMenuGroups(buildNav([LEARNIQ], t, {}), { t, unread: 0, hrefFor: href, recordRows: ROWS, layout })
	assert.deepEqual(
		groups.slice(0, 3).map((group) => group.title),
		['Mijn Wilgenboom', 'Mijn kinderen', 'Regelen'],
	)
	const children = groups[1].items
	assert.deepEqual(
		children.map((item) => [item.name, item.subline]),
		[
			['Vera', 'Groep 7 · Meester Daan'],
			['Sami', 'Groep 4'],
		],
	)
	assert.equal(
		groups.filter((group) => group.title === 'Mijn kinderen').length,
		1,
		'the rows are not listed a second time',
	)
	assert.equal(groups[2].items[0].badgeLabel, '1 te plannen', 'a laid-out item keeps its count')
})

test('the badge collection is loaded with the per-record ones', async () => {
	const asked = []
	const api = {
		fetchCollection: async (collection) => {
			asked.push(collection.id)
			return []
		},
	}
	await loadPerRecordRows([LEARNIQ], api)
	assert.deepEqual(asked.sort(), ['conferenceTasks', 'parentChildren'])
})

test('the menu renders sublines, the organisation card and the total on the phone button', async () => {
	// Two unread messages and one conference to plan: three new.
	const groups = residentMenuGroups(buildNav([LEARNIQ], t, {}), { t, unread: 2, hrefFor: href, recordRows: ROWS })
	const html = await renderComponent(ResidentMenu, {
		groups,
		showLabel: 'Mijn Wilgenboom',
		newLabel: '{count} nieuw',
		card: { label: 'U regelt het voor', title: 'Jansen Installatietechniek BV' },
	})
	assert.match(
		html,
		/data-testid="site-resident-menu-subline">Groep 7 · Meester Daan</,
	)
	assert.match(
		html,
		/data-testid="site-resident-menu-card"[\s\S]*U regelt het voor[\s\S]*Jansen Installatietechniek BV/,
	)
	assert.match(
		html,
		/Mijn Wilgenboom[\s\S]*data-testid="site-resident-menu-toggle-badge">\s*3 nieuw/,
	)
	const bare = await renderComponent(ResidentMenu, { groups: [] })
	assert.equal(bare.includes('site-resident-menu-card'), false)
	assert.equal(bare.includes('site-resident-menu-toggle-badge'), false)
})

test('"My tasks" counts the resident\'s open tasks the way the inbox counts unread messages', () => {
	const nav = buildNav([], t, { tasks: true })
	const tasksItem = (groups) => groups.flatMap((group) => group.items).find((entry) => entry.key === '__tasks__')

	const counted = tasksItem(residentMenuGroups(nav, { t, unread: 0, hrefFor: href, recordRows: {}, layout: null, leaveOut: null, openTasks: 3 }))
	assert.equal(counted.badge, '3')
	assert.equal(counted.badgeLabel, '3 open')

	assert.equal(tasksItem(residentMenuGroups(nav, { t, unread: 0, hrefFor: href, recordRows: {}, layout: null, leaveOut: null, openTasks: 0 })).badge, undefined, 'no count at 0')
	assert.equal(tasksItem(residentMenuGroups(nav, { t, unread: 0, hrefFor: href, recordRows: {} })).badge, undefined, 'no count before the tasks are known')

	const laidOut = residentMenuGroups(nav, { t, unread: 0, hrefFor: href, recordRows: {}, layout: [{ title: 'Zaken en taken', items: ['tasks'] }], leaveOut: null, openTasks: 2 })
	assert.equal(tasksItem(laidOut).badge, '2', 'the portal\'s own groups keep the count')
})

test('the MijnOverheid (voorbeeld) menu groups read in English with English chosen and in Dutch with Dutch chosen', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijnoverheid-voorbeeld.json', import.meta.url), 'utf8'))
	const groups = site.portal.residentMenu.groups
	assert.deepEqual(
		groups.map((group) => groupTitleIn(group, 'en')),
		['Overview', 'Message box', 'Open cases', 'Your details', 'Settings'],
	)
	assert.deepEqual(
		groups.map((group) => groupTitleIn(group, 'nl')),
		['Overzicht', 'Berichtenbox', 'Lopende zaken', 'Uw gegevens', 'Instellingen'],
	)
})

test('the open-task count reads the page "My tasks" lists, and a failed read counts nothing', () => {
	assert.equal(openTaskCount({ results: [{ id: 'a' }, { id: 'b' }, { id: 'c' }], total: 3 }), 3)
	assert.equal(openTaskCount({ results: [], total: 0, failed: true }), 0)
	assert.equal(openTaskCount({ results: [{ id: 'a' }], failed: true }), 0)
	assert.equal(openTaskCount(null), 0)
})

test('a portal group reads its title in the page language (site-resident-menu)', () => {
	const group = { title: 'Lopende zaken', titles: { en: 'Ongoing cases' }, items: ['tasks'] }
	assert.equal(groupTitleIn(group, 'en'), 'Ongoing cases')
	assert.equal(groupTitleIn(group, 'en-GB'), 'Ongoing cases', 'the language of a regional tag')
	assert.equal(groupTitleIn(group, 'nl'), 'Lopende zaken', 'no title in the language: the site\'s own')
	assert.equal(groupTitleIn({ title: ' Berichtenbox ' }, 'en'), 'Berichtenbox')
	assert.equal(groupTitleIn({ title: 'Zaken', titles: { en: '  ' } }, 'en'), 'Zaken', 'an empty title is no title')
	const nav = buildNav([], t, { tasks: true })
	const layout = [group]
	const english = residentMenuGroups(nav, { t, unread: 0, hrefFor: href, recordRows: {}, layout, leaveOut: null, openTasks: 0, locale: 'en' })
	const dutch = residentMenuGroups(nav, { t, unread: 0, hrefFor: href, recordRows: {}, layout, leaveOut: null, openTasks: 0, locale: 'nl' })
	assert.equal(english[0].title, 'Ongoing cases')
	assert.equal(dutch[0].title, 'Lopende zaken')
})

// keepiq portal-handover item 4: the Toegangsgegevens entry counts only the
// handovers that wait (status sent), not every handover.
test('a badge with where counts only the rows whose field holds a named value', () => {
	const entry = {
		contribution: { app: 'keepiq' },
		page: { badge: { collection: 'credentialHandovers', where: { status: ['sent'] } } },
	}
	const rows = {
		'keepiq:credentialHandovers': [
			{ id: 'a', status: 'sent' },
			{ id: 'b', status: 'confirmed' },
			{ id: 'c', status: 'sent' },
			{ id: 'd' },
		],
	}
	assert.deepEqual(badgeRows(entry, rows).map((row) => row.id), ['a', 'c'])
	const all = { ...entry, page: { badge: { collection: 'credentialHandovers' } } }
	assert.equal(badgeRows(all, rows).length, 4, 'without where every row counts')
	assert.equal(badgeRows(entry, {}), null, 'unknown rows are no count')
})
