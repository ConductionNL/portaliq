// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the account card, the notice switches and the tiles share: whether
// someone is signed in, the signed-out prompt's props and the translator.
//
// @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { instance } from './support/page-instance.mjs'
import { loadSfc } from './support/render-sfc.mjs'

const WIDGETS = [
	'nlOwnAccount/NlOwnAccount',
	'nlOwnNotices/NlOwnNotices',
	'nlOwnTiles/NlOwnTiles',
]
const routes = [{ id: 'digid' }]

for (const name of WIDGETS) {
	const component = await loadSfc(`src/site/widgets/${name}.vue`)

	test(`${name}: signed in only with a shell that carries an api`, () => {
		assert.equal(instance(component, {}).signedIn, false)
		assert.equal(instance(component, { mijn: { nav: [] } }).signedIn, false)
		assert.equal(instance(component, { mijn: { api: {} } }).signedIn, true)
	})

	test(`${name}: the signed-out prompt gets the heading, the ways in and the page language`, () => {
		const ctx = instance(component, {
			label: 'Mijn gegevens',
			signInRoutes: routes,
			locale: 'en',
		})
		assert.deepEqual(ctx.promptProps, {
			label: 'Mijn gegevens',
			signInRoutes: routes,
			locale: 'en',
		})
	})

	test(`${name}: the shell's words and language go before the page's`, () => {
		const shell = {
			api: {},
			t: (key) => (key === 'Own' ? 'Eigen' : key),
			locale: 'en',
		}
		const ctx = instance(component, { mijn: shell, locale: 'nl' })
		assert.equal(ctx.tr('Own'), 'Eigen')
		assert.equal(ctx.tr('Loading'), 'Loading')
		assert.equal(
			instance(component, { locale: 'nl' }).tr('Loading'),
			'Bezig met laden',
		)
	})
}
