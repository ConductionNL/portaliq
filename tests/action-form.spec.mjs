// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal walks an app's action form in its own steps and words (blockLayout
// entry `form`, board conduction/PtRequest), without adding a field or an option
// value the action does not declare.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { actionFormIn, withActionForm } from '../src/site/lib/actionForm.js'
import { withBlockLayout } from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const ACTION = {
	id: 'createRequest',
	type: 'create',
	fields: ['title', 'description', 'category'],
	fieldConfigs: {
		title: { label: 'Onderwerp', required: true, size: 'large' },
		description: { label: 'Omschrijving', required: true, size: 'full' },
		category: { label: 'Categorie' },
	},
	optionsProviders: {
		category: {
			type: 'static',
			options: [
				{ value: 'Support', label: 'Support' },
				{ value: 'Sales', label: 'Sales' },
				{ value: 'Integratie', label: 'Integratie' },
			],
		},
	},
}

// The options pipelinq's createRequest offers (PortalContributionProvider).
const ACTION_FROM_PIPELINQ = {
	...ACTION,
	optionsProviders: {
		category: {
			type: 'static',
			options: [
				'Support',
				'Facturatie',
				'Technisch',
				'Accountbeheer',
				'Sales',
				'Integratie',
			].map((value) => ({ value, label: value })),
		},
	},
}

const FORM = {
	steps: [
		{
			id: 'what',
			title: 'Wat wil je',
			titles: { en: 'What you want' },
			fields: ['category', 'secret'],
		},
		{
			id: 'details',
			title: 'Details',
			description: 'Vertel wat je nodig hebt.',
			fields: ['title', 'description'],
		},
		{
			id: 'confirm',
			title: 'Bevestig',
			titles: { en: 'Confirm' },
			review: true,
		},
		{ id: 'bad id', title: 'x', fields: ['title'] },
		{ id: 'empty', title: '', fields: ['title'] },
	],
	fields: {
		category: {
			label: 'Wat vraag je aan?',
			labels: { en: 'What are you asking for?' },
			widget: 'choices',
			options: [
				{
					value: 'Sales',
					label: 'Een app erbij',
					labels: { en: 'An extra app' },
					text: 'In je huidige omgeving.',
				},
				{ value: 'Invented', label: 'Niet van de app' },
				{ value: 'Integratie', label: 'Een koppeling' },
				{ value: '', label: 'Leeg' },
			],
		},
		title: {
			placeholder: 'Waar gaat het over?',
			placeholders: { en: 'What is it about?' },
		},
		secret: { label: 'Niet gedeclareerd' },
		description: { widget: 'html' },
	},
}

test('the form keeps well formed steps and fields in the page language', () => {
	const nl = actionFormIn(FORM, 'nl')
	assert.deepEqual(
		nl.steps.map((step) => step.id),
		['what', 'details', 'confirm'],
	)
	assert.equal(nl.steps[1].description, 'Vertel wat je nodig hebt.')
	assert.equal(nl.steps[2].review, true)
	assert.equal(nl.fields.category.widget, 'choices')
	assert.equal(
		nl.fields.category.options[0].description,
		'In je huidige omgeving.',
	)
	assert.equal(nl.fields.category.options.length, 3)
	assert.equal(
		nl.fields.description,
		undefined,
		'an unknown widget alone is no field',
	)

	const en = actionFormIn(FORM, 'en-GB')
	assert.equal(en.steps[0].title, 'What you want')
	assert.equal(en.fields.category.label, 'What are you asking for?')
	assert.equal(en.fields.category.options[0].label, 'An extra app')
	assert.equal(en.fields.title.placeholder, 'What is it about?')

	assert.equal(actionFormIn(null, 'nl'), null)
	assert.equal(
		actionFormIn({ steps: [{ id: 'r', title: 'R', review: true }] }, 'nl'),
		null,
	)
})

test('the overlay shapes only what the action declares', () => {
	const drawn = withActionForm(ACTION, actionFormIn(FORM, 'nl'))
	assert.deepEqual(drawn.steps[0].fields, ['category'])
	assert.equal(drawn.steps.length, 3)
	assert.equal(drawn.fieldConfigs.secret, undefined)
	assert.equal(drawn.fieldConfigs.category.label, 'Wat vraag je aan?')
	assert.equal(drawn.fieldConfigs.category.widget, 'choices')
	assert.deepEqual(drawn.fieldConfigs.category.choiceOptions, [
		'Sales',
		'Integratie',
	])
	assert.equal(
		drawn.fieldConfigs.title.required,
		true,
		'the action keeps its own rules',
	)
	assert.equal(drawn.fieldConfigs.title.placeholder, 'Waar gaat het over?')
	assert.deepEqual(
		drawn.optionsProviders.category.options.map((o) => o.value),
		['Sales', 'Integratie', 'Support'],
		'no invented value, the action keeps every value it offers',
	)
	assert.equal(drawn.optionsProviders.category.options[0].label, 'Een app erbij')
	assert.equal(
		ACTION.fieldConfigs.category.label,
		'Categorie',
		'the action is not changed',
	)
	assert.equal(withActionForm(ACTION, null), ACTION)
	assert.equal(withActionForm(null, actionFormIn(FORM, 'nl')), null)
})

test('a block layout entry hands the form to the action block only', () => {
	const page = {
		id: 'organisationRequests',
		blocks: [
			{ type: 'action', action: 'createRequest' },
			{ type: 'collection', collection: 'clientRequests' },
		],
	}
	const layout = [
		{
			type: 'action',
			collection: '',
			app: 'pipelinq',
			page: 'organisationRequests',
			form: FORM,
		},
		{ type: 'collection', collection: 'clientRequests', form: FORM },
	]
	const blocks = withBlockLayout(page, layout, 'pipelinq', 'nl').blocks
	const action = blocks.find((b) => b.type === 'action')
	const table = blocks.find((b) => b.type === 'collection')
	assert.equal(action.form.steps[0].title, 'Wat wil je')
	assert.equal(table.form, undefined)
})

test('Mijn Conduction walks the new-ticket form in the board steps', () => {
	for (const site of ['mijn-conduction', 'mijn-commonground']) {
		const layout = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal
			.blockLayout
		const entry = layout.find((e) => e.type === 'action' && e.form)
		assert.ok(entry, site)
		const form = actionFormIn(entry.form, 'nl')
		assert.deepEqual(
			form.steps.map((s) => s.title),
			['Wat wil je', 'Details', 'Bevestig'],
			site,
		)
		const drawn = withActionForm(ACTION_FROM_PIPELINQ, form)
		assert.equal(drawn.fieldConfigs.category.widget, 'choices', site)
		assert.ok(drawn.fieldConfigs.category.choiceOptions.length > 0, site)
		for (const words of [JSON.stringify(entry.form)]) {
			assert.doesNotMatch(
				words,
				/\bu\b|\buw\b|—/,
				`${site}: the voice is je, no em-dashes`,
			)
		}
	}
})

test('a form words the action button and its submit button per language', () => {
	const form = {
		label: 'Reageren',
		labels: { en: 'Reply' },
		submitLabel: 'Verstuur antwoord',
		submitLabels: { en: 'Send reply' },
	}
	assert.deepEqual(actionFormIn(form, 'nl'), {
		steps: [],
		fields: {},
		label: 'Reageren',
		submitLabel: 'Verstuur antwoord',
	})
	assert.deepEqual(actionFormIn(form, 'en'), {
		steps: [],
		fields: {},
		label: 'Reply',
		submitLabel: 'Send reply',
	})
})

test('an action takes the button words of its form and keeps its own without them', () => {
	const action = {
		id: 'reply',
		label: 'Reageren',
		submitLabel: 'Verstuur antwoord',
		fields: ['description'],
	}
	const worded = withActionForm(
		action,
		actionFormIn(
			{
				label: 'Reageren',
				labels: { en: 'Reply' },
				submitLabel: 'Verstuur antwoord',
				submitLabels: { en: 'Send reply' },
			},
			'en',
		),
	)
	assert.equal(worded.label, 'Reply')
	assert.equal(worded.submitLabel, 'Send reply')
	const plain = withActionForm(
		action,
		actionFormIn({ fields: { description: { placeholder: 'Typ hier' } } }, 'en'),
	)
	assert.equal(plain.label, 'Reageren')
	assert.equal(plain.submitLabel, 'Verstuur antwoord')
})

// A form step may list who will be told about the request (story portaliq#5234, task 2.2.1).
test('a step carries its recipients block in the page language', () => {
	const raw = {
		steps: [{
			id: 'rotate',
			title: 'Rotatie',
			fields: ['reason'],
			recipients: {
				title: 'Wie krijgt bericht',
				role: 'beheer',
				line: 'Een vertrokken collega staat hier niet meer.',
				translations: { en: { title: 'Who will be told', line: 'A colleague who left is no longer listed.' } },
			},
		}],
	}
	assert.deepEqual(actionFormIn(raw, 'nl').steps[0].recipients, { title: 'Wie krijgt bericht', role: 'beheer', line: 'Een vertrokken collega staat hier niet meer.' })
	assert.deepEqual(actionFormIn(raw, 'en-GB').steps[0].recipients, { title: 'Who will be told', role: 'beheer', line: 'A colleague who left is no longer listed.' })
})

test('a recipients block without a title or a valid role is left out', () => {
	const step = (recipients) => actionFormIn({ steps: [{ id: 's', title: 'S', fields: ['reason'], recipients }] }, 'nl').steps[0]
	assert.equal('recipients' in step({ title: 'Wie', role: '' }), false)
	assert.equal('recipients' in step({ title: 'Wie', role: 'not a role!' }), false)
	assert.equal('recipients' in step({ title: '  ', role: 'beheer' }), false)
	assert.equal('recipients' in step('beheer'), false)
	assert.deepEqual(step({ title: ' Wie ', role: 'beheer', line: ' ' }).recipients, { title: 'Wie', role: 'beheer' })
})
