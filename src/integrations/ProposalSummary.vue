<!--
  SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  SPDX-License-Identifier: EUPL-1.2

  One proposal as both views of the change-proposal queue show it, drawn as
  board PtReviewProposal draws it: a chip saying where it came from (or its
  state), the proposer's name and when, per field its title with the value
  now struck through and the proposed value bold, then "Toelichting: …"
  (change-proposals-reach-the-case-page).

  Kept to plain elements, like the queue widget it is part of.
-->
<template>
	<div class="portaliq-proposal-summary">
		<p class="portaliq-proposal-queue__meta">
			<span v-if="label" class="portaliq-proposal-queue__chip">{{
				label
			}}</span>
			<strong v-if="name" class="portaliq-proposal-queue__who">{{
				name
			}}</strong>
			<span v-if="proposedAt" class="portaliq-proposal-queue__when">{{
				momentOf(proposedAt)
			}}</span>
		</p>
		<table class="portaliq-proposal-queue__changes">
			<thead>
				<tr>
					<th scope="col">
						{{ t('portaliq', 'Field') }}
					</th>
					<th v-if="showCurrent" scope="col">
						{{ t('portaliq', 'Now') }}
					</th>
					<th scope="col">
						{{ t('portaliq', 'Proposed') }}
					</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="change in changes" :key="change.property">
					<td>{{ fieldTitle(change) }}</td>
					<td v-if="showCurrent">
						<del>{{ formatValue(change.currentValue) }}</del>
					</td>
					<td>
						<strong>{{ formatValue(change.proposedValue) }}</strong>
					</td>
				</tr>
			</tbody>
		</table>
		<p v-if="note" class="portaliq-proposal-queue__note">
			{{ t('portaliq', 'Note: {note}', { note }) }}
		</p>
	</div>
</template>

<script>
import { translate as t } from '@nextcloud/l10n'
import { fieldTitle, formatMoment, formatValue } from './proposalQueue.js'

export default {
	name: 'ProposalSummary',

	props: {
		/** Where the proposal came from, or the state it is in. */
		label: { type: String, default: '' },
		/** Who proposed, when the queue names them. */
		name: { type: String, default: '' },
		/** When the proposal was made, as an ISO date. */
		proposedAt: { type: String, default: '' },
		/** The proposer's note. */
		note: { type: String, default: '' },
		/** The proposed changes: [{property, title, currentValue, proposedValue}]. */
		changes: { type: Array, default: () => [] },
		/** Whether to show each field's value now next to the proposed one. */
		showCurrent: { type: Boolean, default: false },
	},

	methods: {
		t,
		formatValue,
		fieldTitle,
		momentOf: formatMoment,
	},
}
</script>

<style scoped>
.portaliq-proposal-queue__meta {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 8px;
	margin: 0 0 8px;
}

.portaliq-proposal-queue__chip {
	padding: 2px 10px;
	border-radius: var(--border-radius-pill, 100px);
	background-color: var(
		--color-primary-element-light,
		var(--color-background-dark)
	);
	color: var(--color-primary-element-light-text, var(--color-main-text));
	font-size: 0.9em;
	font-weight: 600;
}

.portaliq-proposal-queue__when {
	color: var(--color-text-maxcontrast);
	font-size: 0.9em;
}

.portaliq-proposal-queue__changes {
	width: 100%;
	margin: 4px 0;
	border-collapse: collapse;
}

.portaliq-proposal-queue__changes th,
.portaliq-proposal-queue__changes td {
	text-align: start;
	padding: 8px 8px 8px 0;
	border-bottom: 1px solid var(--color-border);
}

.portaliq-proposal-queue__changes del {
	color: var(--color-text-maxcontrast);
}

.portaliq-proposal-queue__note {
	margin: 8px 0;
}
</style>
