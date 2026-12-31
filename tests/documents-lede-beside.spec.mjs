// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtDocuments: 'Facturen' carries its payment note on the
// right of its heading, and 'Alle documenten' its count line. A documents
// list says so with `ledeBeside`; without it the lede stays under the heading.
//
// @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { metas } from '../src/site/widgets/index.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

/**
 * The CSS declarations of one rule in css/site-theme.css, or null.
 *
 * @param {string} selector The rule's selector, as written.
 * @return {string|null} The text between its braces.
 */
function rule(selector) {
	const css = read('css/site-theme.css')
	const at = css.indexOf(`\n${selector} {`)
	if (at === -1) {
		return null
	}
	const open = css.indexOf('{', at)
	return css.slice(open + 1, css.indexOf('}', open))
}

test('the documents list offers ledeBeside to the editor and binds it as a class', () => {
	const field = metas.nlOwnRecordList.fields.find(
		(prop) => prop.name === 'ledeBeside',
	)
	assert.ok(field, 'ledeBeside is listed in the widget meta')
	assert.equal(field.kind, 'boolean')

	const vue = read('src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue')
	assert.match(vue, /ledeBeside: \{ type: Boolean, default: false \}/)
	assert.match(vue, /'nl-own-record-list--lede-beside': ledeBeside/)
})

test('the documents pages put the invoices note and the documents count beside their headings', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const lists = site.pages
		.filter((page) => page.route === '/documenten')
		.flatMap((page) => page.body.widgets)
		.filter((widget) => widget.widgetKey === 'nlOwnRecordList')

	assert.equal(
		lists.length,
		4,
		'two lists on each of the nl and en documents pages',
	)
	for (const list of lists) {
		assert.equal(
			list.props.ledeBeside,
			true,
			`${list.id} draws its lede beside its heading`,
		)
		assert.ok(list.props.lede, `${list.id} has a lede to draw`)
	}
})

test('a lede beside its heading wraps under it when the line is full', () => {
	const heading = rule(
		'.nl-own-record-list--lede-beside .nl-own-record-list__heading',
	)
	assert.ok(heading, 'the heading row has its own rule')
	assert.match(heading, /display: flex;/)
	assert.match(heading, /flex-wrap: wrap;/)
	assert.match(heading, /justify-content: space-between;/)

	assert.equal(
		rule('.nl-own-record-list--lede-beside .nl-own-record-list__lede'),
		null,
		'no auto margin: a wrapped lede starts under the heading, not at the right',
	)
})
