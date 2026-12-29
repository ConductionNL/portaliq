// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'

const DISPLAYS = [
	'src/site/components/mijn/GradeBars.vue',
	'src/site/components/mijn/MarkChips.vue',
	'src/site/components/mijn/DateRows.vue',
]

for (const file of DISPLAYS) {
	const name = file.split('/').pop()
	test(`${name} without rows says so in the page language, the site's own words first`, async () => {
		const dutch = await mountSfc(file, { rows: [], block: {}, locale: 'nl' })
		assert.match(dutch.text(), /Hier staat nog niets\./)
		const site = await mountSfc(file, {
			rows: [],
			block: {},
			locale: 'nl',
			t: (key) => (key === 'Nothing here yet.' ? 'Site leeg' : key),
		})
		assert.match(site.text(), /Site leeg/)
	})
}
