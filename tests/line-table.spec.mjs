#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// line-table.spec.mjs: a detail field of lines (an invoice's lines) reads as a
// table with its totals, board zuidwaard/PtInvoices; before, it read as one run
// of comma-joined values ("1, Thermostaat ..., 1, C62, 152.89, ...").
//
// Usage:
//   node --test tests/line-table.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { lineTable } from '../src/site/components/collections/lineTable.js'
import { renderSfc } from './support/render-sfc.mjs'

const collection = {
	id: 'salesInvoices',
	detail: { layout: 'card', fields: ['invoiceNumber', 'grossAmount', 'invoiceLines'] },
	columns: [
		{ field: 'invoiceNumber', label: 'Factuur', render: 'text' },
		{ field: 'grossAmount', label: 'Bedrag', render: 'currency' },
	],
	fieldConfigs: {
		invoiceLines: {
			format: 'lines',
			columns: [
				{ field: 'itemName', label: 'Omschrijving' },
				{ field: 'quantity', label: 'Aantal', render: 'number' },
				{ field: 'netPrice', label: 'Prijs', render: 'currency' },
				{ field: 'netAmount', label: 'Bedrag', render: 'currency' },
			],
			totals: [
				{ field: 'netAmount', label: 'Subtotaal' },
				{ field: 'vatAmount', label: 'Btw' },
				{ field: 'grossAmount', label: 'Totaal', emphasis: true },
			],
		},
	},
}
const row = {
	id: 'f1',
	invoiceNumber: 'VF-2026-0318',
	netAmount: 152.89,
	vatAmount: 32.11,
	grossAmount: 185,
	invoiceLines: [
		{ lineId: '1', itemName: 'Thermostaat extra zone slaapkamer', quantity: 1, unitCode: 'C62', netPrice: 152.89, netAmount: 152.89 },
	],
}
const nl = { locale: 'nl-NL', t: (key) => key }
const euro = (n) => new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' }).format(n)

test('a line field reads as columns, one row per line and the totals', () => {
	const table = lineTable(collection, 'invoiceLines', row, nl)
	assert.deepEqual(table.columns.map((c) => c.label), ['Omschrijving', 'Aantal', 'Prijs', 'Bedrag'])
	assert.deepEqual(table.rows, [['Thermostaat extra zone slaapkamer', '1', euro(152.89), euro(152.89)]])
	assert.deepEqual(table.totals, [
		{ label: 'Subtotaal', text: euro(152.89), emphasis: false },
		{ label: 'Btw', text: euro(32.11), emphasis: false },
		{ label: 'Totaal', text: euro(185), emphasis: true },
	])
})

test('a record without lines, or a field without the lines format, has no table', () => {
	assert.equal(lineTable(collection, 'invoiceLines', { ...row, invoiceLines: [] }, nl), null)
	assert.equal(lineTable(collection, 'grossAmount', row, nl), null)
	assert.equal(lineTable({ ...collection, fieldConfigs: {} }, 'invoiceLines', row, nl), null)
})

test('a total without a value in the record is left out', () => {
	const { vatAmount, ...withoutVat } = row
	const table = lineTable(collection, 'invoiceLines', withoutVat, nl)
	assert.deepEqual(table.totals.map((t) => t.label), ['Subtotaal', 'Totaal'])
	assert.equal(vatAmount, 32.11)
})

test('the detail card draws the lines as a table, not as a comma run among the facts', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection,
		row,
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.match(html, /data-testid="detail-card-lines"/)
	assert.equal((html.match(/data-testid="detail-card-line"/g) || []).length, 1)
	assert.equal((html.match(/data-testid="detail-card-total"/g) || []).length, 3)
	assert.match(html, /Omschrijving/)
	assert.doesNotMatch(html, /C62/, 'the line no longer reads as its raw parts')
	assert.match(html, /VF-2026-0318/, 'the other facts stay')
})

// Board conduction/PtHome, 'Je omgeving': each app with its version and a
// status chip. A chip column reads its words from valueLabels and its colour
// from tones; a boolean reads by 'true'/'false'.
const environment = {
	id: 'environments',
	detail: { layout: 'card', fields: ['apps'] },
	fieldConfigs: {
		apps: {
			format: 'lines',
			columns: [
				{ field: 'name', label: 'App' },
				{ field: 'version', label: 'Versie' },
				{
					field: 'enabled',
					label: 'Status',
					render: 'chip',
					valueLabels: { true: 'Actief', false: 'Uit' },
					tones: { true: 'success', false: 'neutral', unknown: 'purple' },
				},
			],
		},
	},
}
const environmentRow = {
	id: 'e1',
	apps: [
		{ name: 'OpenRegister', version: '0.2.14', enabled: true },
		{ name: 'Pipelinq', version: '1.3.0', enabled: false },
		{ name: 'Stackiq', version: '0.9.1', enabled: 'unknown' },
		{ name: 'Decidiq', version: '0.4.0' },
	],
}

test('a chip column reads the declared words and tones, neutral when none fits', () => {
	const table = lineTable(environment, 'apps', environmentRow, nl)
	assert.equal(table.columns[2].render, 'chip')
	assert.deepEqual(
		table.rows.map((cells) => cells[2]),
		['Actief', 'Uit', 'unknown', ''],
	)
	assert.deepEqual(
		table.tones.map((cells) => cells[2]),
		['success', 'neutral', 'neutral', 'neutral'],
	)
	assert.deepEqual(table.tones[0].slice(0, 2), ['', ''])
})

test('the detail card draws a chip cell as a data badge, left-aligned', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: environment,
		row: environmentRow,
	})
	assert.match(html, /Actief/)
	assert.match(html, /data-badge--success|success/)
	assert.doesNotMatch(html, /pq-detail__num[^>]*>\s*<[^>]*Actief/)
})

// Board commonground/PtEnvironment at 390 px: the apps table is wider than a
// phone, so it scrolls in its own focusable box instead of widening the page.
test('the lines table sits in its own labelled scroll box', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: { ...environment, fieldConfigs: { apps: { ...environment.fieldConfigs.apps, label: 'Apps' } } },
		row: environmentRow,
	})
	const box = html.match(/<div[^>]*data-testid="detail-card-lines-scroll"[^>]*>/)
	assert.ok(box, 'the table has a scroll box')
	assert.match(box[0], /tabindex="0"/)
	assert.match(box[0], /role="region"/)
	assert.match(box[0], /aria-label="Apps"/)
	assert.ok(
		html.indexOf('data-testid="detail-card-lines-scroll"') < html.indexOf('pq-detail__lines-table'),
		'the table is inside the box',
	)
})

test('a column reads its emptyText for a line without a value, the value otherwise', () => {
	const apps = {
		id: 'clientEnvironments',
		detail: { layout: 'card', fields: ['apps'] },
		fieldConfigs: {
			apps: {
				format: 'lines',
				columns: [
					{ field: 'name', label: 'App' },
					{
						field: 'updateVersion',
						label: 'Beschikbaar',
						emptyText: 'geen',
					},
					{ field: 'usage', label: 'Gebruik' },
				],
			},
		},
	}
	const row = {
		apps: [
			{ name: 'Filinq', updateVersion: '1.9.0', usage: '61 sjablonen' },
			{ name: 'Integriq', updateVersion: null },
			{ name: 'Thematiq', updateVersion: '' },
		],
	}
	const table = lineTable(apps, 'apps', row, nl)
	assert.deepEqual(
		table.rows.map((cells) => cells[1]),
		['1.9.0', 'geen', 'geen'],
	)
	// A column without emptyText keeps an empty cell empty (as before).
	assert.deepEqual(
		table.rows.map((cells) => cells[2]),
		['61 sjablonen', '', ''],
	)
})

// Board conduction/PtEnvironment, 'Apps': each app ends on a 'Details' link
// under Actie. A link column builds its address from `href` with the line's
// value for `{value}`; a line without a value, or an unsafe address, links
// nowhere.
const linked = {
	id: 'clientEnvironments',
	detail: { layout: 'card', fields: ['apps'] },
	fieldConfigs: {
		apps: {
			format: 'lines',
			columns: [
				{ field: 'name', label: 'App' },
				{
					field: 'appId',
					label: 'Actie',
					render: 'link',
					href: 'https://apps.nextcloud.com/apps/{value}',
					text: 'Details',
				},
				{
					field: 'name',
					label: 'Unsafe',
					render: 'link',
					href: 'javascript:alert({value})',
					text: 'x',
				},
			],
		},
	},
}
const linkedRow = {
	id: 'e1',
	apps: [
		{ name: 'Filinq', appId: 'filinq' },
		{ name: 'Odd', appId: 'a b/c' },
		{ name: 'Nameless' },
	],
}

test('a link column reads its word and builds its address from the line', () => {
	const table = lineTable(linked, 'apps', linkedRow, nl)
	assert.equal(table.columns[1].render, 'link')
	assert.deepEqual(
		table.rows.map((cells) => cells[1]),
		['Details', 'Details', ''],
	)
	assert.deepEqual(
		table.links.map((cells) => cells[1]),
		[
			'https://apps.nextcloud.com/apps/filinq',
			'https://apps.nextcloud.com/apps/a%20b%2Fc',
			'',
		],
	)
	// An address with another scheme never links, and draws no word.
	assert.deepEqual(
		table.links.map((cells) => cells[2]),
		['', '', ''],
	)
	assert.deepEqual(
		table.rows.map((cells) => cells[2]),
		['', '', ''],
	)
	assert.deepEqual(table.links[0][0], '')
})

test('the detail card draws a link cell as a link', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: linked,
		row: linkedRow,
	})
	assert.equal(
		(html.match(/data-testid="detail-card-line-link"/g) || []).length,
		2,
	)
	assert.match(html, /href="https:\/\/apps\.nextcloud\.com\/apps\/filinq"/)
	assert.doesNotMatch(html, /javascript:/)
})
