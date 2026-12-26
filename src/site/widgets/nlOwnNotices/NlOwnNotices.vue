<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The notice switches of the account page (board conduction/PtTeam,
	'Meldingen'): per kind a label, a line on how it arrives and an e-mail
	switch that saves at once. Only the visitor's own choices are read and
	written (REQ-NAP-007); signed out the widget shows a sign-in prompt and
	reads nothing (REQ-SNW-012).
-->
<template>
	<section class="nl-own-notices" data-testid="nl-own-notices">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<div v-else-if="loaded" class="nl-own-notices__card">
			<h2 v-if="label" class="nl-own-notices__head">
				{{ label }}
			</h2>
			<p
				v-if="intro"
				class="nl-own-notices__intro"
				data-testid="nl-own-notices-intro">
				{{ intro }}
			</p>
			<div
				v-for="row in rows"
				:key="row.key"
				class="nl-own-notices__row"
				data-testid="nl-own-notices-row">
				<span class="nl-own-notices__text">
					<strong :id="labelId(row.key)">{{ tr(row.label) }}</strong>
					<span class="nl-own-notices__line">{{ tr(row.text) }}</span>
				</span>
				<button
					type="button"
					role="switch"
					class="nl-own-notices__switch"
					:class="{ 'nl-own-notices__switch--on': row.on }"
					:aria-checked="row.on ? 'true' : 'false'"
					:aria-labelledby="labelId(row.key)"
					:disabled="busy"
					data-testid="nl-own-notices-switch"
					@click="toggle(row)" />
			</div>
			<p v-if="status" class="nl-own-notices__status" role="status">
				{{ status }}
			</p>
		</div>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-notices-failed">
			{{ tr('Not available right now.') }}
		</p>
	</section>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownShell } from '../ownData.js'
import { noticeRows, switched } from './notices.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * The notice switches.
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
 */
export default {
	name: 'NlOwnNotices',

	components: { SignInPrompt },

	props: {
		/** The card's heading. */
		label: { type: String, default: '' },
		/** One line under the heading, in the portal's own words (board conduction/PtAccount). */
		intro: { type: String, default: '' },
		/** The signed-in shell's data, handed down after the authored props. */
		mijn: { type: Object, default: null },
		/** The ways in a signed-out visitor is offered. */
		signInRoutes: { type: Array, default: () => [] },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	emits: ['navigate'],

	data() {
		return {
			choices: {},
			loaded: false,
			failed: false,
			busy: false,
			status: '',
		}
	},

	computed: {
		/**
		 * @return {boolean} Whether the visitor is signed in.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
		 */
		signedIn() {
			return ownShell(this.mijn) !== null
		},

		/**
		 * @return {object} The sign-in prompt's props.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
		 */
		promptProps() {
			return {
				label: this.label,
				signInRoutes: this.signInRoutes,
				locale: this.locale,
			}
		},

		/**
		 * @return {Array<object>} The switch rows.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
		 */
		rows() {
			return noticeRows(this.choices, this.mijn?.contributions)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	mounted() {
		this.load()
	},

	methods: {
		/**
		 * @param {string} key The kind.
		 * @return {string} The id of the row's label.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
		 */
		labelId(key) {
			return `nl-own-notices-${key.replace(/\./g, '-')}`
		},

		/**
		 * Read the visitor's own choices once.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
		 */
		async load() {
			const shell = ownShell(this.mijn)
			if (
				!shell
				|| typeof shell.api.fetchNotificationPreferences !== 'function'
			) {
				return
			}
			const answer = await shell.api.fetchNotificationPreferences()
			if (answer) {
				this.choices = { ...(answer.preferences || {}) }
				this.loaded = true
			} else {
				this.failed = true
			}
		},

		/**
		 * Flip one switch and save it at once; a refused save puts it back.
		 *
		 * @param {object} row The row.
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
		 */
		async toggle(row) {
			const before = this.choices
			this.choices = switched(before, row.key, !row.on)
			this.busy = true
			this.status = ''
			const saved = await ownShell(this.mijn).api.saveNotificationPreferences(
				this.choices,
			)
			this.busy = false
			if (saved) {
				this.choices = { ...(saved.preferences || this.choices) }
				this.status = this.tr('Your choices are saved.')
			} else {
				this.choices = before
				this.status = this.tr('Your choices could not be saved. Try again.')
			}
		},
	},
}
</script>

<style scoped>
.nl-own-notices__card {
	display: flex;
	flex-direction: column;
	gap: 4px;
	padding: 24px;
	background: var(--utrecht-document-background-color, Canvas);
	border: 1px solid var(--nldesign-color-border, currentcolor);
	border-radius: 10px;
}

.nl-own-notices__head {
	margin: 0 0 6px;
	font-size: 16px;
	font-weight: 700;
}

.nl-own-notices__intro {
	margin: 0 0 12px;
	font-size: 14px;
}

.nl-own-notices__row {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 16px;
	padding: 14px 0;
	border-bottom: 1px solid var(--nldesign-color-border, currentcolor);
}

.nl-own-notices__row:last-of-type {
	border-bottom: 0;
	padding-bottom: 0;
}

.nl-own-notices__text {
	display: flex;
	flex-direction: column;
	gap: 2px;
	font-size: 14px;
}

.nl-own-notices__line,
.nl-own-notices__status {
	font-size: 13px;
	color: var(--nldesign-color-text-muted, inherit);
}

.nl-own-notices__switch {
	position: relative;
	flex: none;
	width: 44px;
	height: 24px;
	padding: 0;
	border: 0;
	border-radius: 12px;
	background: var(
		--nldesign-color-border-dark,
		var(--utrecht-color-grey-80, currentcolor)
	);
	cursor: pointer;
}

.nl-own-notices__switch::after {
	content: '';
	position: absolute;
	top: 3px;
	left: 3px;
	width: 18px;
	height: 18px;
	border-radius: 9px;
	background: var(--utrecht-document-background-color, Canvas);
}

.nl-own-notices__switch--on {
	background: var(--nldesign-color-primary, CanvasText);
}

.nl-own-notices__switch--on::after {
	left: 23px;
}

.nl-own-notices__switch:focus-visible {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentcolor);
	outline-offset: 2px;
}
</style>
