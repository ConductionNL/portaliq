/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The renderer's view of the portal auth edge.
 *
 * SEPARATE FROM `contentApi.js` ON PURPOSE. Everything in that file is the
 * headless CONTRACT — a Docusaurus build reads exactly those endpoints. This
 * file is not part of that contract: a third-party front-end brings its own
 * session handling, and pretending otherwise would put a Portaliq-specific
 * auth edge inside the promise that any consumer can reproduce a portal.
 *
 * What IS on the contract is the DECISION: `authentication.modes` comes from
 * `/api/content/site`, so every consumer learns which sign-in routes a portal
 * offers from the public API. Only the act of using them lives here.
 *
 * WHAT THIS FILE DOES NOT DO: it does not ENFORCE anything. Per-portal
 * authentication is enforced on the server — the content API refuses a read
 * the portal's `authentication.modes` / `minTrust` do not allow (401 without a
 * session, 403 when its trust level is too low; see
 * `ContentController::refuseUnlessPermitted()`). This module only offers the
 * door and reports who came through it. Hiding content here would guard
 * nothing, and no code here should be read as if it did.
 */

/**
 * The auth edge's base, derived from the content API base.
 *
 * `/api/content` and `/portal/api` are siblings under the app root, so the
 * edge is found by replacing the last segment pair rather than by hardcoding
 * a Nextcloud path — the same reason `contentApi.js` resolves its own base
 * from runtime configuration.
 *
 * @param {string} apiBase The content API base, no trailing slash.
 * @return {string} The auth edge base.
 */
export function authBaseFrom(apiBase) {
	return String(apiBase || '').replace(/\/api\/content\/?$/, '/portal/api')
}

/**
 * Where the portal bearer lives in the browser.
 *
 * `sessionStorage`, not `localStorage`: a portal session is a visit, not a
 * standing relationship, and a citizen's session on a shared machine should not
 * outlive the tab. It still survives a refresh, which `localStorage` is usually
 * reached for by mistake.
 */
const TOKEN_KEY = 'portaliq.session.token'

/**
 * Adopt a bearer handed back in the URL fragment, and remove it from the URL.
 *
 * THE EDGE HAS ALWAYS REDIRECTED WITH `#token=…` AND NOTHING EVER READ IT. Both
 * the OIDC callback and the Nextcloud sign-in end by sending the browser back
 * with the bearer in the fragment — the fragment precisely because it is never
 * sent to a server and never reaches a log. Without this the round-trip
 * completed, the URL carried a valid token, and the portal still rendered
 * signed-out: a login that looks like a silent failure and is actually an
 * un-collected success.
 *
 * The fragment is stripped once adopted, so the token does not sit in the
 * address bar, in `history`, or in the next screenshot someone pastes into a
 * ticket.
 *
 * @return {string} The adopted token, or the stored one, or ''.
 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-bearer-reaches-the-browser-in-the-fragment-and-leaves-the-address-req-see-003
 */
export function adoptSessionToken() {
	if (typeof window === 'undefined') {
		return ''
	}

	const hash = String(window.location.hash || '')
	const match = hash.match(/[#&]token=([^&]+)/)
	if (match) {
		return takeLinkToken(match[1])
	}

	return tabToken()
}

/**
 * Keep a sign-in link's bearer for this tab and take it off the address bar.
 *
 * @param {string} encoded The bearer as the fragment carries it.
 * @return {string} The bearer.
 */
function takeLinkToken(encoded) {
	const token = decodeURIComponent(encoded)
	// Private mode, or storage disabled: the session then lasts exactly this
	// page view, which is a degraded login rather than a broken one.
	keepTabToken(token)

	const clean = window.location.pathname + window.location.search
	window.history.replaceState(null, '', clean)
	return token
}

/**
 * Keep a bearer in this tab's store; without a store it is kept nowhere.
 *
 * @param {string} token The bearer.
 * @return {void}
 */
function keepTabToken(token) {
	try {
		window.sessionStorage.setItem(TOKEN_KEY, token)
	} catch {
		// No session storage: the caller's bearer lasts this page view.
	}
}

/**
 * The bearer this tab keeps, or ''. A bearer minted for another portal is not
 * adopted: two portals served from one host (`?portal=<slug>`) share this tab's
 * store, and the data calls name no portal, so the server cannot tell the page's
 * portal from the bearer's. The bearer stays stored for its own portal.
 *
 * @return {string} The bearer.
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
 */
function tabToken() {
	let token
	try {
		token = window.sessionStorage.getItem(TOKEN_KEY) || ''
	} catch {
		return ''
	}
	return belongsHere(token) ? token : ''
}

/**
 * Whether a bearer may be used on this page: always, unless both the page and
 * the bearer name a portal and they differ.
 *
 * @param {string} token The bearer.
 * @return {boolean} True when the bearer is not another portal's.
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
 */
function belongsHere(token) {
	const page = pagePortal()
	const bound = tokenPortal(token)
	return page === '' || bound === '' || bound === page
}

/**
 * The portal the page names in its query (`?portal=<slug>`), or ''.
 *
 * @return {string} The slug.
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
 */
function pagePortal() {
	try {
		const value = new URLSearchParams(String(window.location?.search || '')).get(
			'portal',
		)
		return typeof value === 'string' ? value.trim() : ''
	} catch {
		return ''
	}
}

/**
 * The portal a bearer is bound to (its `portal` claim), or '' when it names none
 * or cannot be read. Only read to choose a bearer; the server checks it.
 *
 * @param {string} token The bearer.
 * @return {string} The slug.
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
 */
function tokenPortal(token) {
	const part = String(token).split('.')[1]
	if (!part) {
		return ''
	}
	try {
		const json = atob(part.replace(/-/g, '+').replace(/_/g, '/'))
		const claims = JSON.parse(json)
		return typeof claims?.portal === 'string' ? claims.portal : ''
	} catch {
		return ''
	}
}

/**
 * The one sentence a failed sign-in shows, whatever the reason
 * (signin-integriq-broker-login REQ-BEL-006). The edge sends no reason, so the
 * page cannot tell a prober which check failed.
 */
export const SIGNIN_FAILED_MESSAGE =
	'Inloggen is niet gelukt. Probeer het opnieuw of kies een andere manier.'

/**
 * Whether the edge sent the browser back from a failed sign-in, read from the
 * `#signin=failed` fragment and removed from the URL, like `#token=`.
 *
 * @return {boolean}
 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-a-failed-login-returns-to-the-login-screen-without-a-reason-req-bel-006
 */
export function takeSigninFailed() {
	return takeFragment('#signin=failed')
}

/**
 * Whether the Nextcloud way in sent the browser back because the user has no
 * account on this portal yet, read from the `#signin=no-access` fragment and
 * removed from the URL, like `#signin=failed`.
 *
 * @return {boolean}
 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-a-nextcloud-user-without-portal-access-gets-a-page-not-json-req-pis-obj-007
 */
export function takeSigninNoAccess() {
	return takeFragment('#signin=no-access')
}

/**
 * Both sign-in notices the edge can send back, each read once (REQ-BEL-006,
 * REQ-PIS-OBJ-007), as the site's data keys.
 *
 * @return {{signinFailed: boolean, signinNoAccess: boolean}}
 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-a-nextcloud-user-without-portal-access-gets-a-page-not-json-req-pis-obj-007
 */
export function takeSigninNotices() {
	return {
		signinFailed: takeSigninFailed(),
		signinNoAccess: takeSigninNoAccess(),
	}
}

/**
 * Whether the URL's fragment is exactly this one; it is then removed from
 * the address bar, like `#token=`, so a reload does not show it again.
 *
 * @param {string} fragment The fragment, with its `#`.
 * @return {boolean}
 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-a-failed-login-returns-to-the-login-screen-without-a-reason-req-bel-006
 */
function takeFragment(fragment) {
	if (typeof window === 'undefined') {
		return false
	}

	if (String(window.location.hash || '') !== fragment) {
		return false
	}

	window.history.replaceState(
		null,
		'',
		window.location.pathname + window.location.search,
	)
	return true
}

/**
 * Keep a bearer for this tab: the one a dev login or a refresh minted. An
 * empty value forgets the stored one.
 *
 * @param {string|null} token The bearer.
 * @return {void}
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */
export function storeSessionToken(token) {
	try {
		if (token) {
			window.sessionStorage.setItem(TOKEN_KEY, token)
		} else {
			window.sessionStorage.removeItem(TOKEN_KEY)
		}
	} catch {
		// No storage: the bearer lasts this page view.
	}
}

/**
 * Forget the stored bearer.
 *
 * @return {void}
 */
export function clearSessionToken() {
	try {
		window.sessionStorage.removeItem(TOKEN_KEY)
	} catch {
		// Nothing stored, nothing to forget.
	}
}

/**
 * The current portal session, or null when there is none.
 *
 * A failure to reach the edge is NOT an error the visitor should see: a portal
 * whose auth edge is down must still serve its public content, which is the
 * overwhelming majority of what it serves. So this resolves to null on any
 * problem and the page renders signed-out.
 *
 * @param {string} authBase The auth edge base.
 * @return {Promise<object|null>} The session subject, or null.
 */
export async function fetchSession(authBase) {
	try {
		const response = await fetch(`${authBase}/session`, {
			headers: sessionHeaders(),
			credentials: 'include',
		})
		if (!response.ok) {
			return null
		}

		const body = await response.json()
		// The edge answers `{authenticated: false}` for an anonymous caller
		// rather than a 401, so the flag is what decides — not the status.
		return body && body.authenticated ? body : null
	} catch {
		return null
	}
}

/**
 * The headers of a session read, with this tab's bearer when it has one,
 * and the portal the page names when it names one.
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
 * @return {object} The headers.
 */
function sessionHeaders() {
	const token = adoptSessionToken()
	const headers = { Accept: 'application/json' }
	if (token) {
		headers.Authorization = `Bearer ${token}`
		// Two portals served from one host are told apart only by the page's
		// `?portal=`: name it, so the server refuses another portal's bearer.
		const portal = pagePortal()
		if (portal !== '') {
			headers['X-Portaliq-Portal'] = portal
		}
	}
	return headers
}

/**
 * Rotate this tab's bearer (signin-session-idle-warning-and-sso T06). The
 * site keeps its bearer in sessionStorage; the rotated one replaces it. A
 * refusal (revoked, expired, past the cap) resolves null and changes nothing.
 *
 * @param {string} authBase The auth edge base.
 * @return {Promise<object|null>} The answer (token and session times), or null.
 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T06
 */
export async function refreshSession(authBase) {
	try {
		const token = adoptSessionToken()
		if (!token) {
			return null
		}
		const response = await fetch(
			`${authBase}/session/refresh`,
			rotationRequest(token),
		)
		if (!response.ok) {
			return null
		}
		return keptRotation(await response.json())
	} catch {
		return null
	}
}

/**
 * The request that rotates a bearer.
 *
 * @param {string} token The bearer to rotate.
 * @return {object} The request init.
 */
function rotationRequest(token) {
	return {
		method: 'POST',
		headers: {
			Accept: 'application/json',
			Authorization: `Bearer ${token}`,
		},
		credentials: 'include',
	}
}

/**
 * Keep the rotated bearer for this tab; without storage the page keeps the
 * old bearer until it expires.
 *
 * @param {object|null} body The rotation's answer.
 * @return {object|null} The answer, or null when it carries no bearer.
 */
function keptRotation(body) {
	if (!body || !body.token) {
		return null
	}
	keepTabToken(body.token)
	return body
}

/**
 * The Dutch sign-in labels, for a caller that brings no translator.
 *
 * @param {string} key The English source string.
 * @param {object} [vars] Placeholder values.
 * @return {string} The Dutch label.
 */
function dutchLabel(key, vars = {}) {
	const nl = {
		'Log in with your account': 'Inloggen met uw account',
		'Log in': 'Inloggen',
		'Log in with {provider}': 'Inloggen met {provider}',
		'Send me a sign-in link': 'Stuur mij een inloglink',
		'Log in as {name}': 'Inloggen als {name}',
		'Log in as the example resident': 'Inloggen als voorbeeldinwoner',
		'Example resident': 'Voorbeeldinwoner',
		'Share only the details this form needs.':
			'Deel alleen de gegevens die dit formulier nodig heeft.',
	}
	return (nl[key] || key).replace(/\{(\w+)\}/g, (_, name) =>
		String(vars[name] ?? ''),
	)
}

/**
 * The sign-in routes a portal offers, derived from its declared modes.
 *
 * `public` is not a sign-in route — it is the absence of one. A portal that
 * declares ONLY `public` must show no login affordance at all, and that is the
 * case worth getting right: an inert "Sign in" button on a portal that has no
 * accounts is a support ticket from every visitor who presses it.
 *
 * @param {object} site     The portal record from /api/content/site.
 * @param {object} ways     What the ways in are built from.
 * @param {string} ways.authBase The auth edge base.
 * @param {(key: string, vars?: object) => string} [ways.t] The site translator;
 *        without one the labels are the Dutch the site always showed.
 * @param {string} [ways.exampleResident] The example set whose residents the
 *        one-click demo sign-in offers on this portal (the shell's
 *        `signin.exampleResident`), or ''.
 * @param {Array<{key: string, name: string, card?: object}>} [ways.demoResidents]
 *        The residents of that set (`signin.exampleResidents`). Each gets its
 *        own card marked `demo`, after the portal's own ways in. The
 *        `nextcloud` way stays the account route, with its password reset and
 *        registration links, so a resident who made an account still signs in
 *        with it (demo-sign-in-beside-the-account).
 * @param {boolean} [ways.emailLink] Whether the portal offers the e-mail link (`waysIn.emailLink`).
 * @return {Array<{key: string, mode: string, label: string, card?: object, href: string, demo?: boolean, form?: string}>} The routes.
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#1
 * @spec openspec/specs/example-resident/spec.md#requirement-a-demo-may-sign-in-each-example-resident-with-one-click
 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-the-sign-in-page-leads-to-nextclouds-own-registration-req-ncl-005
 * @spec openspec/changes/archive/2026-11-29-demo-sign-in-beside-the-account/specs/example-resident/spec.md#requirement-a-demo-may-sign-in-each-example-resident-with-one-click
 */
export function signInRoutes(site, ways) {
	const { authBase, t, exampleResident, demoResidents, emailLink } =
		withWayDefaults(ways)
	const modes = modesOf(site)
	const labels = modeLabels(t, emailLink)
	const ctx = { site, authBase, t, exampleResident, ...returnQuery(site) }
	const routes = modes
		.filter((mode) => mode !== 'public' && Object.hasOwn(labels, mode))
		.map((mode) => modeRoute(mode, { ...ctx, label: labels[mode] }))

	// The one-click demo cards (demo-sign-in-beside-the-account): one per
	// example resident, only where the shell offers them and the portal
	// signs residents in with their account, as the route requires.
	if (!offersDemo(exampleResident, modes)) {
		return routes
	}
	return routes.concat(demoRoutes(demoResidents, ctx))
}

/**
 * The ways with their defaults.
 *
 * @param {object} ways The ways `signInRoutes` takes.
 * @return {object} The auth base, translator, example set, residents and e-mail link flag.
 */
function withWayDefaults(ways) {
	const {
		authBase,
		t = dutchLabel,
		exampleResident = '',
		demoResidents = [],
		emailLink = false,
	} = ways
	return { authBase, t, exampleResident, demoResidents, emailLink }
}

/**
 * The modes a portal signs in with.
 *
 * @param {object|null} site The portal record.
 * @return {Array<string>} The modes.
 */
function modesOf(site) {
	const modes = site?.authentication?.modes
	return Array.isArray(modes) ? modes : []
}

/**
 * Whether the one-click demo cards show: an example set, and a portal that
 * signs residents in with their account.
 *
 * @param {unknown} exampleResident The example set.
 * @param {Array<string>} modes The portal's modes.
 * @return {boolean}
 */
function offersDemo(exampleResident, modes) {
	return (
		typeof exampleResident === 'string'
		&& exampleResident !== ''
		&& modes.includes('nextcloud')
	)
}

/**
 * The way in a form's introduction offers beside "continue without signing
 * in" (board FormStart, "Hoe wilt u verdergaan?"): the portal's DigiD route,
 * returning to the page the form is on. Null when the portal does not sign
 * residents in with DigiD, so the introduction offers no choice.
 *
 * @param {object} site The portal record from /api/content/site.
 * @param {object} ways What the ways in are built from, as for signInRoutes.
 * @return {{key: string, mode: string, label: string, href: string}|null} The route, or null.
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
 */
export function formSignInWay(site, ways) {
	return (
		signInRoutes(site, { authBase: ways.authBase, t: ways.t }).find(
			(route) => route.mode === 'digid',
		) || null
	)
}

/**
 * The standard label of each way in. The e-mail link is a form, not a link:
 * only where the auth edge says the switch is on and the portal declares it
 * (sign-in-with-an-email-link).
 *
 * @param {(key: string, vars?: object) => string} t The translator.
 * @param {boolean} emailLink Whether the portal offers the e-mail link.
 * @return {Record<string, string>} The label per mode.
 */
function modeLabels(t, emailLink) {
	const labels = {
		nextcloud: t('Log in with your account'),
		local: t('Log in'),
		oidc: t('Log in'),
		digid: t('Log in with {provider}', { provider: 'DigiD' }),
		eherkenning: t('Log in with {provider}', { provider: 'eHerkenning' }),
		eidas: t('Log in with {provider}', { provider: 'eIDAS' }),
		// Yivi through the broker, sharing only what a form asks (resident-identity-in-forms REQ-RIF-004).
		yivi: t('Log in with {provider}', { provider: 'Yivi' }),
	}
	if (emailLink === true) {
		labels['email-link'] = t('Send me a sign-in link')
	}
	return labels
}

/**
 * The portal slug and the page to come back to, as query parts.
 *
 * THE PORTAL SLUG TRAVELS WITH THE LINK, and leaving it off is not a
 * cosmetic omission. The auth edge falls back to resolving the portal by
 * HOST, and several portals share one host on a development instance, so a
 * sign-in started from portal B arrived at the edge looking like portal A
 * and was refused with `mode_not_offered`. Measured: the button led to a
 * 404 whose body named a mode the visitor's portal does in fact offer.
 *
 * @param {object|null} site The portal record.
 * @return {{slug: string, scope: string, returnTo: string, query: string}} The parts, and both joined.
 */
function returnQuery(site) {
	const slug = String(site?.slug || '')
	const scope = slug ? `portal=${encodeURIComponent(slug)}` : ''
	const returnTo = currentPageReturn()
	return {
		slug,
		scope,
		returnTo,
		query: [scope, returnTo].filter(Boolean).join('&'),
	}
}

/**
 * Come back to the page the visitor was actually on, not the portal root.
 *
 * @return {string} The `returnTo` query part, or ''.
 */
function currentPageReturn() {
	return typeof window !== 'undefined' && window.location
		? `returnTo=${encodeURIComponent(window.location.pathname + window.location.search)}`
		: ''
}

/**
 * A MODE IS NOT A PROVIDER. The auth edge knows the providers digid,
 * eherkenning, eidas and generic. `local` and `oidc` are portal modes that
 * both sign in through the organisation's generic OIDC broker, so a link
 * carrying `provider=oidc` was refused whatever the organisation had
 * configured (#802).
 */
const PROVIDER_OF_MODE = { local: 'generic', oidc: 'generic' }

/**
 * The route of one way in. The card a portal wrote for it
 * (site-chrome-follows-the-design) names who it is for, what it opens, the
 * button's text and a hint; a way in without one keeps the standard label.
 *
 * @param {string} mode The mode.
 * @param {{site: object, authBase: string, slug: string, query: string, label: string}} ctx The portal, the auth edge base, the query and the standard label.
 * @return {object} The route.
 */
function modeRoute(mode, { site, authBase, slug, query, label, t = dutchLabel }) {
	const cards = site?.authentication?.modeLabels || {}
	return {
		key: mode,
		mode,
		label: cards[mode]?.button || label,
		...(cards[mode] ? { card: cards[mode] } : defaultCard(mode, t)),
		// Nextcloud's own reset, reached from the account route's card
		// (password-reset-from-the-sign-in-page REQ-PWR-001).
		...(mode === 'nextcloud' && site?.lostPasswordUrl
			? { lostPasswordUrl: String(site.lostPasswordUrl) }
			: {}),
		// Nextcloud's own registration form, served by the site config only
		// when the portal names a resident group the registration app fills
		// (nextcloud-account-registration REQ-NCL-005). Also on a demo: the
		// one-click cards sit beside this route, they do not replace it.
		// Never on another mode: the e-mail link opens no registration.
		...(mode === 'nextcloud' && site?.registerUrl
			? { registerUrl: String(site.registerUrl) }
			: {}),
		...(mode === 'email-link'
			? { form: 'email-link', authBase, portal: slug }
			: {}),
		href: modeHref(mode, { authBase, query }),
	}
}

/**
 * The card of a way in whose portal wrote none: Yivi says that it shares
 * only what the form needs (resident-identity-in-forms, design "Yivi"); the
 * other ways have no card of their own.
 *
 * @param {string} mode The mode.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {{card?: {text: string}}} The card, or nothing.
 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T05
 */
function defaultCard(mode, t) {
	if (mode !== 'yivi') {
		return {}
	}
	return { card: { text: t('Share only the details this form needs.') } }
}

/**
 * The address a way in starts at: none for the e-mail link's form.
 *
 * @param {string} mode The mode.
 * @param {{authBase: string, query: string}} ctx The auth edge base and the query.
 * @return {string} The address.
 */
function modeHref(mode, { authBase, query }) {
	if (mode === 'email-link') {
		return ''
	}
	if (mode === 'nextcloud') {
		return `${authBase}/session/nextcloud${query ? `?${query}` : ''}`
	}
	return `${authBase}/session/oidc/start?provider=${encodeURIComponent(
		PROVIDER_OF_MODE[mode] || mode,
	)}${query ? `&${query}` : ''}`
}

/**
 * One demo card per example resident. A shell from before there were
 * several names only the set: one card for its first resident.
 *
 * @param {Array<object>|unknown} demoResidents The residents of the example set.
 * @param {{authBase: string, t: (key: string, vars?: object) => string, exampleResident: string, scope: string, returnTo: string}} ctx The auth edge base, the translator, the set and the query parts.
 * @return {Array<object>} The routes.
 */
function demoRoutes(demoResidents, ctx) {
	const residents = Array.isArray(demoResidents)
		? demoResidents.filter((r) => r && typeof r.key === 'string' && r.key)
		: []
	const offered = residents.length ? residents : [{ key: '', name: '' }]
	return offered.map((resident) => demoRoute(resident, ctx))
}

/**
 * The one-click card of one example resident.
 *
 * @param {{key: string, name?: string, card?: object}} resident The resident.
 * @param {{authBase: string, t: (key: string, vars?: object) => string, exampleResident: string, scope: string, returnTo: string}} ctx The auth edge base, the translator, the set and the query parts.
 * @return {object} The route.
 */
function demoRoute(resident, { authBase, t, exampleResident, scope, returnTo }) {
	const name = String(resident.name || '')
	const card = resident.card || {}
	const demoQuery = demoQueryOf(resident, { exampleResident, scope, returnTo })
	return {
		key: `example-resident:${resident.key}`,
		mode: 'example-resident',
		label: demoLabel({ card, name }, t),
		card: demoCard({ card, name }, t),
		demo: true,
		href: `${authBase}/session/example-resident?${demoQuery}`,
	}
}

/**
 * The query of one example resident's session link.
 *
 * @param {{key: string}} resident The resident.
 * @param {{exampleResident: string, scope: string, returnTo: string}} parts The set and the query parts.
 * @return {string} The query.
 */
function demoQueryOf(resident, { exampleResident, scope, returnTo }) {
	return [
		`id=${encodeURIComponent(exampleResident)}`,
		resident.key ? `resident=${encodeURIComponent(resident.key)}` : '',
		scope,
		returnTo,
	]
		.filter(Boolean)
		.join('&')
}

/**
 * The button label of an example resident's card.
 *
 * @param {{card: {button?: string}, name: string}} resident The resident's card and name.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {string} The label.
 */
function demoLabel(resident, t) {
	const name = resident.name
	return (
		resident.card.button
		|| (name
			? t('Log in as {name}', { name })
			: t('Log in as the example resident'))
	)
}

/**
 * The title and text of an example resident's card.
 *
 * @param {{card: {title?: string, text?: string}, name: string}} resident The resident's card and name.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {object} The card.
 */
function demoCard(resident, t) {
	const card = resident.card
	return {
		title: card.title || resident.name || t('Example resident'),
		...(card.text ? { text: card.text } : {}),
	}
}
