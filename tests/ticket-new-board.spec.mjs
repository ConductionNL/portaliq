#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// ticket-new-board.spec.mjs: the new-ticket form as board conduction/PtTicketNew
// draws it (ticket-new-board). A field the page presets is not asked in a
// step either, a step may name its forward button, the server keeps that
// label, and a contact form block with a cancel route offers Annuleer and
// leaves for that route.
//
// Usage:
//   node --test tests/ticket-new-board.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { flowSteps } from '../src/site/components/forms/steps.js'
import { mountSfc } from './support/mount-sfc.mjs'
import { loadSfc } from './support/render-sfc.mjs'

const FORM = 'src/site/components/c/SchemaForm.vue'

const ACTION = {
	id: 'createRequest',
	type: 'create',
	register: 'pipelinq',
	schema: 'ticket',
	fields: ['title', 'description', 'category', 'attachmentNote'],
	fieldConfigs: {
		title: { label: 'Onderwerp', required: true },
		description: { label: 'Wat ging er mis?', required: true },
		category: { label: 'Categorie' },
		attachmentNote: { label: 'Bijlagen' },
	},
	steps: [
		{
			id: 'details',
			title: 'Soort en details',
			nextLabel: 'Verder naar bijlagen',
			fields: ['title', 'description', 'category'],
		},
		{ id: 'attachments', title: 'Bijlagen', fields: ['attachmentNote'] },
		{ id: 'send', title: 'Verstuur', review: true },
	],
}

const API = { fetchOptions: async () => [] }

test('a step does not ask a field the page presets', async () => {
	const form = await mountSfc(FORM, {
		action: ACTION,
		api: API,
		locale: 'nl',
		preset: { category: 'Support' },
	})
	await form.flush()
	assert.deepEqual(form.vm.shownFields, ['title', 'description'])

	const open = await mountSfc(FORM, { action: ACTION, api: API, locale: 'nl' })
	await open.flush()
	assert.deepEqual(open.vm.shownFields, ['title', 'description', 'category'])
})

test("the forward button reads the step's own label, else Next step", async () => {
	const form = await mountSfc(FORM, { action: ACTION, api: API, locale: 'nl' })
	await form.flush()
	assert.equal(
		form.textOf(form.find('schema-form-next')).trim(),
		'Verder naar bijlagen',
	)
	assert.equal(form.vm.nextStepLabel, 'Verder naar bijlagen')

	const plain = {
		...ACTION,
		steps: ACTION.steps.map(({ nextLabel, ...step }) => step),
	}
	const other = await mountSfc(FORM, { action: plain, api: API, locale: 'en' })
	await other.flush()
	assert.equal(other.vm.nextStepLabel, 'Next step')
})

test('the flow keeps a worded forward label and drops an empty one', () => {
	const titles = { other: 'Overige vragen', review: 'Controleren' }
	const flow = flowSteps(
		[
			{
				id: 'a',
				title: 'A',
				nextLabel: 'Verder naar bijlagen',
				fields: ['x'],
			},
			{ id: 'b', title: 'B', nextLabel: '', fields: ['y'] },
		],
		titles,
	)
	assert.equal(flow[0].nextLabel, 'Verder naar bijlagen')
	assert.equal('nextLabel' in flow[1], false)
})

test('a cancel route offers Annuleer and leaves for it; without one nothing moves', async () => {
	const screen = await loadSfc('src/site/components/ContactForm.vue')
	const previous = globalThis.window
	const went = []
	globalThis.window = {
		location: {
			href: 'https://mijn.example/index.php/apps/portaliq/site/mijn/tickets/nieuw',
			pathname: '/index.php/apps/portaliq/site/mijn/tickets/nieuw',
			origin: 'https://mijn.example',
			assign: (href) => went.push(href),
		},
	}
	try {
		screen.methods.leave.call({ cancelRoute: '/tickets' })
		screen.methods.leave.call({ cancelRoute: '' })
	} finally {
		globalThis.window = previous
	}
	assert.equal(went.length, 1)
	assert.match(went[0], /route=%2Ftickets$/)
})

test('the stepper alone: no "Stap 1 van 3" line, no toggle, the list always open', async () => {
	const steps = [
		{ id: 'a', title: 'Soort en details' },
		{ id: 'b', title: 'Bijlagen' },
		{ id: 'c', title: 'Verstuur' },
	]
	const stepper = await mountSfc('src/site/components/forms/FormProgress.vue', {
		steps,
		current: 0,
		stepper: true,
	})
	assert.equal(stepper.find('form-progress-short'), null)
	assert.equal(stepper.find('form-progress-toggle'), null)
	assert.match(
		stepper.find('form-progress-list').props.class.toString(),
		/list--open/,
	)

	const list = await mountSfc('src/site/components/forms/FormProgress.vue', {
		steps,
		current: 0,
	})
	assert.ok(list.find('form-progress-short'), 'the default keeps the short line')
	assert.ok(list.find('form-progress-toggle'), 'and its toggle')
})

test('a stepper form hides its step heading for the eye only', async () => {
	const form = await mountSfc(FORM, {
		action: ACTION,
		api: API,
		locale: 'nl',
		stepper: true,
	})
	await form.flush()
	const heading = form.find('schema-form-step-heading')
	assert.ok(heading, 'the heading stays as the focus target')
	assert.match(JSON.stringify(heading.props.class), /step-heading--hidden/)
	assert.equal(form.find('form-progress-short'), null)
})

test('on a phone the new-ticket page reads head, form, then the aside ending with the alert', async () => {
	const { readFileSync } = await import('node:fs')
	const site = JSON.parse(
		readFileSync('lib/Settings/sites/mijn-conduction.json', 'utf8'),
	)
	const pages = site.pages.filter((page) => page.route === '/tickets/nieuw')
	assert.equal(pages.length, 2)
	for (const page of pages) {
		// The page reader orders blocks by row, then column (CmsReader); a phone shows them in that order.
		const order = [...page.body.widgets]
			.sort((a, b) => a.gridY - b.gridY || a.gridX - b.gridX)
			.map((widget) => widget.id.replace('mc-ticket-new-', ''))
		assert.deepEqual(
			order,
			['01', '02', '03', '05', '06', '07', '04'],
			page.locale,
		)
	}
})

test('the ticket form reads the portal\'s own words: a je-portal does not say "u" in the form', async () => {
	const screen = await loadSfc('src/site/components/ContactForm.vue')
	const key = 'A field without "optional" must be filled in.'
	const plain = screen.computed.translate.call({ locale: 'nl', sitePortalWords: () => ({}) })
	const own = screen.computed.translate.call({
		locale: 'nl',
		sitePortalWords: () => ({ [key]: 'Een veld zonder "niet verplicht" moet je invullen.' }),
	})
	assert.match(plain(key), /moet u invullen/)
	assert.equal(own(key), 'Een veld zonder "niet verplicht" moet je invullen.')
	assert.match(own('Cancel'), /Annuleren/)
})

test('a portal words the cancel button of the ticket form: Annuleer, else the shared Annuleren', async () => {
	const screen = await loadSfc('src/site/components/ContactForm.vue')
	const words = (wording) => screen.computed.words.call({ locale: 'nl', wording })
	assert.equal(words({ cancel: 'Annuleer' }).cancel, 'Annuleer')
	assert.equal(words({}).cancel, 'Annuleren')
	assert.equal(words({ cancel: '  ' }).cancel, 'Annuleren')
})
