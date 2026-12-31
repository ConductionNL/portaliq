/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The settings-change request pages of both client portals (client-environment-status REQ-CES-010).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

// client-environment-status, scenario "The client asks for a settings change":
// a change to the environment's settings is asked for as a ticket through the
// same contact block as a restore, filed under Technisch, from the environment
// group of both client portals.
test('both client portals ask for a settings change through pipelinq createRequest, filed under Technisch', () => {
	const cases = [
		['lib/Settings/sites/mijn-commonground.json', 'Omgeving en apps'],
		['lib/Settings/sites/mijn-conduction.json', 'Omgeving'],
	]
	for (const [file, group] of cases) {
		const site = JSON.parse(readFileSync(file, 'utf8'))
		const pages = site.pages.filter(
			(entry) => entry.route === '/instellingen-wijzigen',
		)
		assert.deepEqual(
			pages.map((entry) => entry.locale).sort(),
			['en', 'nl'],
			`${file} /instellingen-wijzigen in both languages`,
		)
		for (const page of pages) {
			assert.equal(page.status, 'published')
			const block = page.body.widgets.find(
				(widget) => widget.widgetKey === 'contactForm',
			)
			assert.ok(block, `${file} ${page.locale} has the form`)
			assert.equal(block.props.app, 'pipelinq')
			assert.equal(block.props.action, 'createRequest')
			assert.deepEqual(block.props.preset, { category: 'Technisch' })
			assert.equal(
				block.props.questionsRoute,
				'/mijn/pipelinq/organisationRequests',
			)
			assert.ok(
				block.props.initial.title,
				'the ticket title names the request',
			)
			for (const key of ['signIn', 'missing', 'sent', 'questions']) {
				assert.ok(
					block.props.wording[key],
					`${file} ${page.locale} words ${key}`,
				)
			}
			assert.equal(
				block.props.attach.app,
				'stackiq',
				'the current settings come from the own environment record',
			)
			assert.equal(block.props.attach.collection, 'clientEnvironments')
			assert.deepEqual(
				block.props.attach.fields.map((entry) => entry.field),
				[
					'host',
					'otherHosts',
					'identityProvider',
					'groupSync',
					'secondFactorForAdmins',
				],
			)
			const ids = page.body.widgets.map((widget) => widget.id)
			assert.equal(
				new Set(ids).size,
				ids.length,
				'widget ids are unique on the page',
			)
			assert.doesNotMatch(JSON.stringify(page), /—/, 'no em-dash')
		}
		const menu = site.portal.residentMenu.groups.find(
			(entry) => entry.title === group,
		)
		const item = menu.items.find(
			(entry) => entry?.link === '/instellingen-wijzigen',
		)
		assert.ok(item, `${file} links the settings-change page from ${group}`)
		assert.ok(item.names?.en, 'the menu item has an English name')
	}
})
