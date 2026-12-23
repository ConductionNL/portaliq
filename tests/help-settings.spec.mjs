#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// help-settings.spec.mjs: where an administrator writes the help a resident
// reads (help-texts-and-form-help T04). The portal settings carry the help
// details of its forms and a help text per part of Mijn omgeving, a request
// form's settings carry its own help details, and the page editor carries the
// page's help text. Every field is a path of its schema, so nothing the page
// saves is dropped by OpenRegister, and every word is in the Dutch catalogue.
//
// Usage:
//   node --test tests/help-settings.spec.mjs
//
// @spec openspec/changes/help-texts-and-form-help/specs/site-help-texts/spec.md#requirement-a-form-offers-help-without-losing-the-answers-req-htf-001
// @spec openspec/changes/help-texts-and-form-help/specs/site-help-texts/spec.md#requirement-a-page-and-each-part-of-mijn-omgeving-can-carry-a-help-text-req-htf-002

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (name) => readFileSync(new URL(`../${name}`, import.meta.url), 'utf8')
const MANIFEST = JSON.parse(read('src/manifest.json'))
const SCHEMAS = JSON.parse(read('lib/Settings/portaliq_register.json')).components.schemas
const NL = JSON.parse(read('l10n/nl.json')).translations
const EN = JSON.parse(read('l10n/en.json')).translations
const HELP_KEYS = ['intro', 'phone', 'phoneNote', 'hours', 'desk', 'email', 'image']

const page = (id) => MANIFEST.pages.find((p) => p.id === id)
const widget = (p, id) => p.config.widgets.find((w) => w.id === id)

/**
 * The schema fragment at a dot-path, or undefined.
 *
 * @param {object} schema The schema.
 * @param {string} path The dot-path.
 * @return {object|undefined}
 */
function propertyAt(schema, path) {
	let node = schema
	for (const key of path.split('.')) {
		node = node?.properties?.[key]
	}
	return node
}

/**
 * Assert a settings form writes only schema paths, in words both catalogues hold.
 *
 * @param {object} form The settings-form widget.
 * @param {object} schema The schema of the page's object.
 */
function assertWritesTheSchema(form, schema) {
	assert.equal(form.type, 'settings-form', form.id)
	for (const text of [form.title, form.content.saveLabel, form.content.savedText]) {
		assert.ok(NL[text] && EN[text], `"${text}" is not in both catalogues`)
	}
	for (const field of form.content.fields) {
		assert.ok(propertyAt(schema, field.key), `${form.id}: the schema has no "${field.key}"`)
		assert.ok(NL[field.label], `"${field.label}" is not in the Dutch catalogue`)
		if (field.hint) {
			assert.ok(NL[field.hint] && EN[field.hint], `"${field.hint}" is not in both catalogues`)
		}
	}
}

test('the portal settings carry the help details of its forms', () => {
	const portal = page('PortalDetail')
	const form = widget(portal, 'portal-settings-help')
	assertWritesTheSchema(form, SCHEMAS.portal)
	assert.deepEqual(form.content.fields.map((f) => f.key), HELP_KEYS.map((k) => `help.${k}`))

	const sections = widget(portal, 'portal-settings').content.sections.map((s) => s.widgetId)
	assert.ok(sections.includes('portal-settings-help'), 'the Instellingen tab shows the help details')
})

test('the portal settings carry a help text for each part of Mijn omgeving', () => {
	const portal = page('PortalDetail')
	const form = widget(portal, 'portal-settings-section-help')
	assertWritesTheSchema(form, SCHEMAS.portal)
	assert.deepEqual(
		form.content.fields.map((f) => f.key).sort(),
		Object.keys(SCHEMAS.portal.properties.sectionHelp.properties).map((k) => `sectionHelp.${k}`).sort(),
	)
	const sections = widget(portal, 'portal-settings').content.sections.map((s) => s.widgetId)
	assert.ok(sections.includes('portal-settings-section-help'))
})

test('a request form carries its own help details in a Hulp tab', () => {
	const binding = page('FormBindingDetail')
	const form = widget(binding, 'binding-help')
	assertWritesTheSchema(form, SCHEMAS.portalFormBinding)
	assert.deepEqual(form.content.fields.map((f) => f.key), HELP_KEYS.map((k) => `help.${k}`))
	assert.deepEqual(
		Object.keys(SCHEMAS.portalFormBinding.properties.help.properties).sort(),
		Object.keys(SCHEMAS.portal.properties.help.properties).sort(),
		'the form overrides the portal key by key, so both hold the same keys',
	)

	const tab = widget(binding, 'binding-tabs').content.tabs.find((t) => t.widgetId === 'binding-help')
	assert.equal(tab?.label, 'Hulp')
	assert.equal(EN.Hulp, 'Help')
})

test('the page editor carries the page\'s help text in a Hulp tab', () => {
	const editor = page('PageDetail')
	const form = widget(editor, 'page-help')
	assertWritesTheSchema(form, SCHEMAS.page)
	assert.deepEqual(form.content.fields.map((f) => f.key), ['helpText'])

	const tab = widget(editor, 'page-tabs').content.tabs.find((t) => t.widgetId === 'page-help')
	assert.equal(tab?.label, 'Hulp')
})
