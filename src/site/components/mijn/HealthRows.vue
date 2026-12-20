<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The health of an environment as the boards draw it (commonground/PtStart,
	"Gezondheid van je omgeving"): a one-line summary with the time of the
	last check, then per service its name, a data badge whose text carries
	the state and the time it was checked. The colour is never the only
	signal (client-environment-status task 4, REQ-CES-003).
-->
<template>
	<div class="pq-health">
		<p
			class="utrecht-paragraph pq-health__summary"
			data-testid="nl-own-health-summary">
			<DataBadge :text="summary.text" :state="summary.tone" />
			<span v-if="last" class="pq-health__muted">{{ last }}</span>
		</p>
		<ul v-if="items.length > 0" class="pq-health__list">
			<li
				v-for="item in items"
				:key="item.key"
				class="pq-health__row"
				:data-state="item.state"
				data-testid="nl-own-health-row">
				<span>{{ item.name }}</span>
				<DataBadge :text="item.text" :state="item.tone" />
				<time
					v-if="item.time"
					class="pq-health__muted pq-health__time"
					:datetime="item.datetime"
					>{{ item.time }}</time
				>
			</li>
		</ul>
	</div>
</template>

<script>
import DataBadge from './DataBadge.vue'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 */
export default {
	name: 'HealthRows',

	components: { DataBadge },

	props: {
		/** The one-line summary: `{text, tone}`. */
		summary: { type: Object, required: true },
		/** "Last check 09:12", or ''. */
		last: { type: String, default: '' },
		/** One row per service: `{key, name, state, tone, text, time, datetime}`. */
		items: { type: Array, default: () => [] },
	},
}
</script>

<style scoped>
.pq-health__summary {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.5rem 1rem;
}

/* The summary badge may carry a sentence ("Niet te controleren: Werkplek,
   Inloggen, Mail, Testomgeving."): in a side note it wraps inside the
   note instead of running out of it (commonground/PtStart). */
.pq-health__summary :deep(.pq-data-badge) {
	max-inline-size: 100%;
	white-space: normal;
}

.pq-health__muted {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-health__list {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-health__row {
	display: grid;
	grid-template-columns: minmax(8rem, 1fr) auto auto;
	align-items: center;
	gap: 0.5rem 1rem;
	padding-block: 0.5rem;
	border-block-end: 1px solid
		var(
			--nldesign-website-record-pairs-rule-color,
			color-mix(in srgb, CanvasText 6%, Canvas)
		);
}

@media (max-width: 30rem) {
	.pq-health__row {
		grid-template-columns: 1fr auto;
	}

	.pq-health__time {
		grid-column: 1 / -1;
	}
}
</style>
