#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// editor-widget-forms.spec.mjs: how the page designer's inspector picks a
// configuration mode (the shared form, the fields or JSON), what it hands a
// shared form and what it stores back.
//
// @spec openspec/specs/portal-page-designer/spec.md#requirement-a-widget-with-a-shared-configuration-form-must-be-configured-through-it-req-pie-003
//
// Usage:
//   node --test tests/editor-widget-forms.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	formWidgetFor,
	inspectorModeFor,
	propsFromFormContent,
	sharedFormFor,
} from '../src/editor/widgetForms.js'

const FORM = { name: 'TasksForm' }
const REGISTRY = { tasks: { form: FORM }, plain: {} }

test('a key with a shared form returns it', () => {
	assert.equal(sharedFormFor('tasks', REGISTRY), FORM)
})

test('a key without a form, an unknown key or no registry returns null', () => {
	assert.equal(sharedFormFor('plain', REGISTRY), null)
	assert.equal(sharedFormFor('unknown', REGISTRY), null)
	assert.equal(sharedFormFor('tasks', undefined), null)
})

test('an inherited name is not a registered widget', () => {
	assert.equal(sharedFormFor('toString', REGISTRY), null)
	assert.equal(sharedFormFor('constructor', REGISTRY), null)
})

test('a widget the site does not render and that has a shared form uses the form', () => {
	const mode = inspectorModeFor('tasks', { registry: REGISTRY, isPublic: () => false, fields: [{ key: 'a' }] })

	assert.equal(mode, 'form')
})

test('a widget the site renders uses its fields even when it has a shared form', () => {
	const mode = inspectorModeFor('tasks', { registry: REGISTRY, isPublic: () => true, fields: [{ key: 'a' }] })

	assert.equal(mode, 'fields')
})

test('without a form, fields decide between fields and JSON', () => {
	const context = { registry: REGISTRY, isPublic: () => false }

	assert.equal(inspectorModeFor('plain', { ...context, fields: [{ key: 'a' }] }), 'fields')
	assert.equal(inspectorModeFor('plain', { ...context, fields: [] }), 'json')
	assert.equal(inspectorModeFor('plain', { ...context, fields: undefined }), 'json')
})

test('the form is handed the widget key and a copy of its props', () => {
	const widget = { widgetKey: 'tasks', props: { limit: 5 } }

	const handed = formWidgetFor(widget)

	assert.deepEqual(handed, { type: 'tasks', content: { limit: 5 } })
	handed.content.limit = 9
	assert.equal(widget.props.limit, 5)
})

test('a widget with no props is handed empty content', () => {
	assert.deepEqual(formWidgetFor({ widgetKey: 'tasks' }), { type: 'tasks', content: {} })
})

test('what a form emitted is stored as a deep copy', () => {
	const content = { limit: 5, nested: { a: [1, 2] } }

	const stored = propsFromFormContent(content)

	assert.deepEqual(stored, content)
	assert.notEqual(stored.nested, content.nested)
})

test('no form content is stored as empty props', () => {
	assert.deepEqual(propsFromFormContent(null), {})
	assert.deepEqual(propsFromFormContent(undefined), {})
})
