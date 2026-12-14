// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Boards conduction/PtHeader and commonground/PtHeader: signed in, the header
// draws a bell with the unread count, a help button and a person chip that
// opens a menu (own area, sign out) instead of a separate "Uitloggen" link.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { headerToolsOf } from '../src/site/components/chrome/headerActions.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('a portal without headerTools keeps the plain chip and sign-out link', () => {
	assert.deepEqual(headerToolsOf(null, { unread: 3 }), { accountMenu: false, actions: [] })
	assert.deepEqual(headerToolsOf({}, { unread: 3 }), { accountMenu: false, actions: [] })
})

test('the bell carries the unread count in its badge and its name', () => {
	const tools = headerToolsOf({ notifications: '/mijn/inbox', help: '/hulp', accountMenu: true }, { unread: 2 })
	assert.equal(tools.accountMenu, true)
	assert.deepEqual(tools.actions.map((a) => a.kind), ['notifications', 'help'])
	assert.equal(tools.actions[0].count, '2')
	assert.equal(tools.actions[0].label, 'Notifications, 2 new')
	assert.equal(tools.actions[0].route, '/mijn/inbox')
	assert.equal(tools.actions[1].route, '/hulp')
})

test('no unread messages draws the bell without a badge', () => {
	const [bell] = headerToolsOf({ notifications: '/mijn/inbox' }, { unread: 0 }).actions
	assert.equal(bell.count, '')
	assert.equal(bell.label, 'Notifications')
})

test('only routes become buttons; anything else is ignored', () => {
	const tools = headerToolsOf({ notifications: 'https://example.org', help: 7, accountMenu: 'yes' }, { unread: 1 })
	assert.deepEqual(tools, { accountMenu: false, actions: [] })
})

test('the account menu replaces the separate sign-out button in HeaderTools', () => {
	const vue = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(vue, /v-if="!accountMenu"[\s\S]*data-testid="site-signout"/)
	assert.match(vue, /data-testid="site-account-menu"/)
	assert.match(vue, /aria-haspopup="menu"/)
	assert.match(vue, /data-testid="site-header-action"/)
})

for (const site of ['mijn-conduction', 'mijn-commonground']) {
	// No help button yet: neither site has a help page to open (its help
	// lives in the footer and beside every form).
	test(`${site} declares the bell on the inbox and the account menu`, () => {
		const portal = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal
		const tools = headerToolsOf(portal.headerTools, { unread: 2 })
		assert.equal(tools.accountMenu, true)
		assert.deepEqual(tools.actions.map((a) => [a.kind, a.route]), [['notifications', '/mijn/inbox']])
	})
}
