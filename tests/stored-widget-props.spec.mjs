#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// stored-widget-props.spec.mjs: a block placed from the palette and saved
// before anything was filled in is stored without props, because the page
// register refuses an empty `{}` there ("expects object but got empty").
//
// Usage:
//   node --test tests/stored-widget-props.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { storedWidget } from '../src/editor/gridModel.js'
import { bodyFor, draftPayload } from '../src/editor/pageBody.js'

test('a block without props is stored without the key', () => {
	const stored = storedWidget({
		id: 'federatedSearch-1',
		widgetKey: 'federatedSearch',
		gridX: 0,
		gridY: 0,
		gridWidth: 12,
		gridHeight: 6,
		props: {},
	})
	assert.equal('props' in stored, false)
	assert.equal(
		'props'
			in storedWidget({
				id: 'a',
				widgetKey: 'nlLinkList',
				gridX: 0,
				gridY: 0,
				gridWidth: 4,
				gridHeight: 3,
			}),
		false,
	)
})

test('a block with props keeps them, as a copy', () => {
	const props = { text: 'Woo-publicaties', level: 1 }
	const stored = storedWidget({
		id: 'h',
		widgetKey: 'nlHeading',
		gridX: 0,
		gridY: 0,
		gridWidth: 12,
		gridHeight: 1,
		props,
	})
	assert.deepEqual(stored.props, props)
	assert.notEqual(stored.props, props)
})

test('a freshly placed block saves a draft the register accepts', () => {
	const page = {
		id: 'p',
		title: 'Home',
		route: '/',
		body: { type: 'grid', widgets: [] },
	}
	const placed = [
		{
			id: 'federatedSearch-1',
			widgetKey: 'federatedSearch',
			gridX: 0,
			gridY: 0,
			gridWidth: 12,
			gridHeight: 6,
			props: {},
		},
		{
			id: 'nlHeading-1',
			widgetKey: 'nlHeading',
			gridX: 0,
			gridY: 6,
			gridWidth: 12,
			gridHeight: 1,
			props: { text: 'Woo' },
		},
	]
	const payload = draftPayload(
		page,
		bodyFor({ kind: 'grid', page, widgets: placed }),
	)
	assert.equal(payload.draftBody.widgets.length, 2)
	for (const widget of payload.draftBody.widgets) {
		assert.equal(
			'props' in widget && Object.keys(widget.props).length === 0,
			false,
			`${widget.id} carries an empty props`,
		)
	}
})
