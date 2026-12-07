<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A published journey on the portal (leges-step-in-the-portal-journey task 4).
	The menu entry names the journey as `page.journey`; the page reads it
	through the portal's proxy and mounts nextcloud-vue's CnJourney from the
	journey bundle (`src/journey/journeyMain.js`), its run going through the
	same proxy with the resident's portal bearer. A `payment` step renders with
	the portal's own renderer, so the fee is looked up through the portal's
	row-action forward and `required` holds the resident until it is paid.
-->
<template>
	<section class="pq-journey-page" data-testid="site-journey-page">
		<div role="status" aria-live="polite">
			<p
				v-if="state === 'loading'"
				class="utrecht-paragraph"
				data-testid="site-journey-loading">
				{{ words.loading }}
			</p>
			<p
				v-else-if="state === 'submitted'"
				class="utrecht-paragraph"
				data-testid="site-journey-sent">
				{{ (journey && journey.successMessage) || words.sent }}
			</p>
			<p
				v-else-if="state !== 'ready'"
				class="utrecht-paragraph"
				:data-testid="`site-journey-${state}`">
				{{ words[state] }}
			</p>
		</div>
		<button
			v-if="state === 'failed'"
			type="button"
			class="utrecht-button utrecht-button--secondary-action"
			data-testid="site-journey-again"
			@click="load">
			{{ words.tryAgain }}
		</button>
		<div
			v-show="state === 'ready'"
			ref="mountPoint"
			data-testid="site-journey-run" />
	</section>
</template>

<script>
import { adoptSessionToken, authBaseFrom } from '../lib/authApi.js'
import { resolveApiBase } from '../lib/contentApi.js'
import {
	JOURNEY_PAGE_WORDS,
	journeyIdOf,
	journeyRunEndpoint,
	loadJourney,
} from './journeyPage.js'
import { loadJourneyBundle } from './loadJourneyBundle.js'

export default {
	name: 'JourneyPage',

	props: {
		/** The menu entry on screen; `page.journey` names the journey. */
		entry: {
			type: Object,
			default: null,
		},
	},

	data() {
		return {
			state: 'loading',
			journey: null,
			words: JOURNEY_PAGE_WORDS,
		}
	},

	computed: {
		authBase() {
			return authBaseFrom(resolveApiBase())
		},

		journeyId() {
			return journeyIdOf(this.entry)
		},
	},

	watch: {
		journeyId() {
			this.load()
		},
	},

	mounted() {
		this.load()
	},

	beforeUnmount() {
		this.unmountRun()
	},

	methods: {
		/**
		 * Read the journey through the portal's proxy, then mount its run.
		 *
		 * @return {Promise<void>}
		 */
		async load() {
			this.unmountRun()
			this.state = 'loading'
			const journeyId = this.journeyId
			const { state, journey } = await loadJourney({
				authBase: this.authBase,
				journeyId,
				token: adoptSessionToken(),
			})
			if (journeyId !== this.journeyId) {
				return
			}
			this.journey = journey
			if (state !== 'ready') {
				this.state = state
				return
			}
			try {
				const bundle = await loadJourneyBundle()
				if (journeyId !== this.journeyId || !this.$refs.mountPoint) {
					return
				}
				this.unmount = bundle.mount(this.$refs.mountPoint, {
					journey,
					endpoint: journeyRunEndpoint(this.authBase, journeyId),
					readToken: adoptSessionToken,
					submitLabel: this.words.submit,
					onSubmitted: () => {
						this.state = 'submitted'
						this.unmountRun()
					},
				})
				this.state = 'ready'
			} catch {
				this.state = 'failed'
			}
		},

		/**
		 * Take the run off the page, when one is mounted.
		 *
		 * @return {void}
		 */
		unmountRun() {
			if (typeof this.unmount === 'function') {
				const unmount = this.unmount
				this.unmount = null
				unmount()
			}
		},
	},
}
</script>

<style scoped>
.pq-journey-page {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-md, 1rem);
}
</style>
