// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtDocuments: the search 'Zoek op naam of factuurnummer'
// stands on the right of the head band and narrows the Alle documenten table
// further down the page. The field and the table are two placements, so the
// field announces its query and the table listens under the same name.
//
// @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	announceSearch,
	listenForSearch,
	WIDGET_SEARCH_EVENT,
} from '../src/site/lib/widgetSearch.js'
import { loaders, metas } from '../src/site/widgets/index.js'
import { rowsMatching } from '../src/site/widgets/nlOwnRecordList/records.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test("a query reaches the list that listens under the field's target, and no other", () => {
	const bus = new EventTarget()
	const heard = []
	const other = []
	const stop = listenForSearch({ widget: 'mc-docs-all', handler: (query) => heard.push(query), target: bus })
	listenForSearch({ widget: 'mc-docs-invoices', handler: (query) => other.push(query), target: bus })

	assert.equal(announceSearch({ widget: 'mc-docs-all', query: 'F-2026', target: bus }), true)
	assert.deepEqual(heard, ['F-2026'])
	assert.deepEqual(other, [])

	stop()
	announceSearch({ widget: 'mc-docs-all', query: 'later', target: bus })
	assert.deepEqual(heard, ['F-2026'], 'a stopped list hears nothing more')
})

test('without a target nothing is announced and nothing listens', () => {
	const bus = new EventTarget()
	let events = 0
	bus.addEventListener(WIDGET_SEARCH_EVENT, () => events++)
	assert.equal(announceSearch({ widget: '', query: 'x', target: bus }), false)
	assert.equal(announceSearch({ widget: undefined, query: 'x', target: bus }), false)
	assert.equal(events, 0)

	const stop = listenForSearch({
		widget: '',
		handler: () => assert.fail('no list listens without a name'),
		target: bus,
	})
	assert.equal(typeof stop, 'function')
	announceSearch({ widget: 'mc-docs-all', query: 'x', target: bus })
	assert.equal(events, 1)
})

test('a query that is not text reads as empty, and an empty query keeps every row', () => {
	const bus = new EventTarget()
	const heard = []
	listenForSearch({ widget: 'list', handler: (query) => heard.push(query), target: bus })
	announceSearch({ widget: 'list', query: null, target: bus })
	assert.deepEqual(heard, [''])

	const rows = [
		{ title: 'Factuur F-2026-014', folder: 'Facturen' },
		{ title: 'SLA 2026', folder: 'SLA' },
	]
	assert.equal(rowsMatching(rows, heard[0]).length, 2)
	assert.deepEqual(
		rowsMatching(rows, 'f-2026').map((row) => row.title),
		['Factuur F-2026-014'],
	)
})

test('the search field is a widget with a loader and a meta', () => {
	assert.equal(typeof loaders.nlSearchField, 'function')
	assert.equal(metas.nlSearchField.key, 'nlSearchField')
	assert.deepEqual(
		metas.nlSearchField.fields.map((field) => field.name),
		['placeholder', 'label', 'target'],
	)
})

test('the list hides its own field and filters when a search field elsewhere narrows it', () => {
	const vue = read('src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue')
	assert.match(vue, /v-if="search && !searchFrom && allRows\.length > 0"/)
	assert.match(vue, /if \(!this\.search && !this\.searchFrom\)/)
	assert.match(vue, /listenForSearch\(\{\s*widget: this\.searchFrom,/)
	assert.match(vue, /beforeUnmount\(\) \{\s*this\.stopSearch\?\.\(\)/)
})

test('every mijn-conduction documents page puts the search on the right of its head band', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	// The invoices pages follow board conduction/PtInvoices, which draws no
	// search: one year of invoices needs none.
	const pages = site.pages.filter((page) =>
		(page.body?.bands ?? []).some((band) => band.tone === 'surface')
		&& page.route !== '/documenten/facturen',
	)
	assert.equal(pages.length, 4)
	for (const page of pages) {
		const widgets = page.body.widgets
		const field = widgets.find((widget) => widget.widgetKey === 'nlSearchField')
		assert.ok(field, `${page.route} (${page.locale}) has a search field`)
		const besideHeading = !widgets.some(
			(widget) => widget !== field && widget.gridY === 0 && widget.gridX >= 8,
		)
		assert.equal(
			field.gridY,
			besideHeading ? 0 : 1,
			'beside the heading, or beside the lead when a button stands beside the heading',
		)
		const heading = widgets.find((widget) => widget.widgetKey === 'nlHeading' && widget.gridY === 0)
		assert.ok(heading.gridX + heading.gridWidth <= field.gridX || field.gridY === 1, 'the heading leaves room for the field')
		assert.equal(field.gridX + field.gridWidth, 12, 'on its right edge')
		assert.ok(field.props.placeholder !== '')
		const list = widgets.find((widget) => widget.id === field.props.target)
		assert.ok(list, `${page.route} (${page.locale}) names a list that exists`)
		assert.equal(list.widgetKey, 'nlOwnRecordList')
		assert.equal(list.props.searchFrom, field.props.target)
	}
})

test('the search field draws a magnifier that screen readers skip', () => {
	const vue = read('src/site/widgets/nlSearchField/NlSearchField.vue')
	const icon = vue.match(/<svg[^>]*class="nl-search-field__icon"[^>]*>/)
	assert.ok(icon, 'the field has a magnifier')
	assert.match(icon[0], /aria-hidden="true"/)
	assert.match(icon[0], /focusable="false"/)
	assert.match(vue, /class="[^"]*nl-search-field__input[^"]*"/)
	const css = read('css/site-theme.css')
	const input = css.match(/\.nl-search-field__input\.nl-own-record-list__search-field \{([^}]*)\}/)
	assert.ok(input, 'the field has its own rule')
	assert.match(input[1], /padding-inline-start: 36px/, 'the text starts after the icon')
	const name = css.match(/\.nl-search-field > \.sr-only \{([^}]*)\}/)
	assert.ok(name, 'the name for screen readers is anchored in the field')
	assert.match(name[1], /inset-inline-start: 0/, 'so it cannot stand past a phone screen')
	assert.match(css, /\.nl-search-field \{\s*position: relative;/)
})
