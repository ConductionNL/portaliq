#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// demo-access-page.spec.mjs: Zuiddrecht's "Toegang tot de demo aanvragen"
// page (site-form-posts-to-an-allowed-remote-endpoint). The page shows a form
// whose answers portaliq posts, server side, to pipelinq's demo-access web form
// on an allowed remote instance. The field ids are the ones pipelinq maps.
//
// Usage:
//   node --test tests/demo-access-page.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = JSON.parse(readFileSync('lib/Settings/sites/zuiddrecht.json', 'utf8'))
const page = site.pages.find((candidate) => candidate.route === '/demo-toegang')
const form = site.forms.find((candidate) => candidate.externalReference === 'demo-access')

test('the page is published with the title the visitor looks for', () => {
	assert.ok(page, 'zuiddrecht has a /demo-toegang page')
	assert.equal(page.title, 'Toegang tot de demo aanvragen')
	assert.equal(page.status, 'published')
})

test('the form posts to pipelinq on a named remote, never to an address in the site', () => {
	assert.ok(form, 'zuiddrecht ships the demo-access form')
	assert.deepEqual(form.destination, {
		remote: 'conduction',
		endpoint: '/index.php/apps/pipelinq/api/web-forms/demo-access/submit',
	})
	assert.ok(!JSON.stringify(form).includes('://'), 'no base address in the site definition')
	assert.equal(form.pageRoute, '/demo-toegang')
})

test('the form asks what pipelinq maps: name, e-mail, organisation, role and why', () => {
	const ids = form.fields.map((field) => field.id)
	assert.deepEqual(ids, ['contactName', 'contactEmail', 'organisation', 'role', 'message'])
	assert.ok(form.fields.every((field) => field.required === true))
	assert.equal(form.fields.find((field) => field.id === 'contactEmail').type, 'email')
})

test('the page block shows the form with the confirmation in u-form and a fallback address', () => {
	const block = page.body.widgets.find((widget) => widget.widgetKey === 'form')
	assert.ok(block, 'the page carries a form block')
	assert.equal(block.props.formKey, 'demo-access')
	assert.equal(block.props.submitLabel, 'Aanvraag versturen')
	assert.equal(block.props.successLabel, 'Bedankt voor uw aanvraag. Wij nemen binnen twee werkdagen contact met u op.')
	assert.match(block.props.errorLabel, /@/)
	assert.deepEqual(block.props.fields.map((field) => field.id), form.fields.map((field) => field.id))
})

test('the home page links to the page', () => {
	const home = site.pages.find((candidate) => candidate.route === '/')
	const links = JSON.stringify(home.body.widgets)
	assert.ok(links.includes('"href":"/demo-toegang"'), 'the home page links to /demo-toegang')
})

test('the sign-in page links to the page, through a notice link the page renders', async () => {
	const { signInNoticeLink } = await import('../src/site/lib/blockProps.js')
	const notice = site.portal.authentication.signInPage.notice
	assert.deepEqual(signInNoticeLink(notice), { label: 'Toegang tot de demo aanvragen', href: '/demo-toegang' })
	assert.equal(signInNoticeLink({ text: 'x', linkLabel: 'Kijk', linkHref: 'javascript:alert(1)' }), null)
	assert.equal(signInNoticeLink({ text: 'x', linkHref: '/demo-toegang' }), null)
	assert.equal(signInNoticeLink(null), null)
})
