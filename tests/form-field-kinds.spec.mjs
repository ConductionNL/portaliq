#!/usr/bin/env node
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The request form drawn as board FormFields: the line about "niet
// verplicht", muted descriptions under larger labels, the plate help, a time
// box with its example and an amount with the euro sign.
//
// @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
//
// Usage:
//   node --test tests/form-field-kinds.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	inputOf,
	isAmount,
	isPlate,
	isTime,
	requiredFlags,
} from '../src/site/components/forms/fieldKinds.js'
import { DUTCH, explainsOptional } from '../src/site/components/forms/fields.js'

globalThis.window = {
	location: { hash: '', pathname: '/', search: '' },
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	history: { replaceState() {} },
}

const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
const BLOCK = await loadSfc('src/site/components/IntakeFormBlock.vue')

/** The board's kinds, as a buildiq form declares them. */
const FIELDS = [
	{ name: 'voornaam', label: 'Voornaam', type: 'string', required: true },
	{ name: 'adres', label: 'Wat is het adres van Sanne?', type: 'addressNL', required: true },
	{ name: 'kenteken', label: 'Kenteken', type: 'string', format: 'nl-licence-plate', required: true },
	{ name: 'begint', label: 'Hoe laat begint het?', type: 'time', required: true },
	{ name: 'bedrag', label: 'Bedrag', type: 'amount', required: true },
]

/**
 * The form block rendered in its form state with the given fields.
 *
 * @param {Array<object>} fields The fields.
 * @return {Promise<string>} The HTML.
 */
async function renderForm(fields) {
	return renderComponent({
		...BLOCK,
		data() {
			return {
				...BLOCK.data.call(this),
				state: 'form',
				render: { settings: { addressLookup: true }, statements: [] },
				fields,
			}
		},
	})
}

test('a time, an amount and a plate are known kinds with the board widths', () => {
	assert.equal(isTime({ type: 'time' }), true)
	assert.equal(isAmount({ type: 'amount' }), true)
	assert.equal(isPlate({ format: 'nl-licence-plate' }), true)
	assert.deepEqual(inputOf({ type: 'time' }), { type: 'text', inputmode: undefined, width: 's' })
	assert.deepEqual(inputOf({ type: 'amount' }), { type: 'text', inputmode: 'decimal', width: 'm' })
	assert.deepEqual(inputOf({ type: 'string', format: 'iban' }), { type: 'text', inputmode: undefined, width: 'l' })
	assert.deepEqual(inputOf({ type: 'string', format: 'bsn' }), { type: 'text', inputmode: 'numeric', width: 'm' })
	assert.deepEqual(inputOf({ type: 'email' }), { type: 'email', inputmode: undefined, width: 'xl' })
	assert.deepEqual(inputOf({ type: 'string' }), { type: 'text', inputmode: undefined, width: 'default' })
})

test('an address block makes a form of required fields explain "niet verplicht"', () => {
	assert.deepEqual(requiredFlags([{ required: true }, { type: 'addressNL', required: true }]), [true, true, false])
	assert.equal(explainsOptional(requiredFlags([{ required: true }, { type: 'addressNL', required: true }])), true)
	assert.equal(explainsOptional(requiredFlags([{ required: true }, { required: true }])), false)
})

test('the form says which fields are required and draws the board kinds', async () => {
	const html = await renderForm(FIELDS)

	assert.match(html, /data-testid="intake-form-optional-note"[^>]*>\s*Een veld zonder &quot;niet verplicht&quot; moet u invullen\./)
	assert.match(html, /U vult uw postcode en huisnummer in\. Wij zoeken de straat en plaats erbij\./, 'the address block says what the lookup does')
	assert.match(html, /data-testid="plate-help"/)
	assert.match(html, /Waar vind ik mijn kenteken\?/)
	assert.match(html, /Uur en minuten, bijvoorbeeld 14:30\./, 'a time has its example')
	assert.match(html, /class="pq-intake-form__currency"[^>]*>€<\/span>/, 'an amount has the euro sign')
	assert.match(html, /<input[^>]*inputmode="decimal"[^>]*aria-describedby="pq-intake-field-bedrag-currency"/)
	assert.match(html, /<input[^>]*class="pq-intake-form__input--s utrecht-textbox"[^>]*data-testid="intake-field-begint"/)
})

test('descriptions are muted and smaller than the larger label', () => {
	const shell = readFileSync('src/site/components/forms/FieldShell.vue', 'utf8')
	assert.match(shell, /\.pq-field-shell \.utrecht-form-label \{[^}]*font-size: var\(--pq-form-label-font-size, 1\.1875rem\)/)
	assert.match(shell, /\.pq-field-shell \.utrecht-form-field-description \{[^}]*--nldesign-color-text-muted[^}]*font-size: var\(--utrecht-form-field-description-font-size, 1rem\)/)
	assert.equal(DUTCH.timeHint, 'Uur en minuten, bijvoorbeeld 14:30.')
})
