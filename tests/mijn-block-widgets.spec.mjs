#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-block-widgets.spec.mjs: every block type a contribution page may hold
// is a `mijn<Type>` registry widget with sample content and a presentation
// form that cannot change its `block`, offered on the Mijn surface only
// (mijn-pages-on-grid REQ-MPG-001, task 3).
//
// Usage:
//   node --test tests/mijn-block-widgets.spec.mjs
//
// @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-every-contributed-block-type-must-be-a-registry-widget-req-mpg-001

import assert from 'node:assert/strict'
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	MIJN_BLOCK_TYPES,
	mijnWidgetEntries,
	mijnWidgetEntry,
	mijnWidgetType,
	PORTAL_MIJN_SURFACE,
	PRESENTATION_PROPS,
} from '../src/editor/mijnWidgetEntries.js'
import { controlOf, selectOptions } from '../src/editor/fieldListForm.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const REGISTER = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/portaliq_register.json'), 'utf8'))
const SCHEMA_TYPES =
	REGISTER.components.schemas.portalPage.properties.pages.items.properties.blocks.items.properties.type.enum
const REGISTRATION = readFileSync(join(ROOT, 'src/editor/registerMijnWidgets.js'), 'utf8')

/**
 * @param {string} dir A folder.
 * @return {Array<string>} Every file below it.
 */
function filesBelow(dir) {
	return readdirSync(dir).flatMap((name) => {
		const path = join(dir, name)
		return statSync(path).isDirectory() ? filesBelow(path) : [path]
	})
}

test('every block type of the portalPage schema has a mijn widget with a form', () => {
	assert.deepEqual([...MIJN_BLOCK_TYPES].sort(), [...SCHEMA_TYPES].sort())
	const { entries, undescribed } = mijnWidgetEntries(SCHEMA_TYPES)
	assert.deepEqual(undescribed, [], `describe these block types: ${undescribed.join(', ')}`)
	for (const entry of entries) {
		assert.match(entry.type, /^mijn[A-Z]/)
		assert.ok(entry.fields.length > 0, `${entry.type} has a form`)
		assert.ok(entry.displayName && entry.description, `${entry.type} has a gallery card`)
		assert.ok(entry.sampleContent.sample.length > 0, `${entry.type} has sample content`)
		assert.equal(entry.sampleContent.block.type, entry.blockType)
	}
})

test('a type nobody described is reported by name', () => {
	const { undescribed } = mijnWidgetEntries([...SCHEMA_TYPES, 'brandNewBlock'])
	assert.deepEqual(undescribed, ['brandNewBlock'])
	assert.equal(mijnWidgetEntry('brandNewBlock'), null)
})

test('the keys are the ones the spec names', () => {
	assert.equal(mijnWidgetType('steps'), 'mijnSteps')
	assert.equal(mijnWidgetType('citizenCase'), 'mijnCitizenCase')
	assert.equal(mijnWidgetType('richText'), 'mijnRichText')
})

test('the form offers presentation only, never the block reference', () => {
	for (const { fields, type } of mijnWidgetEntries().entries) {
		for (const field of fields) {
			assert.notEqual(field.name, 'block', `${type} cannot change its block`)
			assert.ok(PRESENTATION_PROPS.includes(field.name), `${type}.${field.name} is presentation`)
		}
	}
})

test('the steps widget offers the displays list, bars and highlight', () => {
	const steps = mijnWidgetEntry('steps')
	assert.equal(steps.type, 'mijnSteps')
	const display = steps.fields.find((field) => field.name === 'display')
	assert.equal(controlOf(display), 'select')
	assert.deepEqual(
		selectOptions(display, {}).map((option) => option.value),
		['list', 'bars', 'highlight'],
	)
	assert.equal(mijnWidgetEntry('greeting').fields.some((field) => field.name === 'display'), false)
})

test('the widgets are on the Mijn surface only, public and without chrome', () => {
	assert.equal(PORTAL_MIJN_SURFACE, 'portal-mijn')
	assert.match(REGISTRATION, /surfaces: \[PORTAL_MIJN_SURFACE\]/)
	assert.doesNotMatch(REGISTRATION, /portal-page|PORTAL_PAGE_SURFACE/)
	assert.match(REGISTRATION, /public: true/)
	assert.match(REGISTRATION, /noChrome: true/)
	const catalogue = readFileSync(join(ROOT, 'src/editor/portalCatalogue.js'), 'utf8')
	assert.match(catalogue, /PORTAL_MIJN_SURFACE = 'portal-mijn'/)
})

test('only the editor registers them; the visitor entry never imports it', () => {
	const importers = filesBelow(join(ROOT, 'src'))
		.filter((path) => /\.(js|vue)$/.test(path))
		.filter((path) => /registerMijnWidgets\.js['"]/.test(readFileSync(path, 'utf8')))
		.map((path) => path.slice(ROOT.length + 1))
	assert.deepEqual(importers, ['src/editor/PageGridEditor.vue'])
})
