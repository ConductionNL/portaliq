#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// admin-settings-tabs.spec.mjs: the admin page is one shell with tabs
// (hydra admin-settings-tabs row 4, ADR-004 Settings): General with the
// version card, Sign-in and access, Visitors and Actions; the open tab is
// the address fragment, and a link to a section opens the section's tab.
//
// Usage:
//   node --test tests/admin-settings-tabs.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { loadSfc } from './support/render-sfc.mjs'

globalThis.t = (app, text) => `t:${text}`

const STUBS = {
	'@nextcloud/axios': 'export default { get: async () => ({ data: {} }), put: async () => ({ data: {} }), post: async () => ({ data: {} }) }',
	'@nextcloud/router': 'export const generateUrl = (path) => `/nc${path}`',
	'@nextcloud/initial-state': 'export const loadState = (app, key, fallback) => (key === \'version\' ? \'1.2.3\' : fallback)',
	'@conduction/nextcloud-vue': 'export const CnAdminSettingsShell = {}',
	'@nextcloud/vue': `
		export const NcButton = {}, NcCheckboxRadioSwitch = {}, NcNoteCard = {}, NcSelect = {},
			NcSettingsSection = {}, NcTextField = {}, NcPasswordField = {}, NcLoadingIcon = {}
	`,
}

const VIEW = await loadSfc('src/views/AdminRoot.vue', STUBS)
const SOURCE = readFileSync(new URL('../src/views/AdminRoot.vue', import.meta.url), 'utf8')
const TEMPLATE = SOURCE.slice(0, SOURCE.indexOf('<script>'))

/**
 * A browser address double, enough for the page's fragment handling.
 *
 * @param {string} href The address.
 * @return {object} The window double.
 */
function windowAt(href) {
	const win = {
		location: new URL(href),
		history: {
			state: null,
			replaceState(state, title, next) {
				win.location = new URL(next)
			},
		},
	}
	return win
}

/**
 * The template between a tab slot's opening and its closing tag.
 *
 * @param {string} id The tab id.
 * @return {string} Its markup.
 */
function tab(id) {
	const start = TEMPLATE.indexOf(`<template #tab-${id}>`)
	assert.ok(start > -1, `no slot for tab ${id}`)
	const next = TEMPLATE.indexOf('<template #tab-', start + 1)
	return TEMPLATE.slice(start, next === -1 ? TEMPLATE.length : next)
}

test('the shell draws four tabs, underline, lazy, the tab in the fragment, the version card on General', () => {
	const vm = { ...VIEW.data.call({ t: globalThis.t }), t: globalThis.t }
	assert.deepEqual(VIEW.computed.adminTabs.call(vm), [
		{ id: 'general', label: 't:General' },
		{ id: 'access', label: 't:Sign-in and access' },
		{ id: 'visitors', label: 't:Visitors' },
		{ id: 'actions', label: 't:Actions' },
	])
	assert.equal(vm.appVersion, '1.2.3')
	for (const prop of [':tabs="adminTabs"', 'tabsVariant="underline"', '\n\t\tlazyTabs\n', '\n\t\ttabInFragment>', 'look="board"', ':appVersion="appVersion"']) {
		assert.ok(TEMPLATE.includes(prop), `shell lacks ${prop.trim()}`)
	}
	assert.ok(!TEMPLATE.includes(':showVersionCard="false"'), 'the version card is shown on General')
})

test('every section sits on the tab the board draws it on', () => {
	const general = TEMPLATE.slice(0, TEMPLATE.indexOf('<template #tab-'))
	assert.ok(general.includes("t('portaliq', 'Organisation')"))
	assert.ok(general.includes("t('portaliq', 'Page editors')"))
	const access = tab('access')
	const order = ['id="section-portal-auth-edge"', 'id="section-email-link"', 'id="section-internal-address"'].map((needle) => access.indexOf(needle))
	assert.ok(order.every((index) => index > -1), 'access holds auth edge, e-mail link and internal address')
	assert.deepEqual(order, [...order].sort((a, b) => a - b))
	assert.ok(tab('visitors').includes('id="section-visitor-geography"'))
	assert.ok(tab('actions').includes("t('portaliq', 'Actions')"))
})

test('a link to a section opens its tab and scrolls to it once; a tab fragment stays as it is', () => {
	globalThis.window = windowAt('https://nc.example/settings/admin/portaliq#section-visitor-geography')
	let vm = VIEW.data.call({ t: globalThis.t })
	assert.equal(vm.pendingSection, 'section-visitor-geography')
	assert.equal(globalThis.window.location.hash, '#visitors')

	globalThis.window = windowAt('https://nc.example/settings/admin/portaliq#access')
	vm = VIEW.data.call({ t: globalThis.t })
	assert.equal(vm.pendingSection, '')
	assert.equal(globalThis.window.location.hash, '#access')

	const scrolled = []
	globalThis.document = { getElementById: (id) => (id === 'section-visitor-geography' ? { scrollIntoView: () => scrolled.push(id) } : null) }
	const page = { pendingSection: 'section-visitor-geography' }
	VIEW.methods.scrollToPendingSection.call(page)
	VIEW.methods.scrollToPendingSection.call(page)
	assert.deepEqual(scrolled, ['section-visitor-geography'])
	const gone = { pendingSection: 'section-gone' }
	VIEW.methods.scrollToPendingSection.call(gone)
	assert.equal(gone.pendingSection, '')
	delete globalThis.window
	delete globalThis.document
})

test('every section a connection links to has a tab', () => {
	const declaration = JSON.parse(readFileSync(new URL('../lib/Settings/connections.json', import.meta.url), 'utf8'))
	for (const connection of declaration.connections) {
		if (!connection.settingsUrl) {
			continue
		}
		const section = connection.settingsUrl.slice(connection.settingsUrl.indexOf('#') + 1)
		assert.ok(SOURCE.includes(`'${section}': '`), `${connection.key} links to ${section}, which no tab holds`)
	}
})
