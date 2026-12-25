// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn Conduction's menu with stackiq's client pages as stackiq contributes
// them (lib/Portal/PortalContributionProvider.php, audience client): every
// page sits under Omgeving or is left out, so no group reads the app's own
// name ("Stackiq"). The raw tab seen on cloud came from a site definition
// imported before these pages were placed; reloading the shipped design
// brings this one in.
//
// @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildNav } from '../src/shared/portalNav.js'
import { residentMenuGroups } from '../src/site/lib/residentMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(
	readFileSync(
		join(ROOT, 'lib', 'Settings', 'sites', 'mijn-conduction.json'),
		'utf8',
	),
)
function t(key, vars = {}) {
	return key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name]))
}

const CLIENT_COLLECTIONS = [
	['clientEnvironments', 'My environments'],
	['clientEnvironmentChecks', 'Service checks'],
	['clientEnvironmentAvailability', 'Availability per day'],
	['clientEnvironmentBackups', 'Back-ups'],
	['clientMaintenance', 'Maintenance'],
	['clientEnvironmentEvents', 'Events'],
]

const STACKIQ = {
	app: 'stackiq',
	label: 'Stackiq',
	collections: CLIENT_COLLECTIONS.map(([id, label]) => ({
		id,
		label,
		register: 'stackiq',
		schema: id,
	})),
	pages: [
		...CLIENT_COLLECTIONS.map(([id, label]) => ({
			id,
			label,
			blocks: [{ type: 'collection', collection: id }],
		})),
		{
			id: 'environment',
			label: 'Environment',
			menu: false,
			record: { collection: 'clientEnvironments' },
			blocks: [],
		},
	],
}

const KEEPIQ = {
	app: 'keepiq',
	label: 'Keepiq',
	collections: [
		{
			id: 'credentialHandovers',
			label: 'Credential handovers',
			register: 'keepiq',
			schema: 'h',
		},
	],
	pages: [
		{
			id: 'credentialHandovers',
			label: 'Credential handovers',
			blocks: [{ type: 'collection', collection: 'credentialHandovers' }],
		},
	],
}

test('mijn-conduction places or leaves out every stackiq client page: no raw app tab', () => {
	const menu = site.portal.residentMenu
	const groups = residentMenuGroups(buildNav([STACKIQ, KEEPIQ], t, {}), {
		t,
		hrefFor: (route) => route,
		layout: menu.groups,
		leaveOut: menu.leaveOut,
		locale: 'nl',
	})
	const titles = groups.map((group) => group.title)
	assert.deepEqual(
		titles,
		['Overzicht', 'Tickets', 'Documenten', 'Berichten', 'Omgeving'],
		'the menu holds the five groups of the layout only; Team sits in the account menu (board conduction/PtChrome)',
	)
	for (const raw of ['Stackiq', 'stackiq', 'Keepiq', 'keepiq']) {
		assert.ok(
			!titles.includes(raw),
			`a group reads the raw app name ${raw}: ${titles.join(', ')}`,
		)
	}
	const omgeving = groups.find((group) => group.title === 'Omgeving')
	assert.ok(omgeving, `no Omgeving group: ${titles.join(', ')}`)
	const keys = omgeving.items.map((item) => item.key)
	assert.ok(keys.includes('stackiq:clientEnvironments'), keys.join(', '))
	assert.ok(keys.includes('stackiq:clientMaintenance'), keys.join(', '))
	assert.ok(
		!groups
			.flatMap((group) => group.items)
			.some((item) => item.key === 'stackiq:environment'),
		'the environment page keeps out of the menu',
	)
})

// An app the layout does not place never gets a tab of its own when the
// portal declares its groups as the whole menu (onlyDeclared); without it the
// page stands under the app's own name, as before.
test('onlyDeclared leaves an unplaced app out of the menu', () => {
	const menu = site.portal.residentMenu
	assert.equal(menu.onlyDeclared, true)
	const extra = {
		app: 'newapp',
		label: 'Newapp',
		collections: [
			{ id: 'things', label: 'Things', register: 'newapp', schema: 'thing' },
		],
		pages: [
			{
				id: 'things',
				label: 'Things',
				blocks: [{ type: 'collection', collection: 'things' }],
			},
		],
	}
	const nav = buildNav([STACKIQ, extra], t, {})
	const titles = (only) =>
		residentMenuGroups(nav, {
			t,
			hrefFor: (route) => route,
			layout: menu.groups,
			leaveOut: menu.leaveOut,
			onlyDeclared: only,
		}).map((group) => group.title)
	assert.ok(!titles(true).includes('Newapp'), titles(true).join(', '))
	assert.ok(titles(false).includes('Newapp'), titles(false).join(', '))
})
