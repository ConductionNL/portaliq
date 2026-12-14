<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	Availability as the boards draw it (conduction/PtEnvironment,
	"Beschikbaarheid, laatste 30 dagen"): the figure, one mark per day whose
	label names the day and its figure, and each incident as a line with its
	date and duration. The colour of a mark is never the only signal: the
	incidents are written out (client-environment-status task 2, REQ-CES-004).
-->
<template>
	<div class="pq-availability">
		<p
			class="utrecht-paragraph pq-availability__figure"
			data-testid="nl-own-availability-figure">
			{{ figure }}
		</p>
		<ol
			v-if="marks.length > 0"
			class="pq-availability__marks"
			:aria-label="marksLabel">
			<li
				v-for="mark in marks"
				:key="mark.day"
				class="pq-availability__mark"
				:class="`pq-availability__mark--${mark.tone}`"
				:data-day="mark.day"
				:data-tone="mark.tone"
				:title="mark.label"
				data-testid="nl-own-availability-mark">
				<span class="pq-availability__hidden">{{ mark.label }}</span>
			</li>
		</ol>
		<ul v-if="incidents.length > 0" class="pq-availability__incidents">
			<li
				v-for="incident in incidents"
				:key="incident.key"
				data-testid="nl-own-availability-incident">
				<time :datetime="incident.day">{{ incident.text }}</time>
			</li>
		</ul>
	</div>
</template>

<script>
/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export default {
	name: 'AvailabilityMarks',

	props: {
		/** The figure over the period: "99,98%". */
		figure: { type: String, required: true },
		/** One mark per day: `{day, tone, label}`. */
		marks: { type: Array, default: () => [] },
		/** Each incident: `{key, day, text}`. */
		incidents: { type: Array, default: () => [] },
		/** What the row of marks is, for a screen reader. */
		marksLabel: { type: String, default: '' },
	},
}
</script>

<style scoped>
.pq-availability__figure {
	font-size: 1.75rem;
	font-weight: 600;
	margin-block: 0 0.5rem;
}

.pq-availability__marks {
	display: flex;
	gap: 2px;
	margin: 0 0 0.75rem;
	padding: 0;
	list-style: none;
}

.pq-availability__mark {
	flex: 1 1 0;
	min-inline-size: 2px;
	block-size: 2rem;
	border-radius: 2px;
	background: var(--nl-data-badge-neutral-background-color, GrayText);
}

.pq-availability__mark--success {
	background: var(
		--nldesign-color-success,
		var(--nl-data-badge-success-color, Highlight)
	);
}

.pq-availability__mark--error {
	background: var(--nldesign-color-error, var(--nl-data-badge-error-color, Mark));
}

.pq-availability__incidents {
	margin: 0;
	padding-inline-start: 1.25rem;
}

.pq-availability__hidden {
	position: absolute;
	inline-size: 1px;
	block-size: 1px;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
}
</style>
