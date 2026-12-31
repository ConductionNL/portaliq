// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Scenario "Reply with a log file" (client-support-contract, REQ-CSP-002): on
// Mijn Conduction's ticket page the client replies to a ticket that waits on
// her and adds a file of up to 50 MB; the form says so in both languages and
// the conversation it belongs to is open for a reply.
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-reply-with-a-log-file

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { actionFormIn } from '../src/site/lib/actionForm.js'

const site = JSON.parse(
	readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'),
)

/** Every block of the site that carries a reply form with a file field. */
function replyBlocks(node, found = []) {
	if (Array.isArray(node)) {
		node.forEach((item) => replyBlocks(item, found))
	} else if (node && typeof node === 'object') {
		if (node.askForm && node.askForm.fields && node.askForm.fields.attachmentIds) {
			found.push(node)
		}
		Object.values(node).forEach((item) => replyBlocks(item, found))
	}
	return found
}

test('the ticket conversation is open for a reply that takes a file', () => {
	const [block] = replyBlocks(site)
	assert.ok(block, 'a conversation with a reply form and a file field')
	assert.equal(block.display, 'conversation')
	assert.equal(block.collection, 'clientRequests')
	assert.equal(block.askOpen, true)
})

test('the reply form names the 50 MB limit and the zip advice in Dutch', () => {
	const form = actionFormIn(replyBlocks(site)[0].askForm, 'nl')
	assert.equal(form.fields.attachmentIds.label, 'Bestand toevoegen')
	assert.equal(form.fields.attachmentIds.help, 'Tot 50 MB. Logbestanden graag als .zip.')
	assert.equal(form.submitLabel, 'Verstuur antwoord')
})

test('the reply form names the 50 MB limit and the zip advice in English', () => {
	const form = actionFormIn(replyBlocks(site)[0].askForm, 'en')
	assert.equal(form.fields.attachmentIds.label, 'Add a file')
	assert.equal(form.fields.attachmentIds.help, 'Up to 50 MB. Please send log files as .zip.')
	assert.equal(form.submitLabel, 'Send reply')
})
