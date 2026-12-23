#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-host-relative-urls.spec.mjs: every address the site and its editor
// build for the instance is a path on the page's own host, never the
// instance's absolute address. A portal served on its own host (through a
// proxy in front of the instance) would otherwise send the browser to the
// instance's domain, where the content security policy or CORS refuses it
// (lane portal-signed-in-load-1222, task 2).
//
// Usage:
//   node --test tests/site-host-relative-urls.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { instanceRootFrom } from '../src/site/lib/instanceRoot.js'

const read = (path) => readFileSync(new URL('../' + path, import.meta.url), 'utf8')

test('the instance root from the server-generated API base is a path, never a host', () => {
	const cases = [
		['/apps/portaliq/api/content/site', ''],
		['/index.php/apps/portaliq/api/content/site', '/index.php'],
		['/cloud/index.php/apps/portaliq/api/content', '/cloud/index.php'],
		['/cloud/apps/portaliq/api/content/', '/cloud'],
		['', '/index.php'],
	]
	for (const [apiBase, root] of cases) {
		const found = instanceRootFrom(apiBase)
		assert.equal(found, root, apiBase)
		assert.ok(!found.includes('://'), `${apiBase} gives a host-relative root`)
		assert.ok(found === '' || found.startsWith('/'), `${apiBase} gives a path`)
	}
})

test('the shell hands the site a host-relative API base', () => {
	const shell = read('lib/Service/SiteShell.php')
	assert.match(shell, /'apiBase' => \$this->urlGenerator->linkToRoute\('portaliq\.content\.site'\)/)
	assert.doesNotMatch(shell, /linkToRouteAbsolute|getAbsoluteURL/)
})

test('the editor builds instance addresses from that base, not from the router helpers', () => {
	assert.match(read('src/editor/instanceUrl.js'), /return instanceRootFrom\(resolveApiBase\(\)\) \+ path/)
	for (const file of ['src/editor/signedInLanguage.js', 'src/editor/SiteMenuPanel.vue']) {
		assert.doesNotMatch(read(file), /generateOcsUrl\(|generateUrl\(|getRootUrl\(/, file)
	}
})
