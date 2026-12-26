// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The three environment pages of mijn-commonground carry the same tabs under
// their head (board commonground/PtEnvironment and PtCredentials), and the
// current page is the one whose route is on screen.
//
// @spec openspec/changes/commonground-environment-tabs/specs/portal-contribution-contract/spec.md#requirement-the-environment-pages-share-one-row-of-tabs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
)
const PAGES = [
	'stackiq:clientEnvironments',
	'stackiq:clientMaintenance',
	'keepiq:credentialHandovers',
]

test('every environment page head lists the same tabs, in both languages', () => {
	const heads = site.portal.pageHeads
	const first = JSON.stringify(heads[PAGES[0]].tabs)
	for (const page of PAGES) {
		const tabs = heads[page].tabs
		assert.equal(tabs.length, 3, page)
		assert.equal(JSON.stringify(tabs), first, page)
		for (const tab of tabs) {
			assert.match(tab.route, /^\/mijn\/\w+\/\w+$/)
			assert.ok(tab.label && tab.labels.en, tab.route)
		}
	}
})

test('each tab opens a page that has a head of its own', () => {
	const heads = site.portal.pageHeads
	for (const tab of heads[PAGES[0]].tabs) {
		const [, , app, collection] = tab.route.split('/')
		assert.ok(heads[`${app}:${collection}`], tab.route)
	}
})
