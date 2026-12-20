<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The latest back-up runs of one of the visitor's own environments, on a
	CMS page (client-environment-status task 2, REQ-CES-008): per run its
	kind, when it started, its size and the result in a data badge whose text
	says it; the last restore test stands apart. The rows are the visitor's
	own `clientEnvironmentBackups` (stackiq), so another organisation's
	environment never shows (REQ-CES-001). A failed read says "Not available
	right now." (REQ-CES-011). Signed out the widget shows a sign-in prompt
	and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-backups" data-testid="nl-own-backups">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="shown.runs.length > 0 || shown.restoreTest">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<ul class="pq-backups">
				<li
					v-for="run in shown.runs"
					:key="run.key"
					class="pq-backups__row"
					data-testid="nl-own-backups-row">
					<span class="pq-backups__kind">{{ run.kind }}</span>
					<span class="pq-backups__meta">{{ run.when }}</span>
					<span v-if="run.size" class="pq-backups__meta">{{
						run.size
					}}</span>
					<DataBadge :text="run.result" :state="run.tone" />
				</li>
			</ul>
			<p
				v-if="shown.restoreTest"
				class="pq-backups__test"
				data-testid="nl-own-backups-restore-test">
				<span class="pq-backups__kind">{{ tr('Last restore test') }}</span>
				<span class="pq-backups__meta">{{ shown.restoreTest.when }}</span>
				<DataBadge
					:text="shown.restoreTest.result"
					:state="shown.restoreTest.tone" />
			</p>
		</template>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-backups-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-backups-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import DataBadge from '../../components/mijn/DataBadge.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { dateLocale } from '../../components/mijn/dates.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import { backupItems, backupRuns } from './backups.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-back-ups-and-can-ask-for-a-restore-req-ces-008
 */
export default {
	name: 'NlOwnBackups',

	components: { DataBadge, SignInPrompt },

	mixins: [ownRows],

	computed: {
		/**
		 * @return {{runs: Array<object>, restoreTest: object|null}} The runs and the last restore test as rows.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-back-ups-and-can-ask-for-a-restore-req-ces-008
		 */
		shown() {
			const locale = this.mijn?.locale || this.locale
			const format = new Intl.DateTimeFormat(dateLocale(locale), {
				day: 'numeric',
				month: 'long',
				hour: '2-digit',
				minute: '2-digit',
			})
			return backupItems(
				backupRuns(this.rows, this.routeParam),
				this.rowLimit,
				this.tr,
				(value) => {
					const date = new Date(value)
					return Number.isNaN(date.getTime()) ? '' : format.format(date)
				},
				locale,
			)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},
}
</script>

<style scoped>
.pq-backups {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-backups__row,
.pq-backups__test {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.25rem 0.75rem;
	padding-block: 0.5rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
}

.pq-backups__test {
	margin: 0;
}

.pq-backups__kind {
	flex: 1 1 10rem;
}

.pq-backups__meta {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}
</style>
