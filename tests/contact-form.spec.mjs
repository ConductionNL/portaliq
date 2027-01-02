#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// contact-form.spec.mjs: a resident asks a question without a case
// (contact-page-question-form-and-not-found). Signed out, the block posts
// nothing and offers the sign-in routes. Signed in, it finds the create action
// among the resident's contributions and only then shows the form; a missing
// action says so. The block is registered where the page renders blocks.
//
// Usage:
//   node --test tests/contact-form.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'
import { hostProps } from './support/widget-grid-props.mjs'

const FORM = 'src/site/components/ContactForm.vue'
const ACTION = {
	id: 'askQuestion',
	type: 'create',
	register: 'pipelinq',
	schema: 'ticket',
	fields: ['title', 'description'],
}

test('signed out: no form, the sign-in routes, and nothing is read', async () => {
	let calls = 0
	const html = await renderSfc(FORM, {
		app: 'pipelinq',
		action: 'askQuestion',
		signedIn: false,
		ways: [{ id: 'digid', label: 'Inloggen met DigiD', href: '/inloggen' }],
		locale: 'nl',
		apiOverride: { getContributions: async () => { calls++ } },
	})
	assert.match(html, /data-testid="contact-form-signed-out"/)
	assert.match(html, /Log in om een vraag te stellen/)
	assert.match(html, /Inloggen met DigiD/)
	assert.doesNotMatch(html, /schema-form/)
	assert.equal(calls, 0)
})

// nldesign-theme-integration 2.6: a sign-in way is a themed link, not a bare
// anchor in the browser's default #0000ee (1.85:1 on the dark layer).
test('signed out: every sign-in way reads the theme link colour', async () => {
	const html = await renderSfc(FORM, {
		app: 'pipelinq',
		action: 'askQuestion',
		signedIn: false,
		ways: [
			{ id: 'digid', label: 'Inloggen met DigiD', href: '/inloggen' },
			{ id: 'eherkenning', label: 'Inloggen met eHerkenning', href: '/inloggen/eh' },
		],
		locale: 'nl',
		apiOverride: { getContributions: async () => {} },
	})
	const anchors = html.match(/<a\b[^>]*>/g) ?? []
	assert.equal(anchors.length, 2)
	for (const anchor of anchors) {
		assert.match(anchor, /class="[^"]*\butrecht-link\b[^"]*"/)
	}
})

test('load finds the create action of the named app and shows the form', async () => {
	const screen = await loadSfc(FORM)
	const vm = (contributions) => ({
		app: 'pipelinq',
		action: 'askQuestion',
		state: 'idle',
		resolved: null,
		api: { getContributions: async () => ({ contributions }) },
		loadAttached: async () => {},
		disableInstalled: async () => {},
	})
	const ready = vm([{ app: 'other', actions: [ACTION] }, { app: 'pipelinq', actions: [ACTION] }])
	await screen.methods.load.call(ready)
	assert.equal(ready.state, 'ready')
	assert.equal(ready.resolved.id, 'askQuestion')

	for (const contributions of [
		[{ app: 'pipelinq', actions: [{ ...ACTION, type: 'update' }] }],
		[{ app: 'other', actions: [ACTION] }],
		[],
	]) {
		const missing = vm(contributions)
		await screen.methods.load.call(missing)
		assert.equal(missing.state, 'missing')
	}

	const broken = vm([])
	broken.api = { getContributions: async () => { throw new Error('down') } }
	await screen.methods.load.call(broken)
	assert.equal(broken.state, 'missing')
})

test('"Naar Mijn vragen" keeps the site\'s own address under the app path', async () => {
	const screen = await loadSfc(FORM)
	const href = (route, location) => {
		const previous = globalThis.window
		globalThis.window = { location: { href: location } }
		try {
			return screen.computed.questionsHref.call({ questionsRoute: route })
		} finally {
			globalThis.window = previous
		}
	}
	const app = 'http://localhost:8080/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fcontact%2Fvraag'
	const out = new URL(href('/mijn', app))
	assert.equal(out.pathname, '/index.php/apps/portaliq/site', 'a bare /mijn would leave the site')
	assert.equal(out.searchParams.get('portal'), 'zuiddrecht')
	assert.equal(out.searchParams.get('route'), '/mijn')
	assert.equal(href('https://example.org/vragen', app), 'https://example.org/vragen', 'a link elsewhere stays')
})

test('the block says what happened after a question was sent', async () => {
	const html = await renderSfc(FORM, { signedIn: true, locale: 'nl', apiOverride: {} })
	assert.doesNotMatch(html, /contact-form-sent/, 'nothing is claimed before a send')
})

test('the form reads in the page language, and its optional mark is spaced', async () => {
	const screen = await loadSfc(FORM)
	const dutch = screen.computed.translate.call({ locale: 'nl' })
	assert.equal(
		dutch('A field without "optional" must be filled in.'),
		'Een veld zonder "niet verplicht" moet u invullen.',
	)
	assert.equal(dutch('(optional)'), '(niet verplicht)')
	const english = screen.computed.translate.call({ locale: 'en' })
	assert.equal(english('(optional)'), '(optional)')
	assert.match(readFileSync(FORM, 'utf8'), /:t="translate"/, 'the schema form gets the translator')

	const label = await renderSfc('src/site/components/forms/FieldShell.vue', {
		id: 'q',
		label: 'Uw vraag',
		required: false,
		optionalLabel: dutch('(optional)'),
	})
	assert.match(label, /Uw vraag<span[^>]*> \(niet verplicht\)<\/span>/)
})

test('contactForm is a registered block the host feeds portal, session and ways', async () => {
	const grid = readFileSync('src/site/components/WidgetGrid.vue', 'utf8')
	assert.match(grid, /contactForm: ContactForm/)
	const props = await hostProps('contactForm', { action: 'vraag', portal: 'elders', signedIn: false }, { portal: 'zuid', signedIn: true, signInRoutes: [{ key: 'digid', label: 'DigiD', href: '/inloggen/digid' }] })
	assert.equal(props.action, 'vraag')
	assert.equal(props.portal, 'zuid', 'the host names the portal after the authored props')
	assert.equal(props.signedIn, true)
	assert.deepEqual(props.ways, [{ id: 'digid', label: 'DigiD', href: '/inloggen/digid' }])
	const catalogue = readFileSync('src/lib/pageWidgetCatalogue.js', 'utf8')
	assert.match(catalogue, /contactForm: \['portal', 'signedIn', 'ways', 'apiOverride', 'mijn'\]/)
})

test('the example contact page binds to the question action pipelinq contributes', () => {
	const site = JSON.parse(readFileSync('lib/Settings/sites/zuiddrecht.json', 'utf8'))
	const page = site.pages.find((entry) => entry.route === '/contact/vraag')
	const block = page.body.widgets.find((widget) => widget.widgetKey === 'contactForm')
	assert.equal(block.props.app, 'pipelinq')
	assert.equal(block.props.action, 'askQuestion')
})

// @e2e site-contact::installing-the-example-site
test('the example contact page carries the three channel cards, the hours table, and "Naar Berichten" opens the question form', () => {
	const site = JSON.parse(readFileSync('lib/Settings/sites/zuiddrecht.json', 'utf8'))
	const page = site.pages.find((entry) => entry.route === '/contact')
	const cards = page.body.widgets.filter((widget) => widget.widgetKey === 'nlLinkList' && widget.props.display === 'card')
	assert.deepEqual(cards.map((card) => card.props.heading), ['Bellen', 'Een bericht sturen', 'Langskomen'])
	const message = cards.find((card) => card.props.heading === 'Een bericht sturen')
	assert.deepEqual(message.props.links.map((link) => [link.label, link.href]), [['Naar Berichten', '/contact/vraag']])
	const hours = page.body.widgets.find((widget) => widget.widgetKey === 'nlTable')
	assert.deepEqual(hours.props.columns, ['Dag', 'Telefonisch', 'Stadskantoor'])
	assert.ok(site.pages.some((entry) => entry.route === '/contact/vraag'), 'the question page exists')
})

// client-plan-order: an order page writes its order as a ticket through the
// same block, in its own words, with a category it does not ask.
test('a page may give the block its own lines; a line that is no text keeps the default', async () => {
	const screen = await loadSfc(FORM)
	const words = screen.computed.words.call({
		locale: 'nl',
		wording: { sent: 'Je aanvraag staat als ticket klaar.', missing: '', questions: 42 },
	})
	assert.equal(words.sent, 'Je aanvraag staat als ticket klaar.')
	assert.equal(words.missing, 'U kunt nu geen vraag stellen. Probeer het later opnieuw.')
	assert.equal(words.questions, 'Naar Mijn vragen')
	const html = await renderSfc(FORM, {
		signedIn: false,
		locale: 'nl',
		wording: { signIn: 'Log in om iets te bestellen.' },
		apiOverride: {},
	})
	assert.match(html, /Log in om iets te bestellen\./)
})

test('the block hands its preset and starting values to the schema form', () => {
	const source = readFileSync(FORM, 'utf8')
	assert.match(source, /:preset="sentValues"/)
	assert.match(source, /\.\.\.this\.preset/)
	assert.match(source, /:initial="startValues"/)
})

// client-environment-status REQ-CES-010: a settings-change ticket carries the
// settings as they are now, read from the visitor's own record only.
test('attach starts the form with the fields of the visitor\'s own record', async () => {
	const screen = await loadSfc(FORM)
	const attach = {
		app: 'stackiq',
		collection: 'clientEnvironments',
		heading: 'Huidige instellingen',
		fields: [{ field: 'host', label: 'Adres' }, { field: 'identityProvider', label: 'Inlogdienst' }],
	}
	const read = []
	const mijn = {
		contributions: [{ app: 'stackiq', collections: [{ id: 'clientEnvironments' }] }],
		api: {
			fetchCollection: async (collection) => {
				read.push(collection.id)
				return [{ host: 'werkplek.noorderwaard.nl', identityProvider: 'Keycloak' }]
			},
		},
	}
	const vm = { attach, mijn, locale: 'nl', attached: '', resolved: ACTION, initial: { title: 'Instelling wijzigen: ' } }
	vm.attachment = screen.computed.attachment.call(vm)
	await screen.methods.loadAttached.call(vm)
	assert.deepEqual(read, ['clientEnvironments'])
	assert.equal(vm.attached, 'Huidige instellingen\nAdres: werkplek.noorderwaard.nl\nInlogdienst: Keycloak')
	assert.deepEqual(screen.computed.startValues.call(vm), {
		title: 'Instelling wijzigen: ',
		description: 'Huidige instellingen\nAdres: werkplek.noorderwaard.nl\nInlogdienst: Keycloak',
	})

	const signedOut = { attach, mijn: null, locale: 'nl', attached: '', resolved: ACTION }
	signedOut.attachment = screen.computed.attachment.call(signedOut)
	await screen.methods.loadAttached.call(signedOut)
	assert.equal(signedOut.attached, '', 'without the shell nothing is read')

	const host = await hostProps('contactForm', { attach, mijn: { forged: true } }, { signedIn: true, $props: { mijn } })
	assert.equal(host.mijn, mijn, 'the host hands the shell, never an authored one')
	const plain = await hostProps('contactForm', { mijn: { forged: true } }, { signedIn: true, $props: { mijn } })
	assert.equal(plain.mijn, null, 'a form without attach gets no shell')
})

test('both client portals order through pipelinq createRequest, filed under Sales, without a price', () => {
	const cases = [
		['lib/Settings/sites/mijn-commonground.json', '/bestellen'],
		['lib/Settings/sites/mijn-conduction.json', '/aanvragen'],
	]
	for (const [file, route] of cases) {
		const site = JSON.parse(readFileSync(file, 'utf8'))
		const pages = site.pages.filter((entry) => entry.route === route)
		assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'], `${route} in both languages`)
		for (const page of pages) {
			const block = page.body.widgets.find((widget) => widget.widgetKey === 'contactForm')
			assert.ok(block, `${file} ${route} ${page.locale} has the form`)
			assert.equal(block.props.app, 'pipelinq')
			assert.equal(block.props.action, 'createRequest')
			// The request is filed under Sales as an 'aanvraag' (client-plan-order); the title preset is the page's own.
			assert.equal(block.props.preset.category, 'Sales')
			assert.equal(block.props.preset.requestType, 'aanvraag')
			assert.equal(block.props.questionsRoute, '/mijn/pipelinq/organisationRequests')
			const text = JSON.stringify(page)
			assert.doesNotMatch(text, /€|\bEUR\b/, 'no price before the catalogue exists')
			assert.doesNotMatch(text, /—/, 'no em-dash')
		}
	}
	const conduction = JSON.parse(readFileSync('lib/Settings/sites/mijn-conduction.json', 'utf8'))
	const tickets = conduction.portal.residentMenu.groups.find((group) => group.title === 'Tickets')
	assert.ok(tickets.items.some((item) => item?.link === '/aanvragen'), 'the request page is in the menu')
})

// credential-rotate-page: the rotation page acts through the portal's forward.
test('the rotation request is forwarded with the item from the address and the typed answers only', async () => {
	const screen = await loadSfc(FORM)
	const previous = globalThis.window
	globalThis.window = { location: { search: '?item=handover-7&reason=injected' } }
	try {
		const block = { preset: {}, fromQuery: { item: 'itemId' } }
		const sent = screen.computed.sentValues.call(block)
		assert.deepEqual(sent, { itemId: 'handover-7' })

		const calls = []
		const vm = {
			app: 'keepiq',
			resolved: { app: 'keepiq', id: 'requestCredentialRotation' },
			api: { forwardAction: async (...args) => { calls.push(args); return { ok: true } } },
		}
		const answers = { itemId: 'handover-7', reason: 'lost', urgency: 'today', note: 'Kwijt', notify: 'admins' }
		await screen.methods.sendForward.call(vm, answers, { submissionKey: 'k1' })
		assert.equal(calls.length, 1)
		assert.deepEqual(calls[0], ['keepiq', 'requestCredentialRotation', answers, { submissionKey: 'k1' }])
	} finally {
		globalThis.window = previous
	}
})

test('a link never overrides a value the site configured as sent, not asked', async () => {
	const screen = await loadSfc(FORM)
	const previous = globalThis.window
	globalThis.window = { location: { search: '?category=Spam&item=a' } }
	try {
		const sent = screen.computed.sentValues.call({
			preset: { category: 'Sales' },
			fromQuery: { category: 'category', item: 'itemId' },
		})
		assert.deepEqual(sent, { category: 'Sales', itemId: 'a' })
	} finally {
		globalThis.window = previous
	}
})
