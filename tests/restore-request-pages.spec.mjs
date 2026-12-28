/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The restore-request pages of both client portals (client-environment-status REQ-CES-008).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

// client-environment-status REQ-CES-008: a restore from a back-up is asked for
// as a ticket through the same block, filed under Technisch, from the
// environment group of both client portals.
test('both client portals ask for a restore through pipelinq createRequest, filed under Technisch', () => {
	const cases = [
		['lib/Settings/sites/mijn-commonground.json', 'Omgeving en apps'],
		['lib/Settings/sites/mijn-conduction.json', 'Omgeving'],
	]
	for (const [file, group] of cases) {
		const site = JSON.parse(readFileSync(file, 'utf8'))
		const pages = site.pages.filter((entry) => entry.route === '/terugzetten')
		assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'], `${file} /terugzetten in both languages`)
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
		assert.ok(menu.items.some((item) => item?.link === '/terugzetten'), `${file} links the restore page from ${group}`)
	}
})
