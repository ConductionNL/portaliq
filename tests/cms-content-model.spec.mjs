#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// cms-content-model.spec.mjs: the register's page schema refuses a page that
// names no site (`portal`, the website reference) and a grid entry without its
// width, naming the missing property, as OpenRegister's schema validation does
// on a write.
//
// Usage:
//   node --test tests/cms-content-model.spec.mjs
//
// @spec openspec/specs/cms-content-model/spec.md

import Ajv from 'ajv'
import addFormats from 'ajv-formats'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const register = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/portaliq_register.json', import.meta.url),
		'utf8',
	),
)
const { $id, ...pageSchema } = register.components.schemas.page

const ajv = new Ajv({ strict: false, allErrors: true })
addFormats(ajv)
const validatePage = ajv.compile(pageSchema)

const page = {
	title: 'Afval',
	route: '/afval',
	status: 'published',
	portal: 'zuiddrecht',
	body: {
		type: 'grid',
		widgets: [
			{
				widgetKey: 'richText',
				gridX: 0,
				gridY: 0,
				gridWidth: 12,
				gridHeight: 2,
			},
		],
	},
}

/**
 * The missing properties ajv names for one candidate.
 *
 * @param {object} candidate The page as written.
 * @return {string[]} The missing property names.
 */
function missing(candidate) {
	assert.equal(validatePage(candidate), false, 'the write is rejected')
	return validatePage.errors
		.filter((e) => e.keyword === 'required')
		.map((e) => e.params.missingProperty)
}

// @spec openspec/specs/cms-content-model/spec.md#scenario-a-content-object-cannot-be-created-without-a-website
test('a page without its site reference is rejected', () => {
	assert.equal(validatePage(page), true, JSON.stringify(validatePage.errors))
	const { portal, ...withoutSite } = page
	assert.deepEqual(missing(withoutSite), ['portal'])
})

// @spec openspec/specs/cms-content-model/spec.md#scenario-a-grid-body-is-validated-against-the-canonical-widget-shape
test('a grid entry without gridWidth is rejected, naming it', () => {
	const { gridWidth, ...entry } = page.body.widgets[0]
	const candidate = { ...page, body: { type: 'grid', widgets: [entry] } }
	assert.deepEqual(missing(candidate), ['gridWidth'])
	assert.match(
		validatePage.errors.find((e) => e.keyword === 'required').instancePath,
		/^\/body\/widgets\/0$/,
	)
})
