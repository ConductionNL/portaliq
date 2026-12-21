/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The ask-for-a-rotation page of Mijn commonground.nu (board commonground/PtCredentialRotate).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

const file = 'lib/Settings/sites/mijn-commonground.json'

// Asking for a new access value is a ticket through pipelinq createRequest,
// filed under Technisch; the portal never shows or changes a value itself.
test('mijn-commonground asks for a credential rotation through pipelinq createRequest, filed under Technisch', () => {
	const site = JSON.parse(readFileSync(file, 'utf8'))
	const pages = site.pages.filter((entry) => entry.route === '/rotatie-aanvragen')
	assert.deepEqual(
		pages.map((entry) => entry.locale).sort(),
		['en', 'nl'],
		'/rotatie-aanvragen in both languages',
	)
	for (const page of pages) {
		const block = page.body.widgets.find(
			(widget) => widget.widgetKey === 'contactForm',
		)
		assert.ok(block, `${page.locale} has the form`)
		assert.equal(block.props.app, 'pipelinq')
		assert.equal(block.props.action, 'createRequest')
		assert.deepEqual(block.props.preset, { category: 'Technisch' })
		assert.equal(
			block.props.questionsRoute,
			'/mijn/pipelinq/organisationRequests',
		)
		const steps = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlNote' && widget.props.ordered,
		)
		assert.equal(steps.props.tone, 'inverse')
		assert.equal(
			steps.props.items.length,
			4,
			`${page.locale} draws the four steps`,
		)
		assert.doesNotMatch(JSON.stringify(page), /—/, 'no em-dash')
		assert.doesNotMatch(JSON.stringify(page), /\b(u|uw)\b/, 'je, not u')
	}
	const menu = site.portal.residentMenu.groups.find(
		(entry) => entry.title === 'Omgeving en apps',
	)
	assert.ok(
		menu.items.some((item) => item?.link === '/rotatie-aanvragen'),
		'Omgeving en apps links the rotation page',
	)
	const head = site.portal.pageHeads['keepiq:credentialHandovers']
	assert.deepEqual(
		head.actions.map((action) => [action.route, action.tone]),
		[['/rotatie-aanvragen', 'secondary']],
	)
})
