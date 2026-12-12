#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// form-step-zero-cards.spec.mjs: a form may open with a step 0 beside cards,
// as board rijkshuisstijl/PtForm draws it: sentences with linked words and
// the applicant's name, the cards beside the form, statements asked on a
// step, the cards and button words in the reader's language.
//
// Usage:
//   node --test tests/form-step-zero-cards.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { inLanguage } from '../src/site/components/forms/formLanguage.js'
import { asideCards, cleanLinks, linkAddress, linkedParts, statementsHere } from '../src/site/components/forms/linkedText.js'

test('a sentence links the first occurrence of each configured word and bolds the name', () => {
	assert.deepEqual(
		linkedParts('Ik dien het verzoek in als {name}, niet namens iemand anders.', [], 'Esther van Dam'),
		[{ text: 'Ik dien het verzoek in als ' }, { text: 'Esther van Dam', strong: true }, { text: ', niet namens iemand anders.' }],
	)
	assert.deepEqual(
		linkedParts('Ik heb de privacyverklaring gelezen, de privacyverklaring.', [{ text: 'privacyverklaring', href: '/privacyverklaring' }]),
		[
			{ text: 'Ik heb de ' },
			{ text: 'privacyverklaring', href: '/privacyverklaring' },
			{ text: ' gelezen, de privacyverklaring.' },
		],
	)
})

test('without a name the word before it goes too, so the sentence still reads', () => {
	assert.deepEqual(linkedParts('Ik dien het verzoek in als {name}, niet namens iemand anders.', [], ''), [
		{ text: 'Ik dien het verzoek in, niet namens iemand anders.' },
	])
	assert.deepEqual(linkedParts('I submit the request as {name}, not for someone else.', []), [
		{ text: 'I submit the request, not for someone else.' },
	])
})

test('a link without words or with an address that is no page is dropped', () => {
	assert.deepEqual(
		cleanLinks([
			{ text: 'ok', href: '/mijn/access' },
			{ text: 'web', href: 'https://open.overheid.nl' },
			{ text: 'script', href: 'javascript:alert(1)' },
			{ text: '', href: '/x' },
			'loose',
		]),
		[
			{ text: 'ok', href: '/mijn/access' },
			{ text: 'web', href: 'https://open.overheid.nl' },
		],
	)
	assert.deepEqual(cleanLinks(null), [])
})

test('a site route becomes this site\'s address, any other address stays', () => {
	const site = (route) => `https://example.org/apps/portaliq/site${route}?portal=p`
	assert.equal(linkAddress('/mijn', site), 'https://example.org/apps/portaliq/site/mijn?portal=p')
	assert.equal(linkAddress('https://open.overheid.nl', site), 'https://open.overheid.nl')
	assert.equal(linkAddress('//evil.example', site), '//evil.example')
	assert.equal(linkAddress('/mijn'), '/mijn')
})

test('the cards beside a form keep their title, text, lines, numbering, tone and links', () => {
	const cards = asideCards([
		{ title: 'En dan?', items: ['Eén.', '', 3], ordered: true },
		{ title: 'Al eerder openbaar?', text: 'Zoek op open.overheid.nl.', tone: 'tint', links: [{ text: 'open.overheid.nl', href: 'https://open.overheid.nl' }] },
		{ tone: 'loud' },
		'loose',
	])
	assert.equal(cards.length, 2)
	assert.deepEqual(cards[0], { title: 'En dan?', text: '', items: ['Eén.'], ordered: true, tone: 'plain', links: [] })
	assert.equal(cards[1].tone, 'tint')
	assert.deepEqual(asideCards(undefined), [])
})

test('a statement shows on the step that names it; the review keeps the rest and any whose step the form lacks', () => {
	const asked = [
		{ key: 'truth', step: 'voordat-u-begint' },
		{ key: 'privacy', step: 'gone' },
		{ key: 'extra' },
	]
	const steps = ['voordat-u-begint', 'uw-verzoek']
	assert.deepEqual(statementsHere(asked, 'voordat-u-begint', steps).map((s) => s.key), ['truth'])
	assert.deepEqual(statementsHere(asked, 'uw-verzoek', steps).map((s) => s.key), [])
	assert.deepEqual(statementsHere(asked, null, steps).map((s) => s.key), ['privacy', 'extra'])
	assert.deepEqual(statementsHere(null, null, steps), [])
})

test('the cards and the step buttons read in the page language, keeping numbering and tone', () => {
	const render = {
		fields: [],
		steps: [],
		settings: {
			aside: [{ title: 'En dan?', items: ['Eén.'], ordered: true }, { title: 'Tip', text: 'Zoek.', tone: 'tint' }],
			stepButtons: { start: { next: 'Start: uw verzoek', back: { label: 'Terug', href: '/mijn' } } },
		},
		translations: {
			en: {
				aside: [{ title: 'And then?', items: ['One.'] }, { title: 'Tip', text: 'Search.' }],
				stepButtons: { start: { next: 'Start: your request', back: { label: 'Back' } } },
			},
		},
	}
	const en = inLanguage(render, 'en')
	assert.deepEqual(en.settings.aside[0], { title: 'And then?', items: ['One.'], ordered: true })
	assert.equal(en.settings.aside[1].tone, 'tint')
	assert.deepEqual(en.settings.stepButtons.start, { next: 'Start: your request', back: { label: 'Back', href: '/mijn' } })
	assert.deepEqual(inLanguage(render, 'nl').settings.aside, render.settings.aside)
})
