#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// path-glyph.spec.mjs: the decorative one-path 24x24 icon (PathGlyph) the
// chrome, the mijn blocks, the e-pages and their modals draw instead of each
// drawing the svg themselves.
//
// Usage:
//   node --test tests/path-glyph.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

test('the glyph is decorative, out of the tab order, and leaves the fill to CSS by default', async () => {
	const html = await renderSfc('src/site/components/PathGlyph.vue', {
		d: 'M1,2H3',
	})
	assert.equal(
		html,
		'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M1,2H3"></path></svg>',
	)
})

test('a parent class comes first and a fill lands on the path', async () => {
	const html = await renderSfc('src/site/components/PathGlyph.vue', {
		d: 'M0,0',
		fill: 'currentColor',
		class: 'pq-x',
	})
	assert.equal(
		html,
		'<svg class="pq-x" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M0,0" fill="currentColor"></path></svg>',
	)
})

test('each user draws the glyph, not its own one-path svg', () => {
	const uses = {
		'src/site/components/AccountArea.vue': 1,
		'src/site/components/HeroBlock.vue': 2,
		'src/site/components/NotFoundPage.vue': 1,
		'src/site/components/PublicationDetailBlock.vue': 2,
		'src/site/components/ResidentMenu.vue': 1,
		'src/site/components/chrome/HeaderTools.vue': 2,
		'src/site/components/chrome/OrganisationChip.vue': 2,
		'src/site/components/chrome/SignInPage.vue': 2,
		'src/site/components/e/AddressList.vue': 1,
		'src/site/components/e/MandatesGiven.vue': 1,
		'src/site/components/forms/FileUpload.vue': 1,
		'src/site/components/forms/UnfinishedForms.vue': 1,
		'src/site/components/mijn/BlockNote.vue': 1,
		'src/site/components/mijn/ContactTimeline.vue': 1,
		'src/site/components/mijn/GreetingBlock.vue': 3,
		'src/site/modals/e/MandateInviteModal.vue': 2,
		'src/site/pages/e/RegisteredDetailsPage.vue': 2,
		'src/site/pages/e/ThemePage.vue': 1,
		'src/site/pages/inbox/InboxPage.vue': 1,
		'src/site/widgets/nlAlert/NlAlert.vue': 1,
		'src/site/widgets/nlButtonLink/NlButtonLink.vue': 1,
		'src/site/widgets/nlCatalogue/CatalogueSearch.vue': 1,
		'src/site/widgets/nlCatalogue/NlCatalogue.vue': 1,
		'src/site/widgets/nlEventList/NlEventList.vue': 1,
		'src/site/widgets/nlLanguageNav/NlLanguageNav.vue': 1,
		'src/site/widgets/nlList/NlList.vue': 1,
		'src/site/widgets/nlProductFinder/NlProductFinder.vue': 4,
		'src/site/widgets/nlQuickTasks/NlQuickTasks.vue': 2,
		'src/site/widgets/nlSignIn/NlSignIn.vue': 1,
	}
	for (const [file, count] of Object.entries(uses)) {
		const source = readFileSync(new URL('../' + file, import.meta.url), 'utf8')
		assert.equal((source.match(/<PathGlyph\b/g) || []).length, count, file)
		assert.match(
			source,
			/import PathGlyph from '[./]+(components\/)?PathGlyph\.vue'/,
			file,
		)
	}
})
