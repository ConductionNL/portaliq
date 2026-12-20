// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A block's heading at the level the page hands down, with the id its
// section's aria-labelledby names.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const FILE = 'src/site/components/mijn/LevelHeading.vue'

test('the heading takes the level, the id and the words it is handed', async () => {
	const html = await renderSfc(FILE, {
		level: 3,
		id: 'pq-cases-x',
		text: 'Mijn zaken',
	})
	assert.match(
		html,
		/^<h3 id="pq-cases-x" class="utrecht-heading-3">\s*Mijn zaken\s*<\/h3>$/,
	)
})

test('without a level the heading is an h2', async () => {
	assert.match(
		await renderSfc(FILE, { text: 'Berichten' }),
		/^<h2 class="utrecht-heading-3">/,
	)
})
