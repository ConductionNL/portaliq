#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// form-in-reader-language.spec.mjs: a published form reads in the page's
// language. The form's own words come from its `translations` for that
// language; the form layer's own words (steps, buttons, review) are English
// on an English page and Dutch otherwise.
//
// Usage:
//   node --test tests/form-in-reader-language.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'

const { inLanguage } = await import('../src/site/components/forms/formLanguage.js')
const { DUTCH, ENGLISH, formWords } = await import('../src/site/components/forms/fields.js')

const RENDER = {
	formName: 'Offerte aanvragen',
	fields: [
		{ name: 'soort', label: 'Soort offerte', options: ['warmtepomp', 'zonnepanelen'], optionLabels: { warmtepomp: 'Warmtepomp', zonnepanelen: 'Zonnepanelen' }, optionDescriptions: { warmtepomp: 'Hybride of volledig elektrisch' } },
		{ name: 'toelichting', label: 'Wil je nog iets kwijt?', description: 'Bijvoorbeeld: hoeveel personen er wonen.' },
		{ name: 'naam', label: 'Je naam' },
	],
	steps: [
		{ id: 'wat-wil-je', title: 'Wat wil je', fields: ['soort', 'toelichting'], note: { title: 'Goed om te weten', text: '', items: ['Vijf minuten.'] } },
		{ id: 'controleren', title: 'Controleren en versturen', fields: [], review: true },
	],
	settings: { confirmationText: 'We hebben je aanvraag ontvangen.' },
	translations: {
		en: {
			formName: 'Request a quote',
			confirmationText: 'We have received your request.',
			fields: {
				soort: { label: 'Type of quote', optionLabels: { warmtepomp: 'Heat pump' }, optionDescriptions: { warmtepomp: 'Hybrid or all-electric' } },
				toelichting: { label: 'Anything else?', description: 'For example: how many people live there.' },
			},
			steps: {
				'wat-wil-je': { title: 'What you want', note: { title: 'Good to know', items: ['Five minutes.'] } },
				controleren: { title: 'Check and send' },
			},
		},
	},
}

test('on an English page the form carries its English words, the rest stays as written', () => {
	const en = inLanguage(RENDER, 'en')
	assert.equal(en.formName, 'Request a quote')
	assert.equal(en.fields[0].label, 'Type of quote')
	assert.deepEqual(en.fields[0].optionLabels, { warmtepomp: 'Heat pump', zonnepanelen: 'Zonnepanelen' })
	assert.equal(en.fields[0].optionDescriptions.warmtepomp, 'Hybrid or all-electric')
	assert.equal(en.fields[1].description, 'For example: how many people live there.')
	assert.equal(en.fields[2].label, 'Je naam')
	assert.equal(en.steps[0].title, 'What you want')
	assert.deepEqual(en.steps[0].note, { title: 'Good to know', text: '', items: ['Five minutes.'] })
	assert.equal(en.steps[1].review, true)
	assert.equal(en.settings.confirmationText, 'We have received your request.')
})

test('a regional tag reads its primary language; Dutch or an unknown language keeps the form as it is', () => {
	assert.equal(inLanguage(RENDER, 'en-GB').formName, 'Request a quote')
	assert.equal(inLanguage(RENDER, 'nl'), RENDER)
	assert.equal(inLanguage(RENDER, 'de'), RENDER)
	assert.equal(inLanguage(RENDER, ''), RENDER)
	assert.deepEqual(inLanguage({ fields: [] }, 'en'), { fields: [] })
})

test('the form layer speaks English on an English page and Dutch otherwise, with the same keys', () => {
	assert.equal(formWords('en'), ENGLISH)
	assert.equal(formWords('en-GB'), ENGLISH)
	assert.equal(formWords('nl'), DUTCH)
	assert.equal(formWords(undefined), DUTCH)
	assert.deepEqual(Object.keys(ENGLISH).sort(), Object.keys(DUTCH).sort())
	assert.equal(ENGLISH.nextStep, 'Next step')
	assert.equal(ENGLISH.stepHeading, 'Step {n} of {m}: {title}')
})

test('the MijnOverheid (voorbeeld) Woo form reads in English on the English page: no Dutch word left', async () => {
	const { readFile } = await import('node:fs/promises')
	const part = JSON.parse(await readFile(new URL('../lib/Settings/example-sets/voorbeeldzaken.d/10-woo-form.json', import.meta.url), 'utf8'))
	const byKey = Object.fromEntries(part.objects.map((object) => [object.key, object.data]))
	const form = byKey['formulier-woo-verzoek-mijnoverheid']
	const binding = byKey['koppeling-woo-verzoek-mijnoverheid']
	const render = {
		formName: binding.formName,
		fields: form.fields,
		steps: form.steps,
		settings: { confirmationText: binding.confirmationText, intro: binding.intro },
		translations: binding.translations,
	}

	const english = inLanguage(render, 'en')
	const shown = [
		english.formName,
		english.settings.confirmationText,
		english.settings.intro.lead,
		...english.settings.intro.blocks.flatMap((block) => [block.title, block.text || '', ...(block.items || [])]),
		...english.steps.map((step) => step.title),
		...english.fields.flatMap((field) => [field.label, field.description || '', ...Object.values(field.optionDescriptions || {})]),
	].join(' ')
	for (const dutch of ['verzoek indienen', 'Goed om te weten', 'Uw ', 'Welke', 'Lopende zaken', 'Berichtenbox', 'beleid']) {
		assert.equal(shown.includes(dutch), false, dutch)
	}
	assert.equal(english.settings.intro.enabled, true)
	assert.equal(english.fields.find((field) => field.name === 'organisatie').optionLabels['ministerie-van-voorbeeldzaken'], 'Ministry of Example Affairs')
	assert.deepEqual(inLanguage(render, 'nl'), render)
})
