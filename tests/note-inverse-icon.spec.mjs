#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// note-inverse-icon.spec.mjs: an inverse side-column note draws its icon as
// a tile above its title (board conduction/PtTickets: a 40 by 46 hexagon in
// the accent with the alert sign over "Storing? Bel direct.").
//
// Usage:
//   node --test tests/note-inverse-icon.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

import icons from '../src/site/lib/menuIcons.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const vue = read('src/site/components/mijn/BlockNote.vue')

/**
 * The body of the rule whose selector is exactly `selector`.
 *
 * @param {string} selector The rule's selector.
 * @return {string} The body, whitespace collapsed, or ''.
 */
function ruleFor(selector) {
	const style = vue.slice(vue.indexOf('<style')).replace(/\/\*[\s\S]*?\*\//g, ' ')
	for (const match of style.matchAll(/([^{}]+){([^}]*)}/g)) {
		if (match[1].replace(/\s+/g, ' ').trim() === selector) {
			return match[2].replace(/\s+/g, ' ').trim()
		}
	}
	return ''
}

test('the alert sign is a known icon', () => {
	assert.equal(icons.Alert, 'M13,14H11V9H13M13,18H11V16H13M1,21H23L12,2L1,21Z')
})

test('mijn-conduction gives its outage note the alert icon', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const notes = JSON.stringify(site)
	assert.match(notes, /"tone":"inverse","icon":"Alert"/)
})

test('the register lets a note name an icon', () => {
	const register = read('lib/Settings/portaliq_register.json')
	assert.match(
		register,
		/"icon": \{\s*"title": "Icon",\s*"type": "string",\s*"maxLength": 64,\s*"pattern": "\^\[A-Z\]\[A-Za-z0-9\]\{0,63\}\$"/,
	)
})

test('on an inverse note the title stacks the icon above the words', () => {
	const body = ruleFor(
		'.pq-block-note--aside.pq-block-note--inverse .pq-block-note__title--icon',
	)
	assert.match(body, /flex-direction: column;/)
	assert.match(body, /gap: var\(--nldesign-website-note-inverse-icon-gap, 12px\);/)
})

test('the icon is a tile: size, ground, ink and shape are tokens', () => {
	const body = ruleFor(
		'.pq-block-note--aside.pq-block-note--inverse .pq-block-note__icon',
	)
	for (const token of [
		'--nldesign-website-note-inverse-icon-width, 40px',
		'--nldesign-website-note-inverse-icon-height, 40px',
		'--nldesign-website-note-inverse-icon-background',
		'--nldesign-website-note-inverse-icon-color',
		'--nldesign-website-note-inverse-icon-shape, none',
	]) {
		assert.ok(
			body.includes(`var(${token}`) || body.includes(`var( ${token}`),
			`${token} in: ${body}`,
		)
	}
	assert.match(
		body,
		/background: var\( --nldesign-website-note-inverse-icon-background, var\(--nldesign-color-accent, currentColor\) \);/,
	)
})
