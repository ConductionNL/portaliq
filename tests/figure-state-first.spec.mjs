#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// figure-state-first.spec.mjs: a figures block with `stateFirst` opens each
// figure with its state chip and keeps the label for screen readers only
// (figure-state-first, board commonground/PtStart). Without it the label and
// the chip share the first row as before.
//
// Usage:
//   node --test tests/figure-state-first.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
)
const figuresBlock = site.portal.overview.find((one) => one.type === 'figures')
const rows = {
	clientEnvironmentAvailability: [{ uptimePercent: 99.98 }],
	clientEnvironments: [{ usersTotal: 412, apps: Array(8).fill('app') }],
}
const contributions = [
	{ app: 'stackiq', collections: Object.keys(rows).map((id) => ({ id })) },
]
const api = { fetchCollection: async (collection) => rows[collection.id] ?? null }

/**
 * Mount the figures block and return its section and figures.
 *
 * @param {object} block The block.
 * @return {Promise<{section: object, figures: Array<object>}>} The rendered nodes.
 */
async function render(block) {
	const { mountSfc } = await import('./support/mount-sfc.mjs')
	const view = await mountSfc('src/site/components/mijn/FiguresBlock.vue', {
		block,
		contributions,
		api,
		locale: 'nl',
	})
	await view.flush()
	return {
		section: view.find('mijn-figures'),
		figures: view.findAll((n) => n.props?.['data-testid'] === 'mijn-figure'),
	}
}

test('mijn-commonground opens its figures with the state', () => {
	assert.equal(figuresBlock.stateFirst, true)
})

test('a stateFirst block marks itself and keeps the label in the reading order', async () => {
	const { section, figures } = await render(figuresBlock)
	assert.match(String(section.props.class), /pq-figures--state-first/)
	const users = figures.find((one) => one.props['data-figure'] === 'users')
	const tags = users.children
		.filter((child) => child.tag)
		.map((child) => child.props.class)
	// The label stays first in the markup, for screen readers; the CSS moves the chip up.
	assert.match(String(tags[0]), /pq-figures__label/)
	assert.ok(tags.some((cls) => /pq-figures__state/.test(String(cls))))
})

test('without stateFirst the block draws as before', async () => {
	const { section } = await render({ ...figuresBlock, stateFirst: undefined })
	assert.doesNotMatch(String(section.props.class ?? ''), /pq-figures--state-first/)
})

test('the stylesheet hides the label visually and moves the chip first', () => {
	const sfc = readFileSync(
		new URL('../src/site/components/mijn/FiguresBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(
		sfc,
		/\.pq-figures--state-first \.pq-figures__state \{\s*order: -1;/,
	)
	assert.match(
		sfc,
		/\.pq-figures--state-first \.pq-figures__figure--stated \.pq-figures__label \{[^}]*clip-path: inset\(50%\);/,
	)
})

test('a figure with a state chip is marked stated, so only its label hides', async () => {
	const { figures } = await render(figuresBlock)
	const users = figures.find((one) => one.props['data-figure'] === 'users')
	assert.match(String(users.props.class), /pq-figures__figure--stated/)
})

test('an empty figure is not marked stated, so its label stays visible', async () => {
	const { mountSfc } = await import('./support/mount-sfc.mjs')
	const view = await mountSfc('src/site/components/mijn/FiguresBlock.vue', {
		block: figuresBlock,
		contributions,
		api: { fetchCollection: async () => null },
		locale: 'nl',
	})
	await view.flush()
	const users = view
		.findAll((n) => n.props?.['data-testid'] === 'mijn-figure')
		.find((one) => one.props['data-figure'] === 'users')
	assert.doesNotMatch(String(users.props.class), /pq-figures__figure--stated/)
	assert.match(String(users.props.class), /pq-figures__figure--empty/)
	const label = users.children.find((child) =>
		/pq-figures__label/.test(String(child.props?.class)),
	)
	assert.match(view.textOf(label), /Gebruikers/)
})
