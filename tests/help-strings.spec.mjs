#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// help-strings.spec.mjs: the few words of the help dialog and the page help
// control exist in both page languages, under the same keys, and every key the
// components say() is among them.
//
// Usage:
//   node --test tests/help-strings.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import strings from '../src/site/lib/helpStrings.js'

// The keys FormHelp.vue, FormHelpModal.vue and PageHelp.vue read.
const READ = ['trigger', 'title', 'keep', 'phone', 'hours', 'desk', 'email', 'close', 'page']

test('Dutch and English carry the same keys', () => {
	assert.deepEqual(Object.keys(strings.nl).sort(), Object.keys(strings.en).sort())
})

test('every key a component reads has words in both languages', () => {
	for (const language of ['nl', 'en']) {
		for (const key of READ) {
			assert.equal(typeof strings[language][key], 'string', `${language}.${key}`)
			assert.notEqual(strings[language][key].trim(), '', `${language}.${key}`)
		}
	}
})

test('no English word is left in the Dutch text, or the other way round', () => {
	for (const key of READ) {
		assert.notEqual(strings.nl[key], strings.en[key], key)
	}
})
