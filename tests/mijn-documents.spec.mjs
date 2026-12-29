#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-documents.spec.mjs: file items, the contact timeline, the description
// list and the documents and timeline blocks (site-mijn-omgeving-components
// wave 4: REQ-SMO-005, REQ-SMO-021), with a failed read that says so
// (REQ-SMO-009).
//
// Usage:
//   node --test tests/mijn-documents.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { channelIcon } from '../src/site/components/collections/timeline.js'
import {
	fileLine,
	fileType,
	momentInWords,
	sizeInWords,
} from '../src/site/components/mijn/documents.js'
import { blocks } from '../src/site/components/mijn/index.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { resolveBlocks } from '../src/site/pages/collections/pageBlocks.js'
import { instance, inState } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const FileItem = await loadSfc('src/site/components/mijn/FileItem.vue')
const ContactTimeline = await loadSfc('src/site/components/mijn/ContactTimeline.vue')
const DescriptionList = await loadSfc('src/site/components/mijn/DescriptionList.vue')
const DocumentsBlock = await loadSfc('src/site/components/mijn/DocumentsBlock.vue')
const TimelineBlock = await loadSfc('src/site/components/mijn/TimelineBlock.vue')

const nl = mijnTranslator(null, 'nl')

const ZAKEN = {
	id: 'mijnZaken',
	register: 'dossiq',
	schema: 'case',
	kind: 'cases',
	documents: { label: 'Documenten', provider: 'caseDocuments' },
	timeline: { label: 'Wat er is gebeurd', provider: 'caseTimeline' },
}

const RECEIPT = {
	id: 'd1',
	title: 'Ontvangstbevestiging',
	kind: 'decision',
	date: '2026-10-02',
	mimeType: 'application/pdf',
	size: 84 * 1024,
}

const ENTRIES = [
	{
		id: 'e1',
		message: 'Uw verzoek is ontvangen.',
		occurredAt: '2026-10-02T14:10:00',
	},
	{
		id: 'e2',
		message: 'Wij hebben u een vraag gesteld.',
		occurredAt: '2026-10-02T14:20:00',
	},
	{ id: 'e3', message: 'Zonder moment.' },
]

test('the receipt reads who sent it, when, its type and its size', () => {
	// REQ-SMO-005 scenario "The receipt on the case page".
	assert.equal(
		fileLine(RECEIPT, nl, 'nl'),
		'Van de organisatie, 2 oktober 2026. PDF, 84 kB',
	)
	assert.equal(
		fileLine({ title: 'foto.jpg', kind: 'yours', size: 1536 * 1024 }, nl, 'nl'),
		'Van u. JPG, 1,5 MB',
	)
	assert.equal(fileLine({ title: 'zonder' }, nl, 'nl'), 'Van de organisatie.')
	assert.equal(fileType({ title: 'brief.docx' }), 'DOCX')
	assert.equal(fileType({ mimeType: 'application/msword', title: 'x' }), 'Word')
	assert.equal(sizeInWords(0), '')
	assert.equal(sizeInWords(300), '1 kB')
	assert.equal(sizeInWords(1536 * 1024, 'en'), '1.5 MB')
	assert.equal(
		momentInWords('2026-10-02T14:20:00', nl, 'nl'),
		'2 oktober 2026 om 14.20 uur',
	)
	assert.equal(
		momentInWords('2026-10-02', nl, 'nl'),
		'2 oktober 2026',
		'a date without a time is the day',
	)
	assert.equal(momentInWords('', nl, 'nl'), '')
})

test('a file item is one button named after the document, with its line', async () => {
	const html = await renderComponent(FileItem, {
		name: 'Ontvangstbevestiging',
		line: fileLine(RECEIPT, nl, 'nl'),
	})
	assert.equal((html.match(/<button/g) || []).length, 1)
	assert.match(
		html,
		/^<li class="pq-file-item" data-testid="mijn-file-item"><button type="button" class="denhaag-file pq-file-item__control">/,
	)
	assert.match(html, /<span class="denhaag-file__left" aria-hidden="true">/)
	assert.match(
		html,
		/<span class="pq-file-item__name">Ontvangstbevestiging<\/span><span class="pq-file-item__line">Van de organisatie, 2 oktober 2026\. PDF, 84 kB<\/span>/,
	)
})

test('the contact timeline lists events newest first, each a moment and a sentence', async () => {
	const html = await renderComponent(ContactTimeline, {
		entries: ENTRIES,
		tr: nl,
		locale: 'nl',
	})
	assert.match(
		html,
		/^<ol class="denhaag-process-steps denhaag-contact-timeline pq-contact-timeline"/,
	)
	const order = [
		'Wij hebben u een vraag gesteld.',
		'Uw verzoek is ontvangen.',
		'Zonder moment.',
	].map((text) => html.indexOf(text))
	assert.ok(
		order.every((at) => at > -1),
		'none dropped',
	)
	assert.deepEqual(
		[...order].sort((a, b) => a - b),
		order,
		'newest first, no moment last',
	)
	assert.match(
		html,
		/<time class="denhaag-contact-timeline__step-header__date" datetime="2026-10-02T14:20:00">2 oktober 2026 om 14\.20 uur<\/time>/,
	)
	assert.equal(
		(html.match(/<time /g) || []).length,
		2,
		'an event without a moment has no <time>',
	)
	assert.doesNotMatch(html, /timeline-channel/, 'no channel, no pill')
})

test('a contact with a channel carries it as a pill with its icon (board Zaak)', async () => {
	const html = await renderComponent(ContactTimeline, {
		entries: [{ id: 'c1', message: 'Vraag over de planning', channel: 'Telefoon', occurredAt: '2026-10-05T14:20:00' }],
		tr: nl,
		locale: 'nl',
	})
	assert.match(html, /data-testid="timeline-channel"><svg class="pq-contact-timeline__channel-icon"[^>]*><path d="M6\.62,10\.79/)
	assert.match(html, /<\/svg> Telefoon<\/span>/)
	assert.equal(channelIcon('Balie').startsWith('M20,6H16'), true)
	assert.equal(channelIcon('Bericht via het portaal').startsWith('M20,2H4'), true)
})

test('a description list is a dl of keys and values', async () => {
	const html = await renderComponent(DescriptionList, {
		items: [{ key: 'naam', label: 'Naam', value: 'Jansen' }],
		itemTestid: 'fact',
	})
	assert.match(
		html,
		/<dl class="utrecht-data-list pq-description-list" data-testid="mijn-description-list"><!--\[--><div class="utrecht-data-list__item pq-description-list__item" data-testid="fact"><dt class="utrecht-data-list__item-key pq-description-list__key">Naam<\/dt><dd class="utrecht-data-list__item-value pq-description-list__value">Jansen<\/dd><\/div>/,
	)
})

test('the documents block lists the case documents as file items, and a failed read says so', async () => {
	const api = {
		fetchCitizenCase: async () => ({
			documents: [RECEIPT],
			documentsLabel: 'Uw documenten',
		}),
		downloadCitizenDocument: async () => ({ ok: false, status: 500 }),
	}
	const ctx = instance(DocumentsBlock, {
		block: { type: 'documents', collection: 'mijnZaken' },
		collection: ZAKEN,
		record: { id: 'z-3' },
		api,
		locale: 'nl',
	})
	await ctx.load()
	assert.equal(ctx.failed, false)
	assert.equal(ctx.heading, 'Uw documenten')
	assert.equal(ctx.documents.length, 1)
	await ctx.openDocument(RECEIPT)
	assert.equal(ctx.openFailed, true, 'a failed download says so')

	const html = await renderComponent(
		inState(DocumentsBlock, { answer: { documents: [RECEIPT] }, failed: false }),
		{
			block: { type: 'documents', collection: 'mijnZaken' },
			collection: ZAKEN,
			record: { id: 'z-3' },
			locale: 'nl',
		},
	)
	assert.match(html, /data-testid="mijn-file-item"/)
	assert.match(html, /Van de organisatie, 2 oktober 2026\. PDF, 84 kB/)

	const failing = instance(DocumentsBlock, {
		block: { type: 'documents', collection: 'mijnZaken' },
		collection: ZAKEN,
		record: { id: 'z-3' },
		api: { fetchCitizenCase: async () => null },
	})
	await failing.load()
	assert.equal(failing.failed, true)
	const failed = await renderComponent(
		inState(DocumentsBlock, { answer: null, failed: true }),
		{
			block: { type: 'documents', collection: 'mijnZaken' },
			collection: ZAKEN,
			record: { id: 'z-3' },
			locale: 'nl',
		},
	)
	assert.match(failed, /data-testid="mijn-load-error"/)
	assert.match(failed, /De documenten konden niet worden geladen\./)
	assert.doesNotMatch(failed, /Er staan nog geen documenten/)
})

test('the timeline block shows the history as a contact timeline, and a failed read says so', async () => {
	const ctx = instance(TimelineBlock, {
		block: { type: 'timeline', collection: 'mijnZaken' },
		collection: ZAKEN,
		record: { id: 'z-3' },
		api: {
			fetchTimeline: async () => ({
				label: 'Wat er is gebeurd',
				entries: ENTRIES,
			}),
		},
	})
	await ctx.load()
	assert.equal(ctx.failed, false)
	assert.equal(ctx.entries.length, 3)

	const failing = instance(TimelineBlock, {
		block: { type: 'timeline', collection: 'mijnZaken' },
		collection: ZAKEN,
		record: { id: 'z-3' },
		api: {
			fetchTimeline: async () => {
				throw new TypeError('offline')
			},
		},
	})
	await failing.load()
	assert.equal(failing.failed, true, 'a rejected read is a failed read')
	const failed = await renderComponent(
		inState(TimelineBlock, { answer: null, failed: true }),
		{
			block: { type: 'timeline', collection: 'mijnZaken' },
			collection: ZAKEN,
			record: { id: 'z-3' },
			locale: 'nl',
		},
	)
	assert.match(failed, /Wat er is gebeurd kon niet worden geladen\./)
	assert.doesNotMatch(failed, /Er is nog niets gebeurd/)

	const empty = await renderComponent(
		inState(TimelineBlock, { answer: { entries: [] }, failed: false }),
		{
			block: { type: 'timeline', collection: 'mijnZaken' },
			collection: ZAKEN,
			record: { id: 'z-3' },
			locale: 'nl',
		},
	)
	assert.match(empty, /Er is nog niets gebeurd\./)
	assert.doesNotMatch(empty, /<ol/)
})

test('a page renders its documents and timeline blocks, loaded on demand', () => {
	const contribution = { app: 'dossiq', collections: [ZAKEN] }
	const page = {
		id: 'zaak',
		record: { collection: 'mijnZaken' },
		blocks: [
			{ type: 'documents', collection: 'mijnZaken' },
			{ type: 'timeline', collection: 'mijnZaken' },
			{ type: 'documents', collection: 'weg' },
		],
	}
	assert.deepEqual(
		resolveBlocks(page, contribution).map((item) => [
			item.kind,
			item.collection?.id,
		]),
		[
			['documents', 'mijnZaken'],
			['timeline', 'mijnZaken'],
			['none', undefined],
		],
	)
	assert.equal(typeof blocks.documents, 'function')
	assert.equal(typeof blocks.timeline, 'function')
})

test('any collection that declares documents reads them through its own route (T4)', async () => {
	// site-member-voting-record-and-confidential-papers T4: not only a case.
	const PAPERS = {
		id: 'vertrouwelijkeStukken',
		register: 'decidiq',
		schema: 'agendaItem',
		documents: { label: 'Stukken', provider: 'confidentialPapers' },
	}
	const calls = []
	const api = {
		fetchCitizenCase: async () => {
			calls.push('case')
			return null
		},
		fetchCollectionDocuments: async (collection, id) => {
			calls.push(`collection:${collection.schema}:${id}`)
			return { documents: [RECEIPT], documentsLabel: 'Stukken' }
		},
		downloadCitizenDocument: async () => {
			calls.push('case-download')
			return { ok: true }
		},
		downloadCollectionDocument: async (collection, id, entry) => {
			calls.push(`collection-download:${id}:${entry.id}`)
			return { ok: false, status: 503 }
		},
	}
	const ctx = instance(DocumentsBlock, {
		block: { type: 'documents', collection: 'vertrouwelijkeStukken', upload: true },
		collection: PAPERS,
		record: { id: 'a-7' },
		api,
		locale: 'nl',
	})
	assert.equal(ctx.isCase, false)
	await ctx.load()
	assert.equal(ctx.failed, false)
	assert.equal(ctx.heading, 'Stukken')
	await ctx.openDocument(RECEIPT)
	assert.equal(ctx.openFailed, true, 'a paper the hook refuses (503) says so')
	assert.deepEqual(calls, ['collection:agendaItem:a-7', 'collection-download:a-7:d1'], 'the case route is never asked')

	const html = await renderComponent(
		inState(DocumentsBlock, { answer: { documents: [RECEIPT] }, failed: false }),
		{ block: { type: 'documents', collection: 'vertrouwelijkeStukken', upload: true }, collection: PAPERS, record: { id: 'a-7' }, api, locale: 'nl' },
	)
	assert.doesNotMatch(html, /mijn-documents-upload/, 'only a case takes an upload')

	const gone = instance(DocumentsBlock, {
		block: { type: 'documents', collection: 'vertrouwelijkeStukken' },
		collection: PAPERS,
		record: { id: 'a-8' },
		api: { fetchCollectionDocuments: async () => null },
		locale: 'nl',
	})
	await gone.load()
	assert.equal(gone.failed, true, 'a 404 from the route reads as a failed read')

	const caseCtx = instance(DocumentsBlock, { block: { type: 'documents' }, collection: ZAKEN, record: { id: 'z-3' }, api, locale: 'nl' })
	calls.length = 0
	await caseCtx.load()
	assert.deepEqual(calls, ['case'], 'a case keeps the case screen route')
})

test('a document with download conditions shows them first and downloads after Accept (document-download-terms)', async () => {
	const RELEASES = {
		id: 'subjectDocuments',
		register: 'filinq',
		schema: 'documentRelease',
		documents: { label: 'Documenten', provider: 'releasedDocuments', opened: 'releasedDocumentOpened', terms: 'releasedDocumentTerms', accept: 'releasedDocumentAccept' },
	}
	const calls = []
	let acceptAnswer = { ok: false, status: 409, json: { accepted: false, message: 'Changed meanwhile' } }
	let termsAnswer = { mayDownload: false, message: '', agreement: { version: 'v2', text: 'Niet verder verspreiden.' } }
	const PATH = '/collections/filinq/documentRelease/rel-1/documents/d1/terms'
	const api = {
		request: async (method, path, body) => {
			if (method === 'GET') {
				calls.push(`terms:${path}`)
				return { ok: true, status: 200, json: { terms: termsAnswer } }
			}
			calls.push(`accept:${path}:${body.version}`)
			return acceptAnswer
		},
		downloadCollectionDocument: async (collection, id, entry) => {
			calls.push(`download:${id}:${entry.id}`)
			return { ok: true }
		},
	}
	const ctx = instance(DocumentsBlock, {
		block: { type: 'documents', collection: 'subjectDocuments' },
		collection: RELEASES,
		record: { id: 'rel-1' },
		api,
		locale: 'nl',
	})
	await ctx.openDocument(RECEIPT)
	assert.deepEqual(calls, [`terms:${PATH}`], 'nothing downloads before the conditions are accepted')
	assert.equal(ctx.pendingTerms.version, 'v2')
	assert.equal(ctx.pendingTerms.text, 'Niet verder verspreiden.')

	await ctx.acceptAndOpen()
	assert.equal(ctx.termsNotice, 'Changed meanwhile', 'a refused acceptance says why and downloads nothing')
	assert.notEqual(ctx.pendingTerms, null)

	acceptAnswer = { ok: true, status: 200, json: { accepted: true } }
	await ctx.acceptAndOpen()
	assert.deepEqual(calls, [`terms:${PATH}`, `accept:${PATH}:v2`, `accept:${PATH}:v2`, 'download:rel-1:d1'])
	assert.equal(ctx.pendingTerms, null)
	assert.equal(ctx.openFailed, false)

	const html = await renderComponent(
		inState(DocumentsBlock, { answer: { documents: [RECEIPT] }, failed: false, pendingTerms: { entry: RECEIPT, version: 'v2', text: 'Niet verder verspreiden.', message: '' } }),
		{ block: { type: 'documents', collection: 'subjectDocuments' }, collection: RELEASES, record: { id: 'rel-1' }, api, locale: 'nl' },
	)
	assert.match(html, /mijn-documents-terms-accept/)
	assert.match(html, /Akkoord en downloaden/)
	assert.match(html, /Niet verder verspreiden\./)

	// Accepted already, or no conditions: straight to the download.
	calls.length = 0
	termsAnswer = { mayDownload: true }
	await ctx.openDocument(RECEIPT)
	assert.deepEqual(calls, [`terms:${PATH}`, 'download:rel-1:d1'])
})

test('the timeline block reads the words its app sent for the page language', async () => {
	const block = (locale) => instance(TimelineBlock, {
		block: { type: 'timeline', collection: 'mijnZaken' },
		collection: ZAKEN,
		record: { id: 'z-3' },
		locale,
		api: {
			fetchTimeline: async () => ({
				label: 'Tijdlijn',
				entries: [
					{ id: 'assigned-0', occurredAt: '2026-12-09T11:34:00+00:00', message: 'Toegewezen aan Sam Pieters', messages: { en: 'Assigned to Sam Pieters' } },
				],
			}),
		},
	})
	const english = block('en')
	await english.load()
	assert.equal(english.entries[0].message, 'Assigned to Sam Pieters')
	const dutch = block('nl')
	await dutch.load()
	assert.equal(dutch.entries[0].message, 'Toegewezen aan Sam Pieters')
})
