#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// admin-menu-access.spec.mjs: the app menu shows a user only the pages their
// role may use (admin-menu-follows-roles). The predicates are read from the
// real manifest, and the menu filter is CnAppNav's own, so a teacher's menu
// here is the menu the app renders.
//
// Usage:
//   node --test tests/admin-menu-access.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { passesContextPredicates } from '../node_modules/@conduction/nextcloud-vue/src/utils/visibleIfContext.js'
import {
	ADMINISTRABLE_PORTALS_URL,
	entryAllowed,
	NEW_PORTAL_ACTION,
	normaliseAccess,
	routeAllowed,
	scopedPortalList,
	withAccess,
} from '../src/lib/adminAccess.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const MANIFEST = JSON.parse(readFileSync(join(ROOT, 'src', 'manifest.json'), 'utf8'))

/**
 * The menu labels CnAppNav renders for a set of flags, using its own
 * predicate evaluator on the manifest this app hands it. `appInstalled` is
 * CnAppNav's other check; integriq counts as installed here.
 *
 * @param {object} raw The flags as the server hands them.
 * @return {Array<string>} The visible menu entry ids.
 */
function visibleMenu(raw) {
	const manifest = withAccess(MANIFEST, normaliseAccess(raw))
	// A caption is a section divider, not a page: only entries that lead somewhere count.
	return manifest.menu
		.filter(
			(item) =>
				item.type !== 'caption'
				&& (!item.visibleIf
					|| passesContextPredicates(item.visibleIf, manifest.runtime)),
		)
		.map((item) => item.id)
}

const NONE = { admin: false, pages: false, accounts: false, accessRequests: false }

// Every staff member reads the residents' messages about their records
// (staff-screen-for-record-messages): Conversations has no access predicate.
test('a teacher sees the dashboard, News, Conversations and the documentation, and no administration', () => {
	assert.deepEqual(visibleMenu(NONE), [
		'Dashboard',
		'NewsMenu',
		'ConversationsMenu',
		'Documentation',
	])
})

test('a missing answer gives no administration either', () => {
	assert.deepEqual(visibleMenu(null), [
		'Dashboard',
		'NewsMenu',
		'ConversationsMenu',
		'Documentation',
	])
	assert.deepEqual(normaliseAccess({ admin: 'yes', pages: 1 }), NONE)
})

test('each flag opens its own pages', () => {
	assert.deepEqual(visibleMenu({ ...NONE, pages: true }), [
		'Dashboard',
		'Portals',
		'MediaMenu',
		'NoticesMenu',
		// The error reports on publications (publication-error-reports-and-withheld-notices).
		'PublicationReportsMenu',
		'NewsMenu',
		'ArticlesMenu',
		'ConversationsMenu',
		'Documentation',
	])
	assert.deepEqual(visibleMenu({ ...NONE, accounts: true }), [
		'Dashboard',
		'NewsMenu',
		'PortalAccounts',
		'ConversationsMenu',
		'InvitationsMenu',
		'Documentation',
	])
	assert.deepEqual(visibleMenu({ ...NONE, accessRequests: true }), [
		'Dashboard',
		'NewsMenu',
		'ConversationsMenu',
		'AccessRequestsMenu',
		'Documentation',
	])
})

test('an administrator sees every entry', () => {
	const all = { admin: true, pages: true, accounts: true, accessRequests: true }
	assert.equal(
		visibleMenu(all).length,
		MANIFEST.menu.filter((item) => item.type !== 'caption').length,
	)
})

test('a page hidden from the menu does not open by its address', () => {
	assert.equal(routeAllowed(MANIFEST, 'Themes', NONE), false)
	assert.equal(routeAllowed(MANIFEST, 'PortalAccounts', NONE), false)
	assert.equal(routeAllowed(MANIFEST, 'News', NONE), true)
	assert.equal(routeAllowed(MANIFEST, 'Dashboard', NONE), true)
	assert.equal(routeAllowed(MANIFEST, 'Themes', { ...NONE, admin: true }), true)
	// A page no menu entry leads to is the server's to refuse.
	assert.equal(routeAllowed(MANIFEST, 'NoSuchPage', NONE), true)
})

test('the router sends a typed address of a hidden page to the dashboard', () => {
	const main = readFileSync(join(ROOT, 'src', 'main.js'), 'utf8')
	assert.match(
		main,
		/router\.beforeEach\(\(to\) =>\s*routeAllowed\(manifest, String\(to\.name \|\| ''\), access\)\s*\? true\s*: \{ name: 'Dashboard' \},?\s*\)/,
	)
	assert.equal(routeAllowed(MANIFEST, 'Themes', NONE), false)
})

test('only access predicates are read by the guard', () => {
	assert.equal(
		entryAllowed({ visibleIf: { appInstalled: 'integriq' } }, NONE),
		true,
	)
	assert.equal(
		entryAllowed(
			{ visibleIf: { appInstalled: 'integriq', 'access.admin': true } },
			NONE,
		),
		false,
	)
	assert.equal(entryAllowed({}, NONE), true)
})

// operate-portals-per-organisation T12: the Portals admin list lists only the
// portals a non-administrator may administer.
test('a non-administrator reads the Portals list from the administrable-portals endpoint', () => {
	const manifest = withAccess(MANIFEST, normaliseAccess({ pages: true }))
	const page = manifest.pages.find((p) => p.id === 'Portals')
	assert.equal(page.config.entitySource, 'endpoint')
	assert.equal(page.config.sourceConfig.url, ADMINISTRABLE_PORTALS_URL)
	assert.equal(page.config.sourceConfig.rowsPath, 'results')
	assert.equal(page.config.sourceConfig.searchParam, '_search')
	assert.equal(page.config.rowRoute, 'PortalDetail')
	// The declared columns, filters and buttons stay.
	const declared = MANIFEST.pages.find((p) => p.id === 'Portals')
	assert.deepEqual(page.config.columns, declared.config.columns)
	assert.deepEqual(page.config.quickFilters, declared.config.quickFilters)
	// The bundled manifest is not changed.
	assert.equal(declared.config.entitySource, undefined)
})

test('a non-administrator is not offered New portal, which only an administrator may use', () => {
	const offered = (raw) => {
		const page = withAccess(MANIFEST, normaliseAccess(raw)).pages.find(
			(p) => p.id === 'Portals',
		)
		return [
			...(page.config.headerButtons || []).map((button) => button.action),
			...(page.config.headerActions || []).map((action) => action.id),
		]
	}
	assert.ok(
		offered({ admin: true, pages: true }).includes(NEW_PORTAL_ACTION),
		'the administrator keeps it',
	)
	assert.equal(offered({ pages: true }).includes(NEW_PORTAL_ACTION), false)
	// The other buttons stay.
	assert.ok(offered({ pages: true }).includes('export'))
	assert.ok(offered({ pages: true }).includes('import'))
})

test('an instance administrator keeps the Portals list as declared', () => {
	const manifest = withAccess(
		MANIFEST,
		normaliseAccess({ admin: true, pages: true }),
	)
	const page = manifest.pages.find((p) => p.id === 'Portals')
	assert.equal(
		page,
		MANIFEST.pages.find((p) => p.id === 'Portals'),
	)
	assert.equal(page.config.entitySource, undefined)
})

test('only the Portals list narrows', () => {
	const pages = scopedPortalList(MANIFEST.pages, normaliseAccess({ pages: true }))
	MANIFEST.pages.forEach((declared, i) => {
		if (declared.id !== 'Portals') {
			assert.equal(pages[i], declared)
		}
	})
	assert.equal(scopedPortalList(undefined, normaliseAccess({})), undefined)
})
