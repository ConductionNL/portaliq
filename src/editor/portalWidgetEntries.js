/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * What portaliq tells the shared widget registry about each widget its public
 * renderer mounts, as plain data (pages-on-shared-widget-gallery REQ-PGW-001,
 * design D1).
 *
 * The `nl*` widgets describe themselves in their meta. The other public keys
 * (the site blocks, `markdown`, `form`, the intake blocks, `report`, ...) are
 * described here, once. `registerPortalWidgets.js` adds the renderer and the
 * form and registers the result; this module imports no component, so a
 * plain node test reads every entry.
 *
 * Names and descriptions are English source strings. The picker reads them in
 * the editor's language through the site catalogue's widget strings
 * (`src/shared/i18n/widgets`, see widgetNames.js).
 */

/** The icon a gallery card shows per kind, an MDI name as the registry takes it. */
export const KIND_ICONS = {
	content: 'TextBoxOutline',
	nav: 'Compass',
	forms: 'FormSelect',
	feedback: 'MessageAlertOutline',
	mijn: 'AccountCircleOutline',
	layout: 'ViewGridOutline',
}

/** The surface every portal page widget is offered on. */
export const PORTAL_PAGE_SURFACE = 'portal-page'

/**
 * The public keys without a meta of their own, each with its English name
 * and description.
 *
 * @type {Record<string, {kind: string, displayName: string, description: string, synonyms: Array<string>, sampleContent: object}>}
 */
export const PORTAL_BLOCKS = {
	markdown: {
		kind: 'content',
		displayName: 'Formatted text',
		description: 'Text with headings, bold, italics, lists and links.',
		synonyms: ['markdown', 'tekst', 'opmaak', 'artikel'],
		sampleContent: {
			markdown: '## Afval scheiden\n\nGooi glas in de **glasbak**.',
		},
	},
	siteNavigation: {
		kind: 'nav',
		displayName: 'Site menu',
		description: "The site's menu, as a block on the page.",
		synonyms: ['menu', 'navigatie', 'zijmenu'],
		sampleContent: {
			label: 'Menu',
			currentRoute: '/afval/ophaaldagen',
			groups: [
				{
					id: 'afval',
					title: 'Afval',
					items: [
						{ name: 'Ophaaldagen', link: '/afval/ophaaldagen' },
						{ name: 'Grofvuil', link: '/afval/grofvuil' },
						{ name: 'Afvalpas', link: '/afval/afvalpas' },
					],
				},
			],
		},
	},
	sharedBlock: {
		kind: 'layout',
		displayName: 'Shared block',
		description: 'A block on several pages that you update in one place.',
		synonyms: ['gedeeld', 'herbruikbaar', 'blok'],
		sampleContent: {
			block: 'openingstijden',
			widgets: [
				{
					id: 'sample-shared-text',
					widgetKey: 'markdown',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 2,
					props: {
						markdown:
							'## Openingstijden\n\nMaandag tot en met vrijdag van 9.00 tot 17.00 uur.',
					},
				},
			],
		},
	},
	contributions: {
		kind: 'content',
		displayName: 'Contributions from apps',
		description: "What your organisation's apps show on this page.",
		synonyms: ['bijdragen', 'apps', 'koppeling'],
		sampleContent: {
			title: 'Regel het bij ons',
			contributions: [
				{
					app: 'dossiq',
					label: 'Zaken',
					collections: [{ id: 'zaken', label: 'Mijn zaken' }],
					actions: [{ id: 'melding', label: 'Melding doen' }],
				},
			],
		},
	},
	federatedSearch: {
		kind: 'nav',
		displayName: 'Search in publications',
		description:
			'Search the public publications of your organisation and others.',
		synonyms: ['zoeken', 'woo', 'publicaties'],
		sampleContent: {
			title: 'Zoek in publicaties',
			hidePeriod: true,
			hideSort: true,
			sampleAnswer: {
				total: 2,
				pages: 1,
				results: [
					{
						id: 'sample-1',
						title: 'Besluit op Woo-verzoek over de sporthal',
						summary: 'Het besluit en de documenten bij het verzoek.',
						publicationDate: '2026-11-02',
					},
					{
						id: 'sample-2',
						title: 'Raadsvoorstel begroting 2027',
						summary: 'De begroting zoals de raad die bespreekt.',
						publicationDate: '2026-10-15',
					},
				],
			},
		},
	},
	nlSiteSearch: {
		kind: 'nav',
		displayName: 'Search the whole site',
		description:
			'Search pages, news, subjects, products and Woo publications at once, with a filter by kind.',
		synonyms: ['zoeken', 'website', 'zoekresultaten'],
		sampleContent: {
			sampleAnswer: {
				content: {
					results: [
						{
							id: 'sample-1',
							kind: 'page',
							title: 'Afvalkalender',
							summary: 'Wanneer wordt uw afval opgehaald?',
							route: '/afval',
						},
						{
							id: 'sample-2',
							kind: 'news',
							title: 'Nieuwe afvalpas',
							summary: 'Vanaf maart met de nieuwe pas.',
							route: '/nieuws',
						},
					],
				},
			},
		},
	},
	publicationDetail: {
		kind: 'content',
		displayName: 'Publication page',
		description: 'The page of one public publication.',
		synonyms: ['publicatie', 'document', 'woo'],
		sampleContent: {
			samplePublication: {
				id: 'sample-publication',
				title: 'Besluit op Woo-verzoek over de sporthal',
				summary:
					'Het besluit op het verzoek, met de documenten die openbaar zijn gemaakt.',
				publicationDate: '2026-11-02',
			},
		},
	},
	form: {
		kind: 'forms',
		displayName: 'Form',
		description: 'A form a visitor fills in and sends.',
		synonyms: ['formulier', 'aanvraag', 'invullen'],
		sampleContent: {
			title: 'Contact',
			submitLabel: 'Versturen',
			sampleFields: [
				{ id: 'name', label: 'Naam', type: 'text', required: true },
				{ id: 'email', label: 'E-mailadres', type: 'email', required: true },
				{ id: 'message', label: 'Uw bericht', type: 'textarea' },
			],
		},
	},
	intakeCatalogue: {
		kind: 'forms',
		displayName: 'Requests by topic',
		description: 'The requests a visitor can make, to choose from.',
		synonyms: ['aanvragen', 'producten', 'intake'],
		sampleContent: {
			heading: 'Aanvragen en meldingen',
			sampleTopics: [
				{
					topic: 'Wonen',
					entries: [
						{
							route: 'sample-parking',
							title: 'Parkeervergunning',
							summary: 'Parkeren in uw eigen straat.',
						},
						{
							route: 'sample-container',
							title: 'Extra container',
							summary: 'Een tweede container voor uw afval.',
						},
					],
				},
				{
					topic: 'Ondernemen',
					entries: [
						{
							route: 'sample-terrace',
							title: 'Terrasvergunning',
							summary: 'Een terras voor uw zaak.',
						},
					],
				},
			],
		},
	},
	intakeForm: {
		kind: 'forms',
		displayName: 'Request form',
		description: 'The form of one request, step by step.',
		synonyms: ['aanvraag', 'formulier', 'intake'],
		sampleContent: {
			sampleRender: {
				formName: 'Extra container aanvragen',
				fields: [
					{
						name: 'address',
						label: 'Adres',
						type: 'text',
						required: true,
					},
					{
						name: 'kind',
						label: 'Soort container',
						type: 'text',
						required: true,
					},
					{ name: 'note', label: 'Toelichting', type: 'textarea' },
				],
			},
		},
	},
	intakeStatus: {
		kind: 'feedback',
		displayName: 'Status of a request',
		description: 'How a request stands, with the code from the receipt.',
		synonyms: ['status', 'stand', 'ontvangstbewijs'],
		sampleContent: {
			sampleStatus: { reference: 'AV-2026-0142', state: 'queued' },
		},
	},
	contactForm: {
		kind: 'forms',
		displayName: 'Question form',
		description: 'Ask a question that needs no case.',
		synonyms: ['contact', 'vraag', 'formulier'],
		sampleContent: {
			intro: 'Stel uw vraag, wij antwoorden binnen vijf werkdagen.',
			sampleAction: {
				id: 'sample-question',
				type: 'create',
				fields: ['subject', 'question'],
				fieldConfigs: {
					subject: { label: 'Onderwerp' },
					question: { label: 'Uw vraag' },
				},
			},
		},
	},
	assistant: {
		kind: 'nav',
		displayName: 'Ask the assistant',
		description:
			'A visitor asks a question and gets an answer from the public texts.',
		synonyms: ['assistent', 'vraag', 'zoekhulp'],
		sampleContent: {
			sampleReply: {
				question: 'Wanneer wordt het grofvuil opgehaald?',
				reply: {
					status: 'answered',
					answer: 'Grofvuil halen we op afspraak op, meestal binnen twee weken.',
					sources: [{ url: '#', title: 'Grofvuil laten ophalen' }],
				},
			},
		},
	},
	publicRecords: {
		kind: 'content',
		displayName: 'Public overviews',
		description: 'A public list an app provides, such as votes or papers.',
		synonyms: ['lijst', 'stemmingen', 'stukken', 'register'],
		sampleContent: {
			title: 'Overzichten',
			sampleEntries: [
				{
					id: 'sample-1',
					title: 'Stemmingen 2026',
					subtitle: '24 stemmingen',
				},
				{
					id: 'sample-2',
					title: 'Ingekomen stukken',
					subtitle: '58 stukken',
				},
				{
					id: 'sample-3',
					title: 'Moties en amendementen',
					subtitle: '12 moties',
				},
			],
		},
	},
	report: {
		kind: 'forms',
		displayName: 'Report a problem',
		description: 'Make a report without an account.',
		synonyms: ['melding', 'klacht', 'openbare ruimte'],
		sampleContent: {
			intro: 'Zag u iets dat niet in orde is? Meld het hier, ook zonder account.',
			expectations: [
				'U krijgt een code om uw melding te volgen.',
				'Wij reageren binnen tien werkdagen.',
			],
			sampleReport: {
				body: 'De lantaarnpaal bij het speelveld brandt al een week niet.',
				whenWhere: 'Sinds maandag, bij het speelveld',
			},
		},
	},
	reportThread: {
		kind: 'feedback',
		displayName: 'Your report with its code',
		description: 'The follow-up of a report, with the code from the receipt.',
		synonyms: ['melding', 'opvolging', 'status'],
		sampleContent: {
			sampleThread: {
				report: {
					subject: 'Lantaarnpaal brandt niet',
					body: 'De lantaarnpaal bij het speelveld brandt al een week niet.',
					receivedAt: '2026-11-30T09:12:00Z',
				},
				facts: [{ key: 'status', kind: 'status', value: 'In behandeling' }],
				messages: [
					{
						author: 'reporter',
						body: 'De lantaarnpaal brandt al een week niet.',
						writtenAt: '2026-11-30T09:12:00Z',
					},
					{
						author: 'organisation',
						body: 'Dank u. Een monteur komt deze week langs.',
						writtenAt: '2026-12-01T10:30:00Z',
					},
				],
				terms: [],
			},
		},
	},
	hero: {
		kind: 'content',
		displayName: 'Opening banner',
		description:
			'The wide band at the top of a page, with a title, text and buttons.',
		synonyms: ['hero', 'banner', 'kop', 'beeld'],
		sampleContent: { title: 'Welkom', subtitle: 'Regel het online' },
	},
	search: {
		kind: 'nav',
		displayName: 'Search bar',
		description: 'A search field for the whole site.',
		synonyms: ['zoeken', 'zoekbalk'],
		sampleContent: { placeholder: 'Zoek op de site' },
	},
	section: {
		kind: 'layout',
		displayName: 'Section',
		description: 'A full-width band with a heading and text.',
		synonyms: ['sectie', 'band', 'blok'],
		sampleContent: {
			sampleBody: {
				heading: 'Over de gemeente',
				text: 'Een band over de hele breedte, met een kop en een korte tekst.',
			},
		},
	},
	cardGrid: {
		kind: 'layout',
		displayName: 'Card grid',
		description: 'Cards side by side, each with a title, text and link.',
		synonyms: ['kaarten', 'tegels', 'raster'],
		sampleContent: {
			cards: [
				{ title: 'Afval', description: 'Ophaaldagen en containers' },
				{ title: 'Parkeren', description: 'Vergunningen en zones' },
			],
		},
	},
	card: {
		kind: 'content',
		displayName: 'Card',
		description: 'One card with a title, text and link.',
		synonyms: ['kaart', 'tegel'],
		sampleContent: {
			title: 'Afval',
			description: 'Ophaaldagen en containers',
		},
	},
	emptyState: {
		kind: 'feedback',
		displayName: 'Empty state',
		description: 'A text for when there is nothing to see yet.',
		synonyms: ['leeg', 'niets', 'melding'],
		sampleContent: { title: 'Nog niets te zien' },
	},
	glossary: {
		kind: 'content',
		displayName: 'Glossary',
		description: 'Terms with their explanation, in alphabetical order.',
		synonyms: ['begrippen', 'woordenlijst', 'uitleg'],
		sampleContent: {
			title: 'Begrippen',
			terms: [
				{
					term: 'Bestemmingsplan',
					definition: 'Wat er op een plek gebouwd mag worden.',
				},
				{
					term: 'Woo',
					definition: 'De wet die regelt wat de overheid openbaar maakt.',
				},
			],
		},
	},
}

/**
 * Whether a block's sample draws something. A block that reads its data from
 * the host or the network draws an empty or failing widget without one, so a
 * picker card shows its icon instead (shared-widget-gallery REQ-SWG-009).
 *
 * @param {unknown} sample The block's sample content.
 * @return {boolean} True for an object with at least one field.
 */
export function hasSample(sample) {
	return (
		Boolean(sample)
		&& typeof sample === 'object'
		&& Object.keys(sample).length > 0
	)
}

/**
 * The gallery entry of a widget that has its own meta.
 *
 * @param {string} key The widget key.
 * @param {object} meta The widget's meta.
 * @return {object} The entry.
 */
function metaEntry(key, meta) {
	const synonyms = [...meta.synonyms]
	if (meta.nlds && !synonyms.includes(meta.nlds)) {
		synonyms.push(meta.nlds)
	}
	return {
		type: key,
		kind: meta.group,
		displayName: meta.label,
		description: meta.description,
		synonyms,
		defaultSize: { ...meta.defaultSize },
		sampleContent: meta.sampleContent,
		fields: meta.fields,
		icon: KIND_ICONS[meta.group] || KIND_ICONS.content,
	}
}

/**
 * The gallery fields of one public key.
 *
 * @param {string} key The widget key.
 * @param {object} lookups Where to read them.
 * @param {Record<string, object>} lookups.metas The `nl*` metas.
 * @param {function(string): Array<object>} lookups.fieldsFor The fields of a key.
 * @param {function(string): {gridWidth: number, gridHeight: number}} lookups.defaultSizeFor A key's first size.
 * @return {{type: string, kind: string, displayName: string, description: string, synonyms: Array<string>, defaultSize: object, sampleContent: object, fields: Array<object>, icon: string}|null} The entry, or null for a key nobody described.
 */
export function portalWidgetEntry(key, { metas, fieldsFor, defaultSizeFor }) {
	const meta = metas[key]
	if (meta) {
		return metaEntry(key, meta)
	}

	const block = PORTAL_BLOCKS[key]
	if (!block) {
		return null
	}

	return {
		type: key,
		kind: block.kind,
		displayName: block.displayName,
		description: block.description,
		synonyms: [...block.synonyms],
		defaultSize: { ...defaultSizeFor(key) },
		sampleContent: hasSample(block.sampleContent) ? block.sampleContent : null,
		fields: fieldsFor(key),
		icon: KIND_ICONS[block.kind] || KIND_ICONS.content,
	}
}

/**
 * The gallery entries of every public key, and the keys nobody described.
 *
 * @param {Array<string>} keys The keys the visitor mounts.
 * @param {object} lookups As for {@link portalWidgetEntry}.
 * @return {{entries: Array<object>, undescribed: Array<string>}} The entries in key order, and the keys left out.
 */
export function portalWidgetEntries(keys, lookups) {
	const entries = []
	const undescribed = []
	for (const key of keys) {
		const entry = portalWidgetEntry(key, lookups)
		if (entry) {
			entries.push(entry)
		} else {
			undescribed.push(key)
		}
	}
	return { entries, undescribed }
}
