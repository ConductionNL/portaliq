#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// service-page-cards.spec.mjs: a service page drawn as cards (board
// frankendesk/PtService, Mijn Lindenmark "Verhuizing doorgeven"): fact
// boxes, notes as cards with a list or a line for the signed-in visitor,
// and the trail the page names above itself.
//
// Usage:
//   node --test tests/service-page-cards.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { authoredTrail } from '../src/site/lib/crumbWords.js'
import { descriptionDisplay } from '../src/site/widgets/nlDescriptionList/rows.js'
import {
	MAX_NOTE_ITEMS,
	noteButtonsFor,
	noteDisplay,
	noteHeadingTag,
	noteItems,
	noteText,
	noteTone,
} from '../src/site/widgets/nlNote/noteParts.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (path) => readFileSync(join(ROOT, path), 'utf8')
const hrefFor = (route) => `/portal/mijn-lindenmark${route}`

test('a description list may draw as fact boxes; anything else keeps its display', () => {
	assert.equal(descriptionDisplay('facts'), 'facts')
	assert.equal(descriptionDisplay('columns'), 'columns')
	assert.equal(descriptionDisplay('boxes'), 'list')
	const vue = read('src/site/widgets/nlDescriptionList/NlDescriptionList.vue')
	assert.match(vue, /\.nl-description-list--facts \{/)
})

test('a note may stand on a card; an unknown tone is the plain note', () => {
	assert.equal(noteTone('card'), 'card')
	assert.equal(noteTone('subtle'), 'subtle')
	assert.equal(noteTone('tint'), 'tint')
	assert.equal(noteTone('loud'), '')
	assert.equal(noteDisplay('action'), 'action')
	assert.equal(noteDisplay('stack'), '')
})

test('a note lists lines and links, drops empty lines and keeps the words of a link without an address', () => {
	const lines = noteItems([
		'Uw nieuwe adres en de verhuisdatum.',
		'  ',
		{ label: 'Ik verhuis naar het buitenland', href: '/veelgestelde-vragen' },
		{ label: 'Zonder adres', href: 'javascript:alert(1)' },
		{ label: '', href: '/leeg' },
		42,
	])
	assert.deepEqual(
		lines.map((line) => [line.label, line.link ? line.link.route : null]),
		[
			['Uw nieuwe adres en de verhuisdatum.', null],
			['Ik verhuis naar het buitenland', '/veelgestelde-vragen'],
			['Zonder adres', null],
		],
	)
	assert.equal(noteItems(Array.from({ length: 20 }, (_, i) => `r${i}`)).length, MAX_NOTE_ITEMS)
	assert.deepEqual(noteItems('x'), [])
})

test('a signed-in visitor reads the note\'s own line with their name; anyone else the text', () => {
	const words = {
		text: 'U logt eerst in. U kunt tussendoor opslaan.',
		textSignedIn: 'U bent ingelogd als {name}. U kunt tussendoor opslaan.',
	}
	assert.equal(
		noteText({ ...words, signedIn: true, name: 'Noor Lindqvist' }),
		'U bent ingelogd als Noor Lindqvist. U kunt tussendoor opslaan.',
	)
	assert.equal(noteText({ ...words, signedIn: false, name: 'Noor Lindqvist' }), words.text)
	// A session without a name never reads "ingelogd als ."
	assert.equal(noteText({ ...words, signedIn: true, name: ' ' }), words.text)
	// A signed-in line that names nobody needs no name.
	assert.equal(noteText({ text: 'a', textSignedIn: 'b', signedIn: true, name: '' }), 'b')
	assert.equal(noteText({ text: 'a', textSignedIn: '', signedIn: true, name: 'Noor' }), 'a')
})

test('a signed-in visitor gets the note\'s own buttons when it has them', () => {
	const sets = {
		buttons: [{ label: 'Inloggen en de aanvraag starten', href: '/verhuizing-doorgeven/aanvragen' }],
		buttonsSignedIn: [{ label: 'Start de aanvraag', href: '/verhuizing-doorgeven/aanvragen' }],
	}
	assert.equal(noteButtonsFor({ ...sets, signedIn: true })[0].label, 'Start de aanvraag')
	assert.equal(noteButtonsFor({ ...sets, signedIn: false })[0].label, 'Inloggen en de aanvraag starten')
	assert.equal(
		noteButtonsFor({ buttons: sets.buttons, buttonsSignedIn: [{ label: 'x', href: 'javascript:x' }], signedIn: true })[0].label,
		'Inloggen en de aanvraag starten',
	)
})

test('the host hands a note the session and the name after the authored props', () => {
	const grid = read('src/site/components/WidgetGrid.vue')
	assert.match(grid, /nlNote: \(vm, props\) => \(\{\s*\.\.\.props,\s*signedIn: vm\.signedIn === true,\s*signedInName:/)
})

test('a page may name its own trail, followed by its own title', () => {
	const body = {
		trail: [
			{ label: 'Alle diensten', route: '/diensten' },
			{ label: '', route: '/leeg' },
			{ label: 'Elders', route: 'https://example.org/' },
			{ label: 'Ook elders', route: '//example.org/' },
			{ label: 'Wonen en verhuizen', route: '/diensten' },
		],
	}
	assert.deepEqual(
		authoredTrail(body, { route: '/verhuizing-doorgeven', label: 'Verhuizing doorgeven' }, hrefFor),
		[
			{ route: '/diensten', label: 'Alle diensten', href: '/portal/mijn-lindenmark/diensten' },
			{ route: '/diensten', label: 'Wonen en verhuizen', href: '/portal/mijn-lindenmark/diensten' },
			{ route: '/verhuizing-doorgeven', label: 'Verhuizing doorgeven', href: '/portal/mijn-lindenmark/verhuizing-doorgeven' },
		],
	)
	assert.equal(authoredTrail({ trail: [{ label: 'x', route: 'http://x' }] }, { route: '/a', label: 'A' }, hrefFor), null)
	assert.equal(authoredTrail({}, { route: '/a', label: 'A' }, hrefFor), null)
	assert.equal(authoredTrail(body, { route: '/a', label: '' }, hrefFor), null)
	assert.equal(authoredTrail(null, { route: '/a', label: 'A' }, hrefFor), null)
})

test('Mijn Lindenmark\'s Verhuizing doorgeven follows board frankendesk/PtService in every language', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-lindenmark.json'))
	const pages = site.pages.filter((page) => page.route === '/verhuizing-doorgeven')
	assert.deepEqual(pages.map((page) => page.locale).sort(), ['de', 'en', 'fr', 'nl'])
	for (const page of pages) {
		const { body } = page
		assert.equal(body.aside.width, 360, page.locale)
		assert.equal(body.trail.length, 2, page.locale)
		const byKey = (key) => body.widgets.filter((widget) => widget.widgetKey === key)
		assert.equal(byKey('nlDescriptionList')[0].props.display, 'facts', page.locale)
		assert.equal(byKey('nlDescriptionList')[0].props.items.length, 4, page.locale)
		const notes = byKey('nlNote')
		assert.equal(notes.length, 7, page.locale)
		const start = notes.find((note) => note.props.display === 'action')
		assert.match(start.props.textSignedIn, /\{name\}/, page.locale)
		assert.equal(start.props.buttonsSignedIn[0].href, '/verhuizing-doorgeven/aanvragen', page.locale)
		assert.ok(notes.some((note) => note.props.ordered === true && note.props.items.length === 4), page.locale)
		const aside = body.widgets.filter((widget) => widget.gridX === 8)
		assert.equal(aside.length, 3, page.locale)
		assert.ok(aside.every((widget) => widget.gridX + widget.gridWidth === 12), page.locale)
	}
	const nl = pages.find((page) => page.locale === 'nl')
	assert.deepEqual(nl.body.trail.map((crumb) => crumb.label), ['Alle diensten', 'Wonen en verhuizen'])
	// The questions the aside links to are answered on the FAQ page.
	for (const locale of ['nl', 'en', 'fr', 'de']) {
		const faq = site.pages.find((page) => page.route === '/veelgestelde-vragen' && page.locale === locale)
		assert.ok(faq.body.widgets.length >= 8, locale)
	}
})

test('a toned note carries the page heading only when it asks for level 1', () => {
	assert.equal(noteHeadingTag(1), 'h1')
	assert.equal(noteHeadingTag('1'), 'h1')
	assert.equal(noteHeadingTag(2), 'h2')
	assert.equal(noteHeadingTag(undefined), 'h2')
	assert.equal(noteHeadingTag(3), 'h2')
})

test('mijn-commonground draws its signed-out start as a dark card with the h1 and a badge beside the sign-in card', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	for (const page of site.pages.filter((p) => p.route === '/')) {
		const widgets = page.body.widgets
		const note = widgets.find((w) => w.widgetKey === 'nlNote')
		assert.ok(note, `${page.locale}: the start page has a note`)
		assert.equal(note.props.tone, 'inverse')
		assert.equal(note.props.headingLevel, 1)
		assert.equal(note.props.badge, 'powered by Conduction')
		assert.equal(note.props.items.length, 3)
		assert.equal(widgets.filter((w) => w.widgetKey === 'nlHeading' && w.props.level === 1).length, 0, `${page.locale}: one h1 only`)
		const signIn = widgets.find((w) => w.widgetKey === 'nlSignIn')
		assert.ok(signIn.gridX >= note.gridX + note.gridWidth, `${page.locale}: the sign-in card stands right of the note`)
	}
})
