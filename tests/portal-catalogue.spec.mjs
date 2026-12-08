/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The shared picker's cards and kinds on a portal page
 * (pages-on-shared-widget-gallery D4; REQ-SNW-001, board
 * portaliq/PtSiteWidgetGallery).
 *
 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-the-palette-must-mark-widgets-that-cannot-render-on-a-public-page
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { PORTAL_MIJN_SURFACE, PORTAL_PAGE_SURFACE, portalCatalogue, portalKinds } from '../src/editor/portalCatalogue.js'

const card = (type, extra = {}) => ({ type, title: type, line: '', kind: 'content', icon: '', synonyms: [], size: { w: 6, h: 4 }, miniature: type, ...extra })

test('the kinds are the board\'s six groups in order', () => {
	assert.deepEqual(portalKinds().map((kind) => kind.label), ['Inhoud', 'Navigatie', 'Formulieren', 'Terugkoppeling', 'Mijn omgeving', 'Opmaak'])
	assert.deepEqual(portalKinds().map((kind) => kind.id), ['content', 'nav', 'forms', 'feedback', 'mijn', 'layout'])
})

test('what the public renderer mounts is placeable, everything else greyed after it, never hidden', () => {
	let asked = null
	const catalogue = (options) => {
		asked = options
		return [
			card('calendar', { unavailable: { reason: 'Not on a public page' } }),
			card('markdown', { unavailable: { reason: 'Not available here' } }),
			card('heading'),
			card('mijnCases'),
		]
	}
	const registry = { markdown: { surfaces: ['app-dashboard'] }, mijnCases: { surfaces: [PORTAL_MIJN_SURFACE] }, heading: {} }
	const cards = portalCatalogue({ catalogue, registry, publicKeys: ['markdown', 'heading'] })

	assert.equal(asked.surface, PORTAL_PAGE_SURFACE)
	assert.equal(asked.host, 'public')
	assert.ok(asked.alsoFrom.includes(PORTAL_MIJN_SURFACE) && asked.alsoFrom.includes('app-dashboard'))
	assert.ok(!asked.alsoFrom.includes(PORTAL_PAGE_SURFACE))

	assert.deepEqual(cards.map((c) => c.type), ['markdown', 'heading', 'calendar', 'mijnCases'])
	// A public key the library lists for other surfaces is placeable.
	assert.equal(cards[0].unavailable, undefined)
	assert.equal(cards[1].unavailable, undefined)
	for (const greyed of cards.slice(2)) {
		assert.equal(greyed.unavailable.reason, 'Not on a public page')
	}
})
