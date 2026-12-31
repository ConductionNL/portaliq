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
import { recordPathOf } from '../src/site/lib/siteAddress.js'

const pages = ['/', '/afval', '/bestuur', '/bestuur/besluiten']

test('a page path has no record segment', () => {
	assert.deepEqual(recordPathOf('/bestuur/besluiten', pages), { route: '/bestuur/besluiten', segment: '' })
	assert.deepEqual(recordPathOf('/bestuur/besluiten/', pages), { route: '/bestuur/besluiten', segment: '' })
	assert.deepEqual(recordPathOf('/', pages), { route: '/', segment: '' })
})

test('the last segment under a page is the record', () => {
	assert.deepEqual(
		recordPathOf('/bestuur/besluiten/vaststelling-afvalstoffenheffing-2027', pages),
		{ route: '/bestuur/besluiten', segment: 'vaststelling-afvalstoffenheffing-2027' },
	)
	assert.deepEqual(recordPathOf('/afval/b%C3%A9ta', pages), { route: '/afval', segment: 'béta' })
})

test('a path under no page is not read as a record', () => {
	assert.deepEqual(recordPathOf('/onbekend/iets', pages), { route: '/onbekend/iets', segment: '' })
	assert.deepEqual(recordPathOf('/bestuur/besluiten/a/b', pages), { route: '/bestuur/besluiten/a/b', segment: '' })
})

test('a malformed escape stays as written', () => {
	assert.deepEqual(recordPathOf('/afval/%E0%A4%A', pages), { route: '/afval', segment: '%E0%A4%A' })
})
