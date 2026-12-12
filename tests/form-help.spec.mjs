// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// "Hulp nodig?" on a form: the answers stay, the form's details override the
// portal's per key, and nothing shows without details (help-texts-and-form-help).
//
// @spec openspec/changes/archive/2026-11-25-help-texts-and-form-help/specs/site-help-texts/spec.md#requirement-a-form-offers-help-without-losing-the-answers-req-htf-001

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { hasHelp, mailtoFor, mergeHelp, phoneNoteFor } from '../src/site/lib/help.js'
import { mountSfc } from './support/mount-sfc.mjs'
import { hostProps } from './support/widget-grid-props.mjs'

const FORM = 'src/site/components/FormBlock.vue'

// The form reads the address for its campaign capture; node has no window.
globalThis.window = {
	location: { hash: '', pathname: '/site', search: '' },
	history: { replaceState() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
}

// The help control loads on demand: let it arrive before looking for it.
async function settle(form) {
	for (let i = 0; i < 5; i++) {
		await new Promise((resolve) => setTimeout(resolve, 20))
		await form.flush()
	}
}

const PORTAL = {
	intro: 'Komt u er niet uit? Wij helpen u graag.',
	phone: '14 020',
	phoneNote: 'Noem dat u hulp nodig heeft bij {formulier}.',
	hours: 'Ma tot vr, 9 tot 17 uur',
	desk: 'Stadskantoor, Lindelaan 1',
	email: 'info@zuiddrecht.example',
}

const fields = [{ id: 'request', label: 'Welke informatie wilt u ontvangen?', type: 'textarea', required: true }]

test('a form key overrides the portal key and the others stay', () => {
	const merged = mergeHelp(PORTAL, { phone: '14 021', hours: '  ' })

	assert.equal(merged.phone, '14 021')
	assert.equal(merged.hours, PORTAL.hours, 'an empty key on the form hides nothing')
	assert.equal(merged.desk, PORTAL.desk)
	assert.deepEqual(mergeHelp(null, null), {})
})

test('no details, no help; an image alone is not help', () => {
	assert.equal(hasHelp({}), false)
	assert.equal(hasHelp({ image: '/a.png' }), false)
	assert.equal(hasHelp({ phone: '14 020' }), true)
})

test('the phone note names the form and the e-mail names it in the subject', () => {
	assert.equal(phoneNoteFor(PORTAL.phoneNote, 'het Woo-verzoek'), 'Noem dat u hulp nodig heeft bij het Woo-verzoek.')
	assert.equal(mailtoFor('info@zuiddrecht.example', 'Woo-verzoek indienen'), 'mailto:info@zuiddrecht.example?subject=Woo-verzoek%20indienen')
	assert.equal(mailtoFor('javascript:alert(1)', 'x'), '')
	assert.equal(mailtoFor('', 'x'), '')
})

test('help halfway the request shows the details, and the typed text is still there after Sluiten', async () => {
	const form = await mountSfc(FORM, { fields, portalHelp: PORTAL, title: 'Woo-verzoek indienen' })

	await form.fire(form.find('form-field-request'), 'input', { value: 'Alle stukken over de brug' })
	await settle(form)
	await form.fire(form.find('form-help-open'), 'click')

	assert.match(form.textOf(form.find('form-help-phone')), /14 020/)
	assert.match(form.textOf(form.find('form-help-phone')), /Noem dat u hulp nodig heeft bij Woo-verzoek indienen\./)
	assert.match(form.textOf(form.find('form-help-hours')), /9 tot 17/)
	assert.match(form.textOf(form.find('form-help-desk')), /Lindelaan 1/)
	assert.match(form.find('form-help-email').props.href, /^mailto:info@zuiddrecht\.example\?subject=Woo-verzoek/)

	await form.fire(form.find('form-help-close'), 'click')

	assert.equal(form.find('form-help-dialog'), null, 'the dialog is gone')
	assert.equal(form.vm.values.request, 'Alle stukken over de brug', 'the answers stayed')
})

test('a form with its own phone line shows it and the portal\'s other details', async () => {
	const form = await mountSfc(FORM, { fields, portalHelp: PORTAL, formHelp: { phone: '14 021' } })
	await settle(form)
	await form.fire(form.find('form-help-open'), 'click')

	assert.match(form.textOf(form.find('form-help-phone')), /14 021/)
	assert.doesNotMatch(form.textOf(form.find('form-help-phone')), /14 020/)
	assert.match(form.textOf(form.find('form-help-desk')), /Lindelaan 1/)
})

test('neither portal nor form has details: no "Hulp nodig?"', async () => {
	const form = await mountSfc(FORM, { fields })
	await settle(form)
	assert.equal(form.find('form-help-open'), null)
	assert.equal(form.find('form-help'), null)
})

// The form in steps (the intake block) offers the same help in its header.
const INTAKE = 'src/site/components/IntakeFormBlock.vue'

/**
 * Mount a published form in two steps, answered by a fake portal.
 *
 * @param {object} props The block's props beside its route and portal.
 * @return {Promise<object>} The mounted block.
 */
async function mountIntake(props) {
	const render = {
		formName: 'Woo-verzoek indienen',
		fields: [
			{ name: 'verzoek', label: 'Welke informatie wilt u ontvangen?', required: true },
			{ name: 'periode', label: 'Uit welke periode?' },
		],
		steps: [
			{ id: 'verzoek', title: 'Uw verzoek', fields: ['verzoek'] },
			{ id: 'periode', title: 'Periode', fields: ['periode'] },
		],
	}
	globalThis.window.fetch = async () => ({ ok: true, status: 200, json: async () => render })
	globalThis.document = {
		title: '',
		referrer: '',
		querySelector: () => null,
		getElementById: () => null,
		createElement: () => ({}),
		// @nextcloud/l10n reads the page locale from here when it is first imported.
		documentElement: { dataset: {}, lang: 'nl' },
	}
	const form = await mountSfc(INTAKE, { route: 'woo-verzoek', portal: 'zuiddrecht', ...props })
	await settle(form)
	return form
}

test('a form in steps offers "Hulp nodig?" beside its title, and the answer stays after Sluiten', async () => {
	const form = await mountIntake({ portalHelp: PORTAL, formHelp: { phone: '14 021' } })

	await form.fire(form.find('intake-field-verzoek'), 'input', { value: 'Alle stukken over de brug' })
	await form.fire(form.find('form-help-open'), 'click')

	assert.match(form.textOf(form.find('form-help-phone')), /14 021/, 'the form\'s own number')
	assert.match(form.textOf(form.find('form-help-phone')), /hulp nodig heeft bij Woo-verzoek indienen\./, 'the note names the form')
	assert.match(form.textOf(form.find('form-help-desk')), /Lindelaan 1/, 'the portal\'s other details')

	await form.fire(form.find('form-help-close'), 'click')

	assert.equal(form.find('form-help-dialog'), null)
	assert.equal(form.vm.values.verzoek, 'Alle stukken over de brug', 'the answer stayed')
	assert.match(form.textOf(form.find('intake-form-step-heading')), /Stap 1 van 3/, 'still on the same step')
})

test('a form in steps without help details shows no "Hulp nodig?"', async () => {
	const form = await mountIntake({})

	assert.equal(form.find('form-help-open'), null)
	assert.match(form.textOf(form.find('intake-form-step-heading')), /Stap 1 van 3/)
})

test('the page grid hands the portal\'s help to the form in steps', async () => {
	const help = { phone: '14 0123' }
	const props = await hostProps('intakeForm', { portalHelp: null }, { portal: 'zuid', portalHelp: help })
	assert.deepEqual(props.portalHelp, help)
})
