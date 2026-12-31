#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// staff-session-message-lists.spec.mjs: what the admin app's Sessions and
// Messages lists show a clerk (supplier-portal REQ-CRG-001 and REQ-CRG-002).
// A session row names who it was issued to, the audience, the trust level, when
// it was issued and expires and whether it was revoked, and never the token.
// A message row names its subject, the recipient, whether it was read and when
// it was received, and opens to its full record.
//
// Usage:
//   node --test tests/staff-session-message-lists.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (name) => readFileSync(new URL(`../${name}`, import.meta.url), 'utf8')
const MANIFEST = JSON.parse(read('src/manifest.json'))
const page = (id) => MANIFEST.pages.find((entry) => entry.id === id)
function keys(config) {
	return config.columns.map((column) => (typeof column === 'string' ? column : column.key))
}

test('a session row shows who, audience, level, issue, expiry and whether it was revoked', () => {
	const sessions = page('PortalSessions')
	assert.equal(sessions.type, 'index')
	assert.equal(sessions.config.schema, 'portalSession')
	assert.deepEqual(keys(sessions.config), [
		'subjectRef',
		'audience',
		'trustLevel',
		'issuedAt',
		'expiresAt',
		'revoked',
	])
})

test('no session column carries the token, its id or a secret', () => {
	const shown = keys(page('PortalSessions').config).join(' ').toLowerCase()
	for (const secret of ['token', 'jti', 'secret', 'bearer', 'signature']) {
		assert.ok(!shown.includes(secret), `the Sessions list shows ${secret}`)
	}
})

test('the Sessions list opens one session in its detail page', () => {
	assert.equal(page('PortalSessionDetail').route, '/sessions/:id')
	assert.equal(page('PortalSessionDetail').config.schema, 'portalSession')
})

test('a message row shows its subject, recipient, read state and received date', () => {
	const messages = page('PortalMessages')
	assert.equal(messages.type, 'index')
	assert.equal(messages.config.schema, 'portalMessage')
	const shown = keys(messages.config)
	for (const key of ['subject', 'subjectRef', 'read', 'receivedAt']) {
		assert.ok(shown.includes(key), `the Messages list lacks ${key}`)
	}
})

test('the Messages list opens one message in its detail page with the full record', () => {
	const detail = page('PortalMessageDetail')
	assert.equal(detail.route, '/messages/:id')
	assert.equal(detail.config.schema, 'portalMessage')
	assert.equal(detail.config.titleField, 'subject')
})
