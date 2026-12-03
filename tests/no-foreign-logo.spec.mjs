#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// no-foreign-logo.spec.mjs: a portal's logo comes from its set's logo file or
// there is none (REQ-NFL-001). Converted token sets redeclare the header,
// navbar and footer logo roles with an inline image, the same VNG mark in each,
// after the theme app's bridge mapped them to the set's file.
//
// Usage:
//   node --test tests/no-foreign-logo.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const template = readFileSync(join(ROOT, 'templates/parts/site-stylesheets.php'), 'utf8')

test('with a resolved set the logo roles are restated from the set file, else none', () => {
	assert.match(
		template,
		/<\?php if \(\$themeStylesheet !== ''\) \{ \?>[\s\S]*?<style>:root\{--conduction-logo-header-background-image:var\(--nldesign-logo-url,none\);--conduction-logo-navbar-background-image:var\(--nldesign-logo-url,none\);--conduction-logo-footer-background-image:var\(--nldesign-logo-inverse-url,var\(--nldesign-logo-url,none\)\)\}<\/style>/,
	)
})

test('the restatement comes after the set stylesheets and before the portal own tokens and logos', () => {
	const restate = template.indexOf('--conduction-logo-header-background-image:var(--nldesign-logo-url,none)')
	const links = template.indexOf('<?php foreach ($stylesheets as $href) { ?>')
	const ownTokens = template.indexOf("$themeTokenCss = (string)($_['themeTokenCss'] ?? '')")
	const themeLogo = template.indexOf('--nldesign-logo-url:url("<?php p($themeLogoUrl); ?>")')
	const portalLogo = template.indexOf("$portalLogoUrl = (string)($_['portalLogoUrl'] ?? '')")
	assert.ok(links > 0 && restate > links, 'after the set')
	assert.ok(ownTokens > restate && themeLogo > restate && portalLogo > restate, 'before what the portal says itself')
})
