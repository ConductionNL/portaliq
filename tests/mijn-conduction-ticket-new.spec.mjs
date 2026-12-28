// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTicketNew: Mijn Conduction's new-ticket page. The form is
// pipelinq's createRequest, whose request type picks the fields it shows. Beside
// it stand the urgent-outage note, "Wat we per soort vragen" (one row per type
// pipelinq offers) and "Wat gebeurt daarna". The page is there in nl and en with
// the same blocks on the same places.
//
// @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(
	readFileSync(
		join(ROOT, 'lib', 'Settings', 'sites', 'mijn-conduction.json'),
		'utf8',
	),
)
const pages = site.pages.filter((page) => page.route === '/tickets/nieuw')

/**
 * The page's widget of a key.
 *
 * @param {object} page A site page.
 * @param {string} key The widget key.
 * @return {object|undefined} The widget.
 */
function widgetOf(page, key) {
	return page.body.widgets.find((widget) => widget.widgetKey === key)
}

test('the new-ticket page is there in nl and en, published', () => {
	assert.deepEqual(pages.map((page) => page.locale).sort(), ['en', 'nl'])
	pages.forEach((page) => assert.equal(page.status, 'published'))
})

test('the form is pipelinq createRequest under Support', () => {
	for (const page of pages) {
		const form = widgetOf(page, 'contactForm')
		assert.equal(form.props.app, 'pipelinq')
		assert.equal(form.props.action, 'createRequest')
		assert.equal(form.props.preset.category, 'Support')
		assert.equal(
			form.props.questionsRoute,
			'/mijn/pipelinq/organisationRequests',
		)
	}
})

test('Wat we per soort vragen has one row per request type, the request one linking to /aanvragen', () => {
	for (const page of pages) {
		const items = widgetOf(page, 'nlDescriptionList').props.items
		assert.equal(items.length, 4)
		items.forEach((item) => assert.ok(item.term && item.description))
		assert.deepEqual(
			items.map((item) => item.link?.href ?? null),
			[null, null, null, '/aanvragen'],
		)
	}
})

test('nl and en carry the same blocks on the same places', () => {
	const [nl, en] = ['nl', 'en'].map((locale) =>
		pages.find((page) => page.locale === locale),
	)
	const places = (page) =>
		page.body.widgets.map((widget) => [
			widget.id,
			widget.widgetKey,
			widget.gridX,
			widget.gridY,
			widget.gridWidth,
			widget.gridHeight,
		])
	assert.deepEqual(places(nl), places(en))
	assert.ok(widgetOf(nl, 'nlAlert').props.text.includes('085 303 6840'))
	assert.equal(widgetOf(nl, 'nlSteps').props.steps.length, 3)
})

test('no two blocks of the page overlap', () => {
	for (const page of pages) {
		const cells = new Set()
		for (const widget of page.body.widgets) {
			for (let x = widget.gridX; x < widget.gridX + widget.gridWidth; x++) {
				for (
					let y = widget.gridY;
					y < widget.gridY + widget.gridHeight;
					y++
				) {
					const cell = `${x},${y}`
					assert.ok(
						!cells.has(cell),
						`${page.locale} ${widget.id} overlaps at ${cell}`,
					)
					cells.add(cell)
				}
			}
		}
	}
})
