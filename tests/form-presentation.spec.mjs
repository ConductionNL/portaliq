// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// PtForm (design-system#1593): a form block may lay the same form out in
// steps (default), on one page as numbered blocks, or compact with the
// optional questions behind "Meer details, optioneel".
//
// Usage:
//   node --test tests/form-presentation.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { afterEach, test } from 'node:test'
import {
	chosenPresentation,
	formPresentation,
	numberedBlocks,
	splitOptional,
} from '../src/site/components/forms/presentation.js'
import { mountSfc } from './support/mount-sfc.mjs'

const NL = JSON.parse(
	readFileSync(new URL('../src/shared/i18n/nl.json', import.meta.url), 'utf8'),
)

/**
 * @param {string} key The English source string.
 * @param {object} [vars] Placeholder values.
 * @return {string} The Dutch text.
 */
function t(key, vars = {}) {
	let text = NL[key] ?? key
	for (const [name, value] of Object.entries(vars)) {
		text = text.split(`{${name}}`).join(String(value))
	}
	return text
}

const FORM = 'src/site/components/c/SchemaForm.vue'

const savedDocument = globalThis.document
const savedWindow = globalThis.window

afterEach(() => {
	globalThis.document = savedDocument
	globalThis.window = savedWindow
})

/**
 * A request for an app, in two steps.
 *
 * @return {object} The action.
 */
function requestAction() {
	return {
		id: 'createRequest',
		label: 'Aanvraag',
		fields: ['title', 'requestType', 'environment', 'description'],
		fieldConfigs: {
			title: { label: 'Waar gaat je aanvraag over?', required: true },
			requestType: { label: 'Wat vraag je aan?', required: true },
			environment: { label: 'Voor welke omgeving?' },
			description: { label: 'Vertel er meer over', size: 'large' },
		},
		steps: [
			{
				id: 'what',
				title: 'Wat vraag je aan',
				fields: ['title', 'requestType'],
			},
			{ id: 'where', title: 'Je omgeving', fields: ['environment'] },
			{ id: 'check', title: 'Controleren', fields: [], review: true },
		],
		submitLabel: 'Aanvraag versturen',
	}
}

test('a presentation reads the English and the Dutch names, and falls back to steps', () => {
	assert.equal(formPresentation('one-page'), 'one-page')
	assert.equal(formPresentation('een-pagina'), 'one-page')
	assert.equal(formPresentation('Stappen'), 'steps')
	assert.equal(formPresentation(' compact '), 'compact')
	assert.equal(formPresentation('drawer'), 'steps')
	assert.equal(formPresentation(undefined), 'steps')
})

test('a compact form keeps the required fields apart from the optional ones, in order', () => {
	const required = new Set(['b', 'd'])
	assert.deepEqual(
		splitOptional(['a', 'b', 'c', 'd'], (f) => required.has(f)),
		{
			required: ['b', 'd'],
			optional: ['a', 'c'],
		},
	)
	assert.deepEqual(
		splitOptional(null, () => true),
		{ required: [], optional: [] },
	)
})

test('a one-page form numbers its steps as blocks, loose fields last, the review left out', () => {
	const steps = requestAction().steps
	const blocks = numberedBlocks({
		steps,
		fields: ['title', 'requestType', 'environment', 'description'],
		otherTitle: 'Overige vragen',
	})
	assert.deepEqual(blocks, [
		{ number: 1, legend: 'Wat vraag je aan', fields: ['title', 'requestType'] },
		{ number: 2, legend: 'Je omgeving', fields: ['environment'] },
		{ number: 3, legend: 'Overige vragen', fields: ['description'] },
	])
	// A step whose fields are all hidden gives no block and takes no number.
	const hidden = numberedBlocks({
		steps,
		fields: ['title', 'requestType'],
		otherTitle: 'x',
	})
	assert.deepEqual(
		hidden.map((b) => b.number),
		[1],
	)
	// Without steps: one unnumbered block.
	assert.deepEqual(
		numberedBlocks({ steps: undefined, fields: ['a', 'b'], otherTitle: 'x' }),
		[{ number: 0, legend: '', fields: ['a', 'b'] }],
	)
})

test('presentation one-page draws every step at once as numbered blocks with one send button', async () => {
	const form = await mountSfc(FORM, {
		action: requestAction(),
		api: { fetchOptions: async () => [] },
		send: async () => ({ ok: true }),
		t,
		presentation: 'een-pagina',
	})
	await form.flush()

	assert.ok(!form.find('schema-form-step-heading'))
	assert.ok(!form.find('schema-form-next'))
	assert.ok(form.find('schema-form-submit'))
	const blocks = form.findAll(
		(n) => n.props?.['data-testid'] === 'numbered-fieldset',
	)
	assert.equal(blocks.length, 3)
	assert.match(form.textOf(blocks[0]), /Deel 1:/)
	assert.match(form.textOf(blocks[0]), /Wat vraag je aan/)
	assert.match(form.textOf(blocks[1]), /Je omgeving/)
	assert.match(form.textOf(blocks[2]), /Overige vragen/)
	for (const id of ['title', 'requestType', 'environment', 'description']) {
		assert.ok(
			form.findAll((n) => n.props.id === `f-createRequest-${id}`).length === 1,
			`${id} is on the page`,
		)
	}
})

test('presentation compact puts the optional questions behind Meer details, optioneel', async () => {
	const form = await mountSfc(FORM, {
		action: requestAction(),
		api: { fetchOptions: async () => [] },
		send: async () => ({ ok: true }),
		t,
		presentation: 'compact',
	})
	await form.flush()

	const more = form.find('schema-form-more-details')
	assert.ok(more)
	assert.match(form.textOf(more), /Meer details, optioneel/)
	const inMore = (id) =>
		form
			.findAll((n) => n.props.id === `f-createRequest-${id}`)
			.filter((n) => {
				for (let p = n.parent; p; p = p.parent) {
					if (p === more) {
						return true
					}
				}
				return false
			}).length === 1
	assert.ok(!inMore('title'))
	assert.ok(!inMore('requestType'))
	assert.ok(inMore('environment'))
	assert.ok(inMore('description'))
})

test('the default presentation still walks the steps', async () => {
	const form = await mountSfc(FORM, {
		action: requestAction(),
		api: { fetchOptions: async () => [] },
		send: async () => ({ ok: true }),
		t,
	})
	await form.flush()
	assert.ok(form.find('schema-form-step-heading'))
	assert.ok(!form.find('numbered-fieldset'))
})

test('a block without its own presentation takes the portal formPresentation', () => {
	assert.equal(chosenPresentation('', 'een-pagina'), 'one-page')
	assert.equal(chosenPresentation(undefined, 'compact'), 'compact')
	assert.equal(chosenPresentation('compact', 'one-page'), 'compact')
	assert.equal(chosenPresentation('', ''), 'steps')
	assert.equal(chosenPresentation('  ', 'bogus'), 'steps')
})

test('the portal formPresentation reaches a form block through the site shell', () => {
	const read = (path) =>
		readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
	assert.match(
		read('src/site/App.vue'),
		/siteFormPresentation: \(\) => String\(this\.site\?\.formPresentation/,
	)
	assert.match(
		read('src/site/components/ContactForm.vue'),
		/chosenPresentation\(this\.presentation, this\.siteFormPresentation\(\)\)/,
	)
	assert.match(
		read('lib/Controller/ContentController.php'),
		/'formPresentation'\s+=> \(string\)\(\$portal\['formPresentation'\]/,
	)
	const register = JSON.parse(read('lib/Settings/portaliq_register.json'))
	const property = register.components.schemas.portal.properties.formPresentation
	assert.deepEqual(property.enum, ['steps', 'one-page', 'compact'])
	assert.equal(property.default, 'steps')
})
