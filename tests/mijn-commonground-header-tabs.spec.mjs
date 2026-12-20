// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn commonground.nu draws its resident menu in the header as one row of
// tabs (board commonground/PtHeader: Overzicht, Omgeving en apps, Gebruikers
// en groepen, Tickets, Facturen en contract, Bestellen of uitbreiden). The
// messages are behind the bell (headerTools.notifications), not a tab, so the
// inbox and the conversations are left out of the bar; before, the inbox stood
// as an eighth tab named after the site's own group ("Mijn omgeving") and
// wrapped the row onto a second line.
//
// @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildNav, shellSections } from '../src/shared/portalNav.js'
import { residentBarMenu, residentMenuGroups } from '../src/site/lib/residentMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(
	readFileSync(
		join(ROOT, 'lib', 'Settings', 'sites', 'mijn-commonground.json'),
		'utf8',
	),
)
function t(key, vars = {}) {
	return key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name]))
}

function bar(leaveOut) {
	const menu = site.portal.residentMenu
	// The shell's own sections for a signed-in client (overview, inbox,
	// details, account), as the site builds them.
	const nav = buildNav([], t, {
		...shellSections({
			session: { subjectRef: 'sanne', name: 'Sanne de Vries' },
			contributions: { contributions: [], unreadCount: 0 },
			// A client with a conversation: the inbox is in the navigation.
			threads: [{ id: 'thread-1' }],
			news: [],
		}),
	})
	const groups = residentMenuGroups(nav, {
		t,
		hrefFor: (route) => route,
		layout: menu.groups,
		leaveOut,
		locale: 'nl',
	})
	return residentBarMenu(groups, 'Mijn omgeving')
}

function links(menu) {
	return menu.items.flatMap((item) => [
		item.link,
		...(item.items || []).map((sub) => sub.link),
	])
}

test('the inbox is behind the bell, not a tab of the bar', () => {
	const portal = site.portal
	assert.equal(portal.residentMenu.inHeader, true)
	assert.equal(portal.headerTools.notifications, '/mijn/inbox')
	assert.ok(portal.residentMenu.leaveOut.includes('inbox'))
	assert.ok(portal.residentMenu.leaveOut.includes('messages'))
	const menu = bar(portal.residentMenu.leaveOut)
	assert.ok(!links(menu).includes('/mijn/inbox'), links(menu).join(', '))
	assert.ok(!links(menu).includes('/mijn/messages'), links(menu).join(', '))
})

test('without the leave-out the inbox would stand as an extra tab (the control)', () => {
	const leaveOut = site.portal.residentMenu.leaveOut.filter(
		(name) => !['inbox', 'messages'].includes(name),
	)
	assert.ok(links(bar(leaveOut)).includes('/mijn/inbox'))
})

test("the bar holds the layout's groups only, in its order: no extra tab", () => {
	const layout = site.portal.residentMenu.groups.map((group) => group.title)
	const titles = bar(site.portal.residentMenu.leaveOut).items.map(
		(item) => item.name || item.title,
	)
	assert.deepEqual(
		titles,
		layout.filter((title) => titles.includes(title)),
		titles.join(', '),
	)
	assert.ok(
		!titles.includes('Mijn omgeving') && !titles.includes('My area'),
		titles.join(', '),
	)
	assert.deepEqual(layout.slice(0, 6), [
		'Overzicht',
		'Omgeving en apps',
		'Gebruikers en groepen',
		'Tickets',
		'Facturen en contract',
		'Bestellen of uitbreiden',
	])
})

// The yellow and blue seam runs above the whole header, not under the menu bar
// (board commonground/PtHeader, `.g-seam` before the header row). The colours
// and the half-and-half image come from thematiq's commonground set
// (--nldesign-brand-stripe-image); the portal only places it.
test('the commonground seam runs above the header', () => {
	const header = site.portal.regions.header.find(
		(block) => block.widgetKey === 'brandHeader',
	)
	assert.equal(header.props.stripePlacement, 'top')
})
