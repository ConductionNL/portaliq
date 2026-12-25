/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board conduction/PtHome: over the greeting stands "GEMEENTE ZUIDDRECHT ·
 * KLANT SINDS 2024" in small monospaced capitals behind an orange hexagon,
 * not today's date. A greeting block's `eyebrow` (per language in
 * `eyebrows`) is that line, filled from the session like the line under the
 * greeting; a value missing leaves the date standing. Every look is a token.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	greetingLineFor,
	portalTextIn,
} from '../src/site/components/mijn/greeting.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const block = read('src/site/components/mijn/GreetingBlock.vue')
const style = block.slice(block.indexOf('<style'))

const session = {
	organisationName: 'Gemeente Zuiddrecht',
	organisationFacts: { clientSince: '2024' },
}

test('the eyebrow is filled from the session, in the page language', () => {
	const eyebrow = '{organisationName} · klant sinds {clientSince}'
	const eyebrows = { en: '{organisationName} · client since {clientSince}' }
	assert.equal(
		greetingLineFor(portalTextIn(eyebrow, eyebrows, 'nl'), session),
		'Gemeente Zuiddrecht · klant sinds 2024',
	)
	assert.equal(
		greetingLineFor(portalTextIn(eyebrow, eyebrows, 'en-GB'), session),
		'Gemeente Zuiddrecht · client since 2024',
	)
	// A value missing: no half line, the date stands.
	assert.equal(greetingLineFor(portalTextIn(eyebrow, null, 'nl'), {}), '')
})

test('the greeting draws the eyebrow before the date and after the previous sign-in', () => {
	assert.match(
		block,
		/portalTextIn\(this\.block\.eyebrow, this\.block\.eyebrows, this\.locale\)/,
	)
	const today = block.slice(block.indexOf('today() {'))
	assert.match(today, /const lead = this\.lastLogin \|\| this\.eyebrow/)
	assert.ok(
		today.indexOf('return lead')
			< today.indexOf('this.block.showDate === false'),
	)
	assert.match(
		block,
		/'pq-greeting__date--eyebrow': lastLogin === '' && eyebrow !== ''/,
	)
})

test('the eyebrow reads its look and its mark from tokens, unset none', () => {
	const eyebrow = style.slice(
		style.indexOf('.pq-greeting__date--eyebrow {'),
		style.indexOf('/* The previous sign-in'),
	)
	for (const token of [
		'font-family',
		'font-size',
		'font-weight',
		'letter-spacing',
		'text-transform',
		'gap',
		'mark-width',
		'mark-height',
		'mark-color',
		'color',
	]) {
		assert.ok(
			eyebrow.includes(`--nldesign-website-account-greeting-eyebrow-${token}`),
			token,
		)
	}
	// Unset, the mark has no size.
	assert.match(eyebrow, /mark-width, 0\)/)
	assert.doesNotMatch(eyebrow, /#[0-9a-f]{3,8}\b|rgb\(/i)
})

test('the projector keeps the eyebrow on a greeting block', () => {
	assert.match(
		read('lib/Service/Cms/PortalOverview.php'),
		/'greeting' => \[\s*\.\.\.\$one,\s*\.\.\.\$this->figures->wording\(entry: \$block, field: 'eyebrow'\),/,
	)
})

test('mijn-conduction names the client over the greeting, in the board look', () => {
	const portal = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	assert.equal(
		portal.overview[0].eyebrow,
		'{organisationName} · klant sinds {clientSince}',
	)
	assert.equal(
		portal.overview[0].eyebrows.en,
		'{organisationName} · client since {clientSince}',
	)
	// The line reads the claim clientLink stamps from pipelinq's customerSince.
	assert.equal(portal.clientLink.sinceField, 'customerSince')
	assert.equal(
		portal.tokens['--nldesign-website-account-greeting-eyebrow-font-size'],
		'11px',
	)
	assert.equal(
		portal.tokens['--nldesign-website-account-greeting-eyebrow-text-transform'],
		'uppercase',
	)
	assert.equal(
		portal.tokens['--nldesign-website-account-greeting-eyebrow-mark-color'],
		'#f36c21',
	)
})

test("the greeting reads its size outside the band too, unset Utrecht's own", () => {
	const at = style.indexOf('h1.pq-greeting__title {')
	const rule = style.slice(at, style.indexOf('\n}', at))
	assert.match(
		rule,
		/font-size: var\(\s*--nldesign-website-account-greeting-font-size,\s*var\(--utrecht-heading-1-font-size, inherit\)\s*\);/,
	)
})

test('mijn-commonground draws the eyebrow and the greeting after board commonground/PtStart', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
		.portal.tokens
	assert.equal(tokens['--nldesign-website-account-greeting-font-size'], '32px')
	assert.equal(
		tokens['--nldesign-website-account-greeting-eyebrow-font-size'],
		'12px',
	)
	assert.equal(
		tokens['--nldesign-website-account-greeting-eyebrow-font-weight'],
		'800',
	)
	assert.equal(
		tokens['--nldesign-website-account-greeting-eyebrow-text-transform'],
		'uppercase',
	)
	assert.equal(
		tokens['--nldesign-website-account-greeting-eyebrow-color'],
		'#006b99',
	)
})
