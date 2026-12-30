// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtDocuments GROOTTE: a source of the own-record list may
// name a size; the table draws the column only when a row has one.
//
// @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import strings from '../src/site/components/mijn/strings.js'
import {
	actionUrl,
	authoredSources,
	formatSize,
	hasActions,
	hasSizes,
	recordRows,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const source = {
	app: 'pipelinq',
	collection: 'files',
	title: 'name',
	size: 'bytes',
	statuses: {},
}

test('bytes read as KB, MB or GB with one decimal in the page language', () => {
	assert.equal(formatSize(1258291, 'nl').replace(/\s/gu, ' '), '1,2 MB')
	assert.equal(formatSize(1258291, 'en').replace(/\s/gu, ' '), '1.2 MB')
	assert.equal(formatSize(2048, 'nl').replace(/\s/gu, ' '), '2 KB')
	assert.equal(formatSize(512, 'nl').replace(/\s/gu, ' '), '512 B')
	assert.equal(formatSize(3 * 1024 ** 3, 'en').replace(/\s/gu, ' '), '3 GB')
})

test('words stay as they are and nothing reads as empty', () => {
	assert.equal(formatSize('ongeveer 1 MB', 'nl'), 'ongeveer 1 MB')
	assert.equal(formatSize('', 'nl'), '')
	assert.equal(formatSize(null, 'nl'), '')
	assert.equal(formatSize(undefined, 'nl'), '')
	assert.equal(formatSize(-4, 'nl'), '')
})

test('a source keeps its size field and each row writes its size', () => {
	const [kept] = authoredSources([source], 'nl')
	assert.equal(kept.size, 'bytes')
	const rows = recordRows(
		[kept],
		{
			'pipelinq:files': [
				{ id: 'f-1', name: 'Plan', bytes: 1258291 },
				{ id: 'f-2', name: 'Notitie' },
			],
		},
		'nl',
	)
	assert.deepEqual(
		rows.map((row) => [row.title, row.size.replace(/\s/gu, ' ')]),
		[
			['Plan', '1,2 MB'],
			['Notitie', ''],
		],
	)
})

test('the size column shows only when a row has a size', () => {
	assert.equal(hasSizes([{ size: '' }, { size: '1 MB' }]), true)
	assert.equal(hasSizes([{ size: '' }]), false)
	assert.equal(hasSizes([]), false)
})

test('the column heading is worded in every language', () => {
	for (const [language, words] of Object.entries(strings)) {
		if (words && typeof words === 'object' && 'Amount' in words) {
			assert.ok(words.Size, `${language} words Size`)
		}
	}
})

test('a download or share address is a site link or an https address', () => {
	const row = {
		a: '/files/1',
		b: 'https://example.org/x',
		c: 'javascript:alert(1)',
		d: '//evil.test',
		e: 5,
	}
	assert.equal(actionUrl('a', row), '/files/1')
	assert.equal(actionUrl('b', row), 'https://example.org/x')
	assert.equal(actionUrl('c', row), '')
	assert.equal(actionUrl('d', row), '')
	assert.equal(actionUrl('f', { f: '/\\evil.test' }), '')
	assert.equal(actionUrl('e', row), '')
	assert.equal(actionUrl('', row), '')
	assert.equal(actionUrl('missing', row), '')
})

test('each row carries its download and share address and the column shows only with one', () => {
	const [kept] = authoredSources(
		[{ ...source, download: 'file', share: 'link' }],
		'nl',
	)
	assert.equal(kept.download, 'file')
	const rows = recordRows(
		[kept],
		{
			'pipelinq:files': [
				{ id: 'f-1', name: 'Plan', file: '/f/1', link: 'https://x.test/s' },
				{ id: 'f-2', name: 'Notitie', file: 'ftp://x' },
			],
		},
		'nl',
	)
	const byTitle = Object.fromEntries(rows.map((row) => [row.title, row]))
	assert.equal(byTitle.Plan.download, '/f/1')
	assert.equal(byTitle.Plan.share, 'https://x.test/s')
	assert.equal(byTitle.Notitie.download, '')
	assert.equal(hasActions(rows), true)
	assert.equal(hasActions([byTitle.Notitie]), false)
	assert.equal(hasActions([]), false)
})

test('a paper row counts as an action, so the Actions column is drawn for it', () => {
	const paper = { download: '', share: '', paper: { owner: 'c-1', entry: { id: 'p-1', title: 'SLA' } } }
	assert.equal(hasActions([paper]), true)
	assert.equal(hasActions([{ download: '', share: '' }]), false)
})

test('the action words exist in every language', () => {
	for (const [language, words] of Object.entries(strings)) {
		if (words && typeof words === 'object' && 'Amount' in words) {
			for (const key of ['Actions', 'Download', 'Share']) {
				assert.ok(words[key], `${language} words ${key}`)
			}
		}
	}
})

const VUE = readFileSync(
	new URL(
		'../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
		import.meta.url,
	),
	'utf8',
)
const THEME = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')

test('the actions sit in a span, so their cell stays a table cell', () => {
	assert.match(
		VUE,
		/<td v-if="withActions" class="utrecht-table__cell">\s*<span class="nl-own-record-list__actions">/,
	)
	assert.doesNotMatch(VUE, /<td[^>]*nl-own-record-list__actions/)
})

test('a card list sits on a white card with the search on the right of its heading', () => {
	assert.match(VUE, /card: \{ type: Boolean, default: false \}/)
	assert.match(VUE, /'nl-own-record-list--card': card,/)
	const card = THEME.match(/\.nl-own-record-list--card \{[^}]*\}/)
	assert.ok(card, 'the card rule exists')
	assert.match(
		card[0],
		/background-color: var\(--nldesign-website-card-background-color, Canvas\)/,
	)
	assert.match(
		THEME,
		/\.nl-own-record-list__head \.nl-own-record-list__search \{\s*margin-inline-start: auto;/,
	)
})

test('every searchable documents list of mijn-conduction is a card', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const lists = []
	const walk = (node) => {
		if (Array.isArray(node)) {
			node.forEach(walk)
		} else if (node && typeof node === 'object') {
			if (
				node.props
				&& (node.props.search === true || Boolean(node.props.searchFrom))
				&& Array.isArray(node.props.sources)
			) {
				lists.push(node.props)
			}
			Object.values(node).forEach(walk)
		}
	}
	walk(site)
	assert.ok(lists.length > 0, 'the site has searchable documents lists')
	for (const props of lists) {
		assert.equal(props.card, true, `${props.label} is a card`)
	}
})
