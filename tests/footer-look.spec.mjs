// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal may stand its footer on a light ground with only its menu columns
// (`footer.ground`, `footer.brandColumn`; board rijkshuisstijl/PtFooter).

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { footerBarLinks, footerContentOf, footerIn } from '../src/site/lib/shellData.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('a footer that sets neither keeps the brand ground and the brand column', () => {
	const content = footerContentOf({ footer: { colophon: 'Gemeente Voorbeeld' } })
	assert.equal('ground' in content, false)
	assert.equal('brandColumn' in content, false)
	const odd = footerContentOf({ footer: { ground: 'purple', brandColumn: 'no' } })
	assert.equal('ground' in odd, false)
	assert.equal('brandColumn' in odd, false)
})

test('a light footer without its brand column keeps its look in every language', () => {
	const footer = {
		ground: 'light',
		brandColumn: false,
		colophon: 'Voorbeeld.',
		translations: { en: { colophon: 'Example.' } },
	}
	for (const locale of ['nl', 'en', 'en-GB']) {
		const content = footerContentOf({ footer: footerIn(footer, locale) })
		assert.equal(content.ground, 'light', locale)
		assert.equal(content.brandColumn, false, locale)
	}
	assert.equal(footerContentOf({ footer: footerIn(footer, 'en') }).colophon, 'Example.')
})

test('the footer block leaves the brand column out and marks the light ground', () => {
	const vue = read('src/site/components/FooterColumns.vue')
	assert.match(vue, /'pq-footer--light': content\.ground === 'light'/)
	assert.match(vue, /const\s*brand\s*=\s*this\.content\.brandColumn\s*!==\s*false\s*\?/)
	const css = read('css/site-theme.css')
	assert.match(css, /\.ac-footer\.pq-footer--light > \.pq-footer__band--content \{[^}]*border-block-start: 4px solid var\(--nldesign-color-primary\)/)
	assert.match(css, /\.ac-footer\.pq-footer--light > \.pq-footer__band--content ul \{[^}]*list-style: none/)
})

test('the ministry portal draws board PtFooter: light ground, no brand column', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	assert.equal(site.portal.footer.ground, 'light')
	assert.equal(site.portal.footer.brandColumn, false)
	const register = JSON.parse(read('lib/Settings/portaliq_register.json'))
	const footer = register.components.schemas.portal.properties.footer.properties
	assert.deepEqual(footer.ground.enum, ['brand', 'light'])
	assert.equal(footer.brandColumn.type, 'boolean')
})

test('a footer drawn as one row keeps its layout in every language and drops any other', () => {
	const footer = { layout: 'bar', colophon: 'Voorbeeld B.V.', translations: { en: { colophon: 'Example Ltd.' } } }
	for (const locale of ['nl', 'en', 'en-GB']) {
		assert.equal(footerContentOf({ footer: footerIn(footer, locale) }).layout, 'bar', locale)
	}
	assert.equal('layout' in footerContentOf({ footer: { layout: 'columns' } }), false)
	assert.equal('layout' in footerContentOf({ footer: { layout: 'stack' } }), false)
})

test('the bar lists every menu link once, then the legal links no menu carries', () => {
	const menus = [
		{ title: 'Hulp', items: [{ name: 'Support', link: '/support' }, { name: 'Privacy', link: '/privacy' }] },
		{ title: 'Leeg', items: [{ name: '', link: '/nergens' }, { name: 'Zonder adres', link: '' }] },
	]
	const legal = [{ label: 'Privacy', href: '/privacy' }, { label: 'Toegankelijkheid', href: '/toegankelijkheid' }]
	assert.deepEqual(footerBarLinks(menus, legal), [
		{ label: 'Support', href: '/support' },
		{ label: 'Privacy', href: '/privacy' },
		{ label: 'Toegankelijkheid', href: '/toegankelijkheid' },
	])
	assert.deepEqual(footerBarLinks(undefined, undefined), [])
})

test('the client portal of Conduction draws board conduction/PtFooter as one row', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	assert.equal(site.portal.footer.layout, 'bar')
	assert.match(site.portal.footer.colophon, /KVK \d{8}/)
	const register = JSON.parse(read('lib/Settings/portaliq_register.json'))
	assert.deepEqual(register.components.schemas.portal.properties.footer.properties.layout.enum, ['columns', 'bar'])
	const vue = read('src/site/components/FooterColumns.vue')
	assert.match(vue, /v-if="content\.layout === 'bar'"/)
	const css = read('css/site-theme.css')
	assert.match(css, /\.pq-footer--bar \.pq-footer__bar \{[^}]*min-block-size: 72px/)
})
