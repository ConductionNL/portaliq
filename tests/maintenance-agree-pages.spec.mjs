/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Agreeing to and moving a planned update from both client portals (client-environment-status REQ-CES-007).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

const FILES = ['lib/Settings/sites/mijn-commonground.json', 'lib/Settings/sites/mijn-conduction.json']

/**
 * @param {object} site A site configuration.
 * @param {string} route The page route.
 * @return {Array<object>} The contact blocks of that route, one per language.
 */
function forms(site, route) {
	const pages = site.pages.filter((entry) => entry.route === route)
	assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'], `${route} in both languages`)
	return pages.map((page) => {
		assert.doesNotMatch(JSON.stringify(page), /—/, 'no em-dash')
		return page.body.widgets.find((widget) => widget.widgetKey === 'contactForm')
	})
}

// REQ-CES-007: agreeing and moving each open a ticket for the organisation
// that names the next planned update; the portal never changes the plan.
test('agree and move each open a Technisch ticket that names the next planned update', () => {
	for (const file of FILES) {
		const site = JSON.parse(readFileSync(file, 'utf8'))
		for (const route of ['/onderhoud-akkoord', '/onderhoud-verplaatsen']) {
			for (const block of forms(site, route)) {
				assert.ok(block, `${file} ${route} has the form`)
				assert.equal(block.props.app, 'pipelinq')
				assert.equal(block.props.action, 'createRequest')
				assert.deepEqual(block.props.preset, { category: 'Technisch' })
				assert.equal(block.props.attach.app, 'stackiq')
				assert.equal(block.props.attach.collection, 'clientMaintenance')
				assert.equal(block.props.attach.next, 'startsAt', 'the next update, not the first row')
				assert.ok(block.props.attach.fields.some((entry) => entry.field === 'title'), 'the ticket names the update')
			}
		}
	}
})

test('the environment menu links the agree page', () => {
	for (const file of FILES) {
		const site = JSON.parse(readFileSync(file, 'utf8'))
		const links = site.portal.residentMenu.groups.flatMap((group) => group.items).map((item) => item?.link)
		assert.ok(links.includes('/onderhoud-akkoord'), `${file} links /onderhoud-akkoord`)
	}
})
