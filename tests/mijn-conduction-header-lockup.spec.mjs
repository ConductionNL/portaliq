// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtHeader draws Mijn Conduction's header as ONE lockup: the
// Conduction emblem (the hex C, 31x36), and beside it, 12px away, the small
// mono label "Conduction" over the bold name "Mijn Conduction". Measured on
// mijn.conduction.nl before this change: the set's wordmark stood where the
// emblem belongs, so "Conduction" was written twice and there was no emblem.
// The site now names its own logo (`logoAsset`, as Mijn commonground.nu does)
// and sizes it with the set's header logo tokens; no other portal changes.

import assert from 'node:assert/strict'
import { existsSync, readFileSync } from 'node:fs'
import { test } from 'node:test'
import { headerVariantOf } from '../src/site/lib/shellData.js'

const path = (relative) => new URL(`../${relative}`, import.meta.url)
const read = (relative) => readFileSync(path(relative), 'utf8')
const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
const portal = site.portal

test('mijn-conduction draws the Conduction emblem as its header logo', () => {
	assert.equal(portal.logoAsset, 'example-sites/conduction-emblem.svg')
	const svg = read(`img/${portal.logoAsset}`)
	// An emblem, not a wordmark: the mark carries no text of its own, so the
	// lockup writes "Conduction" once, as its label.
	assert.match(svg, /^<\?xml[^>]*\?>\s*<svg\b/)
	assert.doesNotMatch(svg, /<text\b/)
	assert.match(svg, /viewBox="-86\.6 -100 173\.2 200"/)
	assert.ok(
		existsSync(path('img/example-sites/conduction-emblem.LICENSE.md')),
		'the shipped mark says whose it is',
	)
})

test('the emblem has the board size and sits 12px from the name', () => {
	assert.equal(portal.tokens['--conduction-logo-header-block-size'], '36px')
	assert.equal(portal.tokens['--conduction-logo-header-inline-size'], '31px')
	assert.equal(portal.tokens['--nldesign-website-lockup-gap'], '12px')
	// The header draws the logo from exactly these tokens.
	const nlds = read('css/nlds/nlds-app.css')
	assert.match(
		nlds,
		/\.con-logo-container\.header\{background-image:var\(--conduction-logo-header-background-image\);block-size:var\(--conduction-logo-header-block-size\);inline-size:var\(--conduction-logo-header-inline-size\)\}/,
	)
	// And a portal's own logo replaces the set's header image.
	assert.match(
		read('templates/parts/site-stylesheets.php'),
		/--conduction-logo-header-background-image:url\("<\?php p\(\$portalLogoUrl\); \?>"\)/,
	)
})

test('one lockup: the label "Conduction" once, over the portal name, without a rule', () => {
	const header = site.portal.regions.header
	assert.equal(header.length, 1)
	const [block] = header
	assert.equal(block.widgetKey, 'brandHeader')
	assert.deepEqual(block.props, {
		lockup: true,
		lockupWithoutRule: true,
		eyebrow: 'Conduction',
	})
	assert.equal(site.name, 'Mijn Conduction')
	// BrandHeader puts the logo, then the label over the name, in the one logo block.
	const component = read('src/site/components/BrandHeader.vue')
	const logo = component.indexOf('<div class="con-logo-container header" />')
	const eyebrow = component.indexOf('data-testid="site-header-eyebrow"')
	const title = component.indexOf('data-testid="site-title"', eyebrow)
	assert.ok(logo > 0 && logo < eyebrow && eyebrow < title)
})

test('no other portal takes the Conduction emblem or its sizes', async () => {
	const { readdirSync } = await import('node:fs')
	for (const file of readdirSync(path('lib/Settings/sites'))) {
		if (file === 'mijn-conduction.json' || !file.endsWith('.json')) {
			continue
		}
		const other = read(`lib/Settings/sites/${file}`)
		assert.doesNotMatch(
			other,
			/conduction-emblem|--conduction-logo-header-(block|inline)-size/,
			file,
		)
	}
})

// Board conduction/PtHeader draws the tabs in the header row, beside the
// logo, not in a second bar under it: the `single` header shape.
test('mijn-conduction puts its tabs on the masthead row', () => {
	assert.equal(site.portal.headerVariant, 'single')
	assert.equal(headerVariantOf(site.portal), 'single')
	assert.equal(site.portal.residentMenu.inHeader, true)
	const titles = site.portal.residentMenu.groups.map((group) => group.title)
	for (const tab of ['Overzicht', 'Tickets', 'Documenten', 'Berichten']) {
		assert.ok(titles.includes(tab), `${tab} is a tab`)
	}
})
