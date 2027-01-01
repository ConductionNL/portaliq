#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-record-path.spec.mjs: a short path splits into the page it names and
// the record segment after it (short-paths-for-pages-and-records REQ-SRH-006,
// portaliq#6046).
//
// Usage:
//   node --test tests/site-record-path.spec.mjs
//
// @spec openspec/changes/short-paths-for-pages-and-records/specs/portal-settings/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	recordIdOfSegment,
	segmentOfEntry,
} from '../src/site/lib/publicRecordsApi.js'
import {
	addressOfRecord,
	pageRouteOf,
	recordPathOf,
} from '../src/site/lib/siteAddress.js'

const pages = ['/', '/afval', '/bestuur', '/bestuur/besluiten']

test('a page path has no record segment', () => {
	assert.deepEqual(recordPathOf('/bestuur/besluiten', pages), {
		route: '/bestuur/besluiten',
		segment: '',
	})
	assert.deepEqual(recordPathOf('/bestuur/besluiten/', pages), {
		route: '/bestuur/besluiten',
		segment: '',
	})
	assert.deepEqual(recordPathOf('/', pages), { route: '/', segment: '' })
})

test('the last segment under a page is the record', () => {
	assert.deepEqual(
		recordPathOf(
			'/bestuur/besluiten/vaststelling-afvalstoffenheffing-2027',
			pages,
		),
		{
			route: '/bestuur/besluiten',
			segment: 'vaststelling-afvalstoffenheffing-2027',
		},
	)
	assert.deepEqual(recordPathOf('/afval/b%C3%A9ta', pages), {
		route: '/afval',
		segment: 'béta',
	})
})

test('a path under no page is not read as a record', () => {
	assert.deepEqual(recordPathOf('/onbekend/iets', pages), {
		route: '/onbekend/iets',
		segment: '',
	})
	assert.deepEqual(recordPathOf('/bestuur/besluiten/a/b', pages), {
		route: '/bestuur/besluiten/a/b',
		segment: '',
	})
})

test('a malformed escape stays as written', () => {
	assert.deepEqual(recordPathOf('/afval/%E0%A4%A', pages), {
		route: '/afval',
		segment: '%E0%A4%A',
	})
})

const root = { addressing: { root: true } }
const long = { addressing: { root: false } }

test('on a root host a record link is a path under its page', () => {
	assert.equal(
		addressOfRecord(
			'0b6f-1',
			'https://zuiddrecht.nl/bestuur/besluiten?lang=en',
			root,
		).toString(),
		'https://zuiddrecht.nl/bestuur/besluiten/0b6f-1?lang=en',
	)
	assert.equal(
		addressOfRecord('a b/c', 'https://zuiddrecht.nl/afval', root).toString(),
		'https://zuiddrecht.nl/afval/a%20b%2Fc',
	)
})

test('from a record path the next record replaces the segment', () => {
	assert.equal(
		addressOfRecord(
			'two',
			'https://zuiddrecht.nl/bestuur/besluiten/one',
			root,
			'one',
		).toString(),
		'https://zuiddrecht.nl/bestuur/besluiten/two',
	)
})

test('on the long address and under home a record stays in ?record=', () => {
	assert.equal(
		addressOfRecord(
			'x',
			'https://cloud.example/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fbestuur%2Fbesluiten',
			long,
		).toString(),
		'https://cloud.example/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fbestuur%2Fbesluiten&record=x',
	)
	assert.equal(
		addressOfRecord(
			'x',
			'https://cloud.example/index.php/apps/portaliq/site/bestuur/besluiten/one',
			long,
			'one',
		).toString(),
		'https://cloud.example/index.php/apps/portaliq/site?route=%2Fbestuur%2Fbesluiten&record=x',
	)
	assert.equal(
		addressOfRecord('x', 'https://zuiddrecht.nl/', root).toString(),
		'https://zuiddrecht.nl/?record=x',
	)
})

test('the page of a record path is the route without its segment', () => {
	assert.equal(pageRouteOf('/bestuur/besluiten/one', 'one'), '/bestuur/besluiten')
	assert.equal(pageRouteOf('/bestuur/besluiten', ''), '/bestuur/besluiten')
	assert.equal(pageRouteOf('/bestuur/besluiten', 'other'), '/bestuur/besluiten')
	// One segment is a page, never a record under home (App.vue parentRoute).
	assert.equal(pageRouteOf('/one', 'one'), '/one')
})

test('an entry is named by its pathProperty, else by its id', () => {
	const entry = { id: 'u-1', title: 'Besluit', slug: 'vaststelling-2027' }
	assert.equal(segmentOfEntry(entry, 'slug'), 'vaststelling-2027')
	assert.equal(segmentOfEntry(entry, ''), 'u-1')
	assert.equal(segmentOfEntry({ id: 'u-2', title: 'Zonder' }, 'slug'), 'u-2')
})

test('a segment finds its record by pathProperty first, then as an id', () => {
	const entries = [
		{ id: 'u-1', slug: 'vaststelling-2027' },
		{ id: 'u-2', slug: 'u-1' },
	]
	assert.equal(recordIdOfSegment(entries, 'vaststelling-2027', 'slug'), 'u-1')
	assert.equal(recordIdOfSegment(entries, 'u-9', 'slug'), 'u-9')
	// The slug is read first, also when another record's id has that value.
	assert.equal(recordIdOfSegment(entries, 'u-1', 'slug'), 'u-2')
	assert.equal(
		recordIdOfSegment(entries, 'vaststelling-2027', ''),
		'vaststelling-2027',
	)
	assert.equal(recordIdOfSegment(entries, '', 'slug'), '')
})
