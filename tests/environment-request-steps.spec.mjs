#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// environment-request-steps.spec.mjs: a client asks for a new environment in
// three steps and can save and continue (client-plan-order REQ-CPO-002). The
// order page of each portal declares the three steps plus a review on the
// ticket form, presets the request type, and says payment starts when the
// environment is live. Drafts are the form's own save-for-later, which the
// createRequest action already offers.
//
// Usage:
//   node --test tests/environment-request-steps.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { actionFormIn, withActionForm } from '../src/site/lib/actionForm.js'

const ANSWERS = ['organisationName', 'package', 'userCount', 'requestedAddress', 'dataLocation']
const PAGES = [
	['lib/Settings/sites/mijn-commonground.json', '/bestellen'],
	['lib/Settings/sites/mijn-conduction.json', '/aanvragen'],
]

/** The contactForm block of a page, per locale. */
function blocks(file, route) {
	const site = JSON.parse(readFileSync(file, 'utf8'))
	const found = site.pages.filter((page) => page.route === route)
	return found.map((page) => ({
		locale: page.locale,
		props: page.body.widgets.find((widget) => widget.widgetKey === 'contactForm').props,
	}))
}

test('each order page has a nl and an en form block', () => {
	for (const [file, route] of PAGES) {
		assert.deepEqual(blocks(file, route).map((block) => block.locale).sort(), ['en', 'nl'], file)
	}
})

test('the request is an environment request: the type is preset and sent, not asked', () => {
	for (const [file, route] of PAGES) {
		for (const { props } of blocks(file, route)) {
			assert.equal(props.preset.requestType, 'aanvraag')
			assert.equal(props.preset.category, 'Sales')
			assert.ok(props.preset.title.length > 0)
		}
	}
})

test('the answers sit in three steps and a review closes the form', () => {
	for (const [file, route] of PAGES) {
		for (const { locale, props } of blocks(file, route)) {
			const form = actionFormIn(props.form, locale)
			const steps = form.steps
			assert.equal(steps.filter((step) => step.review !== true).length, 3, `${file} ${locale}`)
			assert.equal(steps.at(-1).review, true)
			const asked = steps.flatMap((step) => step.fields ?? [])
			for (const name of ANSWERS) {
				assert.ok(asked.includes(name), `${name} is asked in ${file} ${locale}`)
			}
			assert.deepEqual(steps[0].fields, ['organisationName', 'package'])
			assert.deepEqual(steps[1].fields.slice(0, 2), ['userCount', 'requestedAddress'])
			assert.equal(steps[2].fields[0], 'dataLocation')
		}
	}
})

test('the steps reach the action the ticket form declares, and a field it does not declare is left out', () => {
	const action = { id: 'createRequest', type: 'create', fields: [...ANSWERS, 'description'] }
	const [{ props }] = blocks(...PAGES[0])
	const shaped = withActionForm(action, actionFormIn(props.form, 'nl'))
	assert.equal(shaped.steps.length, 4)
	assert.deepEqual(shaped.steps[0].fields, ['organisationName', 'package'])
	const narrow = withActionForm({ ...action, fields: ['package'] }, actionFormIn(props.form, 'nl'))
	assert.deepEqual(narrow.steps[0].fields, ['package'])
})

test('the confirmation says payment starts when the environment is live, in nl and en', () => {
	for (const [file, route] of PAGES) {
		for (const { locale, props } of blocks(file, route)) {
			const sent = props.wording.sent
			assert.match(sent, locale === 'nl' ? /Je betaalt pas als de omgeving live staat/ : /You pay only once the environment is live/, `${file} ${locale}`)
		}
	}
})
