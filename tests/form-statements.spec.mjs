#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// form-statements.spec.mjs: a form can open with an introduction, ends its
// review with the statements it asks, and confirms with the binding's own
// words (form-statements-intro-and-confirmation-mail REQ-FCI-001 to -003).
//
// Usage:
//   node --test tests/form-statements.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	confirmationView,
	fillBody,
	introView,
	missingStatements,
	momentLines,
	readableDay,
} from '../src/site/components/forms/confirmation.js'
import { submitIntake } from '../src/site/lib/intakeApi.js'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

const BODY = 'Uw verzoek is ontvangen onder kenmerk {reference}. U krijgt uiterlijk {deadline} een besluit.'

test('fillBody fills the reference and the date, and drops a sentence with an empty value', () => {
	assert.equal(
		fillBody(BODY, { reference: 'WOO-1', deadline: '1 november' }),
		'Uw verzoek is ontvangen onder kenmerk WOO-1. U krijgt uiterlijk 1 november een besluit.',
	)
	assert.equal(fillBody(BODY, { reference: 'WOO-1', deadline: '' }), 'Uw verzoek is ontvangen onder kenmerk WOO-1.')
	assert.equal(fillBody('', { reference: 'x' }), '')
})

test('confirmationView takes the binding, falls back to the form text and the default title', () => {
	const own = confirmationView(
		{ title: 'Bedankt', body: BODY, next: [{ title: 'Beoordeling', text: 'Wij kijken mee.' }, {}] },
		'Fallback.',
		{ reference: 'WOO-1' },
		'Standaard',
	)
	assert.equal(own.title, 'Bedankt')
	assert.equal(own.next.length, 1)

	const fallback = confirmationView(null, 'Bedankt, u hoort van ons.', { reference: 'WOO-1' }, 'Standaard')
	assert.deepEqual(fallback, { title: 'Standaard', body: 'Bedankt, u hoort van ons.', next: [] })
})

test('a required statement not ticked, or without text, is missing', () => {
	const asked = [
		{ key: 'truth', required: true, text: 'Klopt.' },
		{ key: 'privacy', required: true, text: 'Akkoord.' },
		{ key: 'extra', required: false, text: 'Mag.' },
		{ key: 'blind', required: true, text: '' },
	]
	assert.deepEqual(missingStatements(asked, ['truth']), ['privacy', 'blind'])
	assert.deepEqual(missingStatements(asked, ['truth', 'privacy', 'blind']), ['blind'])
	assert.deepEqual(missingStatements([], []), [])
})

test('introView is null without content, so the form opens at step 1', () => {
	assert.equal(introView(null), null)
	assert.equal(introView({}), null)
	assert.equal(introView({ blocks: [{}] }), null)
	assert.equal(introView({ lead: 'Vraag informatie.' }).lead, 'Vraag informatie.')
})

test('introView is null for an introduction switched off on the form settings page', () => {
	assert.equal(introView({ enabled: false, lead: 'Vraag informatie.' }), null)
	assert.deepEqual(introView({ enabled: true, lead: 'Vraag informatie.' }), { lead: 'Vraag informatie.', blocks: [] })
})

test('the form settings page carries the introduction switch and its text', async () => {
	const { readFileSync } = await import('node:fs')
	const manifest = JSON.parse(readFileSync(new URL('../src/manifest.json', import.meta.url), 'utf8'))
	const page = manifest.pages.find((entry) => entry.id === 'FormBindingDetail')
	const intro = page.config.widgets.find((widget) => widget.id === 'binding-intro')
	assert.deepEqual(intro.content.fields.map((field) => [field.key, field.type]), [['intro.enabled', 'switch'], ['intro.lead', 'textarea']])
	assert.equal(intro.content.fields[0].default, true, 'absent reads as on, as the server does')
	const general = page.config.widgets.find((widget) => widget.id === 'binding-general')
	assert.ok(general.content.sections.some((section) => section.widgetId === 'binding-intro'))
})

test('site: the introduction shows Voordat u begint, its blocks and Start', async () => {
	const html = await renderSfc('src/site/components/forms/FormIntro.vue', {
		formName: 'Woo-verzoek indienen',
		locale: 'nl',
		intro: { lead: 'Vraag de gemeente om informatie.', blocks: [{ title: 'Wat hebt u nodig', text: 'Uw DigiD.', items: ['Een e-mailadres'] }] },
	})
	assert.match(html, /Voordat u begint/)
	assert.match(html, /Wat hebt u nodig/)
	assert.match(html, /Een e-mailadres/)
	assert.match(html, /data-testid="form-intro-start"[^>]*>\s*Start/)
})

test('site: an introduction without blocks has no empty Voordat u begint', async () => {
	// resident-identity-in-forms T09: the Woo form's lead only, as board FormSignIn.
	const html = await renderSfc('src/site/components/forms/FormIntro.vue', {
		formName: '',
		locale: 'nl',
		intro: { lead: 'Kies hoe u wilt inloggen. Inloggen is niet verplicht voor dit formulier.', blocks: [] },
	})
	assert.doesNotMatch(html, /Voordat u begint/)
	assert.match(html, /Kies hoe u wilt inloggen/)
	assert.match(html, /data-testid="form-intro-start"/)
})

test('site: the statements are unchecked, a statement without text cannot be ticked', async () => {
	const html = await renderSfc('src/site/components/forms/StatementsBlock.vue', {
		locale: 'nl',
		statements: [
			{ key: 'truth', required: true, text: 'Mijn antwoorden kloppen.' },
			{ key: 'privacy', required: true, text: '' },
		],
		modelValue: [],
		errors: { privacy: 'Vink deze verklaring aan voordat u verstuurt.' },
	})
	assert.match(html, /Verklaringen/)
	assert.match(html, /<input type="checkbox" aria-invalid="false" data-testid="statement-truth">/)
	assert.match(html, /<input type="checkbox" disabled aria-invalid="true" data-testid="statement-privacy">/)
	assert.match(html, /Mijn antwoorden kloppen\./)
	assert.match(html, /data-testid="statement-error-privacy"/)
})

test('submitIntake sends the ticked statements and returns the confirmation and the mail address', async () => {
	let sent = null
	const fetchImpl = async (url, init) => {
		sent = JSON.parse(init.body)
		return {
			ok: true,
			status: 200,
			json: async () => ({ reference: 'WOO-1', confirmation: { title: 'Bedankt' }, mailedTo: 'sanne@example.nl' }),
		}
	}
	const outcome = await submitIntake({ base: '/api', portal: '', token: '', fetchImpl }, { route: 'woo', answers: { a: 'b' }, statements: ['truth', 'privacy'] })

	assert.deepEqual(sent.statements, ['truth', 'privacy'])
	assert.equal(outcome.mailedTo, 'sanne@example.nl')
	assert.equal(outcome.confirmation.title, 'Bedankt')

	await submitIntake({ base: '/api', portal: '', token: '', fetchImpl }, { route: 'woo', answers: {} })
	assert.equal('statements' in sent, false, 'nothing is sent for a form that asks none')
})

test('site: sending is stopped on a required statement that is not ticked', async () => {
	globalThis.window = globalThis.window || {
		localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
		sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
		location: { hash: '', pathname: '/', search: '' },
	}
	const screen = await loadSfc('src/site/components/IntakeFormBlock.vue')
	const vm = {
		fields: [],
		render: { statements: [{ key: 'privacy', required: true, text: 'Akkoord.' }] },
		accepted: [],
		errors: {},
		statementErrors: {},
		submitting: false,
		sendFailed: false,
		text: { statementRequired: 'Vink deze verklaring aan voordat u verstuurt.' },
		isShownField: () => true,
		checkFields: () => ({}),
		blockedBeforeSend: screen.methods.blockedBeforeSend,
	}
	await screen.methods.submit.call(vm)

	assert.deepEqual(vm.statementErrors, { privacy: 'Vink deze verklaring aan voordat u verstuurt.' })
	assert.equal(vm.submitting, false, 'nothing was sent')
	assert.equal(typeof screen.methods.print, 'function')
})

// @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-and-mail-follow-the-forms-settings-req-fci-003
test('the confirmation offers "Naar mijn zaken" to a signed-in resident only', async () => {
	const { myCasesAddress, MY_CASES_ROUTE } = await import('../src/site/lib/myCasesAddress.js')
	assert.equal(MY_CASES_ROUTE, '/mijn/cases')
	const address = new URL(myCasesAddress('https://gemeente.example/index.php/apps/portaliq/site/aanvragen/woo?portal=zuiddrecht&lang=nl#x', {}))
	assert.equal(address.searchParams.get('portal'), 'zuiddrecht', 'the portal stays on the address')
	assert.equal(address.searchParams.get('route'), '/mijn/cases')
	assert.equal(myCasesAddress('not an address', {}), '?route=%2Fmijn%2Fcases', 'an unreadable page address falls back to the route')

	const screen = await loadSfc('src/site/components/IntakeFormBlock.vue')
	const storage = (token) => ({ getItem: (key) => (key === 'portaliq.session.token' ? token : null), setItem() {}, removeItem() {} })
	const saved = globalThis.window
	const page = (token) => ({
		localStorage: storage(''),
		sessionStorage: storage(token),
		location: { hash: '', pathname: '/', search: '', href: 'https://gemeente.example/index.php/apps/portaliq/site/x?portal=zuiddrecht' },
	})
	globalThis.window = page('')
	assert.equal(screen.computed.myCasesHref.call({}), '', 'a guest gets no link')
	globalThis.window = page('a-bearer')
	assert.equal(new URL(screen.computed.myCasesHref.call({})).searchParams.get('route'), '/mijn/cases', 'a signed-in resident gets Mijn zaken')
	globalThis.window = saved
	const source = (await import('node:fs')).readFileSync('src/site/components/IntakeFormBlock.vue', 'utf8')
	assert.match(source, /data-testid="intake-form-my-cases"/)
	assert.match(source, /v-(?:else-)?if="myCasesHref"/)
})

test('the confirmation names when the request arrived, its term starts and a decision is due (decision 179)', () => {
	const text = {
		receivedOn: 'Ontvangen op {date}.',
		termStartsOn: 'De termijn begint op {date}.',
		decisionBy: 'U krijgt uiterlijk {date} een besluit.',
	}
	assert.deepEqual(
		momentLines(
			{
				receivedAt: '2026-10-11T09:00:00+00:00',
				termStartsAt: '2026-10-13T09:00:00+02:00',
				deadline: '2026-11-24',
			},
			text,
		),
		[
			'Ontvangen op 11 oktober 2026.',
			'De termijn begint op 13 oktober 2026.',
			'U krijgt uiterlijk 24 november 2026 een besluit.',
		],
	)
	assert.deepEqual(
		momentLines(
			{
				receivedAt: '2026-03-08T20:14:00+01:00',
				termStartsAt: '2026-03-09T09:00:00+01:00',
				deadline: '2026-05-04',
				receivedOutsideWorkingHours: true,
			},
			{ ...text, firstWorkingDay: 'Buiten openingstijden, dus de eerstvolgende werkdag.' },
		),
		[
			'Ontvangen op 8 maart 2026.',
			'De termijn begint op 9 maart 2026.',
			'Buiten openingstijden, dus de eerstvolgende werkdag.',
			'U krijgt uiterlijk 4 mei 2026 een besluit.',
		],
		'a Sunday filing explains why the term starts on Monday',
	)
	assert.deepEqual(
		momentLines(
			{ receivedAt: '2026-03-10T10:00:00+01:00', termStartsAt: '2026-03-10T10:00:00+01:00', receivedOutsideWorkingHours: false },
			{ ...text, firstWorkingDay: 'Buiten openingstijden, dus de eerstvolgende werkdag.' },
		),
		['Ontvangen op 10 maart 2026.', 'De termijn begint op 10 maart 2026.'],
		'a filing inside the working week carries no explanation',
	)
	assert.deepEqual(
		momentLines({ receivedOutsideWorkingHours: true }, { ...text, firstWorkingDay: 'Uitleg.' }),
		[],
		'no explanation without a term start to explain',
	)
	assert.deepEqual(momentLines({ deadline: 'geen datum' }, text), [])
	assert.deepEqual(momentLines({}, text), [])
	assert.equal(readableDay(''), '')
	assert.equal(readableDay('2026-11-24'), '24 november 2026')
})
