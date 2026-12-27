/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The preview line under each conversation of the split inbox: the start of
 * its text on one line (openspec inbox-split-item-preview, board
 * conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { listPreview, PREVIEW_LENGTH } from '../src/site/pages/inbox/inbox.js'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')

// Scenario: the-list-shows-the-start-of-a-conversations-text
test('the preview is the text on one line, without list marks', () => {
	assert.equal(
		listPreview('Hoi Fatima, hierbij het draaiboek voor 18 december.'),
		'Hoi Fatima, hierbij het draaiboek voor 18 december.',
	)
	assert.equal(
		listPreview(
			'Hoi Fatima,\n\n- stap een\n* stap twee\n1. stap drie\n   en   verder',
		),
		'Hoi Fatima, stap een stap twee stap drie en verder',
	)
	// A hyphen inside a sentence is text, not a list mark.
	assert.equal(listPreview('Plan - eerst testen'), 'Plan - eerst testen')
})

test('a long text is cut to PREVIEW_LENGTH characters ending in an ellipsis', () => {
	const long = 'woord '.repeat(60)
	const preview = listPreview(long)
	assert.equal(preview.length <= PREVIEW_LENGTH, true)
	assert.equal(preview.endsWith('\u2026'), true)
	assert.equal(preview.startsWith('woord woord'), true)
	// Exactly at the limit nothing is cut.
	const exact = 'a'.repeat(PREVIEW_LENGTH)
	assert.equal(listPreview(exact), exact)
})

test('a message without text has no preview', () => {
	assert.equal(listPreview(''), '')
	assert.equal(listPreview(' \n - \n'), '')
	assert.equal(listPreview(undefined), '')
	assert.equal(listPreview(null), '')
})

// Scenario: without-the-option-no-preview-is-drawn
test('the page asks for a preview only when itemPreview is true', () => {
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	assert.match(
		page,
		// The preview is of the message the row is named after (inbox-thread-title).
		/this\.splitConfig\?\.itemPreview === true\s*\?\s*listPreview\(this\.shownBody\(this\.headMessageOf\(message\)\)\)\s*:\s*''/,
	)
	assert.match(
		page,
		/class="pq-inbox-split__item-title"[\s\S]{0,600}v-if="previewOf\(message\) !== ''"\s*class="pq-inbox-split__item-preview"/,
	)
})

test('mijn-conduction turns the preview on', () => {
	const site = JSON.parse(read('../lib/Settings/sites/mijn-conduction.json'))
	const split = JSON.stringify(site)
	assert.match(split, /"itemPreview":true/)
})
