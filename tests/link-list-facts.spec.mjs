#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// link-list-facts.spec.mjs: a link in a link list may carry short facts under
// its description, such as a service card's cost, the time to fill it in and
// how long the answer takes (board frankendesk/PtStart).
//
// Usage:
//   node --test tests/link-list-facts.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { linkFacts, MAX_FACTS } from '../src/site/widgets/nlLinkList/facts.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

test('facts are trimmed lines, strings or {text}, empty ones left out', () => {
	assert.deepEqual(
		linkFacts([
			'Gratis',
			' 5 minuten ',
			'',
			null,
			{ text: 'Verwerkt in 1 werkdag' },
			{ label: 'x' },
		]),
		['Gratis', '5 minuten', 'Verwerkt in 1 werkdag'],
	)
})

test('no facts, or something that is no list, gives none', () => {
	assert.deepEqual(linkFacts(undefined), [])
	assert.deepEqual(linkFacts('Gratis'), [])
	assert.deepEqual(linkFacts({}), [])
})

test('a card shows at most a handful of facts', () => {
	assert.equal(linkFacts(['a', 'b', 'c', 'd', 'e', 'f']).length, MAX_FACTS)
})

test('the link list renders the facts as a list under the description', () => {
	const sfc = readFileSync(
		join(ROOT, 'src/site/widgets/nlLinkList/NlLinkList.vue'),
		'utf8',
	)
	assert.match(sfc, /facts: linkFacts\(link\.facts\)/)
	assert.match(sfc, /data-testid="nl-link-list-facts"/)
	assert.ok(
		sfc.indexOf('utrecht-link-list__description')
			< sfc.indexOf('nl-link-list-facts'),
	)
})

test('the Lindenmark start page gives each service card its three facts', () => {
	const site = JSON.parse(
		readFileSync(join(ROOT, 'lib/Settings/sites/mijn-lindenmark.json'), 'utf8'),
	)
	const home = site.pages.find(
		(page) => page.route === '/' && page.locale === 'nl',
	)
	const cards = home.body.widgets
		.filter(
			(widget) =>
				widget.widgetKey === 'nlLinkList' && widget.props.display === 'card',
		)
		.map((widget) => widget.props.links[0])
	assert.equal(cards.length, 6)
	for (const card of cards) {
		assert.equal(linkFacts(card.facts).length, 3, card.label)
	}
	assert.deepEqual(cards[0].facts, [
		'Gratis',
		'5 minuten',
		'Verwerkt in 1 werkdag',
	])
})
