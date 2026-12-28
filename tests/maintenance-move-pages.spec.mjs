/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The move-maintenance pages of both client portals (client-environment-status REQ-CES-007).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

// Asking to move planned maintenance is a ticket through pipelinq
// createRequest, filed under Technisch; the portal never changes the plan.
test('both client portals ask for a maintenance move through pipelinq createRequest, filed under Technisch', () => {
	const cases = [
		['lib/Settings/sites/mijn-commonground.json', 'Omgeving en apps'],
		['lib/Settings/sites/mijn-conduction.json', 'Omgeving'],
	]
	for (const [file, group] of cases) {
		const site = JSON.parse(readFileSync(file, 'utf8'))
		const pages = site.pages.filter((entry) => entry.route === '/onderhoud-verplaatsen')
		assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'], `${file} /onderhoud-verplaatsen in both languages`)
		for (const page of pages) {
			const block = page.body.widgets.find((widget) => widget.widgetKey === 'contactForm')
			assert.ok(block, `${file} ${page.locale} has the form`)
			assert.equal(block.props.app, 'pipelinq')
			assert.equal(block.props.action, 'createRequest')
			assert.deepEqual(block.props.preset, { category: 'Technisch' })
			assert.equal(block.props.questionsRoute, '/mijn/pipelinq/organisationRequests')
			assert.doesNotMatch(JSON.stringify(page), /—/, 'no em-dash')
		}
		const menu = site.portal.residentMenu.groups.find((entry) => entry.title === group)
		assert.ok(menu.items.some((item) => item?.link === '/onderhoud-verplaatsen'), `${file} links the move page from ${group}`)
	}
})
