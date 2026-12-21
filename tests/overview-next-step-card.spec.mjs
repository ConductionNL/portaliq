// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A collection block on the overview may draw its first row as a next-step
// card (`display: "nextStep"`, board conduction/PtHome "Volgende stap").
//
// @spec openspec/changes/overview-next-step-card/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-first-row-as-a-next-step-card

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { nextStepOf } from '../src/site/components/mijn/nextStep.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const BLOCK = {
	label: 'Volgende stap',
	more: 'Bekijk het plan',
	mores: { en: 'See the plan' },
}
const LAYOUT = { titleTemplate: '{title}', subtitleTemplate: '{changes}' }
const ROWS = [
	{
		title: 'Upgrade naar Nextcloud 32',
		changes: 'Dossiq en OpenRegister gaan mee.',
	},
	{ title: 'Second', changes: 'never shown' },
]

test('the first row is the card: eyebrow, title, text and link', () => {
	const card = nextStepOf(BLOCK, { rows: ROWS, layout: LAYOUT, locale: 'nl' })
	assert.equal(card.row, ROWS[0])
	assert.equal(card.eyebrow, 'Volgende stap')
	assert.equal(card.title, 'Upgrade naar Nextcloud 32')
	assert.equal(card.text, 'Dossiq en OpenRegister gaan mee.')
	assert.equal(card.more, 'Bekijk het plan')
})

test('the link reads in the page language, else its base, else the plain one', () => {
	assert.equal(
		nextStepOf(BLOCK, { rows: ROWS, layout: LAYOUT, locale: 'en' }).more,
		'See the plan',
	)
	assert.equal(
		nextStepOf(BLOCK, { rows: ROWS, layout: LAYOUT, locale: 'en-GB' }).more,
		'See the plan',
	)
	assert.equal(
		nextStepOf(BLOCK, { rows: ROWS, layout: LAYOUT, locale: 'de' }).more,
		'Bekijk het plan',
	)
	assert.equal(nextStepOf({ label: 'x' }, { rows: ROWS, layout: LAYOUT }).more, '')
})

test('without a row there is no card; a row without a sub line has no text', () => {
	assert.equal(nextStepOf(BLOCK, { rows: [], layout: LAYOUT }), null)
	assert.equal(nextStepOf(BLOCK, { rows: null }), null)
	assert.equal(nextStepOf(BLOCK, { rows: [null, 'x'] }), null)
	assert.equal(
		nextStepOf(BLOCK, { rows: [{ title: 'Alleen een titel' }], layout: LAYOUT })
			.text,
		'',
	)
})

test('the page draws a nextStep block as the card, the projection and the register take it', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /item\.block\.display === 'nextStep'/)
	assert.match(page, /<NextStepCard/)
	assert.match(page, /\['list', 'tiles', 'nextStep'\]/)
	assert.match(
		read('lib/Service/Cms/PortalOverview.php'),
		/'collection' => \['list', 'table', 'tiles', 'nextStep'\]/,
	)
	const register = JSON.parse(read('lib/Settings/portaliq_register.json'))
	const items =
		register.components.schemas.portal.properties.overview.items.properties
	assert.ok(items.more && items.mores)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const step = site.portal.overview.find(
		(block) => block.collection === 'clientMaintenance',
	)
	assert.equal(step.display, 'nextStep')
	assert.equal(step.more, 'Bekijk het plan')
})
