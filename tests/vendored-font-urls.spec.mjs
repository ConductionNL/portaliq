// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The vendored NLDS sheets came with root-relative @font-face urls
 * (`/static/fonts/…`), which resolve against the origin, where this app
 * serves nothing. `nlds-fonts.css` re-declares Roboto and Avenir with the
 * shipped files, but the shipped Roboto is a Latin subset: for a character
 * outside it (→, ✓) Chromium falls back to the EARLIER face with the same
 * descriptors, the vendored one, and logs a 404 on every page that shows
 * such a character. So the vendored Roboto and Avenir faces point at the
 * shipped files themselves.
 */

import assert from 'node:assert/strict'
import { existsSync, readFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const sheet = resolve(root, 'css/nlds/nlds-app.css')
const css = readFileSync(sheet, 'utf8')

const faces = [...css.matchAll(/@font-face\{([^}]*)\}/g)].map((m) => m[1])

for (const family of ['Roboto', 'Avenir']) {
	test(`every vendored ${family} face loads a file this app ships`, () => {
		const own = faces.filter((f) => new RegExp(`font-family:\\s*"?${family}"?;`).test(f))
		assert.ok(own.length > 0, `nlds-app.css declares ${family}`)
		for (const face of own) {
			const urls = [...face.matchAll(/url\(([^)]+)\)/g)].map((m) => m[1].replace(/["']/g, ''))
			for (const url of urls) {
				assert.ok(!url.startsWith('/'), `${family} face asks the origin for ${url}`)
				assert.ok(existsSync(resolve(dirname(sheet), url)), `${family} face names ${url}, which is not shipped`)
			}
		}
	})
}
