// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// A form step's own button words (binding setting `stepButtons`): the next
// button's text and a back link out of the form, each only when usable.
//
// @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { stepButtonWords } from '../src/site/lib/stepButtons.js'

const onSite = (href) => `site:${href}`

test('a step sets its next button and a back link, trimmed and addressed on this site', () => {
	assert.deepEqual(
		stepButtonWords(
			{
				next: ' Verder naar je gegevens ',
				back: { label: ' Terug ', href: '/aanvragen' },
			},
			onSite,
		),
		{
			next: 'Verder naar je gegevens',
			back: { label: 'Terug', href: 'site:/aanvragen' },
		},
	)
})

test('a back link may lead to a web address, a query or an anchor, and nowhere else', () => {
	for (const href of ['https://example.nl/a', '?stap=1', '#begin']) {
		assert.equal(
			stepButtonWords({ back: { label: 'Terug', href } }, onSite).back.href,
			`site:${href}`,
		)
	}
	for (const href of ['javascript:alert(1)', 'mailto:a@b.nl', 'aanvragen', '']) {
		assert.deepEqual(
			stepButtonWords({ back: { label: 'Terug', href } }, onSite),
			{},
		)
	}
})

test('empty or missing words leave the defaults', () => {
	assert.deepEqual(stepButtonWords(undefined, onSite), {})
	assert.deepEqual(stepButtonWords('Volgende', onSite), {})
	assert.deepEqual(
		stepButtonWords({ next: '   ', back: { label: ' ', href: '/x' } }, onSite),
		{},
	)
	assert.deepEqual(stepButtonWords({ next: 7, back: 'Terug' }, onSite), {})
})

test('the form block reads its step buttons through stepButtonWords', () => {
	const source = readFileSync(
		new URL('../src/site/components/IntakeFormBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(
		source,
		/return stepButtonWords\(\s*this\.render\?\.settings\?\.stepButtons\?\./,
	)
})
