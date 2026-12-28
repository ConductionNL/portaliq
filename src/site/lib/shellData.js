/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

import { hrefForLocale } from './languageNav.js'

/**
 * The shell blocks' data, derived from the portal's public record and menus.
 *
 * Pure functions, so the site renderer and any editor canvas derive the same
 * header and footer from the same record, and a test can pin each rule
 * without mounting anything.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
 */

/**
 * The header shapes a portal may choose. The first is the default.
 *
 * @type {Array<string>}
 */
export const HEADER_VARIANTS = ['double', 'single', 'emblem']

/**
 * The header variant to render: the portal's choice, or `double`. While someone
 * is signed in, the portal's `signedInHeaderVariant` wins when it names one
 * (board commonground/PtTickets: the own-area menu in a bar under the name).
 *
 * @param {object} site The public site record.
 * @param {boolean} signedIn Whether a client or resident is signed in.
 * @return {string} `double`, `single` or `emblem`.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
 */
export function headerVariantOf(site, signedIn = false) {
	const own = signedIn ? knownVariant(site?.signedInHeaderVariant) : ''
	return own || knownVariant(site?.headerVariant) || HEADER_VARIANTS[0]
}

/**
 * The value when it names a header shape, else ''.
 *
 * @param {string|undefined} value The stored value.
 * @return {string} The shape, or ''.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-may-give-its-header-another-shape-while-signed-in
 */
function knownVariant(value) {
	return HEADER_VARIANTS.includes(value) ? value : ''
}

/**
 * The menus shown in the header: position 0.
 *
 * @param {Array} menus The portal's menus.
 * @return {Array} The header menus.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-content-api-must-be-sufficient-without-the-built-in-renderer
 */
export function headerMenusOf(menus) {
	return (menus || []).filter((menu) => (menu.position || 0) === 0)
}

/**
 * Whether a link names a page of this site (`/afval`), not another site
 * (`https://...`, `//host`) or a mail or phone address.
 *
 * @param {string} link The authored link.
 * @return {boolean} True for a path on this site.
 *
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-menu-link-to-a-site-page-carries-the-sites-own-address
 */
export function isSiteRoute(link) {
	return /^\/(?!\/)/.test(String(link || ''))
}

/**
 * The href of an authored link: a site route in the site's own addressing,
 * so it opens where the site is served under the app path as well as on a
 * portal domain; anything else as it is.
 *
 * @param {string} link The authored link.
 * @param {function(string): string|null} addressOf A route to the address that opens it.
 * @param {string} [here] The address on screen, for a language link (`?lang=en`).
 * @return {string} The href.
 *
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-menu-link-to-a-site-page-carries-the-sites-own-address
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-block-link-to-a-site-page-carries-the-sites-own-address
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-menu-link-may-switch-the-page-to-another-language
 */
export function linkAddress(link, addressOf, here = globalThis.location?.href) {
	const language = languageOfLink(link)
	if (language !== '' && isAddress(here)) {
		return hrefForLocale(here, language)
	}

	return siteHref(link, addressOf)
}

/**
 * Whether a value is a non-empty string.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-empty string.
 */
function isAddress(value) {
	return typeof value === 'string' && value !== ''
}

/**
 * The link in the site's own addressing when it is a site route, else as it is.
 *
 * @param {string} link The authored link.
 * @param {function(string): string|null} addressOf A route to the address that opens it.
 * @return {string} The href.
 */
function siteHref(link, addressOf) {
	return typeof addressOf === 'function' && isSiteRoute(link)
		? addressOf(link)
		: link
}

/**
 * The language a link switches to, when the link is only that: `?lang=en`.
 *
 * A footer's "English" is authored as `?lang=en`. Followed as it is, the
 * browser would replace the whole query and drop the portal and the page;
 * as a language link it opens the same page in that language instead.
 *
 * @param {string} link The authored link.
 * @return {string} The language tag, or '' for any other link.
 *
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-menu-link-may-switch-the-page-to-another-language
 */
export function languageOfLink(link) {
	const match = /^\?lang=([a-z]{2,3}(?:-[a-z0-9]{2,8})?)$/i.exec(
		String(link || ''),
	)
	return match ? match[1].toLowerCase() : ''
}

/**
 * The menus with each item's `href` written in the site's own addressing, so
 * a menu works where the site is served under the app path as well as on a
 * portal domain. The item's `link` stays the route a click moves to; an item
 * that already carries an `href`, or links elsewhere, is left as it is.
 *
 * @param {Array} menus The menus.
 * @param {function(string): string} addressOf A route to the address that opens it.
 * @return {Array} New menus; the input is not changed.
 *
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-menu-link-to-a-site-page-carries-the-sites-own-address
 */
export function menusWithAddresses(menus, addressOf) {
	const withAddress = (item) => {
		const out = { ...item }
		if (!out.href && isSiteRoute(out.link)) {
			out.href = addressOf(out.link)
		}
		if (Array.isArray(item.items)) {
			out.items = item.items.map(withAddress)
		}
		return out
	}

	return (menus || []).map((menu) => ({
		...menu,
		items: (menu.items || []).map(withAddress),
	}))
}

/**
 * The legal strip's menu: the highest position of 2 or more, or null.
 *
 * Position is a contract: 0 is the header, every other menu a footer
 * column. Only when the portal has two or more footer menus does the one
 * with the highest position, at 2 or above, become the legal strip; a
 * portal with one footer menu keeps it as a column (REQ-CRG-007).
 *
 * @param {Array} menus The portal's menus.
 * @return {object|null} The legal strip's menu.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-content-api-must-be-sufficient-without-the-built-in-renderer
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-header-footer-and-legal-menus-follow-one-position-field-req-crg-007
 */
export function subFooterMenuOf(menus) {
	const footer = (menus || []).filter((menu) => (menu.position || 0) !== 0)
	if (footer.length < 2) {
		return null
	}
	const strip = footer.filter((menu) => (menu.position || 0) >= 2)
	if (strip.length === 0) {
		return null
	}

	return strip.reduce((highest, menu) =>
		(menu.position || 0) > (highest.position || 0) ? menu : highest,
	)
}

/**
 * The footer's link columns: every menu the header and the strip do not claim.
 *
 * @param {Array} menus The portal's menus.
 * @return {Array} The footer column menus.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-content-api-must-be-sufficient-without-the-built-in-renderer
 */
export function footerMenusOf(menus) {
	const strip = subFooterMenuOf(menus)
	return (menus || []).filter(
		(menu) => (menu.position || 0) !== 0 && menu !== strip,
	)
}

/**
 * The footer's authored content, always in the same shape.
 *
 * The content API already dropped entries without a label or a destination;
 * this only guarantees the lists exist, so a portal that never set a footer
 * renders without a guard per list.
 *
 * @param {object} site The public site record.
 * @return {object} `{description, colophon, socials, legalLinks, badges, cta, contact, ground?, brandColumn?, layout?}`;
 *   `cta` is `{label, href}` or null, `contact` is `{title, lines}` or null; `ground: 'light'`,
 *   `brandColumn: false` and `layout: 'bar'` only when the portal set them.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-stand-its-footer-on-a-light-ground-with-only-its-menu-columns
 */
export function footerContentOf(site) {
	const footer = (site && site.footer) || {}

	return {
		description: String(footer.description || ''),
		colophon: String(footer.colophon || ''),
		socials: listOf(footer.socials),
		legalLinks: listOf(footer.legalLinks),
		badges: listOf(footer.badges),
		cta: footerCta(footer.cta),
		contact: footerContact(footer.contact),
		// Only a footer that changes its look says so: the shape of every
		// other footer stays as it was.
		...(footer.ground === 'light' ? { ground: 'light' } : {}),
		...(footer.brandColumn === false ? { brandColumn: false } : {}),
		...(footer.layout === 'bar' ? { layout: 'bar' } : {}),
	}
}

/**
 * A value when it is a list, else an empty list.
 *
 * @param {unknown} value The value.
 * @return {Array} The list.
 */
function listOf(value) {
	return Array.isArray(value) ? value : []
}

/**
 * The footer's call to action, only with both its label and its address.
 *
 * @param {object|undefined} cta The authored call to action.
 * @return {object|null} It, or null.
 */
function footerCta(cta) {
	return cta && cta.label && cta.href ? cta : null
}

/**
 * The footer's contact block, only with at least one line.
 *
 * @param {object|undefined} contact The authored contact block.
 * @return {{title: string, lines: Array}|null} The block, or null.
 */
function footerContact(contact) {
	if (!contact || listOf(contact.lines).length === 0) {
		return null
	}
	return { title: String(contact.title || ''), lines: contact.lines }
}

/**
 * The legal strip's links: the portal's own, else the strip menu's items.
 *
 * A new field must not empty an existing footer, so the strip menu stays the
 * source until a portal names its legal links.
 *
 * @param {object} site  The public site record.
 * @param {Array}  menus The portal's menus.
 * @return {Array} `{label, href}` entries.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
 */
export function legalLinksOf(site, menus) {
	const authored = footerContentOf(site).legalLinks
	if (authored.length > 0) {
		return authored.map((item) => ({
			label: String(item.label || ''),
			href: String(item.href || ''),
		}))
	}

	const strip = subFooterMenuOf(menus)
	return ((strip && strip.items) || []).map((item) => ({
		label: String(item.name || ''),
		href: String(item.link || ''),
	}))
}

/**
 * Where to send a visitor without an account, or null.
 *
 * A destination the portal declares, never derived from the sign-in modes: a
 * register control that leads nowhere is worse than none.
 *
 * @param {object} site The public site record.
 * @return {object|null} `{href, label}` with an empty label meaning the block's default.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
 */
export function registerRouteOf(site) {
	const auth = (site && site.authentication) || {}
	const href = String(auth.register || '').trim()
	if (href === '') {
		return null
	}

	return { href, label: String(auth.registerLabel || '') }
}

/**
 * The header's search box: shown only when the portal switched it on, with
 * its hint and the page that shows the results (`/zoeken` unless the portal
 * names another page of its own).
 *
 * @param {object} site The public site record.
 * @return {{enabled: boolean, label: string, placeholder: string, route: string}} The box.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
 */
export function headerSearchOf(site) {
	const search = (site && site.headerSearch) || {}
	const route = String(search.route || '')
	return {
		enabled: search.enabled === true,
		label: String(search.label || ''),
		placeholder: String(search.placeholder || ''),
		// Suggestions while typing, unless the portal switches them off
		// (search-suggestions-while-typing).
		suggest: search.suggest !== false,
		route: /^\/(?!\/)/.test(route) ? route : '/zoeken',
	}
}

/**
 * The words the header menu uses for a route, or '' when the menu does not
 * name it. A breadcrumb then reads "Home › Afval" like the menu, not the
 * page's full title (site-matches-the-zuiddrecht-boards, board Kop).
 *
 * @param {Array} menus The portal's menus.
 * @param {string} route The route.
 * @return {string} The menu item's name, or ''.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-breadcrumb-reads-like-the-menu
 */
export function menuLabelFor(menus, route) {
	const wanted = String(route || '').replace(/\/+$/, '') || '/'
	return menuItemLabel(
		headerMenusOf(menus).flatMap((menu) => menu.items || []),
		wanted,
	)
}

/**
 * The name of the first menu item, at any depth, that links to a route.
 *
 * @param {Array<object>|undefined} items The menu items.
 * @param {string} wanted The route, without a trailing slash.
 * @return {string} The name, or ''.
 */
function menuItemLabel(items, wanted) {
	for (const item of items || []) {
		const label =
			ownLabel(item, wanted) || menuItemLabel(childrenOf(item), wanted)
		if (label !== '') {
			return label
		}
	}
	return ''
}

/**
 * The items below a menu item.
 *
 * @param {object|null} item The menu item.
 * @return {Array<object>|undefined} The children, if any.
 */
function childrenOf(item) {
	return item?.children || item?.items
}

/**
 * A menu item's own name when it links to the route and has one, else ''.
 *
 * @param {object|null} item The menu item.
 * @param {string} wanted The route, without a trailing slash.
 * @return {string} The name, or ''.
 */
function ownLabel(item, wanted) {
	const link = String(item?.link || '').replace(/\/+$/, '') || '/'
	const name = String(item?.name || '').trim()
	return link === wanted ? name : ''
}

/**
 * The portal's footer in the page language: `translations[locale]`, else
 * that of its language (`en` for `en-GB`), else the site's own. The content
 * API already wrote each language over the site's own footer.
 *
 * @param {object|null|undefined} footer The public site's `footer`.
 * @param {string} [locale] The page language.
 * @return {object} The footer of that language.
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-may-speak-each-language-of-the-site
 */
export function footerIn(footer, locale) {
	const own = objectOr(footer)
	const all = objectOr(own.translations)
	const lang = String(locale || '')
	const block = all[lang] || all[lang.split('-')[0]]
	if (!block || typeof block !== 'object') {
		return own
	}
	return { ...footerLook(own), ...block }
}

/**
 * The value when it is a non-null object, else an empty object.
 *
 * @param {unknown} value The value.
 * @return {object} The object.
 */
function objectOr(value) {
	return value && typeof value === 'object' ? value : {}
}

/**
 * How the footer stands on the page, the same in every language.
 *
 * @param {object} own The site's own footer.
 * @return {object} The look keys it carries.
 */
function footerLook(own) {
	const look = {}
	for (const key of ['ground', 'brandColumn', 'layout']) {
		if (key in own) {
			look[key] = own[key]
		}
	}
	return look
}

/**
 * The links of a footer drawn as one row: every menu's items in order, then
 * each legal link whose address no menu already carries.
 *
 * @param {Array<object>} menus      The footer menus, `{title, items: [{name, link}]}`.
 * @param {Array<object>} legalLinks `{label, href}` legal links.
 * @return {Array<{label: string, href: string}>} The links, without one that names nothing or leads nowhere.
 *
 * @spec openspec/changes/conduction-portal-footer-bar/specs/site-chrome/spec.md#requirement-a-portal-may-draw-its-footer-as-one-light-row
 */
export function footerBarLinks(menus, legalLinks) {
	const links = []
	const seen = new Set()
	const add = (label, href) => {
		const link = footerLink(label, href)
		if (link && !seen.has(link.href)) {
			seen.add(link.href)
			links.push(link)
		}
	}
	for (const menu of arrayOr(menus)) {
		for (const item of arrayOr(menu?.items)) {
			add(item?.name, item?.link)
		}
	}
	for (const link of arrayOr(legalLinks)) {
		add(link?.label, link?.href)
	}
	return links
}

/**
 * The value when it is an array, else an empty array.
 *
 * @param {unknown} value The value.
 * @return {Array} The array.
 */
function arrayOr(value) {
	return Array.isArray(value) ? value : []
}

/**
 * A footer link with trimmed words, or null when it names nothing or leads nowhere.
 *
 * @param {unknown} label The link's name.
 * @param {unknown} href The link's address.
 * @return {{label: string, href: string}|null} The link.
 */
function footerLink(label, href) {
	const text = String(label || '').trim()
	const address = String(href || '').trim()
	return text === '' || address === '' ? null : { label: text, href: address }
}
