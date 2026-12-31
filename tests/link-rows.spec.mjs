// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTicket 'Hoort bij': a detail field of `{kind, title,
// detail}` reads as link rows; the site maps a kind to an in-site route.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	isLinkRowsFieldOf,
	kindRoutesIn,
	linkRowsOf,
} from '../src/site/components/collections/linkRows.js'
import { withBlockLayout } from '../src/site/lib/blockLayout.js'

test('a field configured as links reads as link rows', () => {
	const collection = {
		fieldConfigs: { relations: { format: 'links' }, title: {} },
	}
	assert.equal(isLinkRowsFieldOf(collection, 'relations'), true)
	assert.equal(isLinkRowsFieldOf(collection, 'title'), false)
	assert.equal(isLinkRowsFieldOf({}, 'relations'), false)
})

test('a row takes its route from its kind, an unknown kind reads as text', () => {
	const routes = kindRoutesIn({ environment: '/mijn/stackiq/clientEnvironments' })
	assert.deepEqual(
		linkRowsOf(
			[
				{
					kind: 'environment',
					title: ' OpenCatalogi 2.4.0 ',
					detail: 'zuiddrecht.conduction.cloud',
				},
				{ kind: 'agreement', title: 'SLA Plus 2026' },
			],
			routes,
		),
		[
			{
				kind: 'environment',
				title: 'OpenCatalogi 2.4.0',
				detail: 'zuiddrecht.conduction.cloud',
				route: '/mijn/stackiq/clientEnvironments',
			},
			{ kind: 'agreement', title: 'SLA Plus 2026', detail: '', route: null },
		],
	)
})

test('nothing raw reaches the page', () => {
	assert.deepEqual(linkRowsOf('x'), [])
	assert.deepEqual(linkRowsOf(null), [])
	assert.deepEqual(
		linkRowsOf([
			null,
			[],
			'x',
			{ kind: 'environment' },
			{ title: 7 },
			{ kind: 'Bad kind!', title: 'T' },
		]),
		[{ kind: '', title: 'T', detail: '', route: null }],
	)
	assert.equal(
		linkRowsOf(Array.from({ length: 9 }, (_, i) => ({ title: `T${i}` }))).length,
		5,
	)
})

test('a route out of the site is never kept', () => {
	assert.deepEqual(
		kindRoutesIn({
			environment: '/omgeving',
			away: 'https://example.org',
			twice: '//example.org',
			backslash: '/\\example.org',
			'Bad kind': '/x',
			number: 7,
		}),
		{ environment: '/omgeving' },
	)
	assert.deepEqual(kindRoutesIn(['/x']), {})
	assert.deepEqual(kindRoutesIn(null), {})
})

test('mijn-conduction routes the environment row to the environment page and the agreement row to the contracts', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const page = {
		id: 'organisationRequests',
		blocks: [
			{ type: 'collection', collection: 'clientRequests' },
			{ type: 'detail', collection: 'clientRequests' },
		],
	}
	const laid = withBlockLayout(page, site.portal.blockLayout, 'pipelinq', 'nl')
	const card = laid.blocks.find(
		(block) => block.type === 'detail' && block.label === 'Hoort bij',
	)
	assert.deepEqual(card.kindRoutes, {
		environment: '/mijn/stackiq/clientEnvironments',
		agreement: '/mijn/pipelinq/contracts',
	})
	assert.equal(card.fieldOrder.at(-1), 'agreement')
	assert.ok(card.only.includes('relations'))
})

test('the detail card draws the rows: a link where the kind has a route, else text', async () => {
	const { renderSfc } = await import('./support/render-sfc.mjs')
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: {
			id: 'clientRequests',
			detail: { layout: 'card', fields: ['title', 'relations'] },
			columns: [{ field: 'title', label: 'Onderwerp', render: 'text' }],
			fieldConfigs: { relations: { label: 'Hoort bij', format: 'links' } },
		},
		row: {
			id: 't1',
			title: 'Woo-besluiten blijven op indexeren staan',
			relations: [
				{
					kind: 'environment',
					title: 'OpenCatalogi 2.4.0',
					detail: 'zuiddrecht.conduction.cloud',
				},
				{ kind: 'agreement', title: 'SLA Plus 2026' },
			],
		},
		kindRoutes: { environment: '/mijn/stackiq/clientEnvironments' },
		t: (text) => text,
		locale: 'nl-NL',
	})
	assert.match(html, /Hoort bij/)
	assert.match(html, /data-testid="detail-card-link-rows"/)
	assert.match(
		html,
		/<a[^>]*href="[^"]*\/mijn\/stackiq\/clientEnvironments"[^>]*>OpenCatalogi 2\.4\.0<\/a>/,
	)
	assert.match(html, /zuiddrecht\.conduction\.cloud/)
	assert.match(html, /<strong[^>]*>SLA Plus 2026<\/strong>/)
	assert.equal(
		(html.match(/class="pq-link-rows__mark" aria-hidden="true"/g) || []).length,
		2,
		'a hexagon mark per row, hidden from readers',
	)
	assert.match(html, /pq-link-rows__row--environment/)
	assert.doesNotMatch(html, /\[object Object\]/)
})

test('a block may draw the rows as a section of their own, after the facts', async () => {
	const { renderSfc } = await import('./support/render-sfc.mjs')
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: {
			id: 'clientRequests',
			detail: { layout: 'card', fields: ['title', 'relations'] },
			columns: [{ field: 'title', label: 'Onderwerp', render: 'text' }],
			fieldConfigs: { relations: { label: 'Hoort bij', format: 'links' } },
		},
		row: {
			id: 't1',
			title: 'Woo-besluiten blijven op indexeren staan',
			relations: [
				{
					kind: 'environment',
					title: 'OpenCatalogi 2.4.0',
					detail: 'zuiddrecht.conduction.cloud',
				},
			],
		},
		kindRoutes: { environment: '/mijn/stackiq/clientEnvironments' },
		apartFields: ['relations'],
		t: (text) => text,
		locale: 'nl-NL',
	})
	assert.match(html, /data-testid="detail-card-apart"/)
	assert.match(html, /<h3[^>]*>\s*Hoort bij\s*<\/h3>/)
	assert.equal(
		(html.match(/data-testid="detail-card-field"/g) || []).length,
		1,
		'only Onderwerp stays among the facts',
	)
	assert.ok(
		html.indexOf('detail-card-apart') > html.indexOf('Woo-besluiten'),
		'the section follows the facts',
	)
})

test('the section stands after the timeline too, never among the facts (board conduction/PtTicket)', async () => {
	const { renderSfc } = await import('./support/render-sfc.mjs')
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: {
			id: 'clientRequests',
			detail: { layout: 'card', fields: ['title', 'relations'] },
			columns: [{ field: 'title', label: 'Onderwerp', render: 'text' }],
			fieldConfigs: { relations: { label: 'Hoort bij', format: 'links' } },
			timeline: { label: 'Tijdlijn' },
		},
		row: {
			id: 't1',
			title: 'Woo-besluiten blijven op indexeren staan',
			relations: [
				{
					kind: 'environment',
					title: 'OpenCatalogi 2.4.0',
					detail: 'zuiddrecht.conduction.cloud',
				},
			],
		},
		kindRoutes: { environment: '/mijn/stackiq/clientEnvironments' },
		apartFields: ['relations'],
		t: (text) => text,
		locale: 'nl-NL',
	})
	const timeline = html.indexOf('data-testid="timeline-list"')
	const apart = html.indexOf('data-testid="detail-card-apart"')
	assert.ok(timeline > 0, 'the timeline is drawn')
	assert.ok(apart > timeline, 'Hoort bij follows the timeline')
	assert.ok(html.indexOf('Woo-besluiten') < timeline, 'the facts come first')
	assert.equal(
		(html.match(/data-testid="detail-card-field"/g) || []).length,
		1,
		'Hoort bij is not a fact in Details',
	)
})
