#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// client-portal-places-every-app-page.spec.mjs: the client portals lay out
// their own menu, and the site appends every contributed page their layout
// does not name under its app's name. stackiq contributes six client pages;
// Mijn Conduction and Mijn commonground.nu place two and showed the other four
// as a raw "Stackiq" menu item (env-portal-data-r5). Each site now leaves
// those four out, so no app page lands under its app's name.
//
// Usage:
//   node --test tests/site-look/client-portal-places-every-app-page.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildNav, shellSections } from '../../src/shared/portalNav.js'
import { laidOut, residentMenuGroups } from '../../src/site/lib/residentMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..')
const t = (key) => key

// stackiq's client contribution as portaliq serves it: one default page per
// listable collection (PortalPageResolver), under the app's label.
const STACKIQ_CLIENT_PAGES = [
	['clientEnvironments', 'My environments'],
	['clientEnvironmentChecks', 'Service checks'],
	['clientEnvironmentAvailability', 'Availability per day'],
	['clientEnvironmentBackups', 'Back-ups'],
	['clientMaintenance', 'Maintenance'],
	['clientEnvironmentEvents', 'Changes and incidents'],
]

const CONTRIBUTIONS = {
	contributions: [
		{
			app: 'stackiq',
			label: 'Stackiq',
			collections: STACKIQ_CLIENT_PAGES.map(([id, label]) => ({ id, label, listable: true })),
			pages: STACKIQ_CLIENT_PAGES.map(([id, label]) => ({
				id,
				label,
				blocks: [{ type: 'collection', collection: id }],
			})),
		},
	],
	tasks: { enabled: false },
}

/**
 * The site's resident menu for a shipped site definition.
 *
 * @param {string} slug The site file under lib/Settings/sites.
 * @return {Array<{title: string, names: Array<string>}>} Title and item labels per group.
 */
function menuOf(slug) {
	const site = JSON.parse(readFileSync(join(ROOT, `lib/Settings/sites/${slug}.json`), 'utf8'))
	const menu = site.portal.residentMenu
	const nav = buildNav(
		CONTRIBUTIONS.contributions,
		t,
		shellSections({ session: { subjectRef: 's1' }, contributions: CONTRIBUTIONS, threads: [], news: [] }),
	)
	const groups = residentMenuGroups(nav, {
		t,
		unread: 0,
		hrefFor: (route) => route,
		recordRows: {},
		layout: menu.groups,
		leaveOut: menu.leaveOut,
	})
	return laidOut(groups, { layout: menu.groups, t, hrefFor: (route) => route, locale: 'nl' }).map((group) => ({
		title: group.title,
		names: group.items.map((item) => item.name),
	}))
}

for (const slug of ['mijn-conduction', 'mijn-commonground']) {
	test(`${slug} shows no app page under its app's name`, () => {
		const groups = menuOf(slug)
		assert.ok(groups.length > 0)
		assert.ok(
			!groups.some((group) => group.title === 'Stackiq' || group.title === 'stackiq'),
			JSON.stringify(groups),
		)
	})

	test(`${slug} still places its two stackiq pages in its own groups`, () => {
		const names = menuOf(slug).flatMap((group) => group.names)
		assert.ok(names.includes('My environments'), JSON.stringify(names))
		assert.ok(names.includes('Maintenance'), JSON.stringify(names))
	})
}

test('without leaveOut the unplaced pages land under the app name (the defect)', () => {
	const nav = buildNav(
		CONTRIBUTIONS.contributions,
		t,
		shellSections({ session: { subjectRef: 's1' }, contributions: CONTRIBUTIONS, threads: [], news: [] }),
	)
	const layout = [{ title: 'Omgeving', items: ['stackiq:clientEnvironments', 'stackiq:clientMaintenance'] }]
	const groups = laidOut(
		residentMenuGroups(nav, { t, unread: 0, hrefFor: (r) => r, recordRows: {}, layout, leaveOut: null }),
		{ layout, t, hrefFor: (r) => r, locale: 'nl' },
	)
	assert.ok(groups.some((group) => group.title === 'Stackiq'))
})
