#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// link-list-index.spec.mjs: a link list drawn as an index of cards, with a
// search field and topic buttons (board frankendesk/PtCatalogue, Mijn
// Lindenmark "Alle diensten").
//
// Usage:
//   node --test tests/link-list-index.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	folded,
	gridColumns,
	groupsInView,
	linkMatches,
	linkTopics,
	topicList,
} from '../src/site/widgets/nlLinkList/linkIndex.js'
import strings from '../src/site/widgets/nlLinkList/strings.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

const passport = {
	label: 'Paspoort aanvragen',
	description: 'Een nieuw of verlengd paspoort.',
	facts: ['Nodig: pasfoto, oud document', '78 euro', '5 werkdagen'],
	topics: ['reis'],
}
const move = {
	label: 'Verhuizing doorgeven',
	description: 'Voor iedereen die binnen Lindenmark verhuist.',
	facts: ['Nodig: nieuw adres', 'Gratis', '1 werkdag'],
	topics: ['wonen', 'register'],
}
const groups = [
	{ heading: 'Wonen en verhuizen', links: [move] },
	{ heading: 'Reisdocumenten', links: [passport] },
]

test('a grid has two to four columns, three when none is named', () => {
	assert.equal(gridColumns(2), 2)
	assert.equal(gridColumns('4'), 4)
	assert.equal(gridColumns(undefined), 3)
	assert.equal(gridColumns(7), 3)
})

test('the search ignores case and accents', () => {
	assert.equal(folded(' Déménagement '), 'demenagement')
	assert.ok(linkMatches(passport, 'PASPOORT', ''))
	assert.ok(linkMatches(passport, 'pasfoto 78', ''), 'facts are searched too')
	assert.ok(!linkMatches(passport, 'paspoort rijbewijs', ''), 'every word must occur')
	assert.ok(linkMatches(passport, '   ', ''), 'nothing typed keeps every link')
})

test('a chosen topic keeps only the links that name it', () => {
	assert.ok(linkMatches(move, '', 'register'))
	assert.ok(!linkMatches(passport, '', 'register'))
	assert.ok(linkMatches(passport, '', ''))
})

test('a group without cards in view is left out with its heading', () => {
	assert.deepEqual(
		groupsInView(groups, '', 'reis').map((group) => group.heading),
		['Reisdocumenten'],
	)
	assert.deepEqual(groupsInView(groups, 'onbekendwoord', ''), [])
	assert.equal(groupsInView(groups, '', '').length, 2)
})

test('topics need an id and a label, each id once', () => {
	assert.deepEqual(
		topicList([
			{ id: 'reis', label: 'Reisdocumenten' },
			{ id: 'reis', label: 'Dubbel' },
			{ id: '', label: 'Leeg' },
			null,
			{ id: 'open', label: ' Openbaarheid ' },
		]),
		[
			{ id: 'reis', label: 'Reisdocumenten' },
			{ id: 'open', label: 'Openbaarheid' },
		],
	)
	assert.deepEqual(topicList('reis'), [])
	assert.deepEqual(linkTopics([' reis ', '', null]), ['reis'])
})

test('the list says its own words in every language a portal offers', () => {
	const keys = Object.keys(strings.nl).sort()
	for (const locale of ['en', 'fr', 'de']) {
		assert.deepEqual(Object.keys(strings[locale]).sort(), keys, locale)
	}
	for (const locale of Object.keys(strings)) {
		assert.match(strings[locale].many, /\{count\}/, locale)
	}
})

test('the widget draws the index with a search field, topic toggles and a status line', () => {
	const sfc = readFileSync(
		join(ROOT, 'src/site/widgets/nlLinkList/NlLinkList.vue'),
		'utf8',
	)
	assert.match(sfc, /role="search"/)
	assert.match(sfc, /:aria-pressed="topic === choice\.id \? 'true' : 'false'"/)
	assert.match(sfc, /role="status" aria-live="polite"/)
	assert.match(sfc, /groupsInView\(this\.safeGroups, this\.query, this\.topic\)/)
})

const site = JSON.parse(
	readFileSync(join(ROOT, 'lib/Settings/sites/mijn-lindenmark.json'), 'utf8'),
)

test('Mijn Lindenmark lists all services as board frankendesk/PtCatalogue draws them', () => {
	for (const locale of ['nl', 'en', 'fr', 'de']) {
		const page = site.pages.find(
			(candidate) => candidate.route === '/diensten' && candidate.locale === locale,
		)
		const index = page.body.widgets.find((widget) => widget.widgetKey === 'nlLinkList')
		assert.equal(index.props.display, 'grid', locale)
		assert.equal(index.props.columns, 3, locale)
		assert.ok(index.props.searchLabel, locale)
		assert.deepEqual(
			index.props.topics.map((topic) => topic.id),
			['wonen', 'reis', 'burgerlijk', 'register', 'open'],
			locale,
		)
		assert.deepEqual(
			index.props.groups.map((group) => group.links.length),
			[3, 3, 3],
			locale,
		)
		const routes = new Set(
			site.pages.filter((p) => p.locale === locale).map((p) => p.route),
		)
		for (const group of index.props.groups) {
			for (const link of group.links) {
				assert.ok(routes.has(link.href), `${locale} ${link.href} is a page`)
				assert.equal(link.facts.length, 3, `${locale} ${link.label}: need, cost, time`)
				assert.ok(link.topics.length > 0, `${locale} ${link.label} has a topic`)
			}
		}
	}
	const nl = site.pages.find((p) => p.route === '/diensten' && p.locale === 'nl')
	const travel = groupsInView(
		nl.body.widgets.find((w) => w.widgetKey === 'nlLinkList').props.groups,
		'',
		'reis',
	)
	assert.deepEqual(
		travel.flatMap((group) => group.links.map((link) => link.label)),
		['Paspoort aanvragen', 'Identiteitskaart aanvragen', 'Document kwijt of gestolen'],
	)
})
