// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/specs/portal-page-choice/spec.md#requirement-the-administrator-makes-the-portal-choice-on-the-portals-page-req-pgc-003

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const footer = readFileSync('src/widgets/SaveChoiceFooter.vue', 'utf8')

test('the save button of a page choice waits until something changed and nothing is being saved', () => {
	assert.match(footer, /<NcNoteCard v-if="notice" type="success">\s*\{\{ notice \}\}/)
	assert.match(footer, /<NcButton\s+v-if="!empty"\s+variant="primary"\s+:disabled="saving \|\| !dirty"\s+:data-testid="testid"\s+@click="\$emit\('save'\)">/)
	assert.match(footer, /emits: \['save'\]/)
})

test('the three page-choice widgets use the shared foot with their own test id', () => {
	for (const [file, testid, empty] of [
		['src/widgets/PortalNavigation.vue', 'portal-navigation-save', true],
		['src/widgets/PortalAccountPages.vue', 'account-pages-save', true],
		['src/widgets/PortalCaseTypes.vue', 'case-types-save', false],
	]) {
		const source = readFileSync(file, 'utf8')
		const use = /<SaveChoiceFooter([^>]*)\/>/s.exec(source)
		assert.ok(use, file)
		assert.match(use[1], new RegExp(`testid="${testid}"`))
		assert.match(use[1], /:notice="notice"[\s\S]*:saving="saving"[\s\S]*:dirty="dirty"[\s\S]*@save="save"/)
		assert.equal(/:empty="items\.length === 0"/.test(use[1]), empty, `${file}: no button without items`)
	}
})
