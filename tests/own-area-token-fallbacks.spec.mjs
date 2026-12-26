// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// site-mijn-omgeving: a theme that sets none of the optional website tokens
// keeps the menu and the own area as they were. Every read of such a token
// carries a fallback, so an unset token falls back to the old value.

import assert from 'node:assert/strict'
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join } from 'node:path'
import { test } from 'node:test'

const ROOT = new URL('..', import.meta.url).pathname

/**
 * Every .vue file under a directory.
 *
 * @param {string} dir The directory.
 * @return {string[]} The paths.
 */
function vueFiles(dir) {
	return readdirSync(dir).flatMap((name) => {
		const path = join(dir, name)
		if (statSync(path).isDirectory()) {
			return vueFiles(path)
		}
		return path.endsWith('.vue') ? [path] : []
	})
}

const SOURCES = [
	join(ROOT, 'css/site-theme.css'),
	...vueFiles(join(ROOT, 'src/site')),
].map((path) => ({
	path,
	text: readFileSync(path, 'utf8'),
}))

/**
 * Every read of a token, as the text after its name: a comma when it has a
 * fallback, a closing bracket when it has none.
 *
 * @param {string} token The token without its `--nldesign-website-` prefix.
 * @return {Array<{path: string, next: string, fallback: string}>} The reads.
 */
function readsOf(token) {
	const pattern = new RegExp(
		`var\\(\\s*--nldesign-website-${token}\\s*([,)])\\s*([^;\\n]*)`,
		'g',
	)
	return SOURCES.flatMap(({ path, text }) =>
		[...text.matchAll(pattern)].map((match) => ({
			path,
			next: match[1],
			fallback: match[2].replace(/\)+\s*$/, '').trim(),
		})),
	)
}

/**
 * Asserts each token is read at least once and never without a fallback.
 *
 * @param {string[]} tokens The tokens.
 * @return {void}
 */
function assertEveryReadFallsBack(tokens) {
	for (const token of tokens) {
		const reads = readsOf(token)
		assert.ok(reads.length > 0, `${token} is read somewhere`)
		for (const read of reads) {
			assert.equal(read.next, ',', `${token} in ${read.path} has a fallback`)
		}
	}
}

test('a theme without the menu bar tokens keeps the menu as wide as its items, 14px room per item', () => {
	assertEveryReadFallsBack([
		'nav-padding-inline',
		'nav-bar-bleed',
		'nav-bar-min-width',
	])
	assert.deepEqual(
		readsOf('nav-padding-inline').map((read) => read.fallback),
		['14px'],
	)
	assert.deepEqual(
		[...new Set(readsOf('nav-bar-bleed').map((read) => read.fallback))],
		['0px'],
	)
	assert.deepEqual(
		readsOf('nav-bar-min-width').map((read) => read.fallback),
		['auto'],
	)
})

test('a theme without the menu item tokens keeps the items, their gap and the 4px bar', () => {
	assertEveryReadFallsBack([
		'nav-gap',
		'nav-item-height',
		'nav-item-display',
		'nav-current-bar-size',
		'nav-current-shadow',
	])
	assert.deepEqual(
		readsOf('nav-item-display').map((read) => read.fallback),
		['block'],
	)
	assert.deepEqual(
		readsOf('nav-item-height').map((read) => read.fallback),
		['auto'],
	)
	assert.ok(
		readsOf('nav-current-bar-size').every((read) =>
			read.fallback.startsWith('4px'),
		),
	)
	assert.deepEqual(
		readsOf('nav-current-shadow').map((read) => read.fallback),
		['none'],
	)
	assert.ok(
		readsOf('nav-gap').every((read) =>
			read.fallback.startsWith('var(--conduction-primary-top-nav-list-gap'),
		),
	)
})

test('a theme without the closing row tokens keeps its titles, spacing and tinted blocks', () => {
	assertEveryReadFallsBack([
		'account-check-title-font-size',
		'account-check-title-line-height',
		'account-aside-title-font-size',
		'account-aside-title-line-height',
		'account-aside-gap',
		'account-check-intro-gap',
		'account-aside-tint-border-width',
	])
	assert.ok(
		readsOf('account-aside-tint-border-width').every((read) =>
			read.fallback.startsWith('0'),
		),
	)
})

test('a theme without the own area face tokens keeps the tiles, the greeting and the top edge', () => {
	assertEveryReadFallsBack([
		'quick-tile-label-font-family',
		'account-greeting-line-height',
		'account-content-padding-block-start',
	])
	assert.deepEqual(
		readsOf('quick-tile-label-font-family').map((read) => read.fallback),
		['inherit'],
	)
})

test('a theme without the own area inset tokens keeps the content edge and the buttons', () => {
	assertEveryReadFallsBack([
		'account-content-inset',
		'account-button-color',
		'account-button-radius',
		'account-button-min-height',
		'account-button-padding-inline',
	])
	assert.ok(
		readsOf('account-content-inset').every((read) =>
			read.fallback.startsWith('0'),
		),
	)
})

test('a theme without the own area button tokens leaves a button link as before', () => {
	assertEveryReadFallsBack([
		'account-button-color',
		'account-button-radius',
		'account-button-min-height',
		'account-button-padding-inline',
		'account-button-padding-block',
		'account-button-border-width',
		'account-button-font-weight',
	])
})

test('only both opt-ins paint the site element with the account ground', () => {
	const css = SOURCES[0].text
	const selector = '.pq-site:has(.pq-site__main .pq-account):not(:has(.pq-signin))'
	const at = css.indexOf(selector)
	assert.ok(at > 0)
	const query = css.lastIndexOf('@container', at)
	assert.match(
		css.slice(query, css.indexOf('{', query)),
		/style\(--nldesign-website-header-one-ground: on\) and style\(--nldesign-website-account-ground: on\)/,
	)
	assert.equal(
		css.indexOf(selector, at + 1),
		-1,
		'no other rule paints that element',
	)
	assert.match(
		css.slice(at, css.indexOf('}', at)),
		/background-color: var\(--nldesign-website-account-ground-color, transparent\)/,
	)
})
