// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// Webpack loader for `l10n/source/<locale>.json?browser`: the catalogue with only the
// entries the browser needs, by the same rule as the `l10n/<locale>.js` files
// (scripts/build-l10n-js.js browserEntries): for the source locale, an entry
// equal to its own key is dropped, because `t()` already falls back to the key.
//
// main.js registers the English catalogue for keys the reader's locale lacks;
// 3,672 of its 3,689 entries are identities, ~420 KB of JSON in the bundle
// every portaliq page loads.
//
// @spec PERF-HANDOFF.md (all apps: drop identity entries from the English catalogue at build time)

const path = require('path')
const { browserEntries } = require('./build-l10n-js.js')

/**
 * Reduce one catalogue to its browser entries.
 *
 * @param {string} source The catalogue JSON.
 * @return {string} The same document with only the browser entries.
 */
module.exports = function l10nBrowserEntries(source) {
	const locale = path.basename(this.resourcePath, '.json')
	const doc = JSON.parse(source)
	return JSON.stringify({
		...doc,
		translations: browserEntries(locale, doc.translations || {}),
	})
}
