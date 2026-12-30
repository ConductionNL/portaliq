#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// usage-line-columns.spec.mjs: the own usage block may draw its lines side by
// side (board conduction/PtEnvironment), and a line's notes may give its
// figure its own words ("212 van 250 licenties"), never with a made-up number.
//
// Usage:
//   node --test tests/usage-line-columns.spec.mjs
//
// @spec openspec/changes/usage-line-columns/specs/client-environment-status/spec.md#requirement-the-usage-widget-may-draw-its-lines-side-by-side

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	contractedFigures,
	notedLines,
	usageDisplay,
	usageLines,
} from '../src/site/widgets/nlOwnUsage/usage.js'

function tr(key, vars = {}) {
	return Object.entries(vars).reduce(
		(text, [name, value]) => text.split(`{${name}}`).join(String(value)),
		key,
	)
}

/**
 * @param {string} path A path from the repository root.
 * @return {string} The file's text.
 */
function source(path) {
	return readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
}

/**
 * The usage widget's props on mijn-conduction's environment page.
 *
 * @return {object} The props.
 */
function environmentUsage() {
	const found = []
	const walk = (node) => {
		if (Array.isArray(node)) {
			node.forEach(walk)
		} else if (node && typeof node === 'object') {
			if (node.widgetKey === 'nlOwnUsage') {
				found.push(node.props)
			}
			Object.values(node).forEach(walk)
		}
	}
	walk(JSON.parse(source('lib/Settings/sites/mijn-conduction.json')))
	assert.equal(found.length, 1, 'mijn-conduction places one usage widget')
	return found[0]
}

const environment = {
	id: 'env-1',
	storageUsedBytes: 612000000000,
	usersTotal: 212,
}
const subscription = [
	{ id: 'sub-1', contractedStorageBytes: 1000000000000, contractedSeats: 250 },
]

test('board conduction/PtEnvironment: storage and users side by side, users in licences', () => {
	const props = environmentUsage()
	assert.equal(usageDisplay(props.display), 'columns')
	const plain = usageLines(
		environment,
		contractedFigures(subscription, environment, props),
		tr,
		'nl',
	)
	for (const [language, users, note] of [
		[
			'nl',
			'212 van 250 licenties',
			'Meer nodig? Vraag het aan via een ticket.',
		],
		['en', '212 of 250 licences', 'Need more? Ask for it with a ticket.'],
	]) {
		const lines = notedLines(plain, { notes: props.notes, language })
		assert.deepEqual(
			lines.map((line) => line.key),
			['storage', 'users'],
		)
		assert.equal(lines[1].figure, users, `users in ${language}`)
		assert.equal(lines[1].note, note)
		assert.equal(lines[1].warning, false, 'licences never warn here')
		assert.equal(
			lines[0].figure,
			plain[0].figure,
			'storage keeps its own figure',
		)
	}
})

test('a figure text naming a figure the line does not have leaves the figure as it is', () => {
	const plain = usageLines(environment, null, tr, 'nl')
	const [, users] = notedLines(plain, {
		notes: { users: { figure: '{used} van {contracted} licenties' } },
		language: 'nl',
	})
	assert.equal(users.figure, '212 in use')
})

test('the list stays the default layout', () => {
	for (const display of [undefined, '', 'list', 'cards', 'COLUMNS']) {
		assert.equal(usageDisplay(display), 'list', String(display))
	}
	assert.equal(usageDisplay('columns'), 'columns')
})

test('the widget draws columns without the percentage, and the editor offers display', () => {
	const vue = source('src/site/widgets/nlOwnUsage/NlOwnUsage.vue')
	assert.match(vue, /'pq-usage--columns': columns/)
	assert.match(vue, /v-if="item\.percent && !columns"/)
	assert.match(vue, /\.pq-usage--columns \{\s*display: grid;/)
	assert.match(vue, /display: \{ type: String, default: 'list' \}/)
	assert.match(source('src/site/widgets/nlOwnUsage/meta.js'), /name: 'display'/)
})
