#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// form-confirmation-board.spec.mjs: the form's introduction and its
// confirmation page follow the Zuiddrecht boards FormStart and
// WooRequestSent (form-statements-intro-and-confirmation-mail T08):
// introduction cards with their icon, a green panel with the thanks, a framed
// reference and the mail line, "Status van uw aanvraag" only when a line
// applies, and the next steps numbered with their description.
//
// Usage:
//   node --test tests/form-confirmation-board.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { phoneHelpLine } from '../src/site/components/forms/confirmation.js'
import {
	ICON_PATHS,
	introIconPath,
	statusTone,
} from '../src/site/components/forms/icons.js'

globalThis.window = {
	location: { hash: '', pathname: '/', search: '' },
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	history: { replaceState() {} },
}
const { inState, t } = await import('./support/page-instance.mjs')
const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
const BLOCK = await loadSfc('src/site/components/IntakeFormBlock.vue')
const INTRO = await loadSfc('src/site/components/forms/FormIntro.vue')

function render(data, props = {}) {
	return renderComponent(
		inState(BLOCK, { reference: 'WOO-2026-4F7Q2D', ...data }),
		{ t, route: 'woo', portal: 'zuiddrecht', ...props },
	)
}

const NEXT = [
	{
		title: 'Wij registreren uw verzoek',
		text: 'U krijgt een ontvangstbevestiging per e-mail.',
	},
	{ title: 'U krijgt een besluit', text: 'Uiterlijk 4 november 2026.' },
]

test("the introduction cards carry the board's icons in order, and a fourth starts over", () => {
	assert.equal(introIconPath(0), ICON_PATHS.checklist)
	assert.equal(introIconPath(1), ICON_PATHS.clock)
	assert.equal(introIconPath(2), ICON_PATHS.calendar)
	assert.equal(introIconPath(3), ICON_PATHS.checklist)
	assert.equal(introIconPath(-1), ICON_PATHS.checklist)
	assert.equal(introIconPath(Number.NaN), ICON_PATHS.checklist)
})

test('a status line is done when paid, an alert when failed, and waits otherwise', () => {
	assert.equal(statusTone('paid'), 'done')
	assert.equal(statusTone('paymentFailed'), 'alert')
	assert.equal(statusTone('failed'), 'alert')
	assert.equal(statusTone('unpaid'), 'waiting')
	assert.equal(statusTone('paymentUnknown'), 'waiting')
	assert.equal(statusTone('waiting'), 'waiting')
	assert.equal(statusTone(''), 'waiting')
})

test('site: the introduction draws each block as a card with an icon under "Voordat u begint"', async () => {
	const html = await renderComponent(INTRO, {
		intro: {
			lead: 'Vraag de gemeente om informatie.',
			blocks: [
				{
					title: 'Wat heeft u nodig',
					text: 'Houd dit bij de hand:',
					items: ['Uw e-mailadres'],
				},
				{ title: 'Hoe lang duurt het', text: 'Ongeveer 10 minuten.' },
			],
		},
		formName: 'Woo-verzoek indienen',
	})

	assert.match(html, /<section[^>]*aria-labelledby="pq-form-intro-before-\d+"/)
	assert.equal((html.match(/data-testid="form-intro-block"/g) || []).length, 2)
	assert.equal((html.match(/class="pq-form-intro__icon"/g) || []).length, 2)
	assert.ok(
		html.includes(ICON_PATHS.checklist) && html.includes(ICON_PATHS.clock),
		'the board icons in order',
	)
	assert.match(html, /data-testid="form-intro-start"/)
})

test('site: the confirmation shows the thanks, the framed reference and the address in bold', async () => {
	const html = await render({
		state: 'done',
		mailedTo: 'sanne.devries@example.nl',
	})

	assert.match(
		html,
		/class="pq-intake-done__panel"[\s\S]*data-testid="intake-form-done-heading"[^>]*>\s*Bedankt, wij hebben uw aanvraag ontvangen\./,
	)
	assert.match(
		html,
		/class="pq-intake-done__reference" role="status"[\s\S]*data-testid="intake-form-reference"[^>]*>WOO-2026-4F7Q2D</,
	)
	assert.match(
		html,
		/data-testid="intake-form-mailed"[\s\S]*Wij hebben een bevestiging gestuurd naar <strong>sanne\.devries@example\.nl<\/strong>, met een samenvatting/,
	)
})

test('site: "Status van uw aanvraag" shows only when a line applies to the request', async () => {
	const plain = await render({ state: 'done' })
	assert.doesNotMatch(plain, /intake-form-status|Status van uw aanvraag/)

	const waiting = await render({
		state: 'done',
		waiting: 'Wacht op mede-ondertekening door Henk de Vries',
	})
	assert.match(
		waiting,
		/data-testid="intake-form-status"[\s\S]*Status van uw aanvraag/,
	)
	assert.match(
		waiting,
		/pq-intake-done__badge--waiting[\s\S]*Wacht op mede-ondertekening door Henk de Vries/,
	)
	assert.match(
		waiting,
		/Deze regels ziet u alleen als ze voor uw aanvraag gelden\./,
	)

	const paid = await render({
		state: 'done',
		render: { fee: { amount: '38.50', currency: 'EUR', payAction: 'pay' } },
		payment: { state: 'paid' },
	})
	assert.match(
		paid,
		/pq-intake-done__badge--done[\s\S]*data-testid="intake-form-payment"/,
	)
})

test('site: the next steps are numbered, with the title bold and the description under it', async () => {
	const html = await render({ state: 'done', confirmation: { next: NEXT } })

	assert.match(html, /Wat gebeurt er nu\?/)
	assert.match(
		html,
		/class="pq-intake-done__number"[^>]*>1<[\s\S]*<strong>Wij registreren uw verzoek<\/strong>[\s\S]*class="pq-intake-done__step-more">U krijgt een ontvangstbevestiging/,
	)
	assert.match(html, /class="pq-intake-done__number"[^>]*>2</)
	assert.doesNotMatch(await render({ state: 'done' }), /intake-form-next-steps/)
})

const { formSignInWay } = await import('../src/site/lib/authApi.js')

test('the introduction offers the DigiD way in of a portal that has DigiD, and nothing otherwise', () => {
	const ways = { authBase: '/apps/portaliq/portal/api' }
	const digid = formSignInWay(
		{ slug: 'zuiddrecht', authentication: { modes: ['public', 'nextcloud', 'digid'] } },
		ways,
	)
	assert.equal(digid.mode, 'digid')
	assert.match(digid.href, /digid/)
	assert.match(digid.href, /portal=zuiddrecht/)
	assert.equal(
		formSignInWay({ slug: 'z', authentication: { modes: ['public', 'nextcloud'] } }, ways),
		null,
	)
	assert.equal(formSignInWay({}, ways), null)
})

/**
 * The introduction with the way in App.vue provides.
 *
 * @param {object|null} way The DigiD way in, or null.
 * @return {Promise<string>} The HTML.
 */
async function renderIntro(way) {
	const { h } = await import('vue')
	return renderComponent({
		provide: () => ({ siteFormSignInWay: () => way }),
		render: () =>
			h(INTRO, {
				intro: { lead: 'Vraag de gemeente om informatie.', blocks: [{ title: 'Wat heeft u nodig' }] },
				formName: 'Woo-verzoek indienen',
			}),
	})
}

test('site: a visitor who is not signed in chooses DigiD or continues without, DigiD first (board FormStart)', async () => {
	const html = await renderIntro({ mode: 'digid', href: '/auth/digid?portal=zuiddrecht' })

	assert.match(html, /data-testid="form-intro-how"[\s\S]*Hoe wilt u verdergaan\?/)
	assert.match(
		html,
		/data-testid="form-intro-sign-in"><input checked type="radio"[^>]*value="signIn"[\s\S]*Inloggen met DigiD[\s\S]*Wij vullen uw naam en adres alvast in/,
	)
	assert.match(
		html,
		/data-testid="form-intro-guest"[\s\S]*Doorgaan zonder in te loggen[\s\S]*naar uw e-mailadres/,
	)
	// The choice sits between "Voordat u begint" and Start.
	assert.ok(html.indexOf('form-intro-block') < html.indexOf('form-intro-how'))
	assert.ok(html.indexOf('form-intro-how') < html.indexOf('form-intro-start'))
})

test('site: a signed-in resident, or a portal without DigiD, gets no choice, only Start', async () => {
	const html = await renderIntro(null)
	assert.doesNotMatch(html, /form-intro-how|Hoe wilt u verdergaan/)
	assert.match(html, /data-testid="form-intro-start"/)
})

test('a help sentence names the phone, and is left out without one', () => {
	assert.equal(
		phoneHelpLine('Bel {phone}. Wij helpen u verder.', ' 14 0999 '),
		'Bel 14 0999. Wij helpen u verder.',
	)
	assert.equal(phoneHelpLine('Bel {phone}.', ''), '')
	assert.equal(phoneHelpLine('Bel {phone}.', '   '), '')
	assert.equal(phoneHelpLine('Bel {phone}.', null), '')
	assert.equal(phoneHelpLine(undefined, '14 0999'), '')
})

test('site: "Start" carries the chevron, and the help line names the phone under it', async () => {
	const intro = { lead: 'Vraag de gemeente om informatie.', blocks: [] }
	const html = await renderComponent(INTRO, { intro, helpPhone: '14 0999' })

	assert.match(
		html,
		/data-testid="form-intro-start"[\s\S]*class="pq-form-intro__chevron"[\s\S]*<\/button>/,
	)
	assert.ok(html.includes(ICON_PATHS.chevron), 'the chevron path')
	assert.match(
		html,
		/data-testid="form-intro-help"[^>]*>\s*Lukt het niet online\? Bel 14 0999\. Wij helpen u verder\./,
	)

	const silent = await renderComponent(INTRO, { intro })
	assert.doesNotMatch(silent, /form-intro-help/)
})

test('site: the confirmation ends with the help phone; the form\'s own phone wins over the portal\'s', async () => {
	const html = await render(
		{ state: 'done' },
		{ portalHelp: { phone: '14 0999' }, formHelp: { phone: '14 0123' } },
	)
	assert.match(
		html,
		/data-testid="intake-form-help"[^>]*>\s*Een vraag over uw verzoek\? Noem uw kenmerk als u ons belt op 14 0123\./,
	)

	const portalOnly = await render({ state: 'done' }, { portalHelp: { phone: '14 0999' } })
	assert.match(portalOnly, /als u ons belt op 14 0999/)

	assert.doesNotMatch(await render({ state: 'done' }), /intake-form-help/)
})
