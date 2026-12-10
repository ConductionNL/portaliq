/**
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
 * The public keys without a meta of their own. `displayName` is the fallback
 * for a key the boards do not name (widgetLabels.js `PUBLIC_LABELS` wins).
 *
 * @type {Record<string, {kind: string, displayName: string, description: string, synonyms: Array<string>, sampleContent: object}>}
 */
export const PORTAL_BLOCKS = {
	markdown: {
		kind: 'content',
		displayName: 'Tekst met opmaak',
		description: 'Tekst met koppen, vet, cursief, lijsten en links.',
		synonyms: ['markdown', 'tekst', 'opmaak', 'artikel'],
		sampleContent: {
			markdown: '## Afval scheiden\n\nGooi glas in de **glasbak**.',
		},
	},
	siteNavigation: {
		kind: 'nav',
		displayName: 'Menu van de site',
		description: 'Het menu van de site, als blok op de pagina.',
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
		displayName: 'Gedeeld blok',
		description:
			'Een blok dat op meer pagina’s staat en op één plek wordt bijgewerkt.',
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
		displayName: 'Bijdragen uit apps',
		description: 'Wat de apps van je organisatie op deze pagina laten zien.',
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
		displayName: 'Zoeken in publicaties',
		description:
			'Zoeken in de openbare publicaties van je organisatie en anderen.',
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
	publicationDetail: {
		kind: 'content',
		displayName: 'Publicatie',
		description: 'De pagina van één openbare publicatie.',
		synonyms: ['publicatie', 'document', 'woo'],
		sampleContent: {
			samplePublication: {
				id: 'sample-publication',
				title: 'Besluit op Woo-verzoek over de sporthal',
				summary: 'Het besluit op het verzoek, met de documenten die openbaar zijn gemaakt.',
				publicationDate: '2026-11-02',
			},
		},
	},
	form: {
		kind: 'forms',
		displayName: 'Formulier',
		description: 'Een formulier dat een bezoeker invult en verstuurt.',
		synonyms: ['formulier', 'aanvraag', 'invullen'],
		sampleContent: {},
	},
	intakeCatalogue: {
		kind: 'forms',
		displayName: 'Aanvragen',
		description: 'De aanvragen die een bezoeker kan doen, om uit te kiezen.',
		synonyms: ['aanvragen', 'producten', 'intake'],
		sampleContent: {},
	},
	intakeForm: {
		kind: 'forms',
		displayName: 'Aanvraagformulier',
		description: 'Het formulier van één aanvraag, stap voor stap.',
		synonyms: ['aanvraag', 'formulier', 'intake'],
		sampleContent: {},
	},
	intakeStatus: {
		kind: 'feedback',
		displayName: 'Stand van een aanvraag',
		description:
			'Hoe het staat met een aanvraag, met de code van het ontvangstbewijs.',
		synonyms: ['status', 'stand', 'ontvangstbewijs'],
		sampleContent: {},
	},
	contactForm: {
		kind: 'forms',
		displayName: 'Contactformulier',
		description: 'Een vraag stellen zonder dat er een zaak voor nodig is.',
		synonyms: ['contact', 'vraag', 'formulier'],
		sampleContent: {},
	},
	assistant: {
		kind: 'nav',
		displayName: 'Zoekhulp',
		description:
			'Een bezoeker stelt een vraag en krijgt antwoord uit de openbare teksten.',
		synonyms: ['assistent', 'vraag', 'zoekhulp'],
		sampleContent: {},
	},
	publicRecords: {
		kind: 'content',
		displayName: 'Openbare lijst uit een app',
		description:
			'Een openbare lijst die een app levert, zoals stemmingen of stukken.',
		synonyms: ['lijst', 'stemmingen', 'stukken', 'register'],
		sampleContent: {},
	},
	report: {
		kind: 'forms',
		displayName: 'Melding doen',
		description: 'Een melding doen zonder account.',
		synonyms: ['melding', 'klacht', 'openbare ruimte'],
		sampleContent: {},
	},
	reportThread: {
		kind: 'feedback',
		displayName: 'Opvolging van een melding',
		description:
			'De opvolging van een melding, met de code van het ontvangstbewijs.',
		synonyms: ['melding', 'opvolging', 'status'],
		sampleContent: {},
	},
	hero: {
		kind: 'content',
		displayName: 'Openingsbeeld',
		description:
			'De brede band bovenaan een pagina, met titel, tekst en knoppen.',
		synonyms: ['hero', 'banner', 'kop', 'beeld'],
		sampleContent: { title: 'Welkom', subtitle: 'Regel het online' },
	},
	search: {
		kind: 'nav',
		displayName: 'Zoekveld',
		description: 'Een zoekveld voor de hele site.',
		synonyms: ['zoeken', 'zoekbalk'],
		sampleContent: { placeholder: 'Zoek op de site' },
	},
	section: {
		kind: 'layout',
		displayName: 'Sectie',
		description: 'Een band over de hele breedte, met een kop en tekst.',
		synonyms: ['sectie', 'band', 'blok'],
		sampleContent: {},
	},
	cardGrid: {
		kind: 'layout',
		displayName: 'Kaarten',
		description: 'Kaarten naast elkaar, elk met een titel, tekst en link.',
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
		displayName: 'Kaart',
		description: 'Eén kaart met een titel, tekst en link.',
		synonyms: ['kaart', 'tegel'],
		sampleContent: {
			title: 'Afval',
			description: 'Ophaaldagen en containers',
		},
	},
	emptyState: {
		kind: 'feedback',
		displayName: 'Lege staat',
		description: 'Een tekst voor als er nog niets te zien is.',
		synonyms: ['leeg', 'niets', 'melding'],
		sampleContent: { title: 'Nog niets te zien' },
	},
	glossary: {
		kind: 'content',
		displayName: 'Begrippenlijst',
		description: 'Begrippen met hun uitleg, op alfabet.',
		synonyms: ['begrippen', 'woordenlijst', 'uitleg'],
		sampleContent: {
			title: 'Begrippen',
			terms: [
				{ term: 'Bestemmingsplan', definition: 'Wat er op een plek gebouwd mag worden.' },
				{ term: 'Woo', definition: 'De wet die regelt wat de overheid openbaar maakt.' },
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
	return Boolean(sample) && typeof sample === 'object' && Object.keys(sample).length > 0
}

/**
 * The gallery fields of one public key.
 *
 * @param {string} key The widget key.
 * @param {object} lookups Where to read them.
 * @param {Record<string, object>} lookups.metas The `nl*` metas.
 * @param {function(string): Array<object>} lookups.fieldsFor The fields of a key.
 * @param {function(string): {gridWidth: number, gridHeight: number}} lookups.defaultSizeFor A key's first size.
 * @param {function(string): string} [lookups.labelFor] The board's name for a key, '' when it has none.
 * @return {{type: string, kind: string, displayName: string, description: string, synonyms: Array<string>, defaultSize: object, sampleContent: object, fields: Array<object>, icon: string}|null} The entry, or null for a key nobody described.
 */
export function portalWidgetEntry(
	key,
	{ metas, fieldsFor, defaultSizeFor, labelFor },
) {
	const meta = metas[key]
	if (meta) {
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

	const block = PORTAL_BLOCKS[key]
	if (!block) {
		return null
	}

	return {
		type: key,
		kind: block.kind,
		displayName: (labelFor && labelFor(key)) || block.displayName,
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
