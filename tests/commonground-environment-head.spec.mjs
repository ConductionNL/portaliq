// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtEnvironment: the head of "Omgeving en apps" titles the
// page with the environment's address, lists its Nextcloud version, country,
// package and test environment on one line, opens the test environment and the
// workplace, and links the sibling pages Apps, Updates and Toegangsgegevens as
// tabs; under the environment the apps that are on draw as a grid. Configuration
// over the generic page head and block notes; every word comes from the
// client's own environment row.
//
// @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md
// @spec openspec/changes/page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-draw-tabs-to-its-sibling-pages
// @spec openspec/changes/page-head-tab-counts/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-shows-the-count-its-menu-entry-shows

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	blockNoteFor,
} from '../src/site/components/mijn/blockNotes.js'
import {
	filledHead,
	hostHeadButtons,
	pageHeadFor,
	tabsWithCounts,
} from '../src/site/lib/pageHead.js'

const heads = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
).portal.pageHeads

const env = {
	host: 'noorderwaard.commonground.nu',
	testHost: 'test.noorderwaard.commonground.nu',
	nextcloudVersion: '33.0.1',
	hostingLocation: 'NL',
	packageName: 'Gemeente',
}

const entry = { key: 'stackiq:clientEnvironments' }

test('the head is titled with the address and lists version, country, package and test environment', () => {
	const nl = filledHead(pageHeadFor(heads, entry, 'nl'), [[env]], 'nl')
	assert.equal(nl.title, 'noorderwaard.commonground.nu')
	assert.equal(
		nl.lede,
		'Nextcloud 33.0.1 · Nederland · pakket Gemeente · testomgeving test.noorderwaard.commonground.nu',
	)
	const en = filledHead(pageHeadFor(heads, entry, 'en'), [[env]], 'en')
	assert.equal(
		en.lede,
		'Nextcloud 33.0.1 · the Netherlands · package Gemeente · test environment test.noorderwaard.commonground.nu',
	)
})

test('a fact the row does not hold drops its part of the line, never shows an empty one', () => {
	const noTest = { ...env, testHost: '' }
	assert.equal(
		filledHead(pageHeadFor(heads, entry, 'nl'), [[noTest]], 'nl').lede,
		'Nextcloud 33.0.1 · Nederland · pakket Gemeente',
	)
	const abroad = { ...env, hostingLocation: 'DE' }
	assert.equal(
		filledHead(pageHeadFor(heads, entry, 'nl'), [[abroad]], 'nl').lede,
		'Nextcloud 33.0.1 · pakket Gemeente',
	)
})

test('the buttons open the test environment and the workplace from the row, and leave out an empty host', () => {
	const head = pageHeadFor(heads, entry, 'nl')
	const buttons = hostHeadButtons(head.actions, [[env]])
	assert.deepEqual(
		buttons.map((one) => [one.label, one.tone, one.href]),
		[
			['Open de testomgeving', 'secondary', 'https://test.noorderwaard.commonground.nu'],
			['Open de werkplek', 'primary', 'https://noorderwaard.commonground.nu'],
		],
	)
	const only = hostHeadButtons(head.actions, [[{ ...env, testHost: '' }]])
	assert.deepEqual(only.map((one) => one.label), ['Open de werkplek'])
})

test('Apps, Updates and Toegangsgegevens are tabs on each of the three pages, the current one marked', () => {
	for (const key of [
		'stackiq:clientEnvironments',
		'stackiq:clientMaintenance',
		'keepiq:credentialHandovers',
	]) {
		const tabs = pageHeadFor(heads, { key }, 'nl').tabs
		assert.deepEqual(
			tabs.map((one) => one.label),
			['Apps', 'Updates', 'Toegangsgegevens'],
		)
		const [app, page] = key.split(':')
		assert.deepEqual(
			tabs.filter((one) => one.current).map((one) => one.route),
			[`/mijn/${app}/${page}`],
		)
	}
	assert.deepEqual(
		pageHeadFor(heads, entry, 'en').tabs.map((one) => one.label),
		['Apps', 'Updates', 'Access details'],
	)
})

test('the apps on in the environment draw as a grid under the environment, not in the side column', () => {
	const notes = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	).portal.blockNotes
	const block = { app: 'stackiq', collection: 'clientEnvironments', type: 'collection' }
	for (const [locale, title] of [
		['nl', 'Aan in je omgeving'],
		['en', 'On in your environment'],
	]) {
		const note = blockNoteFor(notes, block, locale)
		assert.equal(note.title, title)
		assert.equal(note.widgets.length, 1)
		assert.equal(note.widgets[0].widgetKey, 'nlOwnApps')
		assert.equal(note.widgets[0].props.display, 'grid')
		assert.equal(note.widgets[0].props.appsField, 'apps')
	}
	assert.equal(
		asideNotesFor(notes, { app: 'stackiq', blocks: [block] }, 'nl').some(
			(note) => note.title === 'Aan in je omgeving',
		),
		false,
	)
})

test('a tab shows the count the menu shows beside the same page, and none where the menu shows none', () => {
	const tabs = [
		{ route: '/mijn/stackiq/clientEnvironments', label: 'Apps', current: true },
		{ route: '/mijn/stackiq/clientMaintenance', label: 'Updates', current: false },
		{ route: '/mijn/keepiq/credentialHandovers', label: 'Toegangsgegevens', current: false },
	]
	const groups = [
		{
			title: 'Omgeving en apps',
			items: [
				{ link: '/mijn/stackiq/clientEnvironments', name: 'Je omgeving' },
				{ link: '/mijn/stackiq/clientMaintenance', name: 'Updates', badge: '1', badgeLabel: '1 open' },
				{ link: '/mijn/keepiq/credentialHandovers', name: 'Toegangsgegevens' },
			],
		},
	]
	assert.deepEqual(
		tabsWithCounts(tabs, groups).map((tab) => [tab.label, tab.count, tab.countLabel]),
		[
			['Apps', undefined, undefined],
			['Updates', '1', '1 open'],
			['Toegangsgegevens', undefined, undefined],
		],
	)
	assert.deepEqual(tabsWithCounts(tabs, null), tabs)
	assert.deepEqual(tabsWithCounts(null, groups), [])
})

test('mijn-commonground counts the planned updates in the menu, so the Updates tab shows them', () => {
	const portal = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	).portal
	const text = JSON.stringify(portal)
	assert.match(
		text,
		/"stackiq:clientMaintenance":\{"collection":"clientMaintenance","where":\{"status":\["planned"\]\}\}/,
	)
	assert.match(text, /"--nldesign-website-head-tab-count-background-color":"#f6ad00"/)
})
