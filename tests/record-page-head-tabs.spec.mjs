// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A record page shows the tabs of its page head under its own head (board
// commonground/PtEnvironment: Apps, Updates and Toegangsgegevens under the
// environment). openspec/changes/record-page-head-tabs.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { headTabs, isCurrentOn, pageHeadFor } from '../src/site/lib/pageHead.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
const portal = site.portal || site
const environment = { key: 'stackiq:environment' }

test('the environment page of mijn-commonground carries Apps, Updates and Toegangsgegevens, Apps current', () => {
	const nl = pageHeadFor(portal.pageHeads, environment, 'nl')
	assert.deepEqual(
		nl.tabs.map((tab) => [tab.label, tab.current]),
		[['Apps', true], ['Updates', false], ['Toegangsgegevens', false]],
	)
	const en = pageHeadFor(portal.pageHeads, environment, 'en')
	assert.deepEqual(en.tabs.map((tab) => tab.label), ['Apps', 'Updates', 'Access details'])
	assert.equal(en.tabs[0].current, true)
})

test('a tab is current where its currentOn names the page, one name or a list', () => {
	assert.equal(isCurrentOn('stackiq:environment', environment), true)
	assert.equal(isCurrentOn(['x:y', 'stackiq:environment'], environment), true)
	assert.equal(isCurrentOn('inbox', { special: 'inbox' }), true)
	assert.equal(isCurrentOn('stackiq:other', environment), false)
	assert.equal(isCurrentOn('', { key: '' }), false)
	assert.equal(isCurrentOn(undefined, environment), false)
	assert.equal(isCurrentOn('stackiq:environment', null), false)
})

test('without currentOn a tab is current only on its own route', () => {
	const tabs = headTabs(
		[
			{ route: '/mijn/stackiq/clientEnvironments', label: 'Apps' },
			{ route: '/mijn/stackiq/clientMaintenance', label: 'Updates' },
		],
		'nl',
		{ key: 'stackiq:clientMaintenance' },
	)
	assert.deepEqual(tabs.map((tab) => tab.current), [false, true])
	const onRecord = headTabs([{ route: '/mijn/stackiq/clientEnvironments', label: 'Apps' }], 'nl', environment)
	assert.equal(onRecord[0].current, false)
})

test('a record page without tabs draws no tab row', () => {
	assert.equal(pageHeadFor({ 'stackiq:environment': {} }, environment, 'nl'), null)
	assert.equal(pageHeadFor({}, environment, 'nl'), null)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /v-if="recordTabs\.length > 0"/)
	assert.match(page, /data-testid="record-head-tabs"/)
	assert.match(page, /pageHeadFor\(this\.portal\?\.pageHeads, this\.entry, this\.lang\)\?\.tabs \|\| \[\]/)
})

test('the tab row takes its own line and scrolls with the list tabs styles', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /class="pq-account__tabs pq-record__tabs"/)
	assert.match(page, /\.pq-record__tabs \{\s*flex: 1 0 100%;/)
})

test('the register describes a tab currentOn', () => {
	const register = JSON.parse(read('lib/Settings/portaliq_register.json'))
	const tab = register.components.schemas.portal.properties.pageHeads.additionalProperties.properties.tabs.items
	assert.ok(tab.properties.currentOn)
})
