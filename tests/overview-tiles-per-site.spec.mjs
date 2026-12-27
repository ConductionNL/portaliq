#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// overview-tiles-per-site.spec.mjs: each client portal declares its own
// overview tiles (REQ-CES-013): the same figures block draws both rows, each
// tile links to its page, and a tile whose source does not answer says so.
//
// Usage:
//   node --test tests/overview-tiles-per-site.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	figureShownOf,
	figuresIn,
	hrefOf,
} from '../src/site/components/mijn/figures.js'

/** The figures of a site's own-area overview. */
function tilesOf(site) {
	const file = new URL(`../lib/Settings/sites/${site}.json`, import.meta.url)
	const text = readFileSync(file, 'utf8')
	const found = []
	;(function walk(node) {
		if (Array.isArray(node)) {
			node.forEach(walk)
		} else if (node && typeof node === 'object') {
			if (node.type === 'figures' && node.place === 'top') {
				found.push(node)
			}
			Object.values(node).forEach(walk)
		}
	})(JSON.parse(text))
	return figuresIn(found[0].figures, 'nl')
}

test('two portals show their own tiles in their own order', () => {
	assert.deepEqual(
		tilesOf('mijn-conduction').map((tile) => tile.label),
		['Omgeving', 'Tickets', 'Facturen', 'Volgende update'],
	)
	assert.deepEqual(
		tilesOf('mijn-commonground').map((tile) => tile.label),
		['Beschikbaarheid', 'Gebruikers', 'Opslag', 'Apps', 'Tickets'],
	)
})

test('every tile links to its page and names what to say when its source is silent', () => {
	for (const site of ['mijn-conduction', 'mijn-commonground']) {
		for (const tile of tilesOf(site)) {
			assert.match(
				tile.href,
				/^\/mijn\//,
				`${site} ${tile.key} links inside the portal`,
			)
			assert.equal(tile.unavailable, 'Nu niet beschikbaar')
		}
	}
})

test('a tile whose source failed says so instead of the empty value', () => {
	const [tile] = tilesOf('mijn-conduction')
	const shown = figureShownOf(tile, {
		rowsBySource: { 'stackiq:clientEnvironmentAvailability': 'failed' },
		locale: 'nl',
	})
	assert.equal(shown.value, 'Nu niet beschikbaar')
	assert.equal(shown.unavailable, true)
	assert.equal(shown.known, false)
	assert.equal(shown.state, '')
})

test('a tile whose source answered shows its figure and no unavailable text', () => {
	const [tile] = tilesOf('mijn-conduction')
	const shown = figureShownOf(tile, {
		rowsBySource: {
			'stackiq:clientEnvironmentAvailability': [{ uptimePercent: 99.96 }],
		},
		locale: 'nl',
	})
	assert.equal(shown.value, '99,96%')
	assert.equal(shown.unavailable, false)
})

test('a figure without an unavailable text keeps the calm empty value', () => {
	const [tile] = figuresIn(
		[{ label: 'X', empty: 'Nog niet', source: { app: 'a', collection: 'c' } }],
		'nl',
	)
	const shown = figureShownOf(tile, {
		rowsBySource: { 'a:c': 'failed' },
		locale: 'nl',
	})
	assert.equal(shown.value, 'Nog niet')
	assert.equal(shown.unavailable, false)
})

test('a link is a portal path or an https address, nothing else', () => {
	assert.equal(hrefOf('/mijn/x'), '/mijn/x')
	assert.equal(hrefOf('https://example.org/a'), 'https://example.org/a')
	assert.equal(hrefOf('javascript:alert(1)'), '')
	assert.equal(hrefOf('//evil.example'), '')
	assert.equal(hrefOf(null), '')
})

test('the block links a tile label and shows the unavailable text of a silent source', async () => {
	const { mountSfc } = await import('./support/mount-sfc.mjs')
	const block = {
		type: 'figures',
		figures: [
			{
				key: 'a',
				label: 'Omgeving',
				href: '/mijn/stackiq/clientEnvironments',
				unavailable: 'Nu niet beschikbaar',
				source: {
					app: 'stackiq',
					collection: 'clientEnvironmentAvailability',
				},
			},
		],
	}
	const view = await mountSfc('src/site/components/mijn/FiguresBlock.vue', {
		block,
		contributions: [
			{
				app: 'stackiq',
				collections: [{ id: 'clientEnvironmentAvailability' }],
			},
		],
		api: {
			fetchCollection: async () => {
				throw new Error('down')
			},
		},
		locale: 'nl',
	})
	await view.flush()
	const link = view.find('mijn-figure-link')
	assert.equal(link.props.href, '/mijn/stackiq/clientEnvironments')
	const [figure] = view.findAll((n) => n.props?.['data-testid'] === 'mijn-figure')
	assert.match(String(figure.props.class), /pq-figures__figure--unavailable/)
})

test('a tile reads its source again once the contributions arrive after the first read', async () => {
	const { mountSfc } = await import('./support/mount-sfc.mjs')
	const { reactive } = await import('vue')
	const props = reactive({
		block: {
			type: 'figures',
			figures: [
				{
					key: 'a',
					label: 'Omgeving',
					unavailable: 'Nu niet beschikbaar',
					source: { app: 'stackiq', collection: 'clientEnvironments' },
				},
			],
		},
		contributions: [],
		api: { fetchCollection: async () => [{ id: 'env-1' }] },
		locale: 'nl',
	})
	const view = await mountSfc('src/site/components/mijn/FiguresBlock.vue', props)
	await view.flush()
	props.contributions = [
		{ app: 'stackiq', collections: [{ id: 'clientEnvironments' }] },
	]
	await view.flush()
	const [figure] = view.findAll((n) => n.props?.['data-testid'] === 'mijn-figure')
	assert.doesNotMatch(
		String(figure.props.class),
		/pq-figures__figure--unavailable/,
	)
	assert.doesNotMatch(view.text(), /Nu niet beschikbaar/)
})
