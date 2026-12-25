/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board conduction/PtHome: the greeting stands on a full-width band in the
 * set's primary colour that runs on behind the top of the figures row.
 * `display: band` asks for it; every colour and measure is a token, so a
 * portal without the display keeps its plain greeting.
 */

import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const block = read('src/site/components/mijn/GreetingBlock.vue')
const style = block.slice(block.indexOf('<style'))

test('a greeting with display band takes the band class, any other none', () => {
	assert.match(block, /'pq-greeting--band': block\.display === 'band'/)
	assert.match(
		read('lib/Service/Cms/PortalOverview.php'),
		/'greeting'\s+=> \['plain', 'band'\]/,
	)
})

test('the band reads its ground, ink and measures from tokens', () => {
	const band = style.slice(style.indexOf('.pq-greeting--band {'))
	for (const token of [
		'--nldesign-website-account-greeting-band-background',
		'--nldesign-website-account-greeting-band-color',
		'--nldesign-website-account-greeting-band-padding-block-start',
		'--nldesign-website-account-greeting-band-padding-block-end',
		'--nldesign-website-account-greeting-band-overlap',
		'--nldesign-website-account-greeting-band-action-background',
		'--nldesign-website-account-greeting-band-muted-color',
		'--nldesign-website-account-greeting-font-size',
	]) {
		assert.ok(band.includes(token), token)
	}
	// It bleeds by its own shadow, clipped at the viewport's sides: no
	// 100vw width that would widen the page by the scrollbar.
	assert.match(band, /box-shadow: 0 0 0 100vmax var\(--pq-greeting-band-ground\)/)
	assert.match(band, /clip-path: inset\(/)
	assert.doesNotMatch(band, /100vw/)
	// No colour literal behind a token (REQ-PTB-001).
	assert.doesNotMatch(band, /#[0-9a-f]{3,8}\b|rgb\(/i)
})

test("mijn-conduction opens on the band, at the board's measures", () => {
	const portal = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	assert.equal(portal.overview[0].type, 'greeting')
	assert.equal(portal.overview[0].display, 'band')
	assert.equal(
		portal.tokens['--nldesign-website-account-greeting-band-background'],
		'#21468b',
	)
	assert.equal(
		portal.tokens['--nldesign-website-account-greeting-font-size'],
		'36px',
	)
	assert.equal(portal.overview[1].display, 'overEdge')
})

test('the figures over the band read their card look from tokens', () => {
	const figures = read('src/site/components/mijn/FiguresBlock.vue')
	const css = figures.slice(figures.indexOf('<style'))
	for (const token of [
		'--nldesign-website-account-figures-over-edge-padding-inline',
		'--nldesign-website-account-figures-gap',
		'--nldesign-website-account-figure-border-color',
		'--nldesign-website-account-figure-box-shadow',
		'--nldesign-website-account-figure-border-radius',
		'--nldesign-website-account-figure-row-gap',
		'--nldesign-website-account-figure-label-font-family',
		'--nldesign-website-account-figure-label-text-transform',
		'--nldesign-website-account-figure-value-font-size',
		'--nldesign-website-account-figure-state-background',
		'--nldesign-website-account-figure-padding-block',
		'--nldesign-website-account-figure-padding-inline',
	]) {
		assert.ok(css.includes(token), token)
	}
	// Board conduction/PtHome: four cards of 289 over the full 1216 row
	// (gap 20), cobalt-200 border, no shadow, padding 20/24.
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
		.tokens
	assert.equal(
		tokens['--nldesign-website-account-figures-over-edge-padding-inline'],
		'0px',
	)
	assert.equal(tokens['--nldesign-website-account-figures-gap'], '20px')
	assert.equal(tokens['--nldesign-website-account-figure-border-color'], '#b6c2dd')
	assert.equal(tokens['--nldesign-website-account-figure-box-shadow'], 'none')
})

test('a card-layout detail reads its surface from tokens, unset flat', () => {
	const detail = read('src/site/components/collections/DetailCard.vue')
	const card = detail.slice(detail.indexOf('.pq-detail--card {'))
	for (const token of [
		'--nldesign-website-detail-card-padding, 0',
		'--nldesign-website-detail-card-border-width, 0',
		'--nldesign-website-detail-card-border-color, transparent',
		'--nldesign-website-detail-card-border-radius, 0',
		'--nldesign-website-detail-card-background, transparent',
	]) {
		assert.ok(card.includes(token), token)
	}
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
		.tokens
	assert.equal(tokens['--nldesign-website-detail-card-border-color'], '#b6c2dd')
	assert.equal(tokens['--nldesign-website-detail-card-background'], '#ffffff')
})

test('only the Conduction portal draws the hexagon raster on its band', () => {
	// The hexagon is Conduction's own shape: no other shipped site may name it.
	const sites = readdirSync(new URL('../lib/Settings/sites/', import.meta.url))
		.filter((file) => file.endsWith('.json'))
	for (const file of sites) {
		const portal = JSON.parse(read(`lib/Settings/sites/${file}`)).portal || {}
		const motifs = (portal.overview || []).map((block) => block?.motif).filter(Boolean)
		assert.deepEqual(
			motifs,
			file === 'mijn-conduction.json' ? ['hex-mesh'] : [],
			file,
		)
	}
	// The raster is decoration in the band's deeper tone, behind the words.
	assert.match(block, /v-if="hexMesh"[\s\S]*?aria-hidden="true"/)
	assert.match(style, /--nldesign-website-account-greeting-band-motif-color/)
	assert.match(
		read('lib/Service/Cms/PortalOverview.php'),
		/'greeting' => \['hex-mesh'\]/,
	)
})
