<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	What a resident sees in place of a form that takes no submissions right
	now, drawn on the board FormulierNietBeschikbaar: maintenance, replaced,
	full, and the not-yet-open and closed texts
	(form-governance-availability-retention-and-routing REQ-FGV-001). Each
	situation has its icon, its heading and sentence, the grey note where the
	board draws one, and what the resident can do now.
-->
<template>
	<div
		v-if="view"
		class="pq-form-unavailable"
		role="status"
		:data-situation="view.situation"
		data-testid="form-unavailable">
		<div class="pq-form-unavailable__head">
			<span
				class="pq-form-unavailable__icon"
				:class="`pq-form-unavailable__icon--${view.icon.tone}`"
				data-testid="form-unavailable-icon">
				<svg
					width="28"
					height="28"
					viewBox="0 0 24 24"
					fill="currentColor"
					aria-hidden="true">
					<path :d="view.icon.path" />
				</svg>
			</span>
			<div class="pq-form-unavailable__text">
				<h2 class="utrecht-heading-2">
					{{ view.title }}
				</h2>
				<p
					v-if="view.lines.length"
					class="utrecht-paragraph pq-form-unavailable__lines"
					data-testid="form-unavailable-line">
					{{ view.lines.join(' ') }}
				</p>
			</div>
		</div>
		<div
			v-if="view.note"
			class="pq-form-unavailable__note"
			data-testid="form-unavailable-note">
			<svg
				width="22"
				height="22"
				viewBox="0 0 24 24"
				fill="currentColor"
				aria-hidden="true">
				<path
					d="M11,9H13V7H11M12,20C7.59,20 4,16.41 4,12C4,7.59 7.59,4 12,4C16.41,4 20,7.59 20,12C20,16.41 16.41,20 12,20M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2M11,17H13V11H11V17Z" />
			</svg>
			<span>{{ view.note }}</span>
		</div>
		<div v-if="view.actions.length" class="pq-form-unavailable__actions">
			<a
				v-for="action in view.actions"
				:key="action.href + action.kind"
				:class="actionClass(action)"
				:href="siteHref(action.href)"
				:data-testid="
					action.kind === 'primary'
						? 'form-unavailable-link'
						: `form-unavailable-${action.kind}`
				">
				{{ action.label }}
			</a>
		</div>
	</div>
</template>

<script>
import { pageLocale } from '../../pages/inbox/translate.js'
import { unavailableView } from './unavailable.js'

import '@utrecht/button-link-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/tasks.md#t03
 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/tasks.md#t12
 */
export default {
	name: 'FormUnavailable',

	inject: {
		siteAccountLabel: { default: () => () => '' },
		siteContactRoute: { default: () => () => '' },
		siteHref: { default: () => (route) => route },
	},

	props: {
		/** The server's `unavailable`: `situation` and its details. */
		unavailable: { type: Object, default: null },
		/** The reader's locale; the page language when empty. */
		locale: { type: String, default: '' },
	},

	computed: {
		/**
		 * @return {object|null} The icon, title, lines, note and actions to show.
		 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/tasks.md#t12
		 */
		view() {
			return unavailableView(this.unavailable, pageLocale(this.locale), {
				accountLabel: this.siteAccountLabel(),
				contactRoute: this.siteContactRoute(),
			})
		},
	},

	methods: {
		/**
		 * The look of an action: the successor as the primary button, the own
		 * area as a secondary one, the contact page as a text link.
		 *
		 * @param {object} action The action.
		 * @return {string}
		 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/tasks.md#t12
		 */
		actionClass(action) {
			return (
				{
					primary:
						'utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action',

					secondary:
						'utrecht-button-link utrecht-button-link--html-a utrecht-button-link--secondary-action',
				}[action.kind] || 'utrecht-link'
			)
		},
	},
}
</script>

<style scoped>
.pq-form-unavailable {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-lg, 1.5rem);
	padding: var(--utrecht-space-block-md, 1rem) 0;
	color: var(--nldesign-color-text, var(--utrecht-document-color, inherit));
}

.pq-form-unavailable__head {
	display: flex;
	gap: 1rem;
	align-items: flex-start;
}

.pq-form-unavailable__icon {
	flex: none;
	display: flex;
	align-items: center;
	justify-content: center;
	width: 48px;
	height: 48px;
	border-radius: 24px;
}

/* The board's tints: warm for maintenance, grey for a form that is gone,
   the primary tint for a full form or one not open yet. */
.pq-form-unavailable__icon--warning {
	background: var(--nldesign-color-warning-light, #fff4de);
	color: var(--nldesign-color-warning-text, #7a4f00);
}

.pq-form-unavailable__icon--neutral {
	background: var(--nldesign-color-background-dark, #f0f1f3);
	color: var(--nldesign-color-text, #3d4047);
}

.pq-form-unavailable__icon--info {
	background: var(--nldesign-color-primary-light, #eaf0f7);
	color: var(--nldesign-color-primary-light-text, #234a78);
}

.pq-form-unavailable__text {
	display: flex;
	flex-direction: column;
	gap: 0.5rem;
}

.pq-form-unavailable__text .utrecht-heading-2,
.pq-form-unavailable__text .utrecht-paragraph {
	margin: 0;
}

.pq-form-unavailable__lines {
	color: var(--nldesign-color-text-muted, #4a4a4a);
}

.pq-form-unavailable__note {
	display: flex;
	gap: 0.75rem;
	align-items: flex-start;
	padding: 1rem 1.25rem;
	border: 1px solid var(--nldesign-color-border, #d3d8df);
	border-radius: 4px;
	background: var(--nldesign-color-background-hover, #f4f6f9);
}

.pq-form-unavailable__note svg {
	flex: none;
	margin-top: 1px;
	fill: var(--nldesign-color-text-muted, #4a4a4a);
}

.pq-form-unavailable__actions {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.75rem 1.5rem;
}
</style>
