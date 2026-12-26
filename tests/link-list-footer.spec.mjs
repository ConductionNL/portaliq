#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// link-list-footer.spec.mjs: a link list may draw a part under its links, as
// board conduction/PtAccount does under the account menu: "Je organisatie",
// the signed-in organisation's name and "Naar Team".
//
// Usage:
//   node --test tests/link-list-footer.spec.mjs
//
// @spec openspec/changes/link-list-footer/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-a-footer-under-its-links

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { listFooter } from '../src/site/widgets/nlLinkList/footer.js'
import { metaOf } from '../src/site/widgets/nlLinkList/meta.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const SFC = readFileSync(join(ROOT, 'src/site/widgets/nlLinkList/NlLinkList.vue'), 'utf8')
const SITE = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijn-conduction.json'), 'utf8'))

const ORGANISATION = {
	caption: 'Je organisatie',
	captions: { en: 'Your organisation' },
	text: '{organisationName}',
	link: { label: 'Naar Team', labels: { en: 'Go to Team' }, href: '/team' },
}

test('the footer names the signed-in organisation and links to the team, in the page language', () => {
	assert.deepEqual(listFooter(ORGANISATION, { language: 'nl', organisation: 'Gemeente Zuiddrecht' }), {
		caption: 'Je organisatie',
		text: 'Gemeente Zuiddrecht',
		link: { label: 'Naar Team', href: '/team', route: '/team' },
	})
	assert.deepEqual(listFooter(ORGANISATION, { language: 'en', organisation: 'Gemeente Zuiddrecht' }), {
		caption: 'Your organisation',
		text: 'Gemeente Zuiddrecht',
		link: { label: 'Go to Team', href: '/team', route: '/team' },
	})
})

test('without a signed-in organisation the name line is left out, the rest stays', () => {
	const footer = listFooter(ORGANISATION, { language: 'nl', organisation: '' })
	assert.equal(footer.text, '')
	assert.equal(footer.caption, 'Je organisatie')
	assert.equal(footer.link.label, 'Naar Team')
})

test('a link without words or without an address the site can open is left out', () => {
	assert.equal(listFooter({ caption: 'X', link: { href: '/team' } }, { language: 'nl', organisation: '' }).link, null)
	assert.equal(listFooter({ caption: 'X', link: { label: 'Team', href: 'javascript:alert(1)' } }, { language: 'nl', organisation: '' }).link, null)
	assert.equal(listFooter({ caption: 'X', link: { label: 'Team' } }, { language: 'nl', organisation: '' }).link, null)
})

test('no footer, or one with no words, draws nothing', () => {
	for (const none of [undefined, null, '', 'footer', [], {}, { caption: ' ', text: '{organisationName}' }]) {
		assert.equal(listFooter(none, { language: 'nl', organisation: '' }), null)
	}
})

test('the widget declares, draws and offers the footer', () => {
	assert.match(SFC, /footer: \{ type: Object, default: null \}/)
	assert.match(SFC, /data-testid="nl-link-list-footer"/)
	assert.match(SFC, /siteOrganisationName/)
	assert.ok(metaOf.fields.some((field) => field.name === 'footer' && field.kind === 'json'))
})

test('the mijn-conduction account menu ends with the organisation part, in Dutch and English, as board PtAccount', () => {
	const rails = SITE.pages
		.filter((page) => page.route === '/account')
		.map((page) => ({
			locale: page.locale,
			rail: page.body.widgets.find((widget) => widget.widgetKey === 'nlLinkList' && widget.props.display === 'side'),
		}))
	assert.deepEqual(rails.map((page) => page.locale).sort(), ['en', 'nl'])
	for (const { locale, rail } of rails) {
		const footer = listFooter(rail.props.footer, { language: locale, organisation: 'Gemeente Zuiddrecht' })
		assert.equal(footer.text, 'Gemeente Zuiddrecht')
		assert.equal(footer.link.route, '/team')
		assert.equal(rail.props.links.length, 4, 'the menu itself has the board\'s four entries')
		assert.ok(rail.props.links.every((link) => link.href !== '/team'), 'Team moves from the menu to the footer')
	}
})
