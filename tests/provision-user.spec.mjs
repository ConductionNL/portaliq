#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// provision-user.spec.mjs: an admin gives an existing Nextcloud user an
// active account on a portal from the Accounts page, the HTTP twin of
// `occ portaliq:account:provision`. The action posts the provision-user
// route, names each refusal, and the dialog's options read the portal list
// and Nextcloud's user autocomplete.
//
// Usage:
//   node --test tests/provision-user.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	optionFor,
	optionValue,
	portalOptionsOf,
	userOptionsOf,
} from '../src/lib/provisionUserOptions.js'
import {
	createStaffAccountActions,
	createStaffAccountHandlers,
} from '../src/lib/staffAccountActions.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

function actionsOver(answer) {
	const calls = []
	const actions = createStaffAccountActions({
		post: async (url, body) => {
			calls.push({ url, body })
			const { status, data } = answer(url, body)
			if (status >= 400) {
				const error = new Error('HTTP ' + status)
				error.response = { status, data }
				throw error
			}
			return { data }
		},
		generateUrl: (path) => path,
		translate: (text, vars = {}) => text.replace(/\{(\w+)\}/g, (all, name) => vars[name] ?? all),
		formatDate: (iso) => iso,
	})
	return { actions, calls }
}

test('giving access posts the provision-user route with the trimmed fields', async () => {
	const { actions, calls } = actionsOver(() => ({ status: 200, data: { subjectRef: 'ans', status: 'active', isNew: true } }))
	const outcome = await actions.provisionUser({ portal: ' mijn-conduction ', uid: ' ans ', email: 'ans@example.org', verifiedEmail: true })
	assert.equal(outcome.ok, true)
	assert.equal(outcome.message, 'ans can now sign in to mijn-conduction with their Nextcloud account.')
	assert.equal(calls[0].url, '/apps/portaliq/api/accounts/provision-user')
	assert.deepEqual(calls[0].body, { portal: 'mijn-conduction', uid: 'ans', email: 'ans@example.org', verifiedEmail: true, audience: 'client' })
})

test('an account that already exists is said, not made twice', async () => {
	const { actions } = actionsOver(() => ({ status: 200, data: { subjectRef: 'ans', status: 'active', isNew: false } }))
	const outcome = await actions.provisionUser({ portal: 'mijn-conduction', uid: 'ans' })
	assert.equal(outcome.ok, true)
	assert.match(outcome.message, /already has an active account/)
})

test('a missing portal or user, or a verified tick without an address, is refused before posting', async () => {
	const { actions, calls } = actionsOver(() => ({ status: 200, data: {} }))
	assert.equal((await actions.provisionUser({ portal: '', uid: 'ans' })).ok, false)
	assert.equal((await actions.provisionUser({ portal: 'p', uid: '' })).ok, false)
	assert.equal((await actions.provisionUser({ portal: 'p', uid: 'ans', verifiedEmail: true })).message, 'Give the address you checked.')
	assert.equal(calls.length, 0)
})

test('each provisioner refusal reads as its own sentence', async () => {
	for (const [code, words] of [
		['unknown_user', 'There is no Nextcloud user'],
		['unknown_portal', 'There is no published portal'],
		['mode_not_offered', 'does not offer sign-in with a Nextcloud account'],
		['conflict', 'Another account already holds'],
	]) {
		const { actions } = actionsOver(() => ({ status: 400, data: { error: code } }))
		const outcome = await actions.provisionUser({ portal: 'p', uid: 'u' })
		assert.equal(outcome.ok, false)
		assert.ok(outcome.message.includes(words), code)
	}
	const { actions } = actionsOver(() => ({ status: 403, data: { error: 'forbidden' } }))
	assert.match((await actions.provisionUser({ portal: 'p', uid: 'u' })).message, /may not issue/)
})

test('the handler opens the dialog, toasts and reloads the accounts', async () => {
	const toasts = []
	const reloads = []
	const { actions } = actionsOver(() => ({ status: 200, data: { isNew: true } }))
	const handlers = createStaffAccountHandlers({
		actions,
		openIssue: async () => null,
		openInvite: async () => null,
		openProvisionUser: async (submit) => (await submit({ portal: 'p', uid: 'u' })).message,
		confirmWithdrawInvitation: async () => false,
		notify: (text) => toasts.push(text),
		notifyError: () => {},
		reload: (list) => reloads.push(list),
	})
	assert.equal(await handlers.provisionNextcloudUser(), true)
	assert.equal(toasts.length, 1)
	assert.deepEqual(reloads, ['portaliq-portalAccount'])
})

test('the dialog options read published portals and Nextcloud users', () => {
	assert.deepEqual(
		portalOptionsOf([{ slug: 'mijn-conduction', title: 'Mijn Conduction', status: 'published' }, { slug: 'concept', status: 'draft' }, {}]),
		[{ id: 'mijn-conduction', label: 'Mijn Conduction' }],
	)
	assert.deepEqual(
		userOptionsOf({ ocs: { data: [{ id: 'ans', label: 'Ans de Vries', source: 'users' }, { id: 'grp', label: 'G', source: 'groups' }] } }),
		[{ id: 'ans', label: 'Ans de Vries (ans)' }],
	)
	assert.deepEqual(optionFor('typed', []), { id: 'typed', label: 'typed' })
	assert.equal(optionFor('', []), null)
	assert.equal(optionValue(' typed '), 'typed')
	assert.equal(optionValue({ id: 'ans', label: 'Ans' }), 'ans')
	assert.equal(optionValue(null), '')
})

test('the Accounts page offers the action next to issue and invite', () => {
	const manifest = JSON.parse(readFileSync(join(ROOT, 'src/manifest.json'), 'utf8'))
	const action = manifest.pages.find((p) => p.id === 'PortalAccounts').config.headerActions.find((a) => a.handler === 'provisionNextcloudUser')
	assert.equal(action.label, 'Give a Nextcloud user access')
})
