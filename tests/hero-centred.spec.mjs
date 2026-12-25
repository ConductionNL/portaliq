#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// hero-centred.spec.mjs: a hero may stand centred with a notice above its
// heading and blocks under its lead (board rijkshuisstijl/PtStart), and the
// MijnOverheid (voorbeeld) start page uses it in both languages.
//
// Usage:
//   node --test tests/hero-centred.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	HERO_INNER_BLOCKS,
	heroInnerBlocks,
	heroNotice,
} from '../src/site/lib/blockProps.js'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (path) => readFileSync(join(root, path), 'utf8')

test('a notice needs a lead or a text', () => {
	assert.equal(heroNotice(null), null)
	assert.equal(heroNotice([]), null)
	assert.equal(heroNotice({ lead: ' ', text: '' }), null)
	assert.deepEqual(heroNotice({ lead: 'Nieuw' }), {
		lead: 'Nieuw',
		text: '',
		linkLabel: '',
		linkHref: '',
	})
})

test('a notice keeps its link only with a label and a followable address', () => {
	assert.deepEqual(
		heroNotice({ text: 'T', linkLabel: 'Lees meer', linkHref: '/over' }),
		{ lead: '', text: 'T', linkLabel: 'Lees meer', linkHref: '/over' },
	)
	const unsafe = heroNotice({
		text: 'T',
		linkLabel: 'Lees meer',
		linkHref: 'javascript:alert(1)',
	})
	assert.equal(unsafe.linkLabel, '')
	assert.equal(unsafe.linkHref, '')
	assert.equal(heroNotice({ text: 'T', linkHref: '/over' }).linkHref, '')
})

test('a hero stacks only the allowed blocks, in order, six at most', () => {
	assert.deepEqual(HERO_INNER_BLOCKS, [
		'nlSignIn',
		'nlParagraph',
		'nlLinkList',
		'nlButtonLink',
	])
	const blocks = heroInnerBlocks([
		{ widgetKey: 'nlParagraph', props: { text: 'a' } },
		{ widgetKey: 'hero', props: {} },
		{ widgetKey: 'nlCases', props: {} },
		null,
		{ widgetKey: 'nlSignIn', props: ['not', 'an', 'object'] },
	])
	assert.deepEqual(blocks, [
		{ widgetKey: 'nlParagraph', props: { text: 'a' } },
		{ widgetKey: 'nlSignIn', props: {} },
	])
	const many = Array.from({ length: 9 }, (_, i) => ({
		widgetKey: 'nlParagraph',
		props: { text: String(i) },
	}))
	assert.equal(heroInnerBlocks(many).length, 6)
	assert.deepEqual(heroInnerBlocks('nope'), [])
})

test('the grid hands a hero block the props it gives the same block on a page', () => {
	const grid = read('src/site/components/WidgetGrid.vue')
	assert.match(grid, /blocks: heroInnerBlocks\(props\.blocks\)\.map/)
	assert.match(grid, /Array\.isArray\(props\.blocks\)/)
	assert.match(
		grid,
		/HOST_PROPS\[\s*block\.widgetKey,?\s*\]\(\s*vm,\s*withoutStyling\(\s*block\.props,?\s*\),?\s*\)/,
	)
})

test('the MijnOverheid (voorbeeld) start page opens with a centred hero, nl and en', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const homes = site.pages.filter((page) => page.route === '/')
	assert.deepEqual(homes.map((page) => page.locale).sort(), ['en', 'nl'])
	for (const page of homes) {
		const [first] = page.body.widgets
		assert.equal(first.widgetKey, 'hero', page.locale)
		assert.equal(first.props.align, 'center')
		assert.equal(first.props.title, 'MijnOverheid')
		assert.ok(heroNotice(first.props.notice)?.linkHref, 'notice with a link')
		const blocks = heroInnerBlocks(first.props.blocks)
		assert.equal(blocks.length, first.props.blocks.length, 'every block allowed')
		const signIn = blocks.find((block) => block.widgetKey === 'nlSignIn')
		assert.equal(signIn.props.display, 'button')
		assert.deepEqual(signIn.props.listWays, ['example-resident'])
		assert.ok(blocks.some((block) => block.widgetKey === 'nlButtonLink'))
		// The old start widgets are gone, so nothing draws the sign-in twice.
		const ids = page.body.widgets.map((widget) => widget.id)
		assert.ok(!ids.some((id) => /mo-start-0[2-5]/.test(id)), ids.join())
	}
})
