#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// link-list-look.spec.mjs: a link list may draw its heading as an eyebrow, an
// icon before each link and a note under its links, as board
// conduction/PtDocuments draws "Mappen".
//
// Usage:
//   node --test tests/link-list-look.spec.mjs
//
// @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-its-heading-as-an-eyebrow-an-icon-before-each-link-and-a-note-under-its-links

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	headingLook,
	LINK_ICONS,
	linkIconPath,
} from '../src/site/widgets/nlLinkList/look.js'
import { metaOf } from '../src/site/widgets/nlLinkList/meta.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('an eyebrow is drawn when asked and a folder icon has its path', () => {
	assert.equal(headingLook('eyebrow'), 'eyebrow')
	assert.equal(headingLook('heading'), 'heading')
	assert.equal(linkIconPath('folder'), LINK_ICONS.folder)
	assert.match(linkIconPath('folder'), /^M10,4H4/)
})

test('an unknown look draws the heading and an unknown icon draws none', () => {
	for (const look of ['banner', '', null, undefined, 3]) {
		assert.equal(headingLook(look), 'heading')
	}
	for (const icon of ['rocket', '', null, undefined, 'toString', 'constructor']) {
		assert.equal(linkIconPath(icon), '')
	}
})

test('the widget draws the eyebrow, a hidden icon and the note after a rule', () => {
	const vue = read('src/site/widgets/nlLinkList/NlLinkList.vue')
	assert.match(vue, /'nl-link-list__eyebrow': headingShownAs === 'eyebrow'/)
	const icon = vue.match(/<svg\s+v-if="iconPath"[^>]*>/)
	assert.ok(icon, 'an icon before each link')
	assert.match(icon[0], /aria-hidden="true"/)
	assert.match(vue, /v-if="note"\s+class="utrecht-paragraph nl-link-list__note"/)
	assert.match(vue, /\.nl-link-list__note \{[^}]*border-block-start: 1px solid/)
	assert.match(vue, /\.nl-link-list__eyebrow \{[^}]*text-transform: uppercase/)
	assert.deepEqual(
		metaOf.fields
			.map((field) => field.name)
			.filter((name) => ['headingLook', 'linkIcon', 'note'].includes(name)),
		['headingLook', 'linkIcon', 'note'],
	)
})

test('every mijn-conduction documents page draws its folders as the board does', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	// The invoices pages follow board conduction/PtInvoices, which draws no
	// folder rail.
	const pages = site.pages.filter((page) =>
		(page.body?.bands ?? []).some((band) => band.tone === 'surface')
		&& page.route !== '/documenten/facturen',
	)
	assert.equal(pages.length, 4)
	for (const page of pages) {
		const folders = page.body.widgets.find(
			(widget) =>
				widget.widgetKey === 'nlLinkList' && widget.props.display === 'side',
		)
		assert.ok(folders, `${page.route} (${page.locale}) has its folders`)
		assert.equal(folders.props.headingLook, 'eyebrow')
		assert.equal(folders.props.linkIcon, 'folder')
		assert.ok(folders.props.note.length > 0, 'the note under the folders')
		assert.equal(
			folders.props.intro,
			undefined,
			'the note is not also above the list',
		)
	}
})
