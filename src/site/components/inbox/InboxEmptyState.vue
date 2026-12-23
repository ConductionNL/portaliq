<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	What the inbox shows while it holds no message, as the portal words it
	(inbox-empty-state, board conduction/PtMessagesEmpty): a mark, a sentence,
	a line under it and at most two buttons. The buttons go elsewhere in the
	signed-in area, so the card carries the page's one call to action.
-->
<template>
	<section class="pq-inbox-empty" data-testid="inbox-empty-state">
		<span v-if="state.iconPath" class="pq-inbox-empty__mark" aria-hidden="true">
			<svg viewBox="0 0 24 24" focusable="false">
				<path :d="state.iconPath" />
			</svg>
		</span>
		<h2 class="pq-inbox-empty__title">{{ state.title }}</h2>
		<p v-if="state.lede" class="utrecht-paragraph pq-inbox-empty__lede">
			{{ state.lede }}
		</p>
		<div v-if="state.actions.length > 0" class="pq-inbox-empty__actions">
			<a
				v-for="action in state.actions"
				:key="action.route"
				class="utrecht-button"
				:class="
					action.primary
						? 'utrecht-button--primary-action'
						: 'utrecht-button--secondary-action'
				"
				:href="hrefOf(action.route)"
				data-testid="inbox-empty-action"
				@click="open($event, action.route)">
				{{ action.label }}
			</a>
		</div>
	</section>
</template>

<script>
import { siteHref } from '../mijn/siteHref.js'

export default {
	name: 'InboxEmptyState',
	props: {
		/** The empty state from inboxEmptyStateFor: `{title, lede, iconPath, actions}`. */
		state: { type: Object, required: true },
	},

	emits: ['navigate'],
	methods: {
		/**
		 * @param {string} route The in-site route.
		 * @return {string} The link for the route.
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * Open the route in the site, a modified click as a plain link.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {string} route The in-site route.
		 * @return {void}
		 */
		open(event, route) {
			if (
				event.metaKey
				|| event.ctrlKey
				|| event.shiftKey
				|| event.button === 1
			) {
				return
			}
			event.preventDefault()
			this.$emit('navigate', route)
		},
	},
}
</script>

<style scoped>
.pq-inbox-empty {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: var(--nldesign-website-space-3, 12px);
	padding: var(--nldesign-website-space-6, 32px);
	border: 1px solid var(--nldesign-website-border-color, #d8dde6);
	border-radius: var(--nldesign-website-card-radius, 8px);
	background: var(--nldesign-website-card-background, #fff);
}

.pq-inbox-empty__mark {
	display: inline-flex;
	width: 56px;
	height: 56px;
	align-items: center;
	justify-content: center;
	clip-path: var(--nldesign-website-messages-mark-shape, none);
	background: var(--nldesign-website-messages-own-card-background, #f4f6fa);
	color: var(--nldesign-website-primary-color, currentColor);
}

.pq-inbox-empty__mark svg {
	width: 28px;
	height: 28px;
	fill: currentColor;
}

.pq-inbox-empty__title {
	margin: 0;
	font-size: var(--nldesign-website-heading-3-font-size, 1.25rem);
}

.pq-inbox-empty__lede {
	margin: 0;
	max-width: 60ch;
}

.pq-inbox-empty__actions {
	display: flex;
	flex-wrap: wrap;
	gap: var(--nldesign-website-space-3, 12px);
}

@media (max-width: 600px) {
	.pq-inbox-empty__actions {
		flex-direction: column;
		align-self: stretch;
	}

	.pq-inbox-empty__actions .utrecht-button {
		justify-content: center;
	}
}
</style>
