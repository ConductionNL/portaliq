// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A self-hosted client sees an update waiting: the apps block gives an app
// with a newer release a link to its release notes in the app store (the part
// of REQ-CES-012 the block itself answers; which blocks a self-hosted client's
// page places is site configuration).
//
// @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { appItems, installedApps, releaseNotesUrl } from '../src/site/widgets/nlOwnApps/apps.js'

const tr = (key, vars = {}) => key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name]))
const dayText = (day) => day
const pipelinq = {
	appId: 'pipelinq',
	name: 'Pipelinq',
	installedVersion: '1.5.0',
	availableVersion: '1.6.0',
	availableVersionState: 'update',
	releaseNotesUrl: 'https://apps.nextcloud.com/apps/pipelinq/releases',
}

test('An app with a newer release shows it ready and links its release notes', () => {
	const [row] = appItems(installedApps([{ id: 'env', apps: [pipelinq] }], '', 'apps'), tr, dayText)
	assert.equal(row.available, '1.6.0')
	assert.equal(row.state, 'Update ready')
	assert.equal(row.releaseNotes, 'https://apps.nextcloud.com/apps/pipelinq/releases')
})

test('An app that is current has no release notes link', () => {
	const current = { ...pipelinq, installedVersion: '1.6.0', availableVersionState: 'current', releaseNotesUrl: undefined }
	const [row] = appItems([current], tr, dayText)
	assert.equal(row.releaseNotes, '')
})

test('Only an https address in the app store is a link', () => {
	assert.equal(releaseNotesUrl('javascript:alert(1)'), '')
	assert.equal(releaseNotesUrl('https://evil.example/apps/x'), '')
	assert.equal(releaseNotesUrl(42), '')
	assert.equal(releaseNotesUrl('https://apps.nextcloud.com/apps/x/releases'), 'https://apps.nextcloud.com/apps/x/releases')
})

test('The block draws the link safely and the word is translated', () => {
	const widget = readFileSync(new URL('../src/site/widgets/nlOwnApps/NlOwnApps.vue', import.meta.url), 'utf8')
	assert.match(widget, /v-if="item\.releaseNotes"[\s\S]*rel="noopener noreferrer"/)
	const strings = readFileSync(new URL('../src/site/components/mijn/strings.js', import.meta.url), 'utf8')
	assert.equal((strings.match(/'Release notes':/g) || []).length, 4)
})
