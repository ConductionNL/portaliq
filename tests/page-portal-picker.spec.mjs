#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// page-portal-picker.spec.mjs: the page form picks its portal from the
// existing portals, and a portal's own page list adds a page on that portal
// and opens the full list filtered to it.
//
// Usage:
//   node --test tests/page-portal-picker.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => JSON.parse(readFileSync(new URL(path, import.meta.url), 'utf8'))
const register = read('../lib/Settings/portaliq_register.json')
const manifest = read('../src/manifest.json')
const nl = read('../l10n/source/nl.json').translations

/**
 * The widget with this id on the page with this id.
 *
 * @param {string} pageId The page id.
 * @param {string} widgetId The widget id.
 * @return {object} The widget.
 */
function widget(pageId, widgetId) {
	const page = manifest.pages.find((p) => p.id === pageId)
	assert.ok(page, `page ${pageId} exists`)
	const found = page.config.widgets.find((w) => w.id === widgetId)
	assert.ok(found, `widget ${widgetId} exists`)
	return found
}

test('the page form offers the existing portals and stores the slug', () => {
	const portal = register.components.schemas.page.properties.portal
	assert.deepEqual(portal['x-options-from'], {
		register: 'portaliq',
		schema: 'portal',
		valueField: 'slug',
		labelField: 'title',
	})
	assert.equal(portal.type, 'string', 'the page keeps the slug, not a uuid')
	assert.ok(nl[portal.description], 'the field help is translated')
})

test("a portal's page list adds a page on that portal and opens the list filtered to it", () => {
	const content = widget('PortalDetail', 'portal-pages').content
	assert.deepEqual(content.filter, { portal: '@object.slug' }, 'the filter seeds the new page with the portal')
	assert.deepEqual(content.viewAllQuery, { portal: '@object.slug' })
	assert.equal(content.addLabel, 'Add page')
	assert.equal(nl['Add page'], 'Pagina toevoegen')
})
