#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// app-shell.spec.mjs: the app shell renders one CnAppRoot, hands it the
// manifest, components, page types and registry it was given, and draws one
// object sidebar from the objectSidebarState channel a detail page fills.
//
// Usage:
//   node --test tests/app-shell.spec.mjs
//
// @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-003

import assert from 'node:assert/strict'
import { test } from 'node:test'

const { renderSfc } = await import('./support/render-sfc.mjs')

const SIDEBAR_MODULE =
	'@conduction/nextcloud-vue/dist/esm/components/CnObjectSidebar/CnObjectSidebar.vue.js'

// CnAppRoot records the props it received and, like a CnDetailPage below it,
// may fill the objectSidebarState channel the shell provides before drawing
// the sidebar slot.
const LIBRARY = `
import { h, inject } from 'vue'
export const CnAppRoot = {
	name: 'CnAppRoot',
	props: ['manifest', 'customComponents', 'pageTypes', 'registry', 'cellWidgets', 'appId', 'translate', 'permissions', 'requiresApps', 'aiCompanion'],
	setup(props, { slots }) {
		globalThis.__shellSeen = props
		const state = inject('objectSidebarState', null)
		if (globalThis.__shellOpen && state) {
			Object.assign(state, globalThis.__shellOpen)
		}
		return () => h('div', { 'data-root': props.appId }, slots.sidebar ? slots.sidebar({ pageSidebarComponent: null }) : [])
	},
}
`

const SIDEBAR = `
import { h } from 'vue'
export default {
	name: 'CnObjectSidebar',
	props: ['title', 'subtitle', 'objectType', 'objectId', 'register', 'schema', 'hiddenTabs', 'tabs', 'open'],
	render() {
		return h('aside', { 'data-sidebar': this.objectId, 'data-register': this.register, 'data-schema': this.schema }, this.title)
	},
}
`

const STUBS = {
	'@conduction/nextcloud-vue': LIBRARY,
	[SIDEBAR_MODULE]: SIDEBAR,
	'@nextcloud/l10n':
		'export const translate = (app, text) => text\nexport const t = translate\n',
	'@nextcloud/axios':
		'export default { get: async () => ({ data: {} }), post: async () => ({ data: {} }) }\n',
	'@nextcloud/router': 'export const generateUrl = (path) => path\n',
}

/**
 * Render the shell with the given props and an optional detail page that opens the sidebar.
 *
 * @param {object} props The shell's props.
 * @param {object|null} open What a detail page writes into objectSidebarState, or null.
 * @return {Promise<string>} The rendered markup.
 */
async function shell(props, open = null) {
	globalThis.window = globalThis.window ?? {}
	globalThis.__shellSeen = null
	globalThis.__shellOpen = open
	return renderSfc('src/App.vue', props, STUBS)
}

test('the shell renders one CnAppRoot and passes manifest, components, page types and registry through unchanged', async () => {
	const props = {
		manifest: { version: '2.0.0', pages: [{ id: 'home' }] },
		customComponents: { SettingsPage: { name: 'SettingsPage' } },
		pageTypes: { flows: { name: 'FlowsPage' } },
		registry: { widgets: {} },
	}
	const html = await shell(props)

	assert.equal(globalThis.__shellSeen.manifest, props.manifest)
	assert.equal(globalThis.__shellSeen.customComponents, props.customComponents)
	assert.equal(globalThis.__shellSeen.pageTypes, props.pageTypes)
	assert.equal(globalThis.__shellSeen.registry, props.registry)
	assert.equal(globalThis.__shellSeen.appId, 'portaliq')

	// Nothing of its own: the whole markup is CnAppRoot's, and with the
	// sidebar closed the slot draws nothing.
	assert.equal(html.match(/data-root=/g)?.length, 1)
	assert.match(
		html,
		/^<div data-root="portaliq">(<!--\[-->)?(<!--.*?-->)*(<!--\]-->)?<\/div>$/,
	)
	assert.doesNotMatch(html, /data-sidebar/)
})

test('a detail page that opens the channel gets the one sidebar, with its object', async () => {
	const html = await shell(
		{ manifest: { version: '2.0.0', pages: [] } },
		{
			active: true,
			objectId: 'abc-123',
			register: 'portaliq',
			schema: 'page',
			title: 'Over ons',
		},
	)

	assert.equal(html.match(/<aside/g)?.length, 1)
	assert.match(
		html,
		/<aside data-sidebar="abc-123" data-register="portaliq" data-schema="page">Over ons<\/aside>/,
	)
})
