// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn Commonground: the Domein en inloggen note links to a change form that
// files a pipelinq ticket under Technisch, in Dutch and English, and the
// environment menu names it.
//
// @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
)

test('the Domein en inloggen note links to the change form', () => {
	const note = site.portal.blockNotes.find(
		(entry) => entry.title === 'Domein en inloggen',
	)
	assert.equal(note.link.route, '/instellingen-wijzigen')
	assert.equal(note.link.label, 'Instellingen wijzigen')
	assert.equal(note.translations.en.label, 'Change settings')
})

test('the change form is a pipelinq ticket under Technisch, in nl and en', () => {
	for (const locale of ['nl', 'en']) {
		const page = site.pages.find(
			(entry) =>
				entry.route === '/instellingen-wijzigen' && entry.locale === locale,
		)
		assert.ok(page, `a ${locale} page`)
		const form = page.body.widgets.find((w) => w.widgetKey === 'contactForm')
		assert.equal(form.props.app, 'pipelinq')
		assert.equal(form.props.action, 'createRequest')
		assert.equal(form.props.preset.category, 'Technisch')
	}
})

test('the environment menu group names the change form', () => {
	const items = site.portal.residentMenu.groups.flatMap((g) => g.items || [])
	assert.ok(items.some((item) => item.link === '/instellingen-wijzigen'))
})
