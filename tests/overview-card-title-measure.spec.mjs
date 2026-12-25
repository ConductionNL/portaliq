// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The overview's card titles may take the website's title measure
// (overview-card-title-measure, board commonground/PtStart: every card head 20px).
//
// @spec openspec/changes/overview-card-title-measure/specs/site-mijn-omgeving/spec.md#requirement-the-overviews-card-titles-may-take-the-websites-title-measure

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const home = read('src/site/components/mijn/MijnHome.vue')

function ruleFor(level) {
	const selector = `.pq-mijn-home__overview-columns :deep(h2.utrecht-heading-${level}) {`
	const at = home.indexOf(selector)
	assert.ok(at > 0, selector)
	return home.slice(at, home.indexOf('\n}', at))
}

for (const level of [2, 3]) {
	test(`a heading-${level} card title reads the token and falls back to its own measure`, () => {
		const rule = ruleFor(level)
		for (const part of ['font-size', 'line-height']) {
			assert.match(
				rule,
				new RegExp(
					`${part}: var\\(\\s*--nldesign-website-overview-card-title-${part},\\s*var\\(--utrecht-heading-${level}-${part}\\)\\s*\\);`,
				),
				part,
			)
		}
		assert.doesNotMatch(rule, /\d+px/)
	})
}

test('mijn-commonground draws its card titles at the board measure', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
		.portal.tokens
	assert.equal(tokens['--nldesign-website-overview-card-title-font-size'], '20px')
	assert.equal(
		tokens['--nldesign-website-overview-card-title-line-height'],
		'24px',
	)
})
