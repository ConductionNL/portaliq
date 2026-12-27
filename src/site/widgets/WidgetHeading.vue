<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The heading of a Mijn omgeving widget with, when the placement gives one, a
	link beside it (`link: {label, labels?, href}`, a path in the site): board
	commonground/PtStart draws "Uitbreiden" beside "Opslag en gebruikers",
	"Beheren" beside "Apps" and "Bekijken" beside "Contract en facturen".
	Without a usable link the heading is the plain heading it always was.
-->
<template>
	<div
		v-if="heading && headLink"
		class="pq-widget-head"
		data-testid="widget-heading">
		<h2 class="utrecht-heading-2 pq-widget-head__label">
			{{ heading }}
		</h2>
		<a
			class="utrecht-link pq-widget-head__link"
			:href="headLink.href"
			data-testid="widget-heading-link"
			@click="follow"
			>{{ headLink.label }}</a
		>
	</div>
	<h2 v-else-if="heading" class="utrecht-heading-2">
		{{ heading }}
	</h2>
</template>

<script>
import { staysInSite } from '../components/mijn/links.js'
import { cardLink } from './nlOwnApps/apps.js'

import '@utrecht/link-css/dist/index.css'

/**
 * @spec openspec/changes/archive/2026-12-26-widget-head-link/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-widget-may-draw-a-link-beside-its-heading
 */
export default {
	name: 'WidgetHeading',

	props: {
		/** The widget's heading, or '' for none. */
		label: { type: String, default: '' },
		/** The heading per language: `{en: '...'}`; `label` is the fallback. */
		labels: { type: Object, default: null },
		/** The placement's link beside the heading: `{label, labels?, href}`, href a path in the site. */
		link: { type: Object, default: null },
		/** The page language the link's words are read in. */
		language: { type: String, default: 'nl' },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {string} The heading in the page language, else the plain `label`.
		 * @spec openspec/changes/archive/2026-12-26-widget-head-link/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-widget-may-draw-a-link-beside-its-heading
		 */
		heading() {
			const all = this.labels || {}
			const own =
				all[this.language] || all[String(this.language).split('-')[0]]
			return typeof own === 'string' && own.trim() !== ''
				? own.trim()
				: this.label
		},

		/**
		 * @return {{label: string, href: string, route: string}|null} The link, or null without words or a path in the site.
		 * @spec openspec/changes/archive/2026-12-26-widget-head-link/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-widget-may-draw-a-link-beside-its-heading
		 */
		headLink() {
			return cardLink(this.link, this.language)
		},
	},

	methods: {
		/**
		 * Follow the link inside the site; a modified click opens it as the browser would.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-26-widget-head-link/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-widget-may-draw-a-link-beside-its-heading
		 */
		follow(event) {
			if (staysInSite(event, this.headLink)) {
				event.preventDefault()
				this.$emit('navigate', this.headLink.route)
			}
		},
	},
}
</script>

<style scoped>
.pq-widget-head {
	display: flex;
	align-items: baseline;
	justify-content: space-between;
	gap: 1rem;
}

.pq-widget-head__label {
	flex: 1 1 auto;
	min-inline-size: 0;
	margin-block-end: 0;
}

/* One look for every head link (board commonground/PtStart): size, weight
   and line are tokens shared with the collection and date-rows head links. */
.pq-widget-head__link {
	flex: 0 0 auto;
	font-size: var(--nldesign-website-head-link-font-size, 0.875rem);
	font-weight: var(--nldesign-website-head-link-font-weight, inherit);
	text-decoration-line: var(
		--nldesign-website-head-link-text-decoration,
		var(
			--_utrecht-link-state-text-decoration,
			var(--utrecht-link-text-decoration, underline)
		)
	);
}

.pq-widget-head__link:is(:hover, :focus-visible) {
	text-decoration-line: underline;
}
</style>
