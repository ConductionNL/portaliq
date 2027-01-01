/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board conduction/PtTickets: the page stands on the set's tinted ground
 * (#eef2f8) with the table, the secondary action and the side notes drawn
 * white on it. The site root never carried body.layout-base, so the ground
 * token was read nowhere; the surfaces that sat transparent on a white page
 * each take a token, unset keeps them as they were.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const app = read('src/site/App.vue')
const table = read('src/site/components/collections/CollectionTable.vue')

test('the site root reads the page ground token before the document ground', () => {
	const site = app.slice(app.indexOf('\n.pq-site {'))
	assert.match(
		site.slice(0, site.indexOf('min-height: 100vh')),
		/--pq-bg-color,\s+var\(\s+--nldesign-color-page-background,\s+var\(--utrecht-document-background-color, Canvas\)/,
	)
})

test('the secondary action may take a ground over the vendored clear one', () => {
	assert.match(
		app,
		/\.pq-site \.utrecht-button--secondary-action:not\(:hover, :focus-visible\) \{\s+background-color: var\(\s+--nldesign-website-secondary-action-background,\s+transparent\s+\) !important;/,
	)
})

test('the collection table may be a card, by tokens only', () => {
	const scroll = table.slice(table.indexOf('.pq-collection-table__scroll {'))
	const rule = scroll.slice(0, scroll.indexOf('}'))
	for (const token of [
		'--nldesign-website-collection-table-background',
		'--nldesign-website-collection-table-border-width',
		'--nldesign-website-collection-table-border-color',
		'--nldesign-website-collection-table-border-radius',
	]) {
		assert.ok(rule.includes(token), token)
	}
	assert.doesNotMatch(rule, /#[0-9a-f]{3,8}\b|rgb\(/i)
})

test('mijn-conduction draws those surfaces white on its ground', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
		.tokens
	assert.equal(tokens['--nldesign-color-page-background'], '#eef2f8')
	assert.equal(tokens['--nldesign-website-secondary-action-background'], '#ffffff')
	assert.equal(tokens['--nldesign-website-collection-table-background'], '#ffffff')
	assert.equal(tokens['--nldesign-website-note-aside-background'], '#ffffff')
})

test('mijn-commonground draws the same surfaces white on its own ground', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
		.portal.tokens
	assert.equal(tokens['--nldesign-color-page-background'], '#f5f7fa')
	assert.equal(tokens['--nldesign-website-secondary-action-background'], '#ffffff')
	assert.equal(tokens['--nldesign-website-collection-table-background'], '#ffffff')
	assert.equal(tokens['--nldesign-website-note-aside-background'], '#ffffff')
})

test('overview blocks in the two columns may be cards, by tokens only', () => {
	const home = read('src/site/components/mijn/MijnHome.vue')
	const at = home.indexOf(
		'.pq-mijn-home__overview-columns .pq-mijn-home__declared {',
	)
	assert.ok(at > 0)
	const rule = home.slice(at, home.indexOf('}', at))
	for (const token of [
		'--nldesign-website-overview-card-background',
		'--nldesign-website-overview-card-border-width',
		'--nldesign-website-overview-card-border-color',
		'--nldesign-website-overview-card-border-radius',
		'--nldesign-website-overview-card-padding-block',
		'--nldesign-website-overview-card-padding-inline',
	]) {
		assert.ok(rule.includes(token), token)
	}
	// The block is the surface: a table inside draws no card of its own.
	assert.match(rule, /--nldesign-website-collection-table-border-width: 0px;/)
	// Nor the card round the tickets page's filters and table (PtHome 'Open
	// tickets' drew it as a second frame inside the overview card).
	assert.match(rule, /--nldesign-website-collection-card-border-width: 0px;/)
	assert.match(rule, /--nldesign-website-collection-card-padding: 0px;/)
	assert.match(rule, /--nldesign-website-collection-card-background: transparent;/)
	assert.doesNotMatch(rule, /#[0-9a-f]{3,8}\b|rgb\(/i)
	for (const site of ['mijn-conduction', 'mijn-commonground']) {
		const tokens = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal
			.tokens
		assert.equal(
			tokens['--nldesign-website-overview-card-background'],
			'#ffffff',
			site,
		)
	}
})

test('the overview card titles take the card type size, by tokens only', () => {
	const home = read('src/site/components/mijn/MijnHome.vue')
	for (const level of ['2', '3']) {
		const at = home.indexOf(
			`.pq-mijn-home__overview-columns .pq-mijn-home__declared :deep(.utrecht-heading-${level}) {`,
		)
		assert.ok(at > 0, `heading-${level}`)
		const rule = home.slice(at, home.indexOf('}', at))
		// Unset, the title reads exactly what the utrecht heading class reads.
		assert.match(
			rule,
			new RegExp(
				`--nldesign-website-overview-card-heading-font-size,\\s+var\\(--utrecht-heading-${level}-font-size, revert\\)`,
			),
		)
		assert.match(
			rule,
			new RegExp(
				`--nldesign-website-overview-card-heading-line-height,\\s+var\\(--utrecht-heading-${level}-line-height\\)`,
			),
		)
	}
	const sizes = { 'mijn-conduction': '16px', 'mijn-commonground': '20px' }
	for (const [site, size] of Object.entries(sizes)) {
		const tokens = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal
			.tokens
		assert.equal(
			tokens['--nldesign-website-overview-card-heading-font-size'],
			size,
			site,
		)
	}
})

test('the side note takes the card radius and title size, by tokens only', () => {
	const note = read('src/site/components/mijn/BlockNote.vue')
	const at = note.indexOf('.pq-block-note--aside {')
	assert.match(
		note.slice(at, note.indexOf('}', at)),
		/border-radius: var\(--nldesign-website-note-aside-border-radius, 0\);/,
	)
	assert.match(
		note.slice(at, note.indexOf('}', at)),
		/padding: var\(\s*--pq-block-note-inset,\s*var\(--nldesign-website-note-aside-padding, 1\.5rem\)\s*\);/,
	)
	const t = note.indexOf(
		'.pq-block-note--aside .pq-block-note__title.utrecht-heading-3 {',
	)
	assert.ok(t > 0)
	const title = note.slice(t, note.indexOf('}', t))
	assert.match(
		title,
		/--nldesign-website-note-aside-title-font-size,\s+var\(--utrecht-heading-3-font-size, revert\)/,
	)
	const radii = { 'mijn-conduction': '10px', 'mijn-commonground': '12px' }
	for (const [site, radius] of Object.entries(radii)) {
		const tokens = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal
			.tokens
		assert.equal(tokens['--nldesign-website-note-aside-border-radius'], radius)
		assert.equal(tokens['--nldesign-website-note-aside-padding'], '20px')
		assert.equal(
			tokens['--nldesign-website-collection-table-border-radius'],
			radius,
		)
		assert.equal(tokens['--nldesign-website-note-aside-title-font-size'], '16px')
	}
})

test('the tint note widget may be the set tint card, by tokens only', () => {
	const note = read('src/site/widgets/nlNote/NlNote.vue')
	const at = note.indexOf('.nl-note-block--tint {')
	const rule = note.slice(at, note.indexOf('\n}', at))
	for (const token of [
		'--nldesign-website-note-tint-padding',
		'--nldesign-website-note-tint-border-width, 0',
		'--nldesign-website-note-tint-border-radius, 0',
		'--nldesign-website-note-tint-background',
	]) {
		assert.ok(rule.includes(token), token)
	}
	assert.match(note, /--nldesign-website-note-tint-title-font-size, 18px/)
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
		.portal.tokens
	assert.equal(tokens['--nldesign-website-note-tint-border-radius'], '12px')
	assert.equal(tokens['--nldesign-website-note-tint-title-font-size'], '16px')
})

test('a page that holds only its aside is one column', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	const at = page.indexOf('hasAside() {')
	const body = page.slice(at, page.indexOf('},', at))
	assert.match(body, /part\.place === 'aside'/)
	assert.match(body, /part\.place === 'main'/)
})

test('the tab count may be tinted by the set', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	const at = page.indexOf('.pq-contribution-page__tab-count {')
	const rule = page.slice(at, page.indexOf('}', at))
	assert.match(rule, /--nldesign-website-tab-count-background/)
	assert.match(rule, /--nldesign-website-tab-count-color/)
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
		.tokens
	assert.equal(tokens['--nldesign-website-tab-count-background'], '#dce3f0')
})
