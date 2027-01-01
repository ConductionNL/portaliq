// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// Every webpack entry that renders library components registers the library
// catalogue itself. The admin page (src/settings.js) is its own entry:
// without the call the admin shell chrome reads in English. It passes the
// app id and mounts after a returned promise (nextcloud-vue#3647).
//
// Usage:
//   node --test tests/admin-entry-library-catalogue.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

for (const entry of ['main.js', 'settings.js']) {
	test(`src/${entry} registers the library catalogue`, () => {
		const source = readFileSync(
			new URL(`../src/${entry}`, import.meta.url),
			'utf8',
		)
		assert.match(
			source,
			/import\s*\{[^}]*\bregisterTranslations\b[^}]*\}\s*from\s*'@conduction\/nextcloud-vue'/,
		)
		assert.match(
			source,
			/^\s*(?:\w+ = |const \w+ = )?registerTranslations\(\{ appId: 'portaliq' \}\)/m,
		)
		// The page mounts once a returned promise settles: t() is not reactive.
		assert.match(source, /whenLibraryTranslated\(libraryTranslationsReady,/)
	})
}

// @nextcloud/l10n 4 removed the callback argument of loadTranslations(); a
// call that still passes one never runs it, so the page would not mount.
for (const entry of ['main.js', 'settings.js']) {
	test(`src/${entry} does not pass a callback to loadTranslations`, () => {
		const source = readFileSync(
			new URL(`../src/${entry}`, import.meta.url),
			'utf8',
		)
		assert.doesNotMatch(source, /loadTranslations\(\s*'portaliq'\s*,/)
	})
}
