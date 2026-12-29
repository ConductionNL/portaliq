/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board commonground/PtSignIn: dark blue ground and panel, a 568 px panel
 * with a 24 px radius and a 36 px heading, set as tokens the split reads.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal.tokens
const css = read('css/site-theme.css')

test('the commonground set names the board measures', () => {
	assert.equal(tokens['--nldesign-website-signin-ground'], '#143462')
	assert.equal(tokens['--nldesign-website-signin-panel-accent-background'], '#143462')
	assert.equal(tokens['--nldesign-website-signin-panel-width'], '568px')
	assert.equal(tokens['--nldesign-website-signin-panel-radius'], '24px')
	assert.equal(tokens['--nldesign-website-signin-panel-title-size'], '36px')
	assert.equal(tokens['--nldesign-website-signin-card-radius'], '24px')
})

test('the split layout reads the width and radius tokens', () => {
	assert.match(css, /--nldesign-website-signin-panel-width, 1fr/)
	assert.match(css, /--nldesign-website-signin-panel-radius, 0/)
})
