#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// hero-links-read-on-every-hero.spec.mjs: the plain hero's popular links read
// on the band the set draws (REQ-HLR-001). A set that declares no hero ground
// paints the band in its primary colour; the shell then hands the popular row
// the hero's own type colour.
//
// Usage:
//   node --test tests/hero-links-read-on-every-hero.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (path) => readFileSync(join(ROOT, path), 'utf8')

test('the shell sets the popular colour only for a hero on the primary colour', () => {
	const template = read('templates/parts/site-stylesheets.php')
	assert.match(
		template,
		/\(string\)\(\$_\['themeHeroGround'\] \?\? ''\) === 'primary'\) \{ \?>[\s\S]*?<style>:root\{--pq-hero-popular-color:var\(--nldesign-hero-body-color,#fff\)\}<\/style>/,
	)
	assert.match(read('lib/Service/SiteShell.php'), /'themeHeroGround' => \$theme->heroGround\(\)/)
})

test('the popular label and links fall back to the light-hero colours', () => {
	const css = read('css/site-theme.css')
	const label = css.match(/\.pq-hero--plain \.pq-hero__popular-label \{([^}]*\}){0,1}[^}]*\}/)[0]
	assert.match(label, /var\(\s*--pq-hero-popular-color,\s*var\(\s*--thematiq-website-text-muted/)
	assert.match(
		css,
		/\.pq-hero--plain \.pq-hero__popular-link \{\s*color: var\(--pq-hero-popular-color, var\(--nldesign-color-primary, inherit\)\);/,
	)
})
