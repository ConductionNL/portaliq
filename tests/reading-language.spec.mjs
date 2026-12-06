#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// reading-language.spec.mjs: a language a site module does not carry reads
// English, never Dutch, in its words and in its dates (site-french-and-german
// REQ-SFG-001). Dutch and English read as before.
//
// Usage:
//   node --test tests/reading-language.spec.mjs

import assert from 'node:assert/strict'
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	formatTag,
	readsEnglish,
	textLanguage,
} from '../src/shared/readingLanguage.js'
import { listInWords } from '../src/site/components/mijn/displays.js'
import { stepMoment } from '../src/site/components/mijn/stepMoment.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

test('Dutch and English read as before', () => {
	assert.equal(textLanguage('nl'), 'nl')
	assert.equal(textLanguage(''), 'nl')
	assert.equal(textLanguage(undefined), 'nl')
	assert.equal(textLanguage('en'), 'en')
	assert.equal(textLanguage('en-GB'), 'en')
	assert.equal(textLanguage('NL-be'), 'nl')
	assert.equal(formatTag('nl'), 'nl-NL')
	assert.equal(formatTag(''), 'nl-NL')
	assert.equal(formatTag('en'), 'en-GB')
})

test('a language the module does not carry reads English', () => {
	for (const locale of ['fr', 'de', 'fr-FR', 'xx']) {
		assert.equal(textLanguage(locale), 'en', locale)
		assert.equal(formatTag(locale), 'en-GB', locale)
		assert.equal(readsEnglish(locale), true, locale)
	}
})

test('a module that carries French and German reads them', () => {
	const carried = ['nl', 'en', 'fr', 'de']
	assert.equal(textLanguage('fr', carried), 'fr')
	assert.equal(formatTag('de', carried), 'de-DE')
	assert.equal(formatTag('fr-BE', carried), 'fr-FR')
	assert.equal(formatTag('it', carried), 'en-GB')
})

// The mijn components carry French and German since #3641: a French page
// gets a French date and French words, an unknown language English, never Dutch.
test('a French page gets a French date and French words, not Dutch', () => {
	assert.equal(stepMoment('2026-10-13T10:00:00', 'fr'), 'mardi 13 octobre, 10:00')
	assert.equal(
		stepMoment('2026-10-13T10:00:00', 'es'),
		stepMoment('2026-10-13T10:00:00', 'en'),
	)
	assert.equal(listInWords(['a', 'b'], 'de'), 'a und b')
	assert.equal(listInWords(['a', 'b'], 'es'), 'a and b')
	assert.equal(listInWords(['a', 'b'], 'nl'), 'a en b')
})

test('no site module picks Dutch for every language but English', () => {
	const offenders = []
	const walk = (dir) => {
		for (const name of readdirSync(dir)) {
			const path = join(dir, name)
			if (statSync(path).isDirectory()) {
				walk(path)
			} else if (/\.(js|vue)$/.test(name)) {
				const source = readFileSync(path, 'utf8')
				if (
					/startsWith\('en'\)|===\s*'en'\s*\?\s*'en(-GB)?'\s*:\s*'nl(-NL)?'/.test(
						source,
					)
					|| /\[[^\]]*\]\s*\|\|\s*(strings|STRINGS|WORDS|LABELS|bundles)\.nl\b/.test(
						source,
					)
				) {
					offenders.push(path.slice(ROOT.length + 1))
				}
			}
		}
	}
	walk(join(ROOT, 'src/site'))
	walk(join(ROOT, 'src/shared'))
	assert.deepEqual(offenders, [])
})
