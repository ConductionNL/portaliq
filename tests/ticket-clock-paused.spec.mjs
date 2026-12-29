// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Scenario "The clock is paused" (client-support-contract, REQ-CSP-003): a
// ticket that waits on the client shows its promise as paused, with Mijn
// Conduction's own line that the clock stands still while it waits on her.
// Board conduction/PtTicket ("Afspraak: oplossing binnen 2 dagen gepauzeerd").
// The portal draws the clock as pipelinq reports it (`paused` on the value)
// and never computes it.
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-service-level-clock-stops-while-a-ticket-waits-on-the-client-req-csp-003

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const SITE = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
)

/**
 * The field words Mijn Conduction gives the ticket's `agreement` field.
 *
 * @param {unknown} node A part of the site file.
 * @return {object|null} The words, or null when the site has none.
 */
function agreementWords(node) {
	if (node === null || typeof node !== 'object') {
		return null
	}
	if (
		!Array.isArray(node)
		&& node.agreement
		&& typeof node.agreement.note === 'string'
	) {
		return node.agreement
	}
	for (const child of Object.values(node)) {
		const found = agreementWords(child)
		if (found !== null) {
			return found
		}
	}
	return null
}

const words = agreementWords(SITE)
// The ticket as pipelinq reports it: resolution within 2 days, paused since
// it waits on the client.
const waiting = { kind: 'resolution', duration: 'P2D', progress: 55, paused: true }
const meter = 'src/site/components/collections/MeterValue.vue'

test('Mijn Conduction words the paused clock for the ticket page', () => {
	assert.ok(words, 'mijn-conduction.json gives the agreement field its words')
	assert.equal(words.note, 'De klok staat stil zolang het ticket op jou wacht.')
	assert.equal(
		words.notes.en,
		'The clock stands still while the ticket waits on you.',
	)
})

test("a ticket waiting on the client reads paused, with the site's line", async () => {
	const html = await renderSfc(meter, {
		value: waiting,
		label: 'Afspraak',
		locale: 'nl',
		pausedNote: words.note,
	})
	assert.match(html, /data-testid="meter-term"[^>]*>oplossing binnen 2 dagen</)
	assert.match(html, /data-testid="meter-text"[^>]*>55%, gepauzeerd</)
	assert.match(
		html,
		/data-testid="meter-note"[^>]*>De klok staat stil zolang het ticket op jou wacht\.</,
	)
	assert.match(html, /pq-meter--warning/)
})

test("the English reader reads the site's English line", async () => {
	const html = await renderSfc(meter, {
		value: waiting,
		label: 'Agreement',
		locale: 'en',
		pausedNote: words.notes.en,
	})
	assert.match(html, /data-testid="meter-text"[^>]*>55%, paused</)
	assert.match(
		html,
		/data-testid="meter-note"[^>]*>The clock stands still while the ticket waits on you\.</,
	)
})

test('a running clock carries no pause line', async () => {
	const running = { ...waiting, paused: false }
	const html = await renderSfc(meter, {
		value: running,
		label: 'Afspraak',
		locale: 'nl',
		pausedNote: words.note,
	})
	assert.match(html, /data-testid="meter-text"[^>]*>55%</)
	assert.doesNotMatch(html, /data-testid="meter-note"/)
})
