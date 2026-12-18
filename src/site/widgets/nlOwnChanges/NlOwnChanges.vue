<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The latest changes to one of the visitor's own environments, on a CMS
	page (client-environment-status task 2, REQ-CES-009): newest first, each
	with its label and day; an incident carries a data badge in the incident
	tone whose text says so, with its duration. The rows are the visitor's
	own `clientEnvironmentEvents` (stackiq), so another organisation's
	environment never shows (REQ-CES-001). A failed read says "Not available
	right now." (REQ-CES-011). Signed out the widget shows a sign-in prompt
	and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-changes" data-testid="nl-own-changes">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="items.length > 0">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<ChangeRows :items="items" :incidentText="tr('Incident')" />
		</template>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-changes-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-changes-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import ChangeRows from '../../components/mijn/ChangeRows.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { longDate } from '../../components/mijn/dates.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import { changeItems, latestEvents } from './changes.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-recent-changes-to-the-environment-req-ces-009
 */
export default {
	name: 'NlOwnChanges',

	components: { ChangeRows, SignInPrompt },

	mixins: [ownRows],

	computed: {
		/**
		 * @return {Array<object>} The latest changes as rows.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-recent-changes-to-the-environment-req-ces-009
		 */
		items() {
			const locale = this.mijn?.locale || this.locale
			return changeItems(
				latestEvents(this.rows, this.routeParam, this.rowLimit),
				this.tr,
				(value) => longDate(value, locale),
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
