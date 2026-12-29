<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<div class="utrecht-alert utrecht-alert--ok" role="status">
		<svg
			class="pq-ok-notice__icon"
			viewBox="0 0 24 24"
			aria-hidden="true"
			focusable="false">
			<path
				d="M5 12.5l4.5 4.5L19 7"
				fill="none"
				stroke="currentColor"
				stroke-width="2.4"
				stroke-linecap="round"
				stroke-linejoin="round" />
		</svg>
		<p class="utrecht-paragraph pq-ok-notice__text">
			<slot />
		</p>
	</div>
</template>

<script>
/**
 * A notice in the ok tone: a tick and one sentence (a closed case window,
 * nothing left to do). The caller's class and test id land on the notice.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
 */
export default {
	name: 'OkNotice',
}
</script>

<style scoped>
.utrecht-alert--ok {
	display: flex;
	align-items: center;
	gap: 0.75rem;
	padding: 1rem 1.25rem;
	border: 1px solid
		var(
			--utrecht-alert-ok-border-color,
			var(--nldesign-color-success, currentcolor)
		);
	border-radius: var(--utrecht-alert-border-radius, 0.25rem);
	background-color: var(
		--utrecht-alert-ok-background-color,
		var(
			--nldesign-component-status-badge-success-background-color,
			rgba(var(--nldesign-color-success-rgb, 57, 135, 12), 0.12)
		)
	);
	color: var(--utrecht-alert-ok-color, inherit);
}

.pq-ok-notice__icon {
	flex: none;
	inline-size: 1.375rem;
	block-size: 1.375rem;
	color: var(
		--utrecht-alert-icon-ok-color,
		var(--nldesign-color-success, currentcolor)
	);
}

.pq-ok-notice__text {
	margin: 0;
	font-size: 1.125rem;
}
</style>
