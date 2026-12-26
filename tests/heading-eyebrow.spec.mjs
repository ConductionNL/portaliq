// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A heading widget may carry an eyebrow above it that names the signed-in
// organisation (boards conduction/PtTeam, PtEnvironment, PtDocuments).
//
// @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { eyebrowLine } from '../src/site/widgets/nlHeading/eyebrow.js'
import { metaOf } from '../src/site/widgets/nlHeading/meta.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('the eyebrow names the organisation, or leaves that part out', () => {
	assert.equal(
		eyebrowLine('Account en team · {organisationName}', 'Gemeente Zuiddrecht'),
		'Account en team · Gemeente Zuiddrecht',
	)
	assert.equal(
		eyebrowLine('Account en team · {organisationName}', ''),
		'Account en team',
	)
	assert.equal(eyebrowLine('{organisationName}', ''), '')
	assert.equal(eyebrowLine('  Documenten  ', 'X'), 'Documenten')
	assert.equal(eyebrowLine(undefined, 'X'), '')
})

test('the heading widget offers the eyebrow and draws it above the heading', () => {
	assert.ok(metaOf.fields.some((field) => field.name === 'eyebrow'))
	const vue = read('src/site/widgets/nlHeading/NlHeading.vue')
	assert.match(vue, /data-testid="nl-heading-eyebrow"/)
	assert.match(read('src/site/App.vue'), /siteOrganisationName:/)
})

test('Mijn Conduction heads its team page with the board eyebrow in both languages', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const heads = (site.pages || [])
		.filter((page) => page.route === '/team')
		.map(
			(page) =>
				page.body.widgets.find((w) => w.widgetKey === 'nlHeading').props
					.eyebrow,
		)
	// The board heads the page "Team · Gemeente Zuiddrecht": the visitor's
	// own details moved to the account page, so the eyebrow names the team only.
	assert.deepEqual(heads.sort(), [
		'Team · {organisationName}',
		'Team · {organisationName}',
	])
})

test('the eyebrow names the signed-in person, or leaves that part out', () => {
	assert.equal(
		eyebrowLine('Account · {personName}', {
			organisationName: 'Conduction',
			personName: ' Fatima el Idrissi ',
		}),
		'Account · Fatima el Idrissi',
	)
	assert.equal(
		eyebrowLine('Account · {personName}', { organisationName: 'Conduction' }),
		'Account',
	)
	assert.equal(
		eyebrowLine('{personName} · {organisationName}', {
			organisationName: 'Conduction',
			personName: '',
		}),
		'Conduction',
	)
	assert.equal(
		eyebrowLine('Account · {personName}', { personName: "Jan $& Piet $'" }),
		"Account · Jan $& Piet $'",
		'a name is written as it is, never read as a replacement pattern',
	)
	assert.match(read('src/site/App.vue'), /sitePersonName:/)
	assert.match(
		read('src/site/widgets/nlHeading/NlHeading.vue'),
		/sitePersonName/,
	)
})

test('Mijn Conduction names the person above its account page in both languages', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const heads = (site.pages || [])
		.filter((page) => page.route === '/account')
		.map(
			(page) =>
				page.body.widgets.find((w) => w.widgetKey === 'nlHeading').props
					.eyebrow,
		)
	assert.deepEqual(heads, ['Account · {personName}', 'Account · {personName}'])
})
