#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// widget-head-link.spec.mjs: a Mijn omgeving widget may draw a link beside its
// heading (board commonground/PtStart: "Uitbreiden" beside "Opslag en
// gebruikers", "Beheren" beside "Apps", "Bekijken" beside "Contract en
// facturen"), in the page language and only to a path in the site.
//
// Usage:
//   node --test tests/widget-head-link.spec.mjs
//
// @spec openspec/changes/archive/2026-12-26-widget-head-link/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-widget-may-draw-a-link-beside-its-heading

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const { renderSfc } = await import('./support/render-sfc.mjs')

const HEADING = 'src/site/widgets/WidgetHeading.vue'
const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const LINK = { label: 'Uitbreiden', labels: { en: 'Extend' }, href: '/bestellen' }

test('a link stands beside the heading, in the page language', async () => {
	const nl = await renderSfc(HEADING, {
		label: 'Opslag en gebruikers',
		link: LINK,
		language: 'nl',
	})
	assert.match(
		nl,
		/class="utrecht-heading-2 pq-widget-head__label"[^>]*>\s*Opslag en gebruikers/,
	)
	assert.match(nl, /href="[^"]*\/bestellen"[^>]*>Uitbreiden<\/a>/)

	const en = await renderSfc(HEADING, {
		label: 'Storage and users',
		link: LINK,
		language: 'en',
	})
	assert.match(en, />Extend<\/a>/)
})

test('without a usable link the heading is the plain heading it was', async () => {
	for (const link of [
		null,
		{ label: '', href: '/bestellen' },
		{ label: 'Weg', href: 'https://elders.example/x' },
		{ label: 'Weg', href: '//elders.example' },
	]) {
		const html = await renderSfc(HEADING, {
			label: 'Apps',
			link,
			language: 'nl',
		})
		assert.doesNotMatch(html, /<a /, JSON.stringify(link))
		assert.match(html, /<h2 class="utrecht-heading-2">\s*Apps\s*<\/h2>/)
	}
})

test('no heading, no link', async () => {
	const html = await renderSfc(HEADING, { label: '', link: LINK, language: 'nl' })
	assert.doesNotMatch(html, /<a |<h2/)
})

test('the usage, facts and apps widgets draw their heading through it and offer the link to the editor', () => {
	for (const widget of [
		'nlOwnUsage/NlOwnUsage.vue',
		'nlOwnFacts/NlOwnFacts.vue',
		'nlOwnApps/NlOwnApps.vue',
	]) {
		const source = read(`src/site/widgets/${widget}`)
		assert.match(
			source,
			/<WidgetHeading\s+:label="label"\s+:labels="labels"\s+:link="link"/,
			widget,
		)
		assert.match(source, /link: \{ type: Object, default: null \}/, widget)
	}
	for (const meta of ['nlOwnUsage/meta.js', 'nlOwnFacts/meta.js']) {
		assert.match(read(`src/site/widgets/${meta}`), /name: 'link'/, meta)
	}
})

test('mijn-commonground places the three links of board commonground/PtStart', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const links = Object.fromEntries(
		site.portal.overview
			.filter((block) => block.type === 'widget' && block.widget.props?.link)
			.map((block) => [block.widget.widgetKey, block.widget.props.link]),
	)
	assert.equal(links.nlOwnUsage.label, 'Uitbreiden')
	assert.equal(links.nlOwnUsage.href, '/bestellen')
	assert.equal(links.nlOwnApps.label, 'Beheren')
	assert.equal(links.nlOwnFacts.label, 'Bekijken')
	for (const link of Object.values(links)) {
		assert.match(link.href, /^\/(?!\/)/)
		assert.ok(link.labels.en)
	}
})

test('a heading in the page language replaces the plain label', async () => {
	const en = await renderSfc(HEADING, {
		label: 'Opslag en gebruikers',
		labels: { en: 'Storage and users' },
		language: 'en',
	})
	assert.match(en, />\s*Storage and users\s*</)
	const nl = await renderSfc(HEADING, {
		label: 'Opslag en gebruikers',
		labels: { en: 'Storage and users' },
		language: 'nl',
	})
	assert.match(nl, />\s*Opslag en gebruikers\s*</)
})
