/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The sign-in link block's description for the editor (client-organisation-users task 5).
 *
 * NO IMPORTS: the editor reads every meta to build the palette.
 */

/**
 * @type {import('../index.js').SiteWidgetMeta}
 */
export const metaOf = {
	key: 'nlOwnSignIn',
	group: 'mijn',
	label: 'How your organisation signs in',
	nlds: 'Description List',
	synonyms: ['sign in', 'inloggen', 'identity provider', 'single sign-on', 'sso'],
	description:
		'The identity provider your organisation signs in with, its e-mail domain and since when, with a link to ask for a change. Only the administrator sees it.',
	sampleContent: { label: 'Sign in through your organisation' },
	fields: [
		{ name: 'label', kind: 'string', label: 'Kop' },
		{
			name: 'ticketHref',
			kind: 'string',
			label: 'Link to the change request ticket',
		},
	],
	defaultSize: { gridWidth: 6, gridHeight: 2 },
	scope: 'signedIn',
}
