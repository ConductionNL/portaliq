<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The NL Design System Link, placeable on a page (design D1 row 53).

	It renders Utrecht's own class structure and imports that component's CSS
	package, so a portal's own tokens style it: the widget owns no colour of
	its own.

	An address that is not one is NOT rendered as a link. An author who leaves
	the field empty, or types something the browser would resolve against this
	origin as a path they did not mean, reads their own text as plain text
	rather than a link that goes somewhere surprising.
-->
<template>
	<a
		v-if="safeHref"
		class="utrecht-link"
		:class="{ 'nl-link--chevron': chevron }"
		:href="safeHref"
		:target="external ? '_blank' : null"
		:rel="external ? 'noopener noreferrer' : null"
		data-testid="nl-link">
		<svg
			v-if="chevron"
			class="nl-link__chevron"
			viewBox="0 0 24 24"
			aria-hidden="true">
			<path d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" />
		</svg>
		{{ text }}
	</a>
	<span v-else class="utrecht-paragraph" data-testid="nl-link-plain">{{
		text
	}}</span>
</template>

<script>
import '@utrecht/link-css/dist/index.css'

/**
 * The schemes a placed link may use. A `javascript:` or `data:` address is
 * refused here rather than sanitised, because an author has no reason to
 * write one and a visitor has every reason not to follow one.
 *
 * @type {Array<string>}
 */
const SCHEMES = ['http:', 'https:', 'mailto:', 'tel:']

export default {
	name: 'NlLink',

	props: {
		/** The text the visitor reads. */
		label: { type: String, default: '' },
		/** Where it goes: an absolute address, or a path inside this site. */
		href: { type: String, default: '' },
		/** A small chevron before the text (board kvk/PtStart's "Lees meer" link). */
		chevron: { type: Boolean, default: false },
	},

	computed: {
		/**
		 * @return {string} The text, or the address when no text was given.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		text() {
			const label = String(this.label || '').trim()
			return label === '' ? String(this.href || '').trim() : label
		},

		/**
		 * @return {string} The address to link to, or '' when there is none to trust.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		safeHref() {
			const href = String(this.href || '').trim()
			if (href === '') {
				return ''
			}

			// A path inside this site is kept as written: it is resolved by the
			// browser against this origin, which is where the author meant it.
			if (href.startsWith('/') && !href.startsWith('//')) {
				return href
			}

			try {
				return SCHEMES.includes(new URL(href).protocol) ? href : ''
			} catch {
				return ''
			}
		},

		/**
		 * @return {boolean} Whether it leaves this site.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		external() {
			return this.safeHref !== '' && !this.safeHref.startsWith('/')
		},
	},
}
</script>

<style scoped>
/* A chevron before the text, in the link's own colour (board kvk/PtStart). */
.nl-link--chevron {
	display: inline-flex;
	align-items: center;
	gap: 6px;
}

.nl-link__chevron {
	flex: none;
	inline-size: 16px;
	block-size: 16px;
	fill: currentcolor;
}
</style>
