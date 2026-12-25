#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-overview-no-object-tables.spec.mjs: the portal page's Overzicht tab
// is nextcloud-vue's `data` widget over the portal schema. That widget draws a
// list of objects as a small table inside one field cell, which in a two column
// grid breaks every word over several lines (design audit 15 Dec 2026,
// portaliq blocker: "Layout of contributed blocks" read "pip / elin / q").
// No list of objects may reach that grid: each is excluded, and is read and
// changed in the site editor, an Instellingen section or a side card.
//
// Usage:
//   node --test tests/portal-overview-no-object-tables.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (name) => readFileSync(new URL(`../${name}`, import.meta.url), 'utf8')
const MANIFEST = JSON.parse(read('src/manifest.json'))
const REGISTER = JSON.parse(read('lib/Settings/portaliq_register.json'))
const PORTAL = REGISTER.components.schemas.portal.properties
const DETAIL = MANIFEST.pages.find((page) => page.id === 'PortalDetail').config
const overview = DETAIL.widgets.find((w) => w.id === 'portal-data')

const objectLists = Object.entries(PORTAL)
	.filter(([, p]) => p.type === 'array' && p.items?.type === 'object')
	.map(([key]) => key)

test('the Overzicht grid is the schema-driven data widget without a whitelist', () => {
	assert.equal(overview.type, 'data')
	assert.equal(overview.content.include, undefined)
})

test('no list of objects in the portal schema reaches the Overzicht grid', () => {
	assert.ok(objectLists.includes('blockLayout'), 'blockLayout is a list of objects')
	assert.ok(objectLists.includes('blockNotes'), 'blockNotes is a list of objects')
	const excluded = new Set(overview.content.exclude ?? [])
	for (const key of objectLists) {
		assert.ok(excluded.has(key), `"${key}" is a list of objects and would draw as a table in Overzicht`)
	}
})

test('every excluded field is a property the portal schema has', () => {
	for (const key of overview.content.exclude) {
		assert.ok(PORTAL[key], `the portal schema has no "${key}"`)
	}
})
