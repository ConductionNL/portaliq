// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The site's buildiq square (pages-on-shared-widget-gallery REQ-PGW-004,
// REQ-PGW-005): its menu per edit state, `cn_edit=1`, and where it sits.
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { signedInLanguage } from '../src/editor/signedInLanguage.js'
import {
	asksForEditMode,
	buildiqSquareActions,
	withEditParameter,
	withoutEditParameter,
} from '../src/site/lib/buildiqSquareActions.js'

const read = (file) => readFileSync(new URL(`../${file}`, import.meta.url), 'utf8')
const keys = (actions) => actions.map((action) => action.key)
const context = { pageId: 'p1', designerUrl: '/d', pagesUrl: '/p', newPageUrl: '/n' }
const bundle = (name) => JSON.parse(read(`src/shared/i18n/${name}.json`))
function translator(name) {
	const words = bundle(name)
	return (key) => words[key] || key
}
const dutch = translator('nl')

test('a visitor who may not edit gets no square at all', () => {
	assert.deepEqual(buildiqSquareActions(null, false), [])
	assert.deepEqual(buildiqSquareActions(undefined, true), [])
})

test('outside edit mode: edit, add (disabled), pages, menu, beheeromgeving, in that order', () => {
	const actions = buildiqSquareActions(context, false, dutch)
	assert.deepEqual(keys(actions), ['edit', 'add', 'pages', 'menu', 'designer'])
	assert.equal(actions[0].label, 'Pagina bewerken')
	assert.equal(actions[1].disabled, true)
	assert.match(actions[1].label, /^Widget toevoegen…/)
	assert.match(actions[1].label, /bij bewerken/)
	assert.equal(
		actions[2].href,
		undefined,
		'on a page, Pagina’s… opens the panel in edit mode',
	)
	assert.deepEqual(actions[4], {
		key: 'designer',
		label: 'In de beheeromgeving openen',
		href: '/d',
	})
})

test('a route without a page offers no edit, and Pagina’s… is the app’s page list', () => {
	const actions = buildiqSquareActions(
		{ pageId: '', pagesUrl: '/p', designerUrl: null },
		false,
	)
	assert.deepEqual(keys(actions), ['add', 'pages', 'menu'])
	assert.equal(actions.find((action) => action.key === 'pages').href, '/p')
})

test('a Mijn page offers Pagina bewerken without a page object (mijn-pages-on-grid REQ-MPG-006)', () => {
	const actions = buildiqSquareActions(
		{
			pageId: null,
			pagesUrl: '/p',
			designerUrl: null,
			mijn: { app: 'dossiq', page: 'zaken' },
		},
		false,
		dutch,
	)
	assert.deepEqual(keys(actions), ['edit', 'add', 'pages', 'menu'])
	assert.equal(actions[0].label, 'Pagina bewerken')
	assert.equal(
		actions[2].href,
		undefined,
		'Pagina’s… opens the panel in edit mode',
	)
})

test('in edit mode: Concept opslaan, Widget toevoegen…, Pagina’s…, Menu…, Annuleren', () => {
	const actions = buildiqSquareActions(context, true, dutch)
	assert.deepEqual(
		actions.map((action) => action.label),
		['Concept opslaan', 'Widget toevoegen…', 'Pagina’s…', 'Menu…', 'Annuleren'],
	)
	assert.ok(actions.every((action) => !action.disabled && !action.href))
})

test('the menu is English source strings, and every site language translates them', () => {
	const english = [
		...buildiqSquareActions(context, false),
		...buildiqSquareActions(context, true),
	].map((action) => action.label)
	assert.deepEqual(english, [
		'Edit page',
		'Add widget… (while editing)',
		'Pages…',
		'Menu…',
		'Open in the admin environment',
		'Save draft',
		'Add widget…',
		'Pages…',
		'Menu…',
		'Cancel',
	])
	for (const key of [...english, 'Build with buildiq', 'Manage page']) {
		assert.equal(bundle('en')[key], key, `en: ${key}`)
		for (const name of ['nl', 'fr', 'de']) {
			assert.ok(bundle(name)[key], `${name}: ${key}`)
		}
	}
	assert.equal(translator('de')('Edit page'), 'Seite bearbeiten')
})

test('the square speaks the signed-in editor’s Nextcloud language, not the page’s', async () => {
	const square = read('src/site/components/SiteBuildiqSquare.vue')
	assert.match(square, /await signedInLanguage\(this\.language\)/)
	assert.match(square, /createTranslator\(this\.language\)/)
	assert.match(square, /:label="t\('Build with buildiq'\)"/)
	assert.match(square, /:menuLabel="t\('Manage page'\)"/)
	assert.doesNotMatch(square, /label="Bouwen met buildiq"/)
	globalThis.window = {
		location: {
			origin: 'https://x.example',
			pathname: '/index.php/apps/portaliq/site/',
			search: '',
			hash: '',
		},
	}
	const asked = []
	const reader = async (url) => {
		asked.push(url)
		return { ocs: { data: { language: 'en_GB' } } }
	}
	assert.equal(await signedInLanguage('nl', reader), 'en')
	assert.match(asked[0], /\/ocs\/v2\.php\/cloud\/user\?format=json$/)
	assert.equal(await signedInLanguage('nl', async () => null), 'nl')
	delete globalThis.window
})

test('the shell-sent language is used without asking /ocs on the instance', async () => {
	const asked = []
	const reader = async (url) => {
		asked.push(url)
		return { ocs: { data: { language: 'de' } } }
	}
	assert.equal(await signedInLanguage('nl', reader, 'en_GB'), 'en')
	assert.equal(await signedInLanguage('nl', reader, ''), 'nl')
	assert.deepEqual(asked, [])
})

test('cn_edit=1 asks for edit mode, and is taken off the address afterwards', () => {
	assert.equal(asksForEditMode('?route=/over-ons&cn_edit=1'), true)
	assert.equal(asksForEditMode('?cn_edit=0'), false)
	assert.equal(asksForEditMode(''), false)
	assert.equal(
		withoutEditParameter('https://x.test/site?route=%2Fover-ons&cn_edit=1#top'),
		'https://x.test/site?route=%2Fover-ons#top',
	)
})

test('the designer’s link to the site carries cn_edit=1', () => {
	assert.equal(
		withEditParameter('/index.php/apps/portaliq/site/over-ons'),
		'/index.php/apps/portaliq/site/over-ons?cn_edit=1',
	)
	assert.equal(
		withEditParameter('/site?route=%2Fa#b'),
		'/site?route=%2Fa&cn_edit=1#b',
	)
	const designer = read('src/views/PageLayoutDesigner.vue')
	assert.match(designer, /:href="siteEditUrl"/)
	assert.match(designer, /withEditParameter\(this\.siteUrl\)/)
	assert.match(
		designer,
		/:address="siteUrl"/,
		'the publish dialog names the plain address',
	)
})

test('the shell opens edit mode from the address only once the context said yes', () => {
	const app = read('src/site/App.vue')
	const refresh = app.slice(app.indexOf('async refreshEditingContext()'))
	const denied = refresh.indexOf('this.editingDenied = true')
	const opened = refresh.indexOf('await this.openEditModeFromAddress()')
	assert.ok(
		denied > 0 && opened > denied,
		'a refusal returns before the address is read',
	)
	assert.match(app, /window\.history\.replaceState\([^)]*withoutEditParameter/)
})

test('the square sits in the header row on every header kind, and last in the page without a brand header', () => {
	const header = read('src/site/components/BrandHeader.vue')
	assert.equal(
		header.match(
			/<slot v-if="\$slots\.beheer( && !beheerInUtilityRow)?" name="beheer" \/>/g,
		).length,
		3,
	)
	const app = read('src/site/App.vue')
	assert.match(app, /v-if="editing && !headerHasBrandHeader"/)
	assert.match(app, /:editing="editingPage"/)
})

test('in edit mode every square choice goes to the editor', () => {
	const mode = read('src/editor/SiteEditMode.vue')
	for (const key of ['save', 'add', 'pages', 'cancel']) {
		assert.match(mode, new RegExp(`key === '${key}'`), key)
	}
	assert.match(mode, /this\.editor\.saveDraft\(\)/)
	assert.match(mode, /this\.paletteOpen = true/)
	assert.match(mode, /this\.leave\(\)/)
	assert.match(read('src/site/App.vue'), /this\.unmountEditor\.command\(key\)/)
})
