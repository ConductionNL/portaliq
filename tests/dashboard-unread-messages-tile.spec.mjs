#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// dashboard-unread-messages-tile.spec.mjs: the staff dashboard tile "Unread
// messages" counts the portalMessage objects that are not read, and nothing
// else (supplier-portal REQ-CRG-003, scenario "Three messages wait"). The
// count is the stats-block entry's filter, so the test pins the entry, the
// property it filters on and the Dutch label.
//
// Usage:
//   node --test tests/dashboard-unread-messages-tile.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (name) => readFileSync(new URL(`../${name}`, import.meta.url), 'utf8')
const MANIFEST = JSON.parse(read('src/manifest.json'))
const REGISTER = JSON.parse(read('lib/Settings/portaliq_register.json'))
const NL = JSON.parse(read('l10n/source/nl.json')).translations
const DASHBOARD = MANIFEST.pages.find((page) => page.id === 'Dashboard').config
const entries = DASHBOARD.widgets
	.filter((widget) => widget.type === 'stats-block')
	.flatMap((widget) => widget.props?.entries ?? [])
const tile = entries.find((entry) => entry.title === 'Unread messages')

test('the dashboard has one Unread messages tile that counts portal messages', () => {
	assert.equal(entries.filter((entry) => entry.title === 'Unread messages').length, 1)
	assert.equal(tile.register, 'portaliq')
	assert.equal(tile.schema, 'portalMessage')
})

test('the tile counts only the messages that are not read', () => {
	assert.deepEqual(tile.filter, { read: false })
})

test('the filter names a real boolean property of the message schema', () => {
	const property = REGISTER.components.schemas.portalMessage.properties.read
	assert.equal(property.type, 'boolean')
})

test('the tile label is translated for the Dutch dashboard', () => {
	assert.equal(NL['Unread messages'], 'Ongelezen berichten')
})
