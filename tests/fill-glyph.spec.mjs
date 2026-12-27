#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// fill-glyph.spec.mjs: the filled 24x24 icon the intake form's confirmation,
// FormIntro and FormUnavailable draw (FillGlyph), and that those three no
// longer draw the svg themselves.
//
// Usage:
//   node --test tests/fill-glyph.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

test('the glyph is a decorative square svg in the text colour with the given path', async () => {
	const html = await renderSfc('src/site/components/forms/FillGlyph.vue', {
		d: 'M1,2H3',
		size: 20,
	})
	assert.equal(
		html,
		'<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M1,2H3"></path></svg>',
	)
})

test('a parent class comes first in the tag and the size defaults to 24', async () => {
	const html = await renderSfc('src/site/components/forms/FillGlyph.vue', {
		d: 'M0,0',
		class: 'pq-x',
	})
	assert.match(
		html,
		/^<svg class="pq-x" width="24" height="24" viewBox="0 0 24 24"/,
	)
})

test('the forms draw the glyph instead of their own filled svg', () => {
	const uses = {
		'src/site/components/IntakeFormBlock.vue': 7,
		'src/site/components/forms/FormIntro.vue': 2,
		'src/site/components/forms/FormUnavailable.vue': 2,
	}
	for (const [file, count] of Object.entries(uses)) {
		const source = readFileSync(new URL('../' + file, import.meta.url), 'utf8')
		assert.equal((source.match(/<FillGlyph\b/g) || []).length, count, file)
		assert.doesNotMatch(source, /fill="currentColor"/, file)
	}
})
