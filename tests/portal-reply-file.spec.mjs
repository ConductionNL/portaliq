// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The mijn-commonground ticket reply offers a file in the portal's words.
//
// @spec openspec/changes/portal-reply-file/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { actionFormIn } from '../src/site/lib/actionForm.js'

const site = JSON.parse(
	readFileSync(new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url), 'utf8'),
)

/** Every messages block of the site that carries a reply form. */
function askForms(node, found = []) {
	if (Array.isArray(node)) {
		node.forEach((item) => askForms(item, found))
	} else if (node && typeof node === 'object') {
		if (node.type === 'messages' && node.askForm) {
			found.push(node.askForm)
		}
		Object.values(node).forEach((item) => askForms(item, found))
	}
	return found
}

test('the ticket reply form words its file field in Dutch', () => {
	const forms = askForms(site).filter((form) => form.fields && form.fields.attachmentIds)
	assert.ok(forms.length > 0)
	assert.equal(actionFormIn(forms[0], 'nl').fields.attachmentIds.label, 'Bestand toevoegen')
})

test('the ticket reply form words its file field in English', () => {
	const form = askForms(site).find((one) => one.fields && one.fields.attachmentIds)
	assert.equal(actionFormIn(form, 'en').fields.attachmentIds.label, 'Add a file')
})

test('the reply field keeps its own words beside the file field', () => {
	const form = askForms(site).find((one) => one.fields && one.fields.attachmentIds)
	assert.equal(actionFormIn(form, 'nl').fields.description.placeholder, 'Schrijf je antwoord.')
})
