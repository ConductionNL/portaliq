#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// publication-subject-title.spec.mjs: the publication detail block tells the
// page the publication's title once it is read, so the breadcrumb ends with
// that title; when the publication is not found it tells nothing and the trail
// keeps the page's words (REQ-RR3-004).
//
// Usage:
//   node --test tests/publication-subject-title.spec.mjs
//
// @spec openspec/specs/site-navigation/spec.md#requirement-a-publication-ends-the-breadcrumb-with-its-own-title-req-rr3-004

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { loadSfc } from './support/render-sfc.mjs'

const TITLE = 'Inspectierapport openbare verlichting wijk Lindelaan 2026'

async function tellSubject(state) {
	const block = await loadSfc('src/site/components/PublicationDetailBlock.vue', {
		'../../shared/i18n/index.js':
			'export function createTranslator() { return (key) => key }\n',
	})
	const emitted = []
	const host = { ...state, $emit: (name, value) => emitted.push([name, value]) }
	block.methods.tellSubject.call(host)
	return emitted
}

test('a read publication tells the page its title, which ends the breadcrumb', async () => {
	const emitted = await tellSubject({
		error: false,
		publication: { id: 'p1' },
		title: TITLE,
	})
	assert.deepEqual(emitted, [['subject', { title: TITLE }]])
})

test('a publication that is not found tells nothing, so the trail keeps the page words', async () => {
	assert.deepEqual(
		await tellSubject({ error: true, publication: { id: 'p1' }, title: TITLE }),
		[['subject', null]],
	)
	assert.deepEqual(
		await tellSubject({ error: false, publication: null, title: TITLE }),
		[['subject', null]],
	)
})
