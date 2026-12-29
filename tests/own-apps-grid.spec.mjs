// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtStart "Apps": the apps of the client's environment as
// tiles, a mark over each name, four in a row, a link beside the heading.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-apps-block-may-draw-as-a-grid-of-tiles

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const widget = read('src/site/widgets/nlOwnApps/NlOwnApps.vue')
const template = widget.slice(0, widget.indexOf('<script'))
const style = widget.slice(widget.indexOf('<style'))

test('the grid shares the card head and lists each app as a mark over its name', () => {
	// The table (board conduction/PtEnvironment) shares the same head.
	assert.match(
		template,
		/display === 'card' \|\| display === 'grid' \|\| display === 'table'/,
	)
	assert.match(template, /display === 'grid' \? 'pq-apps--grid' : 'pq-apps--card'/)
	// In the grid a tile holds only the mark and the name; versions and states stay on the card.
	assert.match(template, /<span v-if="display === 'grid'" class="pq-apps__name">/)
	// The line under the heading stays there on the card and the table, and moves under the tiles.
	assert.match(template, /v-if="ledeText && display !== 'grid'"/)
	assert.match(
		template,
		/v-if="ledeText && display === 'grid' && items.length > 0"/,
	)
})

test('the grid draws four columns unless the set names another number', () => {
	const at = style.indexOf('.pq-apps--grid {')
	const rule = style.slice(at, style.indexOf('\n}', at))
	assert.match(rule, /display: grid;/)
	assert.match(
		rule,
		/repeat\(\s*var\(--nldesign-website-own-apps-grid-columns, 4\),\s*minmax\(0, 1fr\)\s*\)/,
	)
	assert.doesNotMatch(style, /#[0-9a-f]{3,8}\b|rgb\(/i)
})

test('mijn-commonground draws its apps as a grid with Beheren beside the heading', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const apps = site.portal.overview.find(
		(block) => block.widget?.widgetKey === 'nlOwnApps',
	)
	assert.equal(apps.widget.props.display, 'grid')
	assert.equal(apps.widget.props.link.label, 'Beheren')
	assert.equal(apps.widget.props.link.labels.en, 'Manage')
	assert.match(apps.widget.props.link.href, /^\/mijn\//)
})

test('the card heading is read in the page language, the plain label stays the fallback', async () => {
	assert.match(
		template,
		/<h2 v-if="cardLabel" class="utrecht-heading-3 pq-apps__label">/,
	)
	assert.match(
		widget,
		/cardLabel\(\) \{\n\t\t\treturn localText\(this\.labels, this\.language\) \|\| this\.label/,
	)
	const { localText } = await import('../src/site/widgets/nlOwnApps/apps.js')
	assert.equal(localText({ en: 'Your environment' }, 'en'), 'Your environment')
	// Dutch has no entry in `labels`, so the widget falls back to `label`.
	assert.equal(localText({ en: 'Your environment' }, 'nl'), '')
})

test('on a phone the card row wraps, the version and state under the name', () => {
	assert.match(
		style,
		/@media \(max-width: 480px\) \{\n\t\.pq-apps--card \.pq-apps__row \{\n\t\tflex-wrap: wrap;/,
	)
	assert.match(
		style,
		/\.pq-apps--card \.pq-apps__installed \{\n\t\tmargin-inline-start: calc\(/,
	)
})
