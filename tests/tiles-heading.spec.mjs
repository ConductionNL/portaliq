#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// tiles-heading.spec.mjs: a run of cta tiles may stand under a heading and a
// line, declared on its first tile (board Zuiddrecht MyOverview, "Wat kan ik
// regelen" over "Dit kunt u meteen online regelen.";
// zuiddrecht-resident-pages-match-the-boards).
//
// Usage:
//   node --test tests/tiles-heading.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { groupTiles } from '../src/site/pages/collections/pageBlocks.js'
import { renderSfc } from './support/render-sfc.mjs'

const TILES = 'src/site/components/mijn/QuickTiles.vue'
const strip = (html) => html.replace(/<!--[\s\S]*?-->/g, '')
const tile = (index, block) => ({ index, kind: 'tile', block })

test('a tile with a group heading opens a run under that heading', () => {
	const runs = groupTiles([
		tile(0, { label: 'Cijfers' }),
		tile(1, {
			label: 'Melding doen',
			groupHeading: 'Wat kan ik regelen',
			groupLead: 'Dit kunt u meteen online regelen.',
		}),
		tile(2, { label: 'Woo-verzoek indienen' }),
		tile(3, { label: 'Afspraak maken', groupLead: 'ignored without a heading' }),
	])
	assert.deepEqual(
		runs.map((run) => [run.heading || '', run.lead || '', run.tiles.map((b) => b.label)]),
		[
			['', '', ['Cijfers']],
			[
				'Wat kan ik regelen',
				'Dit kunt u meteen online regelen.',
				['Melding doen', 'Woo-verzoek indienen', 'Afspraak maken'],
			],
		],
	)
	assert.equal(
		groupTiles([tile(0, { label: 'X', groupLead: 'Line' })])[0].lead,
		undefined,
		'a line without a heading is not shown',
	)
})

test('with a heading the tiles are a section named by it, with the line under it', async () => {
	const html = strip(
		await renderSfc(TILES, {
			heading: 'Wat kan ik regelen',
			lead: 'Dit kunt u meteen online regelen.',
			tiles: [{ key: '0:0', label: 'Melding doen', route: '/melden' }],
		}),
	)
	const id = html.match(/<h2 id="([^"]+)"/)[1]
	assert.match(
		html,
		new RegExp(
			`<section class="pq-quick-tiles-section" aria-labelledby="${id}"`,
		),
	)
	assert.ok(
		html.indexOf('Wat kan ik regelen')
			< html.indexOf('Dit kunt u meteen online regelen.'),
	)
	assert.ok(
		html.indexOf('Dit kunt u meteen online regelen.')
			< html.indexOf('Melding doen'),
	)
	assert.match(html, /data-testid="mijn-quick-tile"/)
	// A block title, as "Wat u nog moet doen" and "Lopende zaken" around it (board MyOverview).
	assert.match(html, /<h2 id="[^"]+" class="utrecht-heading-3 pq-quick-tiles-section__heading"/)
})

test('without a heading the tiles stay the bare list', async () => {
	const html = strip(
		await renderSfc(TILES, {
			tiles: [{ key: '0:0', label: 'Cijfers', route: '/cijfers' }],
		}),
	)
	assert.doesNotMatch(html, /<section|<h2/)
	assert.match(html, /^<ul class="pq-quick-tiles"/)
})
