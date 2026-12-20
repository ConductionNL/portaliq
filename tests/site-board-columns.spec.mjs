#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-board-columns.spec.mjs: the third pass over the Zuiddrecht boards.
// The page, band and header columns, the content type size and the e-mail
// prompt's padding are each read from a token WITH today's measure as the
// fallback, so a set that names none of them renders as before; the rest
// of the pass is scoped to a portal with the designed header. Two new
// drawn options (a tinted link list, an outlined sign-in card) leave every
// placement that does not ask for them unchanged.
//
// Usage:
//   node --test tests/site-board-columns.spec.mjs
//
// @spec openspec/specs/portaliq-cms/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const root = new URL('../', import.meta.url)
const read = (path) => readFileSync(new URL(path, root), 'utf8')
const css = read('css/site-theme.css')
const site = JSON.parse(read('lib/Settings/sites/zuiddrecht.json'))

/**
 * One page of the Zuiddrecht declaration.
 *
 * @param {string} route The page's route.
 * @return {object} The page.
 */
function page(route) {
	return site.pages.find((entry) => entry.route === route)
}

/**
 * One placement on a page of the Zuiddrecht declaration.
 *
 * @param {string} route The page's route.
 * @param {string} id    The placement's id.
 * @return {object} The placement.
 */
function widget(route, id) {
	return page(route).body.widgets.find((entry) => entry.id === id)
}

/**
 * Every `var(--name ...)` in a text, with whether it names a fallback.
 *
 * @param {string} text The stylesheet.
 * @param {string} name The custom property.
 * @return {Array<boolean>} One entry per use: true when it has a fallback.
 */
function usesOf(text, name) {
	const pattern = new RegExp(`var\\(\\s*${name}\\s*([,)])`, 'g')
	return [...text.matchAll(pattern)].map((match) => match[1] === ',')
}

test('every new column and type token is read with a fallback', () => {
	for (const name of [
		'--nldesign-website-page-max-width',
		'--nldesign-website-band-max-width',
		'--nldesign-website-page-gutter',
		'--nldesign-website-header-max-width',
		'--nldesign-website-header-gutter',
		'--nldesign-website-content-font-size',
	]) {
		const uses = usesOf(css, name)
		assert.ok(uses.length > 0, `${name} is read`)
		assert.ok(
			uses.every(Boolean),
			`${name} always names today's measure as its fallback`,
		)
	}
})

test("without the tokens the header keeps today's 1232px column and 16px room", () => {
	assert.match(
		css,
		/calc\(\(100% - var\(--nldesign-website-header-max-width, 1232px\)\) \/ 2\)/,
	)
	assert.match(
		css,
		/max-inline-size: var\(--nldesign-website-header-max-width, 1232px\)/,
	)
	assert.match(css, /var\(--nldesign-website-header-gutter, 16px\)/)
	assert.match(css, /var\(--nldesign-website-page-max-width, 1200px\)/)
})

test('the footer and the resident area keep the page gutter beside the header column', () => {
	// Board Footer: max-width 1280px with padding 0 24px OUTSIDE it, so a
	// 1280px screen still shows 24px of room. A header gutter of 0 must not
	// put the footer's logo or the resident menu on the screen's edge.
	const rules = css.split('--pq-header-column-gutter: max(').slice(1)
	assert.equal(rules.length, 2, 'the footer band and the resident area')
	for (const rule of rules) {
		const body = rule.slice(0, rule.indexOf('}'))
		assert.match(body, /--nldesign-website-header-gutter/)
		assert.match(body, /--nldesign-website-page-gutter/)
		assert.match(body, /padding-inline: var\(--pq-header-column-gutter\)/)
		// The content column stays as wide: the gutter is added to max-width.
		assert.match(body, /\+\s*2 \* var\(--pq-header-column-gutter\)/)
	}
	assert.doesNotMatch(
		css,
		/padding-inline: var\(\s*--nldesign-website-header-gutter,\s*var\(--tilburg-space-column-rat\)\s*\);/,
	)
})

test("the header's two rows keep the page gutter beside the header column", () => {
	// Board zuiddrecht/Header: the logo and the language links at x 24 on a
	// 1280px screen. A header gutter of 0 must not leave the logo row at 16px
	// or the top row on the screen's edge.
	const row = css.split('--pq-header-row-gutter: max(').slice(1)
	assert.equal(row.length, 1, 'the top row')
	const top = row[0].slice(0, row[0].indexOf('}'))
	assert.match(top, /--nldesign-website-page-gutter, 16px/)
	assert.match(top, /padding-inline: var\(--pq-header-row-gutter\)/)
	assert.match(top, /\+\s*2\s*\*\s*var\(\s*--pq-header-row-gutter,?\s*\)/)
	// The logo row: at least the page gutter less the header gutter the logo already has.
	assert.match(
		css,
		/calc\(\s*var\(--nldesign-website-page-gutter, 16px\) -\s*var\(--nldesign-website-header-gutter, 1rem\)\s*\)/,
	)
})

test('the e-mail prompt has room inside it on a set that names no alert padding', () => {
	const prompt = read('src/site/components/e/ContactPrompt.vue')
	for (const side of ['block-start', 'block-end', 'inline-start', 'inline-end']) {
		assert.match(
			prompt,
			new RegExp(`var\\(--utrecht-alert-padding-${side}, \\d+px\\)`),
			`the ${side} padding reads the set's token first`,
		)
	}
	assert.match(
		css,
		/\.pq-site:has\(\.pq-site__header--designed\) \.pq-contact-prompt \{\s*display: flex;/,
		'the one-line prompt is the designed header only',
	)
})

test('a link list may draw tinted, and an unknown display stays plain', async () => {
	const tinted = await renderSfc('src/site/widgets/nlLinkList/NlLinkList.vue', {
		heading: 'Zelf iets opvragen?',
		display: 'tinted',
		links: [{ label: 'Woo-verzoek indienen', href: '/mijn' }],
	})
	assert.match(tinted, /nl-link-list--tinted/)
	const card = await renderSfc('src/site/widgets/nlLinkList/NlLinkList.vue', {
		display: 'card',
		links: [{ label: 'A', href: '/a' }],
	})
	assert.doesNotMatch(card, /nl-link-list--tinted/)
})

test('a link list may draw as a card on the primary colour', async () => {
	const inverse = await renderSfc('src/site/widgets/nlLinkList/NlLinkList.vue', {
		heading: 'Storing buiten kantoortijd?',
		intro: 'Onze storingsdienst is er 7 dagen per week.',
		display: 'inverse',
		links: [{ label: 'Storing melden', href: '/storing-melden' }],
	})
	assert.match(inverse, /nl-link-list--inverse/)
	assert.match(inverse, /Onze storingsdienst/)
	const css = read('src/site/widgets/nlLinkList/NlLinkList.vue')
	assert.match(
		css,
		/\.nl-link-list--inverse \{[^}]*background: var\(\s*--nldesign-color-primary-hover/,
		'the card stands on the primary colour, as the inverse sign-in card',
	)
})

test('a sign-in card may be outlined, with a primary button; the default stays inverse', async () => {
	const outline = await renderSfc('src/site/widgets/nlSignIn/NlSignIn.vue', {
		heading: 'Bewaren of volgen',
		display: 'card',
		tone: 'outline',
		buttonLabel: 'Inloggen en bewaren',
	})
	assert.match(outline, /nl-signin-card--outline/)
	assert.match(outline, /utrecht-button--primary-action/)
	const plain = await renderSfc('src/site/widgets/nlSignIn/NlSignIn.vue', {
		heading: 'Mijn Zuiddrecht',
		display: 'card',
		buttonLabel: 'Inloggen met DigiD',
	})
	assert.match(plain, /nl-signin-card--inverse/)
	const odd = await renderSfc('src/site/widgets/nlSignIn/NlSignIn.vue', {
		heading: 'X',
		display: 'card',
		tone: 'neon',
		buttonLabel: 'Y',
	})
	assert.match(odd, /nl-signin-card--inverse/, 'an unknown tone is inverse')
})

test('the Zuiddrecht declaration stacks the side cards and leaves no empty rows', () => {
	const signIn = widget('/', 'zd-home-05-nlsignin')
	const counts = widget('/', 'zd-home-12-nlportalcounts')
	assert.equal(counts.gridY, signIn.gridY + signIn.gridHeight)
	const content = page('/afval')
		.body.widgets.filter((entry) => entry.gridX === 0)
		.sort((a, b) => a.gridY - b.gridY)
	for (let i = 1; i < content.length; i++) {
		const previous = content[i - 1]
		assert.equal(
			content[i].gridY,
			previous.gridY + previous.gridHeight,
			`${content[i].id} follows ${previous.id} without an empty row`,
		)
	}
	assert.equal(
		widget('/publicatie', 'zd-publicatie-02-nlsignin').props.tone,
		'outline',
	)
	assert.equal(
		widget('/publicatie', 'zd-publicatie-03-nllinklist').props.display,
		'tinted',
	)
})

// demo-sign-in-beside-the-account: the account way in is a real one, also on
// a demo, so it is never left out; the one-click cards come on top of it.
test('the account way in stays, and the demo cards follow it only while the demo switch is on', async () => {
	const { signInRoutes } = await import('../src/site/lib/authApi.js')
	const site = {
		authentication: {
			modes: ['digid', 'nextcloud'],
			modeLabels: { nextcloud: { title: 'Met een account' } },
		},
	}
	const modes = (routes) => routes.map((route) => route.mode)
	// Off: the server offers no resident, every way in stays.
	assert.deepEqual(modes(signInRoutes(site, { authBase: '/a', t: undefined, exampleResident: '', demoResidents: [] })), [
		'digid',
		'nextcloud',
	])
	// On: the account way in keeps its own route, a card per resident follows.
	const on = signInRoutes(site, { authBase: '/a', t: undefined, exampleResident: 'zuiddrecht', demoResidents: [
		{ key: 'sanne', name: 'Sanne de Vries' },
		{ key: 'linda', name: 'Linda Bakker' },
	] })
	assert.deepEqual(modes(on), [
		'digid',
		'nextcloud',
		'example-resident',
		'example-resident',
	])
	assert.equal(on[1].demo, undefined)
	assert.equal(on[1].href, '/a/session/nextcloud')
	assert.deepEqual(
		on.slice(2).map((route) => route.demo),
		[true, true],
	)
	// A portal without an example resident keeps every way in.
	assert.deepEqual(modes(signInRoutes(site, { authBase: '/a' })), ['digid', 'nextcloud'])
})

test('a call to action carries the open case into a create form, and the form does not ask for it', async () => {
	const action = {
		id: 'createBezwaar',
		type: 'create',
		label: 'Bezwaar maken',
		recordField: 'againstCaseId',
		fields: ['subject', 'againstCaseId'],
		fieldConfigs: { againstCaseId: { visible: false } },
	}
	const api = {}
	const withRecord = await renderSfc('src/site/components/c/ActionBlock.vue', {
		block: {
			type: 'cta',
			action: 'createBezwaar',
			label: 'Bezwaar maken',
			withRecord: true,
			record: 'case-1',
		},
		action,
		api,
	})
	assert.match(withRecord, /data-testid="action-open-createBezwaar"/)
	assert.match(withRecord, /aria-expanded="false"/)
	// Without an open record it stays the plain call to action.
	const plain = await renderSfc('src/site/components/c/ActionBlock.vue', {
		block: { type: 'cta', action: 'createBezwaar', label: 'Bezwaar maken' },
		action,
		api,
	})
	assert.doesNotMatch(plain, /action-open-createBezwaar/)
	// The form leaves out the field the page gives.
	const form = await renderSfc('src/site/components/c/SchemaForm.vue', {
		action: { ...action, fieldConfigs: {} },
		api,
		preset: { againstCaseId: 'case-1' },
	})
	assert.doesNotMatch(form, /againstCaseId/)
	assert.match(form, /subject/)
})

test('on the primary colour the links are outlined buttons side by side', () => {
	const css = read('src/site/widgets/nlLinkList/NlLinkList.vue')
	assert.match(css, /\.nl-link-list--inverse \.utrecht-link-list \{[^}]*display: flex;[^}]*flex-direction: row;[^}]*flex-wrap: wrap;/)
	assert.match(
		css,
		/\.nl-link-list--inverse \.utrecht-link-list__link \{[^}]*border: 2px solid var\(--nldesign-color-primary-text, Canvas\);/,
		'board zuidwaard/PtStart: "Bel 0800 000 0000" and "Storing melden" as outlined buttons',
	)
	// No underline, also under the designed header's rule for link-list links.
	assert.match(css, /\.nl-link-list\.nl-link-list--inverse \.utrecht-link\.utrecht-link-list__link,\s*\.nl-link-list\.nl-link-list--tile \.utrecht-link\.utrecht-link-list__link \{\s*text-decoration-line: none;/)
})

test('a card without a heading that holds one link is a tile with an accent chevron', async () => {
	const tile = await renderSfc('src/site/widgets/nlLinkList/NlLinkList.vue', {
		display: 'card',
		links: [{ label: 'Storing melden', href: '/storing-melden', description: 'Geen warm water?' }],
	})
	assert.match(tile, /nl-link-list--card nl-link-list--tile|nl-link-list--tile/)
	assert.match(tile, /Storing melden<svg class="nl-link-list__chevron"/)
	assert.match(tile, /Geen warm water\?/)
	// A card with a heading, or with two links, stays a card of links.
	for (const props of [
		{ heading: 'Regelen', display: 'card', links: [{ label: 'A', href: '/a' }] },
		{ display: 'card', links: [{ label: 'A', href: '/a' }, { label: 'B', href: '/b' }] },
		{ display: 'inverse', links: [{ label: 'A', href: '/a' }] },
	]) {
		const html = await renderSfc('src/site/widgets/nlLinkList/NlLinkList.vue', props)
		assert.doesNotMatch(html, /nl-link-list--tile|nl-link-list__chevron/, JSON.stringify(props))
	}
	const css = read('src/site/widgets/nlLinkList/NlLinkList.vue')
	assert.match(css, /\.nl-link-list--tile \.utrecht-link-list__link::after \{[^}]*inset: 0;/, 'the whole tile is the link')
	assert.match(css, /\.nl-link-list__chevron \{[^}]*fill: var\(--nldesign-color-accent/)
})
