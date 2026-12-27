// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A foot line may offer the year's papers as one download (blockLayout
// `foot.download`, client-support-contract "The year in one download":
// "Download alle facturen van 2026").
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { footIn } from '../src/site/lib/blockLayout.js'
import { footDownload } from '../src/site/lib/tableFoot.js'

const raw = {
	sentence: '{count} van {all} facturen in {year}',
	sumField: 'netAmount',
	sumLabel: 'Totaal {year}',
	yearField: 'invoiceDate',
	download: 'Download alle facturen van {year}',
	downloads: { en: 'Download all invoices of {year}' },
}

const rows = [
	{ netAmount: 1340, invoiceDate: '2026-03-01' },
	{ netAmount: 1340, invoiceDate: '2026-11-01T00:00:00+00:00' },
	{ netAmount: 1260, invoiceDate: '2025-12-01' },
]

test('the download names the year of the newest row, in the page language', () => {
	assert.deepEqual(footDownload(footIn(raw, 'nl'), { all: rows }), {
		label: 'Download alle facturen van 2026',
		year: '2026',
	})
	assert.deepEqual(footDownload(footIn(raw, 'en'), { all: rows }), {
		label: 'Download all invoices of 2026',
		year: '2026',
	})
})

test('no download without its words, without a year field or without a dated row', () => {
	const { download, downloads, ...without } = raw
	assert.equal(footDownload(footIn(without, 'nl'), { all: rows }), null)
	const { yearField, ...undated } = raw
	assert.equal('download' in footIn(undated, 'nl'), false)
	assert.equal(footDownload(footIn(undated, 'nl'), { all: rows }), null)
	assert.equal(
		footDownload(footIn(raw, 'nl'), { all: [{ invoiceDate: null }] }),
		null,
	)
	assert.equal(footDownload(null, { all: rows }), null)
})

test('the invoices page of Mijn Commonground offers the year download', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const feet = JSON.stringify(site).match(/"download":"[^"]*\{year\}[^"]*"/g) || []
	assert.ok(feet.length > 0)
})

test('the api asks the portal for the year zip of the collection', async () => {
	const { documentsExtrasApi } =
		await import('../src/shared/documentsExtrasApi.js')
	const asked = []
	const api = {
		async request(method, path) {
			asked.push([method, path])
			return { ok: false, status: 404 }
		},
	}
	const answer = await documentsExtrasApi(api).downloadDocumentsYear(
		{ register: 'shillinq', schema: 'SalesInvoice' },
		{ year: '2026', label: 'Facturen 2026' },
	)
	assert.deepEqual(asked, [
		['GET', '/collections/shillinq/SalesInvoice/documents-year/2026'],
	])
	assert.deepEqual(answer, { ok: false, status: 404 })
})

const BUTTON = 'src/site/components/collections/YearDownloadButton.vue'
const OFFER = { label: 'Download alle facturen van 2026', year: '2026' }
const INVOICES = { register: 'shillinq', schema: 'SalesInvoice' }

test('the button reads the foot words and saves the zip of the year', async () => {
	const { loadSfc, renderSfc } = await import('./support/render-sfc.mjs')
	assert.match(
		await renderSfc(BUTTON, {
			collection: INVOICES,
			offer: OFFER,
			api: null,
			locale: 'nl',
		}),
		/Download alle facturen van 2026/,
	)

	const screen = await loadSfc(BUTTON)
	const run = async (answer) => {
		const asked = []
		const vm = {
			collection: INVOICES,
			offer: OFFER,
			locale: 'en',
			busy: false,
			failed: false,
			api: {
				async request(method, path) {
					asked.push([method, path])
					return answer
				},
			},
		}
		vm.save = screen.methods.save.bind(vm)
		await screen.methods.download.call(vm)
		return { vm, asked }
	}

	const failed = await run({ ok: false, status: 404 })
	assert.deepEqual(failed.asked, [
		['GET', '/collections/shillinq/SalesInvoice/documents-year/2026'],
	])
	assert.equal(failed.vm.failed, true)
	assert.equal(failed.vm.busy, false)
	assert.equal(
		screen.computed.words.call({ locale: 'en' }).failed,
		'The download did not work.',
	)

	const noApi = { ...failed.vm, api: null, failed: false }
	noApi.save = screen.methods.save.bind(noApi)
	await screen.methods.download.call(noApi)
	assert.equal(noApi.failed, true, 'no api is a failure, not a silent click')
})
