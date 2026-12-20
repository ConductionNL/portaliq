<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The next planned maintenance of one of the visitor's own environments,
	in one line (board commonground/PtTickets "Storingen en onderhoud":
	"Gepland: za 20 dec 02.00 uur, update naar 33.0.2, 10 minuten."). The
	rows are the visitor's own `clientMaintenance` (stackiq), so another
	organisation's environment never shows (REQ-CES-001). A failed read says
	"Not available right now." (REQ-CES-011). Signed out the widget shows a
	sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-maintenance" data-testid="nl-own-maintenance">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-maintenance-failed">
			{{ tr('Not available right now.') }}
		</p>
		<template v-else-if="!loading">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<p class="utrecht-paragraph" data-testid="nl-own-maintenance-line">
				{{ line }}
			</p>
		</template>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import { nextWindow, plannedLine } from './maintenance.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance
 */
export default {
	name: 'NlOwnMaintenance',

	components: { SignInPrompt },

	mixins: [ownRows],

	computed: {
		/**
		 * @return {string} The line about the next planned window.
		 * @spec openspec/changes/aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance
		 */
		line() {
			return plannedLine(
				nextWindow(this.rows, this.routeParam),
				this.tr,
				this.mijn?.locale || this.locale,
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
