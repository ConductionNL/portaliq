<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The overview's opening (site-school-blocks, `greeting` block): today's
	date, "Goedemorgen, Fatima" by the hour, and at most one call to action
	on the right. On /mijn it is the page's heading, with the id and test id
	the account heading always had, so a test that waits for that heading
	finds it either way. The first name comes from the session, never from
	the page.
-->
<template>
	<div class="pq-greeting" data-testid="mijn-greeting">
		<div class="pq-greeting__text">
			<p v-if="block.showDate !== false" class="pq-greeting__date">
				{{ today }}
			</p>
			<h1
				v-if="pageHeading"
				id="site-account-title"
				class="utrecht-heading-1 pq-greeting__title"
				data-testid="site-account-title">
				<template v-if="marked"
					>{{ marked.before }}<NoTranslate :value="marked.value" />{{
						marked.after
					}}</template
				>
				<template v-else>{{ words }}</template>
			</h1>
			<h2 v-else class="utrecht-heading-2 pq-greeting__title">
				<template v-if="marked"
					>{{ marked.before }}<NoTranslate :value="marked.value" />{{
						marked.after
					}}</template
				>
				<template v-else>{{ words }}</template>
			</h2>
			<!-- The portal's own line under the greeting (greeting-line-names-the-account). -->
			<p
				v-if="line"
				class="pq-greeting__line"
				data-testid="mijn-greeting-line">
				{{ line }}
			</p>
		</div>
		<!-- An action opens where the page opens actions: the host fills this. -->
		<div v-if="$slots.action" class="pq-greeting__action">
			<slot name="action" />
		</div>
		<a
			v-else-if="cta"
			class="utrecht-button utrecht-button--primary-action pq-greeting__action"
			:href="cta.href"
			data-testid="mijn-greeting-action"
			@click="open">
			{{ block.label }}
		</a>
		<!-- Without an action of its own, the buttons the portal places here
		     (greeting-actions-from-the-portal): the first the main one. -->
		<div
			v-else-if="portalActions.length > 0"
			class="pq-greeting__action pq-greeting__actions"
			data-testid="mijn-greeting-actions">
			<a
				v-for="action in portalActions"
				:key="action.route"
				class="utrecht-button" :class="[
					action.primary
						? 'utrecht-button--primary-action'
						: 'utrecht-button--secondary-action',
				]"
				:href="action.href"
				data-testid="mijn-greeting-portal-action"
				@click="go($event, action.route)">
				{{ action.label }}
			</a>
		</div>
	</div>
</template>

<script>
import NoTranslate from '../NoTranslate.vue'
import { formatTag } from '../../../shared/readingLanguage.js'
import { markAround } from '../../lib/markAround.js'
import { dateLineOf, firstNameOf, greetingActionsFor, greetingFor } from './greeting.js'
import { mijnTranslator, siteHref } from './rows.js'

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
 */
export default {
	name: 'GreetingBlock',

	components: { NoTranslate },

	props: {
		/** The greeting block. */
		block: { type: Object, required: true },
		/** The session, for the first name. */
		session: { type: Object, default: null },
		/** The route of the page the block names, resolved by the host. */
		route: { type: String, default: '' },
		/** Whether this greeting is the page's own heading (/mijn). */
		pageHeading: { type: Boolean, default: false },
		/** The line under the greeting, already filled; '' draws none. */
		line: { type: String, default: '' },
		/** Now, for a test. */
		now: { type: Date, default: null },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** The portal's `greetingActions`, drawn when the block has no action of its own. */
		actions: { type: Array, default: () => [] },
		/** The portal's `greetingComma`: false says "Goedemorgen Fenna". */
		comma: { type: Boolean, default: true },
		/** The portal's `greetingDateCapitalised`: false writes the date as the language does. */
		dateCapitalised: { type: Boolean, default: true },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {Function} The translator.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} "Goedemorgen, Fatima".
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		words() {
			return greetingFor(this.session, this.now || new Date(), this.tr, { comma: this.comma })
		},

		/**
		 * @return {{before: string, value: string, after: string}|null} The greeting split around the first name, so the name can be left untranslated.
		 * @spec openspec/changes/personal-data-left-untranslated/specs/site-chrome/spec.md#requirement-browser-translation-leaves-names-and-personal-data-alone-req-pdu-001
		 */
		marked() {
			return markAround(this.words, firstNameOf(this.session))
		},

		/**
		 * @return {string} "Maandag 5 oktober 2026".
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		today() {
			const text = new Intl.DateTimeFormat(
				formatTag(this.locale),
				{ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' },
			).format(this.now || new Date())
			return dateLineOf(text, this.dateCapitalised)
		},

		/**
		 * @return {object|null} The call to action, with its address.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		cta() {
			if (!this.block.label) {
				return null
			}
			const route = this.block.route || this.route
			return route ? { route, href: siteHref(route) } : null
		},

		/**
		 * @return {Array<object>} The portal's buttons, in the page language, with their addresses.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
		 */
		portalActions() {
			return greetingActionsFor(this.actions, this.locale).map((action) => ({
				...action,
				href: siteHref(action.route),
			}))
		},
	},

	methods: {
		/**
		 * A plain click on the call to action stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		open(event) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.$emit('navigate', this.cta.route)
		},

		/**
		 * A plain click on one of the portal's buttons stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {string} route The button's route.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
		 */
		go(event, route) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.$emit('navigate', route)
		},
	},
}
</script>

<style scoped>
.pq-greeting {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-end;
	justify-content: space-between;
	gap: 1rem 2rem;
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-greeting__date {
	margin: 0 0 0.25rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-document-color, CanvasText))
	);
}

.pq-greeting__title {
	margin: 0;
}

/* A theme may set the greeting's own line box (board kvk/PtHome: 36/43.2).
   Without the token the heading keeps Utrecht's own line height. */
h1.pq-greeting__title {
	line-height: var(
		--nldesign-website-account-greeting-line-height,
		var(--utrecht-heading-1-line-height, inherit)
	);
}

.pq-greeting__line {
	margin: 0.375rem 0 0;
	font-weight: 300;
}

.pq-greeting__action {
	flex: none;
}

.pq-greeting__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.625rem;
}
</style>
