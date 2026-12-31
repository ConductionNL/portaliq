/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board commonground/PtStart: the service tiles under "Gezondheid van je
 * omgeving" are rounded 6px inside 12px cards, and the status labels of the
 * open tickets and the last invoice are pills (12px text, 12px radius, no
 * edge). Both are tokens, so a set that names none keeps its look.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const table = read('src/site/components/collections/CollectionTable.vue')
const badge = read('src/site/components/mijn/DataBadge.vue')
const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	.tokens

test('a tile reads its radius from a token, else the set radius', () => {
	const style = table.slice(
		table.indexOf(
			'.pq-collection-table__list--tiles .pq-collection-table__item {',
		),
	)
	const rule = style.slice(0, style.indexOf('}'))
	assert.match(
		rule,
		/border-radius: var\(\s*--nldesign-website-collection-tile-border-radius,\s*var\(--utrecht-border-radius-md, 6px\)\s*\)/,
	)
})

test('the badge shape comes from the tokens mijn-commonground sets', () => {
	for (const token of [
		'--nl-data-badge-border-width',
		'--nl-data-badge-border-radius',
		'--nl-data-badge-font-size',
	]) {
		assert.ok(badge.includes(`var(${token}`), token)
	}
})

test('mijn-commonground draws tiles at 6px and status labels as pills', () => {
	assert.equal(tokens['--nldesign-website-collection-tile-border-radius'], '6px')
	assert.equal(tokens['--nl-data-badge-border-width'], '0')
	assert.equal(tokens['--nl-data-badge-border-radius'], '12px')
	assert.equal(tokens['--nl-data-badge-font-size'], '0.75rem')
	assert.equal(
		tokens['--nldesign-website-badge-neutral-background-color'],
		'#ebf8fd',
	)
	assert.equal(tokens['--nldesign-website-badge-neutral-color'], '#006b99')
})

test('the portal token filter lets the component tokens through', () => {
	assert.match(read('lib/Service/PortalTokenCss.php'), /FAMILIES = \[[^\]]*'nl'\]/)
})

test('mijn-commonground draws a figure state as plain toned text', () => {
	assert.equal(tokens['--nldesign-website-account-figure-state-padding'], '0')
	for (const tone of ['', 'ok-', 'info-', 'warn-', 'bad-']) {
		assert.equal(
			tokens[`--nldesign-website-account-figure-state-${tone}background`],
			'transparent',
			tone,
		)
	}
})

test('mijn-commonground draws the next-update card with its edge', () => {
	assert.equal(
		tokens['--nldesign-website-own-maintenance-card-border-width'],
		'1px',
	)
	assert.equal(
		tokens['--nldesign-website-own-maintenance-card-border-color'],
		'#143462',
	)
})

test('a tile mark takes its shape from tokens; mijn-commonground draws the diamond', () => {
	const style = table.slice(table.indexOf('.pq-collection-table__item-mark {'))
	const rule = style.slice(0, style.indexOf('}'))
	assert.match(
		rule,
		/border-radius: var\(--nldesign-website-collection-tile-mark-radius, 50%\)/,
	)
	assert.match(
		rule,
		/clip-path: var\(--nldesign-website-collection-tile-mark-clip-path, none\)/,
	)
	assert.equal(tokens['--nldesign-website-collection-tile-mark-radius'], '0')
	assert.equal(
		tokens['--nldesign-website-collection-tile-mark-clip-path'],
		tokens['--nldesign-website-house-mark-clip-path'],
	)
})

test('a tile mark is 8px and a tile content starts 33px in on mijn-commonground', () => {
	const style = table.slice(table.indexOf('.pq-collection-table__item-mark {'))
	const rule = style.slice(0, style.indexOf('}'))
	assert.match(
		rule,
		/inline-size: var\(--nldesign-website-collection-tile-mark-size, 0\.625rem\)/,
	)
	assert.match(
		rule,
		/block-size: var\(--nldesign-website-collection-tile-mark-size, 0\.625rem\)/,
	)
	assert.match(rule, /--nldesign-website-collection-tile-mark-offset,\s*0\.375rem/)
	// 1px edge + 12px padding + 8px mark + 12px gap = 33px.
	assert.equal(tokens['--nldesign-website-collection-tile-mark-size'], '8px')
	assert.equal(tokens['--nldesign-website-collection-tile-mark-offset'], '2px')
})

test('the counter tiles draw the state row and the number of the board from tokens', () => {
	const figures = read('src/site/components/mijn/FiguresBlock.vue')
	for (const token of [
		'--nldesign-website-account-figure-state-font-weight',
		'--nldesign-website-account-figure-state-mark-block-size',
		'--nldesign-website-account-figure-value-font-weight',
	]) {
		assert.match(figures, new RegExp(`var\\(\\s*${token}`), token)
	}
	// Board commonground/PtStart: state 13px/700 over a 30px/800 number, an 8px mark.
	assert.equal(tokens['--nldesign-website-account-figure-state-font-size'], '13px')
	assert.equal(
		tokens['--nldesign-website-account-figure-state-font-weight'],
		'700',
	)
	assert.equal(
		tokens['--nldesign-website-account-figure-state-mark-block-size'],
		'8px',
	)
	assert.equal(tokens['--nldesign-website-account-figure-value-font-size'], '30px')
	assert.equal(
		tokens['--nldesign-website-account-figure-value-font-weight'],
		'800',
	)
})

test('the support hours sit only in the footer, as every commonground board draws them', () => {
	// Board commonground/PtStart (and PtTickets): main, then PtFooter, whose
	// contact column carries the hours and the outage line. No separate
	// support line sits between the content and the footer.
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	assert.equal(Object.hasOwn(site, 'support'), false)
	assert.match(JSON.stringify(site.footer), /Storingen: 24 uur per dag/)
})

test('the counter row spans the content width, as the board draws it', () => {
	// Board commonground/PtStart: the five counters are a grid as wide as the
	// heading above them, so the over-edge row takes no inline padding.
	assert.match(
		read('src/site/components/mijn/FiguresBlock.vue'),
		/--nldesign-website-account-figures-over-edge-padding-inline/,
	)
	assert.equal(
		tokens['--nldesign-website-account-figures-over-edge-padding-inline'],
		'0px',
	)
})

test('a collection head draws its divider from tokens, none by default', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	const style = page.slice(page.indexOf('.pq-contribution-page__table-head {'))
	const rule = style.slice(0, style.indexOf('}'))
	assert.match(
		rule,
		/padding-block-end: var\(--nldesign-website-collection-table-head-padding-block-end, 0\)/,
	)
	assert.match(
		rule,
		/border-block-end: var\(--nldesign-website-collection-table-head-border-block-end, 0\)/,
	)
})

test('mijn-commonground rules the Open tickets head as PtStart draws it', () => {
	assert.equal(
		tokens['--nldesign-website-collection-table-head-border-block-end'],
		'1px solid #e3e3e3',
	)
	assert.equal(
		tokens['--nldesign-website-collection-table-head-padding-block-end'],
		'14px',
	)
})

test('the tickets counter opens with its state, like the other counters', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const block = site.portal.overview.find((entry) => Array.isArray(entry?.figures))
	assert.equal(block.stateFirst, true)
	const tickets = block.figures.find((figure) => figure.key === 'tickets')
	assert.deepEqual(tickets.stateRules, [
		{
			from: 1,
			state: '{value} open',
			states: { en: '{value} open' },
			tone: 'info',
		},
	])
})
