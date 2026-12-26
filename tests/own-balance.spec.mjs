// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// One balance of the visitor's own record as a card (board conduction/PtHome
// "Strippenkaart": "14,5 / 40 uur", "25,5 uur gebruikt", "geldig tot 1 sep 2027").
//
// @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const { balanceCard, balanceRow, figureText, inLanguage, untilText } =
	await import('../src/site/widgets/nlOwnBalance/balance.js')
const { default: strings } = await import('../src/site/components/mijn/strings.js')

/**
 * A translator over the mijn strings, as mijnTranslator does without a site catalogue.
 *
 * @param {string} lang The language.
 * @return {(key: string, vars?: object) => string} The translator.
 */
function trIn(lang) {
	return (key, vars) => {
		let text = strings[lang][key] ?? key
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
}

const config = {
	valueField: 'remainingHours',
	totalField: 'purchasedHours',
	untilField: 'periodEnd',
}
const pool = {
	poolId: 'SK-2026-B',
	purchasedHours: 40,
	remainingHours: 14.5,
	periodEnd: '2027-09-01',
}

test('the card reads as the board in Dutch', () => {
	const card = balanceCard([pool], { ...config, unit: 'uur' }, trIn('nl'), 'nl')
	assert.equal(card.figure, '14,5 / 40 uur')
	assert.equal(card.used, '25,5 uur gebruikt')
	assert.equal(card.until, 'geldig tot 1 sep 2027')
	assert.equal(card.share, 14.5 / 40)
})

test('the card reads English with the English unit', () => {
	const card = balanceCard([pool], { ...config, unit: 'hours' }, trIn('en'), 'en')
	assert.equal(card.figure, '14.5 / 40 hours')
	assert.equal(card.used, '25.5 hours used')
	// en-GB writes September as "Sep" or "Sept" depending on the ICU version.
	assert.match(card.until, /^valid until 1 Sept? 2027$/)
	assert.equal(untilText('', 'en'), '')
})

test('no balance draws no card', () => {
	assert.equal(balanceCard([], config, trIn('nl'), 'nl'), null)
	assert.equal(balanceCard(null, config, trIn('nl'), 'nl'), null)
	assert.equal(
		balanceCard(
			[{ purchasedHours: 0, remainingHours: 0 }],
			config,
			trIn('nl'),
			'nl',
		),
		null,
	)
	assert.equal(
		balanceCard([{ purchasedHours: 'x' }], config, trIn('nl'), 'nl'),
		null,
	)
})

test('the first row with a positive total is the one shown', () => {
	const empty = { purchasedHours: null }
	assert.equal(balanceRow([empty, pool], 'purchasedHours'), pool)
})

test('a missing value counts as untouched, and the share stays between 0 and 1', () => {
	const fresh = balanceCard([{ purchasedHours: 40 }], config, trIn('nl'), 'nl')
	assert.equal(fresh.figure, '40 / 40')
	assert.equal(fresh.used, '0 gebruikt')
	assert.equal(fresh.share, 1)
	assert.equal(fresh.until, '')
	const over = balanceCard(
		[{ purchasedHours: 10, remainingHours: -3 }],
		config,
		trIn('nl'),
		'nl',
	)
	assert.equal(over.share, 0)
	assert.equal(over.figure, '0 / 10')
	const above = balanceCard(
		[{ purchasedHours: 10, remainingHours: 12 }],
		config,
		trIn('nl'),
		'nl',
	)
	assert.equal(above.share, 1)
})

test('a dotted path reads a nested field', () => {
	const card = balanceCard(
		[
			{
				purchasedHours: 8,
				remainingHours: 2,
				bundles: [{ validUntil: '2027-01-31' }],
			},
		],
		{ ...config, untilField: 'bundles.0.validUntil' },
		trIn('nl'),
		'nl',
	)
	assert.equal(card.until, 'geldig tot 31 jan 2027')
})

test('figures carry at most one decimal', () => {
	assert.equal(figureText(2.25, 'nl'), '2,3')
	assert.equal(figureText(3, 'en'), '3')
})

test('text in the page language falls back to the plain value', () => {
	assert.equal(inLanguage('uur', { en: 'hours' }, 'en'), 'hours')
	assert.equal(inLanguage('uur', { en: 'hours' }, 'en-GB'), 'hours')
	assert.equal(inLanguage('uur', { en: ' ' }, 'en'), 'uur')
	assert.equal(inLanguage('uur', null, 'de'), 'uur')
})

test('mijn-conduction places the strip card between Volgende stap and Berichten', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		),
	)
	const aside = site.portal.overview.filter((block) => block.place === 'aside')
	const keys = aside.map((block) => block.widget?.widgetKey || block.type)
	const at = keys.indexOf('nlOwnBalance')
	assert.equal(keys[at - 1], 'nlOwnMaintenance')
	assert.equal(keys[at + 1], 'inbox')
	const props = aside[at].widget.props
	assert.equal(props.app, 'shillinq')
	assert.equal(props.collection, 'myStripCards')
	assert.equal(props.units.en, 'hours')
	assert.equal(props.untilField, 'bundles.0.validUntil')
})
