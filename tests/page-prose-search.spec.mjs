// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A page's prose takes part in the portal's free-text search.
//
// OpenRegister's `_search` scans a schema's `type: string` properties and the
// `_name`, `_description` and `_summary` columns, nothing else: a
// `matchType: fulltext` on the object-typed `body` is not read, so a word that
// stood only in a page's markdown was never found (site-search.spec.ts :223,
// :248, :262 red on 30 Nov and 2 Dec). The page schema therefore names
// `body.markdown` as its summary field, which OpenRegister copies into the
// searched `_summary` column on every save, while the page's own `summary`
// stays reachable as its description.
//
// @spec openspec/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const REGISTER = JSON.parse(
	readFileSync(new URL('../lib/Settings/portaliq_register.json', import.meta.url), 'utf8'),
)
const PAGE = REGISTER.components.schemas.page

test('the page schema copies its markdown into the searched summary column', () => {
	assert.equal(PAGE.configuration?.objectSummaryField, 'body.markdown')
})

test('the path the summary field names exists on the page body', () => {
	const [object, field] = PAGE.configuration.objectSummaryField.split('.')
	assert.equal(PAGE.properties[object]?.type, 'object')
	assert.equal(PAGE.properties[object].properties?.[field]?.type, 'string')
})

test('the page keeps its title as name and its own summary as description', () => {
	assert.equal(PAGE.configuration.objectNameField, 'title')
	assert.equal(PAGE.configuration.objectDescriptionField, 'summary')
	assert.equal(PAGE.properties.summary?.type, 'string')
})

test('no property leans on a match type OpenRegister does not apply to objects', () => {
	for (const [name, property] of Object.entries(PAGE.properties)) {
		if (property.type === 'object') {
			assert.equal(property.matchType, undefined, name)
		}
	}
})
