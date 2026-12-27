#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// traffic-history-change.spec.mjs: onHistoryChange (src/traffic/helpers.js),
// which the traffic client (a page view) and the session recorder (a
// navigation) both use to notice a client side router's pushState and
// replaceState.
//
// Usage:
//   node --test tests/traffic-history-change.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { onHistoryChange } from '../src/traffic/helpers.js'

/**
 * A window with a history whose calls are logged and timeouts run at once.
 *
 * @return {object} The window and the log.
 */
function fakeWindow() {
	const log = []
	const win = {
		history: {
			pushState(...args) {
				log.push(['push', this === win.history, ...args])
				return 'pushed'
			},
			replaceState(...args) {
				log.push(['replace', ...args])
				return 'replaced'
			},
		},
		setTimeout: (fn, ms) => {
			log.push(['timeout', ms])
			fn()
		},
	}
	return { win, log }
}

test('a pushState or replaceState runs the original first, then the callback, and keeps its result', () => {
	const { win, log } = fakeWindow()
	onHistoryChange(win, () => log.push(['then']))
	assert.equal(win.history.pushState({ a: 1 }, '', '/x'), 'pushed')
	assert.equal(win.history.replaceState(null, '', '/y'), 'replaced')
	assert.deepEqual(log, [
		['push', true, { a: 1 }, '', '/x'],
		['timeout', 0],
		['then'],
		['replace', null, '', '/y'],
		['timeout', 0],
		['then'],
	])
})

test('a window without a history, or without one of the methods, is left alone', () => {
	assert.doesNotThrow(() => onHistoryChange({}, () => {}))
	const history = { pushState: 'not a function' }
	onHistoryChange({ history, setTimeout() {} }, () => {})
	assert.equal(history.pushState, 'not a function')
	assert.equal(history.replaceState, undefined)
})

test('the client and the recorder both use it', () => {
	for (const [file, then] of [
		['src/traffic/client.js', 'pageView'],
		['src/traffic/recorder.js', 'navigated'],
	]) {
		const source = readFileSync(new URL('../' + file, import.meta.url), 'utf8')
		assert.match(source, new RegExp(`onHistoryChange\\(win, ${then}\\)`), file)
		assert.doesNotMatch(source, /function patchHistory\(/, file)
	}
})
