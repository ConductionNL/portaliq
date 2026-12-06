#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// start-page-lower-half.spec.mjs: the lower half of board
// rijkshuisstijl/PtStart (ruled columns, the tinted organisations panel and
// the contact block) is drawn by generic widget options, and the
// MijnOverheid (voorbeeld) start page uses them in both languages.
//
// Usage:
//   node --test tests/start-page-lower-half.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	descriptionDisplay,
	descriptionParts,
	descriptionRows,
} from '../src/site/widgets/nlDescriptionList/rows.js'
import {
	columnLook,
	linkColumns,
} from '../src/site/widgets/nlLinkColumns/columns.js'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (path) => readFileSync(join(root, path), 'utf8')

test('a column shows with a text, items or a more-link, not with a title alone', () => {
	const columns = linkColumns([
		{ title: 'Alleen een kop' },
		{ title: 'Onveilig', more: { label: 'Meer', href: 'javascript:alert(1)' } },
		{
			title: 'Berichtenbox',
			text: 'Uw brievenbus.',
			items: ['Een besluit', ' ', { title: 'Een afspraak' }],
			more: { label: 'Lees meer', href: '/veelgestelde-vragen' },
		},
		{
			title: 'Links',
			links: [
				{ label: 'A', href: '/a' },
				{ label: '', href: '/b' },
			],
		},
	])
	assert.equal(columns.length, 2)
	assert.equal(columns[0].title, 'Berichtenbox')
	assert.deepEqual(
		columns[0].items.map((item) => item.title),
		['Een besluit', 'Een afspraak'],
	)
	assert.equal(columns[0].more.label, 'Lees meer')
	assert.equal(columns[0].more.route, '/veelgestelde-vragen')
	assert.equal(columns[1].links.length, 1)
	assert.equal(columns[1].more, null)
})

test('four columns at most, and only two looks', () => {
	const many = Array.from({ length: 6 }, (_, i) => ({ title: `K${i}`, text: 'x' }))
	assert.equal(linkColumns(many).length, 4)
	assert.equal(linkColumns(null).length, 0)
	assert.equal(columnLook('ruled'), 'ruled')
	assert.equal(columnLook('fancy'), 'links')
	assert.equal(columnLook(undefined), 'links')
})

test('a description link stands where it says {link}, else after it', () => {
	assert.deepEqual(
		descriptionParts('Gebruik het {link}.', {
			label: 'contactformulier',
			href: '/contact',
		}),
		{
			before: 'Gebruik het ',
			link: { label: 'contactformulier', href: '/contact', route: '/contact' },
			after: '.',
		},
	)
	const after = descriptionParts('Zie ook', {
		label: 'de vragen',
		href: '/vragen',
	})
	assert.equal(after.before, 'Zie ook ')
	assert.equal(after.after, '')
	const unsafe = descriptionParts('Gebruik het {link} hier.', {
		label: 'formulier',
		href: 'javascript:alert(1)',
	})
	assert.deepEqual(unsafe, { before: 'Gebruik het hier.', link: null, after: '' })
	assert.equal(descriptionParts('Alleen tekst', null).before, 'Alleen tekst')
})

test('a row needs a term and keeps its note', () => {
	const rows = descriptionRows([
		{ term: '', description: 'x' },
		{ term: 'Telefoon', description: '088 000 0000', note: ' werkdagen ' },
	])
	assert.equal(rows.length, 1)
	assert.equal(rows[0].note, 'werkdagen')
	assert.equal(descriptionDisplay('columns'), 'columns')
	assert.equal(descriptionDisplay('grid'), 'list')
})

test('the MijnOverheid (voorbeeld) start page draws the board lower half, nl and en', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const starts = site.pages.filter((page) => page.route === '/')
	assert.deepEqual(starts.map((page) => page.locale).sort(), ['en', 'nl'])
	for (const page of starts) {
		const widgets = page.body.widgets
		const byKey = (key) => widgets.filter((widget) => widget.widgetKey === key)
		const [band] = byKey('nlLinkColumns')
		assert.equal(band.props.look, 'ruled')
		assert.equal(linkColumns(band.props.columns).length, 3)
		for (const column of linkColumns(band.props.columns)) {
			assert.equal(column.items.length, 3)
			assert.ok(column.more)
		}
		const orgs = byKey('nlLinkList').find(
			(widget) => widget.props.display === 'tinted',
		)
		assert.equal(orgs.props.items.length, 3)
		assert.equal(orgs.props.links.length, 1)
		const [contact] = byKey('nlDescriptionList')
		assert.equal(contact.props.display, 'columns')
		const rows = descriptionRows(contact.props.items)
		assert.equal(rows.length, 2)
		assert.ok(rows[0].note)
		assert.equal(rows[1].parts.link.route, '/contact')
		assert.equal(rows[1].parts.after, '.')
		const [faq] = byKey('nlButtonLink')
		assert.equal(faq.props.kind, 'secondary')
		assert.equal(faq.props.href, '/veelgestelde-vragen')
		// No loose headings, paragraphs or lists are left from the old layout.
		assert.equal(byKey('nlList').length, 0)
		assert.equal(byKey('nlLink').length, 0)
		assert.equal(byKey('nlParagraph').length, 0)
	}
})
