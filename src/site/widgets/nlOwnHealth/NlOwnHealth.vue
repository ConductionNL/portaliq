<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The health of one of the visitor's own environments, on a CMS page
	(client-environment-status task 4, REQ-CES-003): the one-line summary
	("Everything works." or which services do not), then one row per service
	with a data badge whose text carries the state, and the time of the last
	check. The rows are the visitor's own `clientEnvironmentChecks` (stackiq),
	so another organisation's environment never shows (REQ-CES-001). A stale
	check reads "Not available right now." and a failed read says so
	(REQ-CES-011). Signed out the widget shows a sign-in prompt and reads
	nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-health" data-testid="nl-own-health">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="items.length > 0">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<HealthRows
				:summary="summary"
				:last="lastTime ? tr('Last check {time}', { time: lastTime }) : ''"
				:items="summaryOnly ? [] : items" />
		</template>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-health-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-health-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import HealthRows from '../../components/mijn/HealthRows.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { dateLocale } from '../../components/mijn/dates.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import {
	checkTime,
	environmentChecks,
	healthItems,
	healthSummary,
	lastCheck,
} from './health.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 */
export default {
	name: 'NlOwnHealth',

	components: { HealthRows, SignInPrompt },

	mixins: [ownRows],

	props: {
		/** Show the summary line only, as the overview does. */
		summaryOnly: { type: Boolean, default: false },
	},

	computed: {
		/**
		 * @return {Date} The moment the block reads its checks at.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-block-without-an-answering-source-says-so-req-ces-011
		 */
		now() {
			// Taken again whenever the rows are read again, so staleness is judged per read.
			void this.rows
			return new Date()
		},

		/**
		 * @return {string} The page's BCP 47 tag.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
		 */
		tag() {
			return dateLocale(this.mijn?.locale || this.locale)
		},

		/**
		 * @return {Array<object>} The checks of the environment, one per service.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-client-sees-only-the-environments-of-the-organisation-they-act-for-req-ces-001
		 */
		checks() {
			return environmentChecks(this.rows, this.routeParam)
		},

		/**
		 * @return {Array<object>} One row per service.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
		 */
		items() {
			return healthItems(this.checks, this.tr, this.tag, this.now)
		},

		/**
		 * @return {{text: string, tone: string}} The one-line summary.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
		 */
		summary() {
			return healthSummary(this.items, this.tr)
		},

		/**
		 * @return {string} The time of the newest check.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
		 */
		lastTime() {
			return checkTime(lastCheck(this.checks), this.tag, this.now)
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
