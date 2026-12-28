/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The team page of the Conduction client portal (client-organisation-users REQ-COU-002).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

// client-organisation-users REQ-COU-002: the own-area team page places the
// nlOwnTeam block, in both languages, and the account menu links to it.
test('the Conduction client portal has a team page placing nlOwnTeam, linked from the account menu', () => {
	const site = JSON.parse(readFileSync('lib/Settings/sites/mijn-conduction.json', 'utf8'))
	const pages = site.pages.filter((entry) => entry.route === '/team')
	assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'])
	for (const page of pages) {
		assert.ok(page.body.widgets.some((widget) => widget.widgetKey === 'nlOwnTeam'), `${page.locale} places the team block`)
		assert.doesNotMatch(JSON.stringify(page), /—/, 'no em-dash')
	}
	// Since board conduction/PtChrome the account menu links to it, not a Team group.
	assert.ok((site.portal.headerTools.menuItems || []).some((item) => item?.route === '/team'))
	assert.equal(site.portal.residentMenu.groups.some((entry) => entry.title === 'Team'), false)
})
