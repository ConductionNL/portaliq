/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * What a block may be handed from page data, and what it may not.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
 */

/**
 * Keys that would let authored content style itself.
 *
 * Both are Vue fallthrough attributes: no block declares them as a prop, so
 * spreading authored data into a component hands them to its root element.
 * They reached nothing on the reference branch only because the blocks there
 * had fragment roots (a485fad), which stops holding the day a block grows a
 * single root.
 *
 * @type {Array<string>}
 */
export const STYLING_KEYS = ['style', 'class']

/**
 * A block's authored props with every styling key removed.
 *
 * @param {object} props The authored props.
 * @return {object} The props without `style` and `class`.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
 */
export function withoutStyling(props) {
	const safe = {}
	for (const [key, value] of Object.entries(props || {})) {
		if (STYLING_KEYS.includes(key) === false) {
			safe[key] = value
		}
	}

	return safe
}

/**
 * Whether a visitor can follow a destination: an in-site route or a web, mail
 * or phone address. The same rule the content API applies to footer links.
 *
 * @param {string} href The destination.
 * @return {boolean} True when it may be rendered as a link.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-hero-must-cap-its-calls-to-action-and-keep-one-outline-entry-req-ptb-006
 */
export function followable(href) {
	return /^(\/(?!\/)|https?:\/\/|mailto:|tel:)/i.test(String(href || ''))
}

/**
 * The hero's calls to action that render: each with a label and a followable
 * destination, the first two only.
 *
 * @param {Array} actions The authored actions.
 * @return {Array} `{label, href, style?, chevron?}` entries, two at most.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-hero-must-cap-its-calls-to-action-and-keep-one-outline-entry-req-ptb-006
 * @spec openspec/changes/archive/2026-11-29-site-home-follows-the-school-boards/specs/site-look/spec.md#requirement-a-hero-action-may-be-a-text-link-or-carry-a-chevron
 */
export function heroActions(actions) {
	return (Array.isArray(actions) ? actions : [])
		.filter(
			(action) =>
				action
				&& String(action.label || '').trim() !== ''
				&& followable(action.href),
		)
		.map((action) => ({
			label: String(action.label),
			href: String(action.href),
			// An underlined text link instead of a button, and a chevron after
			// a button's label (boards Home, site-home-follows-the-school-boards).
			...(action.style === 'link' ? { style: 'link' } : {}),
			...(action.chevron === true ? { chevron: true } : {}),
		}))
		.slice(0, 2)
}

/**
 * The hero's popular links that render ("Veel gezocht"): each with a label
 * and a followable destination, six at most.
 *
 * @param {Array} links The authored links.
 * @return {Array} `{label, href}` entries, six at most.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-hero-may-draw-its-search-plain-with-popular-links
 */
export function heroPopularLinks(links) {
	return (Array.isArray(links) ? links : [])
		.filter(
			(link) =>
				link
				&& String(link.label || '').trim() !== ''
				&& followable(link.href),
		)
		.map((link) => ({ label: String(link.label), href: String(link.href) }))
		.slice(0, 6)
}

/**
 * The blocks a hero may stack under its lead (board rijkshuisstijl/PtStart):
 * the sign-in, a line of text, a link list and a button link. Never a band,
 * never a block that reads data of its own.
 */
export const HERO_INNER_BLOCKS = Object.freeze([
	'nlSignIn',
	'nlParagraph',
	'nlLinkList',
	'nlButtonLink',
])

/**
 * The blocks a hero stacks under its lead that render: an allowed key with
 * props that are an object, six at most, in the authored order.
 *
 * @param {Array} blocks The authored `{widgetKey, props}` entries.
 * @return {Array<{widgetKey: string, props: object}>} The blocks.
 *
 * @spec openspec/specs/site-look/spec.md#requirement-a-hero-may-stand-centred-with-a-notice-and-the-sign-in
 */
export function heroInnerBlocks(blocks) {
	return (Array.isArray(blocks) ? blocks : [])
		.filter((block) => block && HERO_INNER_BLOCKS.includes(block.widgetKey))
		.map((block) => ({
			widgetKey: block.widgetKey,
			props:
				block.props
				&& typeof block.props === 'object'
				&& !Array.isArray(block.props)
					? block.props
					: {},
		}))
		.slice(0, 6)
}

/**
 * The notice a hero draws above its heading: a lead or a text, with a link
 * only when it has a label and a followable destination; else null.
 *
 * @param {object} notice The authored `{lead, text, linkLabel, linkHref}`.
 * @return {{lead: string, text: string, linkLabel: string, linkHref: string}|null} The notice.
 *
 * @spec openspec/specs/site-look/spec.md#requirement-a-hero-may-stand-centred-with-a-notice-and-the-sign-in
 */
export function heroNotice(notice) {
	if (!isPlainObject(notice)) {
		return null
	}
	const lead = trimmedText(notice.lead)
	const text = trimmedText(notice.text)
	if (lead === '' && text === '') {
		return null
	}
	return { lead, text, ...noticeLink(notice) }
}

/**
 * Whether a value is a non-null, non-array object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a plain object.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * A value as trimmed text, '' when it is missing.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function trimmedText(value) {
	return String(value ?? '').trim()
}

/**
 * The notice's link, kept only with a label and a followable destination.
 *
 * @param {object} notice The authored notice.
 * @return {{linkLabel: string, linkHref: string}} The link, or empty strings.
 */
function noticeLink(notice) {
	const linkLabel = trimmedText(notice.linkLabel)
	const linkHref = trimmedText(notice.linkHref)
	const linked = linkLabel !== '' && followable(linkHref)
	return {
		linkLabel: linked ? linkLabel : '',
		linkHref: linked ? linkHref : '',
	}
}

/**
 * A hero's props with the portal's hero image when the block sets none of
 * its own (portal-identity-from-the-admin REQ-PIA-002). The block's own
 * image always wins.
 *
 * @param {object} props The hero's authored props.
 * @param {string} heroImage The portal's resolved hero image address, or ''.
 * @return {object} The props to render.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
 */
export function heroWithPortalImage(props, heroImage) {
	const own =
		typeof props?.backgroundImage === 'string'
			? props.backgroundImage.trim()
			: ''
	if (own !== '' || typeof heroImage !== 'string' || heroImage === '') {
		return props
	}
	return { ...props, backgroundImage: heroImage }
}

/**
 * The language switch's props: the PORTAL's languages after the authored
 * props, so a placement can rename the landmark but cannot add a language
 * (design D1 row 52). Without them the switch keeps its empty default and
 * never renders.
 *
 * @param {object} props The switch's authored props.
 * @param {object|null|undefined} languages The portal's `{ locales, current }`.
 * @return {object} The props to render.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
 */
export function languageNavProps(props, languages) {
	const portal = languages || {}
	return {
		...props,
		locales: Array.isArray(portal.locales) ? portal.locales : [],
		current: portal.current || '',
	}
}

/**
 * Whether a placement is a language choice that also offers the Weergave
 * choice (board conduction/PtAccount): only then does the grid hand it the
 * shell's signed-in data, to read and store the person's own scheme.
 *
 * @param {object} widget The placement.
 * @return {boolean}
 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
 */
export function choosesScheme(widget) {
	return (
		Boolean(widget)
		&& widget.widgetKey === 'nlLanguageNav'
		&& widget.props?.showScheme === true
	)
}

/**
 * Whether the grid hands a placement the shell's signed-in data: a link
 * list that counts a collection, a heading said from the visitor's own rows,
 * or a language choice that offers the Weergave choice.
 *
 * @param {object} widget The placement.
 * @return {boolean}
 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
 */
export function handsMijn(widget) {
	return (
		countsLinks(widget)
		|| statesHeading(widget)
		|| choosesScheme(widget)
		|| prefillsForm(widget)
	)
}

/**
 * Whether a placement is a contact form that writes a field from the
 * visitor's own row (`prefill`): only then does the grid hand it the shell's
 * signed-in data, so no other form ever reads it.
 *
 * @param {object} widget The placement.
 * @return {boolean}
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function prefillsForm(widget) {
	const wish = widget?.props?.prefill
	return (
		widget?.widgetKey === 'contactForm'
		&& Boolean(wish)
		&& typeof wish === 'object'
		&& !Array.isArray(wish)
	)
}

/**
 * Whether a placement is a link list with a link that counts a collection
 * (board conduction/PtDocuments, "Mappen"): only then does the grid hand it
 * the shell's signed-in data, so no other link list ever reads it.
 *
 * @param {object} widget The placement.
 * @return {boolean}
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007
 */
export function countsLinks(widget) {
	if (!widget || widget.widgetKey !== 'nlLinkList') {
		return false
	}
	const links = Array.isArray(widget.props?.links) ? widget.props.links : []
	return links.some((link) => Boolean(link) && Boolean(link.count))
}

/**
 * Whether a placement is a heading or paragraph said from the visitor's own
 * rows (board conduction/PtInvoices): only then does the grid hand it the
 * shell's signed-in data, so no other text widget ever reads it.
 *
 * @param {object} widget The placement.
 * @return {boolean}
 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-heading-may-be-said-from-the-visitors-own-rows
 */
export function statesHeading(widget) {
	return (
		Boolean(widget)
		&& ['nlHeading', 'nlParagraph'].includes(widget.widgetKey)
		&& Boolean(widget.props?.state)
		&& typeof widget.props.state === 'object'
	)
}
