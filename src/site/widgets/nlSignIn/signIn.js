// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the sign-in widget offers, decided without Vue so node tests it
// (site-nlds-widget-palette design D1 row 55, site-school-blocks).
//
// THE WAYS IN ARE THE PORTAL'S, NOT THE PLACEMENT'S. The host hands down the
// sign-in routes the portal declares; a placement only words the card. A way
// whose address is not a path inside this site is refused: a sign-in link to
// another origin is the one link on a government page that must never be
// authorable.
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-offers-the-portals-own-ways-in

/**
 * The ways in that name a route inside this site.
 *
 * @param {Array<object>} ways `{id, label, href}` from the host.
 * @return {Array<{id: string, label: string, href: string}>} The safe ways.
 */
export function safeWays(ways) {
	return (Array.isArray(ways) ? ways : [])
		.map((way) => ({
			id: String(way?.id ?? '').trim(),
			label: String(way?.label ?? '').trim(),
			href: String(way?.href ?? '').trim(),
		}))
		.filter(
			(way) =>
				way.id !== ''
				&& way.label !== ''
				&& way.href.startsWith('/')
				&& !way.href.startsWith('//'),
		)
}

/**
 * The card's one button.
 *
 * Signed in: to the resident's own area. One way in: straight to it, in its
 * own words unless the page words it. Several, or none known: to the sign-in
 * page, where the visitor chooses.
 *
 * @param {object} options What the card knows.
 * @param {Array<object>} options.ways The safe ways.
 * @param {boolean} options.signedIn Whether a session is held.
 * @param {string} options.heading The card's heading.
 * @param {string} options.buttonLabel The authored label.
 * @param {string} options.signInHref The sign-in page route.
 * @param {(key: string, vars?: object) => string} options.say The widget's words.
 * @return {{label: string, href: string, route: string, id: string}} The button.
 */
export function cardButton(options) {
	if (options.signedIn) {
		return ownAreaButton(options)
	}
	if (options.ways.length === 1) {
		return wayButton(options)
	}
	return chooseButton(options)
}

/**
 * The button of a signed-in visitor: to their own area.
 *
 * @param {object} options What the card knows (`heading`, `say`).
 * @return {{label: string, href: string, route: string, id: string}} The button.
 */
function ownAreaButton(options) {
	return {
		id: 'own-area',
		label: options.heading
			? options.say('goTo', { name: options.heading })
			: options.say('ownArea'),
		href: '/mijn',
		route: '/mijn',
	}
}

/**
 * The button of a portal with one way in: straight to it, in its own words
 * unless the page words it.
 *
 * @param {object} options What the card knows (`ways`, `buttonLabel`).
 * @return {{label: string, href: string, route: string, id: string}} The button.
 */
function wayButton(options) {
	const way = options.ways[0]
	return {
		id: way.id,
		label: options.buttonLabel || way.label,
		href: way.href,
		route: '',
	}
}

/**
 * The button to the sign-in page, where the visitor chooses a way in.
 *
 * @param {object} options What the card knows (`buttonLabel`, `signInHref`, `say`).
 * @return {{label: string, href: string, route: string, id: string}} The button.
 */
function chooseButton(options) {
	const page = signInPage(options.signInHref)
	return {
		id: 'choose',
		label: options.buttonLabel || options.say('signIn'),
		href: page,
		route: page,
	}
}

/**
 * The sign-in page's route: the portal's when it is a path inside this
 * site, else the resident's own area, which asks for a sign-in itself.
 *
 * @param {string} signInHref The sign-in page route.
 * @return {string} The route.
 */
function signInPage(signInHref) {
	return /^\/(?!\/)/.test(signInHref || '') ? signInHref : '/mijn'
}

/**
 * The card's text under the heading.
 *
 * The authored intro invites a visitor to sign in ("Log in om deze publicatie
 * te bewaren"). Signed in, that invitation is wrong, so the card says what the
 * page wrote for a signed-in visitor, or nothing.
 *
 * @param {object} options What the card knows.
 * @param {string} options.intro The authored intro.
 * @param {string} options.signedInIntro The authored text for a signed-in visitor.
 * @param {boolean} options.signedIn Whether a session is held.
 * @return {string} The text, or ''.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-does-not-invite-a-signed-in-visitor-to-sign-in
 */
export function cardIntro({ intro, signedInIntro, signedIn }) {
	return String((signedIn ? signedInIntro : intro) ?? '').trim()
}

/**
 * The ways in a card lists itself, in the order the placement names their
 * kinds (board zuidwaard/PtStart: the e-mail link, "of", the demo client).
 *
 * The placement only CHOOSES among the portal's own ways: a kind the portal
 * does not offer lists nothing, and every way keeps the address the host
 * built. The e-mail link is a form, so it carries no address but the
 * portal's own API path; any other way needs a path inside this site.
 *
 * @param {Array<object>} ways The host's ways: `{id, mode, label, href, form, authBase, portal, demo, title, text}`.
 * @param {Array<string>} kinds The modes to list, in order (`email-link`, `example-resident`, `digid`, ...).
 * @return {Array<object>} The listed ways, each `{id, mode, label, href, form, authBase, portal, demo, title, text}`.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-sign-in-card-may-list-the-portals-own-ways-in
 */
export function listedWays(ways, kinds) {
	const order = (Array.isArray(kinds) ? kinds : [])
		.map((kind) => String(kind ?? '').trim())
		.filter(Boolean)
	if (order.length === 0) {
		return []
	}
	const offered = (Array.isArray(ways) ? ways : [])
		.map(listedWay)
		.filter((way) => way !== null && order.includes(way.mode))
	return order.flatMap((kind) => offered.filter((way) => way.mode === kind))
}

/**
 * One host way as a card lists it, or null when it is not safe to list.
 *
 * @param {object} way The host's way.
 * @return {object|null} The way, or null.
 */
function listedWay(way) {
	const listed = {
		id: wayText(way, 'id'),
		mode: wayMode(way),
		label: wayText(way, 'label'),
		href: wayText(way, 'href'),
		form: wayForm(way),
		authBase: wayText(way, 'authBase'),
		portal: wayText(way, 'portal'),
		demo: way?.demo === true,
		title: wayText(way, 'title'),
		text: wayText(way, 'text'),
	}
	if (listed.id === '' || listed.label === '') {
		return null
	}
	const target = listed.form ? listed.authBase : listed.href
	return isSitePath(target) ? listed : null
}

/**
 * @param {object} way The host's way.
 * @return {string} The way's mode, falling back to its id when absent.
 */
function wayMode(way) {
	return String(way?.mode ?? way?.id ?? '').trim()
}

/**
 * @param {object} way The host's way.
 * @return {string} `email-link` for an email-link way, else ''.
 */
function wayForm(way) {
	return way?.form === 'email-link' ? 'email-link' : ''
}

/**
 * @param {object} way The host's way.
 * @param {string} key The field.
 * @return {string} The field as trimmed text, '' when absent.
 */
function wayText(way, key) {
	return String(way?.[key] ?? '').trim()
}

/**
 * @param {string} path An address.
 * @return {boolean} Whether it is a path inside this site.
 */
function isSitePath(path) {
	return path.startsWith('/') && !path.startsWith('//')
}
