<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!-- eslint-disable vue/no-v-html -->
	<!--
		The rule is correct in general and suppressed deliberately here: the
		HTML comes from `cnRenderMarkdown`, the shared library helper, which
		sanitises. Suppressing it is only defensible because the claim is
		TESTED rather than asserted — tests/e2e/site-security.spec.ts (S9)
		renders a page carrying a script tag, a `javascript:` href and an
		`onerror` attribute and asserts on the RENDERED DOM that none survives,
		while the surrounding prose does. That test has been observed failing
		with the sanitiser bypassed.
	-->
	<div class="pq-markdown" v-html="html" />
	<!-- eslint-enable vue/no-v-html -->
</template>

<script>
import { shallowRef } from 'vue'
import { runtimeConfig } from '../lib/contentApi.js'
import { isSiteRoute } from '../lib/shellData.js'
import { addressOfRoute } from '../lib/siteAddress.js'

/**
 * @typedef {(source: string) => string} MarkdownRenderer
 */

/**
 * The markdown renderer, once its chunk has arrived; null until then.
 *
 * Shared by every block on the page, so the chunk is fetched once and each
 * block re-renders the moment it lands.
 *
 * @type {import('vue').ShallowRef<MarkdownRenderer|null>}
 */
const renderer = shallowRef(null)

/** @type {Promise<MarkdownRenderer>|null} */
let pending = null

/**
 * Fetch the markdown renderer (marked and DOMPurify) as its own chunk.
 *
 * THE RENDERER IS NOT IN THE ENTRY (portal-theme-blocks-and-contributed-pages
 * task 1). marked and DOMPurify are about a seventh of the visitor's first
 * download, and every page that shows markdown first fetches that markdown
 * from the content API. The first block that has markdown starts this load,
 * so a page without markdown never downloads the chunk; the price is one
 * chunk fetch after the content on a markdown page. Calling it again returns
 * the same promise.
 *
 * @return {Promise<MarkdownRenderer>} The renderer, `cnRenderMarkdown`.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/tasks.md#task-1-stop-shipping-the-design-systems-css-twice
 */
export function loadMarkdownRenderer() {
	if (pending === null) {
		// The module itself, not the package index: the index carries
		// components with side effects, which would all follow into the chunk.
		pending = import(
			/* webpackChunkName: "markdown" */
			'@conduction/nextcloud-vue/dist/esm/composables/cnRenderMarkdown.js'
		)
			.then((module) => {
				renderer.value = module.cnRenderMarkdown
				return module.cnRenderMarkdown
			})
			.catch((error) => {
				// A failed chunk load may succeed on the next block's attempt.
				pending = null
				throw error
			})
	}
	return pending
}

/**
 * The design system's class for each element markdown renders bare.
 *
 * @type {Record<string, string>}
 */
const DESIGN_SYSTEM_CLASSES = {
	H1: 'utrecht-heading-1',
	H2: 'utrecht-heading-2',
	H3: 'utrecht-heading-3',
	H4: 'utrecht-heading-4',
	H5: 'utrecht-heading-5',
	H6: 'utrecht-heading-6',
	P: 'utrecht-paragraph',
	A: 'utrecht-link',
	UL: 'utrecht-unordered-list',
	OL: 'utrecht-ordered-list',
	BLOCKQUOTE: 'utrecht-blockquote',
	// site-nlds-widget-palette T6: the inline marks and the blocks
	// an author writes in markdown but had no class for, so a
	// portal's own tokens style them like everything else. The
	// list is the design system's own: LI carries no class,
	// because the list element styles its items.
	STRONG: 'utrecht-strong',
	EM: 'utrecht-em',
	SUB: 'utrecht-sub',
	SUP: 'utrecht-sup',
	MARK: 'utrecht-mark',
	CODE: 'utrecht-code',
	PRE: 'utrecht-code-block',
	HR: 'utrecht-separator',
	IMG: 'utrecht-img',
	// portal-theme-application Task 2: a markdown table rendered bare, so the
	// design system's table styles never reached it. The parts carry the
	// same classes the collection table uses.
	TABLE: 'utrecht-table',
	CAPTION: 'utrecht-table__caption',
	THEAD: 'utrecht-table__header',
	TBODY: 'utrecht-table__body',
	TFOOT: 'utrecht-table__footer',
	TR: 'utrecht-table__row',
	TH: 'utrecht-table__header-cell',
	TD: 'utrecht-table__cell',
}

/**
 * Give each element the class when it has none, so authored HTML that already
 * carries design-system classes is left alone.
 *
 * @param {Iterable<Element>} elements The elements of one tag.
 * @param {string} className The design system's class for them.
 * @return {void}
 */
function addMissingClass(elements, className) {
	for (const el of elements) {
		if (el.className === '') {
			el.className = className
		}
	}
}

/**
 * Renders markdown through the SHARED library helper.
 *
 * `cnRenderMarkdown` is the same path `CnWikiPage` uses, so a page rendered
 * here and the same page rendered by the library agree. A second markdown
 * renderer in this app would be one more thing to keep in step, and the two
 * would diverge quietly — a heading that renders differently is not something
 * anyone reports as a bug.
 *
 * SANITISATION. This is a PUBLIC origin, so markdown is untrusted input in a
 * way it is not behind a Nextcloud login. The e2e suite asserts on the
 * RENDERED DOM that a script tag and a `javascript:` href do not survive —
 * asserting that a sanitiser is configured proves only that it is configured.
 */
export default {
	name: 'MarkdownBlock',

	props: {
		/** Markdown source. */
		source: {
			type: String,
			default: '',
		},
	},

	computed: {
		/**
		 * @return {string} The rendered HTML; empty until the renderer has arrived.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-markdown-must-not-execute-at-a-public-origin
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/tasks.md#task-1-stop-shipping-the-design-systems-css-twice
		 */
		html() {
			const render = renderer.value
			if (!this.source || render === null) {
				return ''
			}

			return this.withSiteAddresses(
				this.withDesignSystemClasses(render(this.source)),
			)
		},
	},

	watch: {
		/**
		 * A block placed empty in the editor gets its markdown later.
		 *
		 * @return {void}
		 */
		source() {
			this.askForRenderer()
		},
	},

	/**
	 * Ask for the renderer when a block with markdown appears; boot has
	 * usually started it already.
	 *
	 * @return {void}
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/tasks.md#task-1-stop-shipping-the-design-systems-css-twice
	 */
	created() {
		this.askForRenderer()
	},

	/**
	 * A server render (the tests render this way) waits for the renderer, so
	 * the HTML it returns holds the markdown.
	 *
	 * @return {Promise<MarkdownRenderer>|undefined} The renderer's load.
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/tasks.md#task-1-stop-shipping-the-design-systems-css-twice
	 */
	serverPrefetch() {
		return this.source ? loadMarkdownRenderer() : undefined
	},

	methods: {
		/**
		 * Fetch the renderer once this block has markdown and nobody has yet.
		 *
		 * @return {void}
		 */
		askForRenderer() {
			if (
				this.source
				&& renderer.value === null
				&& typeof window !== 'undefined'
			) {
				loadMarkdownRenderer().catch(() => {})
			}
		},

		/**
		 * Tag rendered markdown with the design system's typography classes.
		 *
		 * MARKDOWN EMITS BARE ELEMENTS. `## Onderwerpen` becomes `<h2>` with no
		 * class, and the NL Design System styles `\u002eutrecht-heading-2`, not `h2`.
		 * So the tokens were right, the stylesheet was loaded, and the heading
		 * still rendered in the document's fallback: measured against the
		 * reference, Roboto 24px rgb(0, 56, 101) where the design says Avenir
		 * 32px rgb(26, 26, 26). Nothing was missing except the class.
		 *
		 * Applied AFTER sanitisation, never before — this runs on the sanitiser's
		 * output and only ever ADDS a class attribute to elements that are
		 * already in the tree. It cannot reintroduce anything the sanitiser
		 * removed.
		 *
		 * A class is added only where one is absent, so authored HTML that
		 * already carries design-system classes is left alone.
		 *
		 * @param {string} html Sanitised HTML.
		 * @return {string} The same HTML, with typography classes applied.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portals-theme-must-change-what-a-visitor-sees
		 * @spec openspec/changes/archive/2026-11-25-portal-theme-application/specs/portaliq-cms/spec.md#requirement-markup-must-carry-nl-design-component-classes
		 */
		withDesignSystemClasses(html) {
			const body = new DOMParser().parseFromString(html, 'text/html').body

			for (const [tag, className] of Object.entries(DESIGN_SYSTEM_CLASSES)) {
				addMissingClass(body.querySelectorAll(tag.toLowerCase()), className)
			}

			return body.innerHTML
		},

		/**
		 * Write each link to a site page in the site's own address, as the
		 * hero and the menus do: `/grofvuil` opens the portal's page where the
		 * site is served under the app path too, and the portal and the chosen
		 * language (`?portal=`, `?lang=`) stay on it. Links elsewhere stay.
		 *
		 * Runs on the sanitiser's output and only rewrites an `href` it holds.
		 *
		 * @param {string} html Sanitised HTML.
		 * @return {string} The same HTML, site links addressed.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/tasks.md#t8c
		 */
		withSiteAddresses(html) {
			if (typeof window === 'undefined' || !html.includes('href="/')) {
				return html
			}
			const body = new DOMParser().parseFromString(html, 'text/html').body
			for (const link of body.querySelectorAll('a[href]')) {
				const href = link.getAttribute('href')
				if (isSiteRoute(href)) {
					link.setAttribute(
						'href',
						addressOfRoute(
							href,
							window.location.href,
							runtimeConfig(),
						).toString(),
					)
				}
			}
			return body.innerHTML
		},
	},
}
</script>

<style scoped>
/*
 * NO HEADING OR LINK COLOUR HERE — the design system owns both now.
 *
 * These rules predate the markdown output carrying design-system classes. Once
 * it did, they became a second opinion on the same pixels, and a scoped style
 * wins: measured against the reference, the heading resolved
 * `--utrecht-heading-2-color` correctly to #1a1a1a and still rendered
 * rgb(0, 56, 101), because this rule overrode it after the fact. Font family,
 * size and weight all matched; only the colour was ours.
 *
 * Same shape as the `.pq-site :any-link` rule removed from App.vue, and the
 * same lesson: a blanket colour applied without reference to the surface it
 * lands on cannot be right for every surface.
 */
.pq-markdown :deep(h1),
.pq-markdown :deep(h2),
.pq-markdown :deep(h3) {
	line-height: 1.25;
	margin: 0 0 0.5em;
}

.pq-markdown :deep(p) {
	margin: 0 0 1em;
	line-height: 1.6;
}

.pq-markdown :deep(pre) {
	background: var(--pq-code-bg, #f3f3f3);
	padding: 0.75rem 1rem;
	border-radius: 4px;
	overflow-x: auto;
}

.pq-markdown :deep(table) {
	border-collapse: collapse;
	width: 100%;
	max-width: 100%;
	display: block;
	overflow-x: auto;
}

.pq-markdown :deep(th),
.pq-markdown :deep(td) {
	border: 1px solid var(--pq-border-color, #d0d0d0);
	padding: 0.4rem 0.6rem;
	text-align: start;
}
</style>
