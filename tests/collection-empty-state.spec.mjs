// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A collection without rows says a calm sentence and may offer an action,
// never a bare italic "Geen items." (env-portal-match-1220 C).

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { blockEmptyText, emptyState } from '../src/site/components/collections/emptyState.js'
import strings from '../src/site/pages/collections/strings.js'

const nl = (key) => strings.nl[key] ?? key

test('without its own words the table says a calm sentence', () => {
	assert.deepEqual(emptyState({ kind: 'table' }, nl), { text: 'Hier staat nu niets.', action: null })
	assert.deepEqual(emptyState({ kind: 'inbox' }, nl), { text: 'Je hebt nog geen berichten.', action: null })
	assert.equal(emptyState(null, nl).text, 'Hier staat nu niets.')
})

test('the collection may write its own sentence and action', () => {
	const state = emptyState(
		{ empty: { text: ' Je hebt geen open tickets. ', action: { label: 'Nieuw ticket', href: 'https://example.org/nieuw' } } },
		nl,
	)
	assert.deepEqual(state, {
		text: 'Je hebt geen open tickets.',
		action: { label: 'Nieuw ticket', href: 'https://example.org/nieuw' },
	})
})

test('an action without a label or a usable address is left out', () => {
	assert.equal(emptyState({ empty: { action: { label: '', href: '/x' } } }, nl).action, null)
	assert.equal(emptyState({ empty: { action: { label: 'Go', href: 'javascript:alert(1)' } } }, nl).action, null)
	assert.equal(emptyState({ empty: { action: { label: 'Go', href: '//evil.example' } } }, nl).action, null)
})

test('both languages carry the new sentences', () => {
	for (const lang of ['nl', 'en']) {
		assert.ok(strings[lang]['Nothing here right now.'], lang)
		assert.ok(strings[lang]['You have no messages yet.'], lang)
	}
})

test('the table no longer draws the empty state in italics', () => {
	const source = readFileSync(new URL('../src/site/components/collections/CollectionTable.vue', import.meta.url), 'utf8')
	const empty = source.slice(source.indexOf('collection-table-empty'), source.indexOf('pq-collection-table__scroll'))
	assert.ok(!empty.includes('<em>'))
	assert.ok(empty.includes('{{ empty.text }}'))
})

test('an overview block words its empty state per language', () => {
	const block = { empty: 'Je hebt geen open tickets.', empties: { en: 'You have no open tickets.' } }
	assert.equal(blockEmptyText(block, 'nl'), 'Je hebt geen open tickets.')
	assert.equal(blockEmptyText(block, 'en-GB'), 'You have no open tickets.')
	assert.equal(blockEmptyText({}, 'nl'), '')
	assert.equal(blockEmptyText(null, 'en'), '')
})

test('every data block on the client portals overview writes its own empty sentence, Dutch and English', () => {
	for (const slug of ['mijn-conduction', 'mijn-commonground']) {
		const site = JSON.parse(readFileSync(new URL(`../lib/Settings/sites/${slug}.json`, import.meta.url), 'utf8'))
		for (const block of site.portal.overview) {
			if (typeof block.collection !== 'string' || block.collection === '') {
				continue
			}
			const name = `${slug} ${block.app}/${block.collection}`
			assert.ok(typeof block.empty === 'string' && block.empty.trim() !== '', `${name} has no empty sentence`)
			assert.ok(typeof block.empties?.en === 'string' && block.empties.en.trim() !== '', `${name} has no English empty sentence`)
		}
	}
})
