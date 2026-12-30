// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal's own words for the site's strings (site-chrome: a portal may word
// the site's own strings). A je-portal words the add-an-e-mail prompt with
// "je"; a portal without `texts` keeps the site's "u".
//
// @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { portalTextsFor, withOwnBlockWords, withOwnCollectionWords, withPortalTexts } from '../src/site/lib/portalTexts.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = (slug) => JSON.parse(readFileSync(join(ROOT, 'lib', 'Settings', 'sites', `${slug}.json`), 'utf8'))
const bundle = (locale) => JSON.parse(readFileSync(join(ROOT, 'src', 'shared', 'i18n', `${locale}.json`), 'utf8'))
// The shared translator's lookup, as the site's bundles hold it.
function createTranslator(locale) {
	const words = bundle(locale)
	return (key) => words[key] || key
}
const PROMPT = 'Add an e-mail address so we can tell you when something changes.'

test('a je-portal words the e-mail prompt with je, a u-portal keeps u', () => {
	const nl = createTranslator('nl')
	for (const slug of ['mijn-zuidwaard', 'mijn-kvk']) {
		const t = withPortalTexts(nl, site(slug).portal.texts, 'nl')
		assert.equal(t(PROMPT), 'Voeg een e-mailadres toe. Dan laten we je weten als er iets verandert.', slug)
		// Every other string keeps the site's words.
		assert.equal(t('Not now'), nl('Not now'))
	}
	const zuiddrecht = withPortalTexts(nl, site('zuiddrecht').portal.texts, 'nl')
	assert.equal(zuiddrecht(PROMPT), 'Voeg een e-mailadres toe. Dan laten we u weten als er iets verandert.')
	// An English page of a je-portal keeps the English.
	const en = withPortalTexts(createTranslator('en'), site('mijn-zuidwaard').portal.texts, 'en')
	assert.equal(en(PROMPT), PROMPT)
})

test('the full language code wins over its base, and placeholders are filled', () => {
	const texts = { nl: { 'Hello {name}': 'Hoi {name}, {name}!' }, 'nl-be': { Bye: 'Salut' } }
	assert.deepEqual(portalTextsFor(texts, 'nl-BE'), { 'Hello {name}': 'Hoi {name}, {name}!', Bye: 'Salut' })
	const t = withPortalTexts((key) => `site:${key}`, texts, 'nl-be')
	assert.equal(t('Hello {name}', { name: 'Wilma' }), 'Hoi Wilma, Wilma!')
	assert.equal(t('Bye'), 'Salut')
	assert.equal(t('Other'), 'site:Other')
})

test('without texts the site translator is handed back as it is', () => {
	const t = (key) => key
	assert.equal(withPortalTexts(t, null, 'nl'), t)
	assert.equal(withPortalTexts(t, { en: { a: 'b' } }, 'nl'), t)
	assert.deepEqual(portalTextsFor('x', 'nl'), {})
})

test('the own area\'s strings follow the portal\'s words too, and a je-portal writes no u', async () => {
	const { mijnTranslator } = await import('../src/site/components/mijn/translator.js')
	const texts = site('mijn-zuidwaard').portal.texts
	const t = mijnTranslator(withPortalTexts(createTranslator('nl'), texts, 'nl'), 'nl')
	assert.equal(t('What you still have to do'), 'Wat je nog moet doen')
	assert.equal(t('Your tasks could not be loaded.'), 'Je taken konden niet worden geladen.')
	// Without the portal's words the own area keeps the u of the site.
	assert.equal(mijnTranslator(createTranslator('nl'), 'nl')('What you still have to do'), 'Wat u nog moet doen')
	for (const slug of ['mijn-zuidwaard', 'mijn-kvk']) {
		for (const value of Object.values(site(slug).portal.texts.nl)) {
			assert.doesNotMatch(value, /\b(u|uw|U|Uw)\b/, `${slug}: ${value}`)
		}
	}
})

test('a je-portal words the headings an app writes on its pages, by the text the app sent', () => {
	const texts = site('mijn-kvk').portal.texts
	const page = {
		id: 'overzicht',
		blocks: [
			{ type: 'tasks', label: 'Wat u nog moet doen' },
			{ type: 'cta', label: 'Parkeervergunning aanvragen', groupHeading: 'Wat kan ik regelen', groupLead: 'Dit kunt u meteen online regelen.' },
			{ type: 'collection', label: 'Lopende zaken van uw bedrijf' },
			{ type: 'inbox', label: 'Recent' },
			'not a block',
		],
	}
	const worded = withOwnBlockWords(page, texts, 'nl')
	assert.equal(worded.blocks[0].label, 'Wat je nog moet doen')
	assert.equal(worded.blocks[1].label, 'Parkeervergunning aanvragen')
	assert.equal(worded.blocks[1].groupHeading, 'Wat kan ik regelen')
	assert.equal(worded.blocks[1].groupLead, 'Dit kun je meteen online regelen.')
	assert.equal(worded.blocks[2].label, 'Lopende zaken van je bedrijf')
	assert.equal(worded.blocks[3].label, 'Recent')
	assert.equal(worded.blocks[4], 'not a block')
	// The page itself is not changed.
	assert.equal(page.blocks[0].label, 'Wat u nog moet doen')
	// Another language, or a portal without texts, keeps the app's words.
	assert.equal(withOwnBlockWords(page, texts, 'en'), page)
	assert.equal(withOwnBlockWords(page, null, 'nl'), page)
	assert.equal(withOwnBlockWords(null, texts, 'nl'), null)
	assert.match(
		readFileSync(join(ROOT, 'src', 'site', 'pages', 'collections', 'ContributionPage.vue'), 'utf8'),
		/withOwnBlockWords\(\s*this\.currentPage,\s*this\.portal\?\.texts,\s*this\.lang,?\s*\)/,
	)
})

test('a je-portal words every u-string of the own area', async () => {
	// Mijn Zuidwaard's overview read "U hoeft nu niets te doen." and "U heeft nog geen berichten.".
	const strings = (await import('../src/site/components/mijn/strings.js')).default
	const dutch = strings.nl || strings
	const withU = Object.keys(dutch).filter((key) => typeof dutch[key] === 'string' && /\b(u|uw|U|Uw)\b/.test(dutch[key]))
	assert.ok(withU.length > 10)
	for (const slug of ['mijn-zuidwaard', 'mijn-kvk']) {
		const texts = site(slug).portal.texts.nl
		for (const key of withU) {
			assert.ok(typeof texts[key] === 'string' && texts[key] !== '', `${slug} has no je wording for: ${key}`)
		}
	}
	const { mijnTranslator } = await import('../src/site/components/mijn/translator.js')
	const t = mijnTranslator(withPortalTexts(createTranslator('nl'), site('mijn-zuidwaard').portal.texts, 'nl'), 'nl')
	assert.equal(t('You have nothing to do right now.'), 'Je hoeft nu niets te doen.')
	assert.equal(t('You have no messages yet.'), 'Je hebt nog geen berichten.')
})

test('a page with its own words for a text lets the portal\'s words win: the messages page of a je-portal', async () => {
	const { conversationTranslator } = await import('../src/site/pages/inbox/conversations.js')
	const { withStrings } = await import('../src/site/pages/inbox/translate.js')
	const { withAreaName } = await import('../src/site/lib/residentMenu.js')
	const texts = { nl: { 'Your message': 'Je bericht', 'Choose who you write to': 'Kies aan wie je schrijft' } }
	// The shell's translator as App.vue builds it, then the page's two layers.
	const shell = withAreaName(withPortalTexts(createTranslator('nl'), texts, 'nl'), 'Mijn Zuiddrecht')
	const tr = conversationTranslator(withStrings(shell, 'nl'), 'nl')
	assert.equal(tr('Your message'), 'Je bericht')
	assert.equal(tr('Choose who you write to'), 'Kies aan wie je schrijft')
	// A text the portal does not word keeps the page's own words, not the shell's.
	assert.equal(tr('Reply'), 'Antwoorden')
	// A portal without texts keeps the page's u.
	const plain = conversationTranslator(withStrings(createTranslator('nl'), 'nl'), 'nl')
	assert.equal(plain('Your message'), 'Uw bericht')
})

test('a je-portal words what an app wrote on its collections, a u-portal keeps it', () => {
	const contribution = {
		app: 'pipelinq',
		collections: [
			{
				id: 'clientRequests',
				label: 'Verzoeken van uw organisatie',
				columns: [
					{ field: 'title', label: 'Onderwerp' },
					{
						field: 'status',
						label: 'Status',
						valueLabels: {
							awaiting_customer: 'Wacht op uw reactie',
							new: 'Ontvangen',
						},
					},
				],
				fieldConfigs: {
					status: {
						valueLabels: { awaiting_customer: 'Wacht op uw reactie' },
					},
				},
			},
		],
	}
	for (const slug of ['mijn-conduction', 'mijn-commonground']) {
		const worded = withOwnCollectionWords(
			contribution,
			site(slug).portal.texts,
			'nl',
		)
		const [requests] = worded.collections
		assert.equal(requests.label, 'Verzoeken van je organisatie', slug)
		assert.equal(
			requests.columns[1].valueLabels.awaiting_customer,
			'Wacht op je reactie',
			slug,
		)
		assert.equal(requests.columns[1].valueLabels.new, 'Ontvangen', slug)
		assert.equal(requests.columns[0].label, 'Onderwerp', slug)
		assert.equal(
			requests.fieldConfigs.status.valueLabels.awaiting_customer,
			'Wacht op je reactie',
			slug,
		)
	}
	// The app's own object is never changed, and a u-portal keeps its words.
	assert.equal(contribution.collections[0].label, 'Verzoeken van uw organisatie')
	assert.equal(
		withOwnCollectionWords(contribution, site('zuiddrecht').portal.texts, 'nl')
			.collections[0].label,
		'Verzoeken van uw organisatie',
	)
	assert.equal(withOwnCollectionWords(contribution, null, 'nl'), contribution)
})

test('a portal words the actions an app wrote: their button, form fields and help text', () => {
	const contribution = {
		actions: [
			{
				id: 'reply',
				label: 'Reageren',
				submitLabel: 'Verstuur antwoord',
				fieldConfigs: {
					attachmentIds: {
						label: 'Bijlage',
						help: 'Een schermafbeelding of document helpt ons het snelst. Niet verplicht.',
					},
				},
			},
			{ id: 'other', label: 'Iets anders' },
		],
	}
	const worded = withOwnCollectionWords(contribution, site('mijn-conduction').portal.texts, 'en')
	assert.equal(worded.actions[0].label, 'Reply')
	assert.equal(worded.actions[0].fieldConfigs.attachmentIds.label, 'Attachment')
	assert.equal(
		worded.actions[0].fieldConfigs.attachmentIds.help,
		'A screenshot or document helps us fastest. Optional.',
	)
	// A text the portal has no words for stays as the app sent it, and so does the app's object.
	assert.equal(worded.actions[1].label, 'Iets anders')
	assert.equal(worded.actions[0].submitLabel, 'Verstuur antwoord')
	assert.equal(contribution.actions[0].label, 'Reageren')
	// Dutch is unchanged.
	assert.equal(
		withOwnCollectionWords(contribution, site('mijn-conduction').portal.texts, 'nl').actions[0].label,
		'Reageren',
	)
})

test('a je-portal words every u-string of the shared catalogue and the account pages, in je', async () => {
	// Mijn Conduction read "Dan laten we u weten als er iets verandert." on cloud.
	const shared = bundle('nl')
	const account = (await import('../src/site/pages/e/strings.js')).default.nl
	const U = /\b(u|uw|U|Uw)\b/
	const withU = [shared, account].flatMap((words) =>
		Object.keys(words).filter(
			(key) => typeof words[key] === 'string' && U.test(words[key]),
		),
	)
	assert.ok(withU.length > 100)
	for (const slug of [
		'mijn-conduction',
		'mijn-commonground',
		'mijn-zuidwaard',
		'mijn-kvk',
	]) {
		const texts = site(slug).portal.texts.nl
		for (const key of withU) {
			assert.ok(
				typeof texts[key] === 'string' && texts[key] !== '',
				`${slug} has no je wording for: ${key}`,
			)
			assert.ok(
				!U.test(texts[key]),
				`${slug} words "${key}" with u: ${texts[key]}`,
			)
		}
		const t = withPortalTexts(
			createTranslator('nl'),
			site(slug).portal.texts,
			'nl',
		)
		assert.equal(
			t(PROMPT),
			'Voeg een e-mailadres toe. Dan laten we je weten als er iets verandert.',
			slug,
		)
	}
})

test('a portal words the columns and the empty word of a field of lines', () => {
	const contribution = {
		collections: [
			{
				id: 'clientEnvironments',
				fieldConfigs: {
					apps: {
						format: 'lines',
						label: 'Apps',
						columns: [
							{
								field: 'updateVersion',
								label: 'Beschikbaar',
								emptyText: 'geen',
							},
							{
								field: 'availableVersionState',
								label: 'Status',
								render: 'chip',
								valueLabels: { current: 'Actueel' },
							},
						],
					},
				},
			},
		],
	}
	const texts = {
		en: { Beschikbaar: 'Available', geen: 'none', Actueel: 'Up to date' },
	}
	const [apps] = withOwnCollectionWords(contribution, texts, 'en').collections
	const [available, state] = apps.fieldConfigs.apps.columns
	assert.equal(available.label, 'Available')
	assert.equal(available.emptyText, 'none')
	assert.equal(state.valueLabels.current, 'Up to date')
	assert.equal(state.label, 'Status')
	// The app's own object is never changed.
	assert.equal(
		contribution.collections[0].fieldConfigs.apps.columns[0].emptyText,
		'geen',
	)
})

test('a portal words the word of a link column', () => {
	const contribution = {
		collections: [
			{
				id: 'clientEnvironments',
				fieldConfigs: {
					apps: {
						format: 'lines',
						columns: [
							{
								field: 'appId',
								label: 'Actie',
								render: 'link',
								href: 'https://apps.nextcloud.com/apps/{value}',
								text: 'Bekijk',
							},
						],
					},
				},
			},
		],
	}
	const texts = { en: { Actie: 'Action', Bekijk: 'View' } }
	const [apps] = withOwnCollectionWords(contribution, texts, 'en').collections
	const [action] = apps.fieldConfigs.apps.columns
	assert.equal(action.label, 'Action')
	assert.equal(action.text, 'View')
	assert.equal(action.href, 'https://apps.nextcloud.com/apps/{value}')
	assert.equal(contribution.collections[0].fieldConfigs.apps.columns[0].text, 'Bekijk')
})
