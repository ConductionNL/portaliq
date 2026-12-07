// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-count-words.spec.mjs: a count of one reads in the singular on the site
// (count-nouns-word-forms). The site's translator has no plural forms, so each
// counted sentence has its own one-key, picked where the count is known.
//
// Usage:
//   node --test tests/site-count-words.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { countdownText, remainingText } from '../src/shared/idleSession.js'
import { validateFiles } from '../src/site/pages/inbox/tasks.js'
import { loadSfc } from './support/render-sfc.mjs'

const read = (name) => readFileSync(new URL(`../${name}`, import.meta.url), 'utf8')
function fill(key, vars) {
	return Object.entries(vars || {}).reduce(
		(text, [name, value]) => text.split(`{${name}}`).join(String(value)),
		key,
	)
}

test('one second left reads as one second', () => {
	assert.equal(remainingText(1, fill), '1 second')
	assert.equal(remainingText(2, fill), '2 seconds')
	assert.equal(countdownText(1, fill), '1 second')
})

test('a task that takes one file says one file, more say files', () => {
	const pdf = { name: 'a.pdf', type: 'application/pdf', size: 10 }
	const task = (maxFiles) => ({ metadata: { upload: { maxFiles } } })
	assert.equal(
		validateFiles(task(1), [pdf, pdf], fill),
		'You can add at most 1 file.',
	)
	assert.equal(
		validateFiles(task(2), [pdf, pdf, pdf], fill),
		'You can add at most 2 files.',
	)
})

test('the location map heading has a singular for one shown place', async () => {
	const map = await loadSfc('src/site/widgets/nlLocationMap/NlLocationMap.vue')
	const heading = (count, headingOne = '') =>
		map.computed.headingText.call({
			heading: '{count} points',
			headingOne,
			shown: Array(count).fill({}),
		})
	assert.equal(heading(1, '1 point'), '1 point')
	assert.equal(heading(3, '1 point'), '3 points')
	// A block that words its heading itself and gives no singular keeps its words.
	assert.equal(heading(1), '1 points')
})

test('every new singular key is in each site catalogue and its page tables', async () => {
	const keys = [
		'You can add at most 1 file.',
		'You can add at most {count} files.',
		'Download all (1 document)',
		'1 point',
		'1 row without a location is not on the map.',
		'1 person is registered at this address.',
	]
	for (const lang of ['en', 'nl', 'de', 'fr']) {
		const catalogue = JSON.parse(read(`src/shared/i18n/${lang}.json`))
		for (const key of keys) {
			assert.ok(
				typeof catalogue[key] === 'string' && catalogue[key] !== '',
				`${lang}.json: ${key}`,
			)
		}
		assert.equal(
			catalogue['You can add at most {count} file(s).'],
			undefined,
			`${lang}.json keeps no (s) key`,
		)
	}
	const inbox = (await import('../src/site/pages/inbox/strings.js')).default
	const slice = (await import('../src/site/pages/e/strings.js')).default
	for (const lang of ['nl', 'en']) {
		assert.ok(inbox[lang]['You can add at most 1 file.'], `inbox ${lang}`)
		assert.ok(inbox[lang]['You can add at most {count} files.'], `inbox ${lang}`)
		assert.ok(
			slice[lang]['1 person is registered at this address.'],
			`slice e ${lang}`,
		)
	}
})
