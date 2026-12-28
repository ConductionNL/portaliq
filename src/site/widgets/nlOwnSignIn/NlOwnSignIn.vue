<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	How the visitor's organisation signs in: the identity provider, its e-mail
	domain and since when, with a link to ask for a change as a ticket
	(client-organisation-users task 5, REQ-COU-006). The reader answers the
	client administrator only; anyone else sees "Only an administrator sees how
	the organisation signs in." Signed out the widget shows a sign-in prompt and
	reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-sign-in" data-testid="nl-own-sign-in">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="sentence !== ''">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<p class="utrecht-paragraph" data-testid="nl-own-sign-in-sentence">
				{{ sentence }}
			</p>
			<p v-if="ticketHref" class="utrecht-paragraph">
				<a
					class="utrecht-link"
					:href="ticketHref"
					data-testid="nl-own-sign-in-change"
					>{{ tr('Ask for a change') }}</a
				>
			</p>
		</template>
		<p
			v-else-if="forbidden"
			class="utrecht-paragraph"
			data-testid="nl-own-sign-in-forbidden">
			{{ tr('Only an administrator sees how the organisation signs in.') }}
		</p>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-sign-in-failed">
			{{ tr('Not available right now.') }}
		</p>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownShell } from '../ownData.js'
import ownRowsMixin from '../ownRowsMixin.js'
import { signInSentence } from './signIn.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
 */
export default {
	name: 'NlOwnSignIn',

	components: { SignInPrompt },

	mixins: [ownRowsMixin],

	props: {
		ticketHref: { type: String, default: '' },
	},

	data() {
		return { link: null, forbidden: false }
	},

	computed: {
		/**
		 * @return {string} What the organisation signs in with, or '' until it is read.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
		 */
		sentence() {
			return signInSentence(
				this.link,
				this.tr,
				this.mijn?.locale || this.locale,
			)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	watch: {
		/**
		 * Read the link again when the shell's data changes.
		 *
		 * @return {void}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
		 */
		mijn() {
			this.loadLink()
		},
	},

	mounted() {
		this.loadLink()
	},

	methods: {
		/**
		 * Read the link through the shell's api; 403 means the visitor is no administrator.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
		 */
		async loadLink() {
			const shell = ownShell(this.mijn)
			if (!shell || typeof shell.api.fetchTeamSignIn !== 'function') {
				return
			}
			this.loading = true
			this.failed = false
			this.forbidden = false
			const answer = await shell.api.fetchTeamSignIn().catch(() => null)
			this.loading = false
			if (answer?.status === 403) {
				this.forbidden = true
				this.link = null
			} else if (answer?.ok === true) {
				this.link = answer.link
			} else {
				this.failed = true
				this.link = null
			}
		},
	},
}
</script>
