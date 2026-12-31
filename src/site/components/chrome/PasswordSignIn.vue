<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		THE ACCOUNT'S FIELDS IN THE PAGE (portal-sign-in-in-page).

		The form posts straight to the instance's own sign-in (`/login`), never
		to this app: the password is the platform's business, as it was when
		the button led to its login page. The post is made from this page
		(`signInInPage`), so the visitor never meets the platform's page: a
		signed-in visitor goes on to the account route, which mints the portal
		session and returns to the site, and a wrong password shows the card's
		own message here. An account with a second step continues on the
		platform's challenge page and comes back to the account route.

		The platform refuses a post without its request token, so the token is
		read the moment the visitor sends from the platform's own sign-in page,
		which stores it in the visitor's session as it renders (a token from
		`/csrftoken` alone was not stored for a visitor without a session, and
		the platform then sent them to its own sign-in page). `/csrftoken` is
		the fallback when that page carries none.
	-->
	<div class="pq-password-signin-wrap">
		<form
			ref="form"
			class="pq-password-signin"
			method="post"
			:action="loginAction"
			data-testid="site-signin-password-form"
			@submit="send">
			<div class="pq-password-signin__field">
				<label class="pq-password-signin__label" :for="`${id}-user`">{{
					userLabel
				}}</label>
				<input
					:id="`${id}-user`"
					ref="user"
					v-model="user"
					class="pq-password-signin__input"
					name="user"
					type="text"
					autocomplete="username"
					autocapitalize="none"
					spellcheck="false"
					required
					:placeholder="userPlaceholder || undefined"
					data-testid="site-signin-password-user" />
			</div>
			<div class="pq-password-signin__field">
				<label class="pq-password-signin__label" :for="`${id}-password`">{{
					passwordLabel
				}}</label>
				<input
					:id="`${id}-password`"
					class="pq-password-signin__input"
					name="password"
					type="password"
					autocomplete="current-password"
					required
					data-testid="site-signin-password-password" />
			</div>
			<input type="hidden" name="requesttoken" :value="token" />
			<input type="hidden" name="redirect_url" :value="redirectUrl" />
			<input type="hidden" name="timezone" :value="timezone" />
			<input type="hidden" name="timezone_offset" :value="timezoneOffset" />
			<div class="pq-password-signin__row">
				<button
					type="submit"
					class="pq-password-signin__button"
					:disabled="sending"
					data-testid="site-account-signin-route"
					data-mode="nextcloud">
					{{ buttonLabel }}
				</button>
				<!-- The instance's passwordless sign-in, when the card turns it on and the browser can (passkey-sign-in-on-the-card). -->
				<button
					v-if="showPasskey"
					type="button"
					class="pq-password-signin__button pq-password-signin__button--passkey"
					:disabled="sending"
					data-testid="site-signin-passkey"
					@click="sendPasskey">
					{{ passkeyLabel }}
				</button>
				<!-- The portal's own reset (client-password-reset-in-the-portal): a client never meets the platform's lost-password page. -->
				<button
					v-if="ownReset"
					type="button"
					class="utrecht-link pq-password-signin__lost"
					:aria-expanded="resetting ? 'true' : 'false'"
					data-testid="site-signin-lost-password"
					@click="toggleReset">
					{{ lostPasswordLabel }}
				</button>
				<a
					v-else-if="lostPasswordUrl"
					class="utrecht-link pq-password-signin__lost"
					:href="lostPasswordUrl"
					data-testid="site-signin-lost-password">
					{{ lostPasswordLabel }}
				</a>
			</div>
			<p v-if="failed" class="pq-password-signin__error" role="alert">
				{{ failed === 'refused' ? wrongPasswordLabel : failedLabel }}
			</p>
		</form>
		<form
			v-if="resetLink && ownReset"
			class="pq-password-signin pq-password-signin--set"
			data-testid="site-signin-set-form"
			@submit.prevent="sendNewPassword">
			<p
				v-if="newPasswordState === 'done'"
				class="pq-password-signin__note"
				role="status"
				data-testid="site-signin-set-done">
				{{ passwordSetLabel }}
			</p>
			<template v-else>
				<div class="pq-password-signin__field">
					<label class="pq-password-signin__label" :for="`${id}-new`">{{
						newPasswordLabel
					}}</label>
					<input
						:id="`${id}-new`"
						v-model="newPassword"
						class="pq-password-signin__input"
						name="new-password"
						type="password"
						autocomplete="new-password"
						required
						data-testid="site-signin-set-password" />
				</div>
				<div class="pq-password-signin__row">
					<button
						type="submit"
						class="pq-password-signin__button"
						:disabled="newPasswordSending"
						data-testid="site-signin-set-send">
						{{ setPasswordButtonLabel }}
					</button>
				</div>
				<p
					v-if="newPasswordState !== ''"
					class="pq-password-signin__error"
					role="alert"
					data-testid="site-signin-set-error">
					{{ newPasswordMessage }}
				</p>
			</template>
		</form>
		<form
			v-if="resetting"
			class="pq-password-signin pq-password-signin--reset"
			data-testid="site-signin-reset-form"
			@submit.prevent="sendReset">
			<p
				v-if="resetSent"
				class="pq-password-signin__note"
				role="status"
				data-testid="site-signin-reset-sent">
				{{ resetSentLabel }}
			</p>
			<template v-else>
				<div class="pq-password-signin__field">
					<label class="pq-password-signin__label" :for="`${id}-reset`">{{
						userLabel
					}}</label>
					<input
						:id="`${id}-reset`"
						v-model="resetEmail"
						class="pq-password-signin__input"
						name="email"
						type="email"
						autocomplete="email"
						required
						:placeholder="userPlaceholder || undefined"
						data-testid="site-signin-reset-email" />
				</div>
				<div class="pq-password-signin__row">
					<button
						type="submit"
						class="pq-password-signin__button"
						:disabled="resetSending"
						data-testid="site-signin-reset-send">
						{{ resetButtonLabel }}
					</button>
				</div>
				<p v-if="resetFailed" class="pq-password-signin__error" role="alert">
					{{ failedLabel }}
				</p>
			</template>
		</form>
	</div>
</template>

<script>
import {
	passkeySupported,
	signInWithPasskey,
	webauthnAddresses,
} from '../../lib/passkeySignIn.js'
import {
	loginOutcome,
	platformAddresses,
	requestReset,
	requestTokenFromPage,
	resetAddress,
	setNewPassword,
	takeResetLink,
} from '../../lib/passwordSignIn.js'

let counter = 0

/**
 * The `nextcloud` way in as fields in the page.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page
 */
export default {
	name: 'PasswordSignIn',

	props: {
		/** The account route's address (`/…/session/nextcloud?portal=…`), where the platform sends the browser after signing in. */
		href: { type: String, required: true },
		userLabel: { type: String, default: 'E-mailadres' },
		userPlaceholder: { type: String, default: '' },
		passwordLabel: { type: String, default: 'Wachtwoord' },
		buttonLabel: { type: String, default: 'Inloggen' },
		lostPasswordUrl: { type: String, default: '' },
		lostPasswordLabel: { type: String, default: 'Wachtwoord vergeten?' },
		/** The reset form's button. */
		resetButtonLabel: { type: String, default: 'Stuur een link' },
		/** What the reset says once sent; it says nothing about whether the address has an account. */
		resetSentLabel: {
			type: String,
			default:
				'Hoort dit adres bij een account? Dan krijg je zo een mail met een link om een nieuw wachtwoord te kiezen.',
		},

		failedLabel: {
			type: String,
			default: 'Inloggen lukt nu niet. Probeer het later opnieuw.',
		},

		/** The new-password form's field label, for a person who opened the mailed link. */
		newPasswordLabel: { type: String, default: 'Nieuw wachtwoord' },
		/** The new-password form's button. */
		setPasswordButtonLabel: { type: String, default: 'Wachtwoord opslaan' },

		/** What the page says once the new password is set. */
		passwordSetLabel: {
			type: String,
			default: 'Je nieuwe wachtwoord is opgeslagen. Je kunt nu inloggen.',
		},

		/** What the page says when the mailed link is used up, expired or wrong. */
		invalidLinkLabel: {
			type: String,
			default:
				'Deze link werkt niet meer. Vraag een nieuwe link aan via "Wachtwoord vergeten".',
		},

		/** What the page says when the platform's password rules refuse the new password. */
		passwordRefusedLabel: {
			type: String,
			default:
				'Dit wachtwoord is niet toegestaan. Kies een langer of moeilijker wachtwoord.',
		},

		/** What the card says when the platform did not accept the e-mail address and password. */
		wrongPasswordLabel: {
			type: String,
			default:
				'Het e-mailadres of het wachtwoord klopt niet. Controleer beide en probeer het opnieuw.',
		},

		/** The passkey button's text, from the card's `passkey`; empty when the card does not turn passkeys on. */
		passkeyLabel: { type: String, default: '' },
	},

	data() {
		counter += 1
		return {
			id: `pq-password-signin-${counter}`,
			// Read once, and taken out of the address bar, so the token does not stay in the page's address.
			mailedLink: takeResetLink(
				typeof window === 'undefined' ? undefined : window,
			),

			user: '',
			token: '',
			sending: false,
			failed: false,
			resetting: false,
			resetEmail: '',
			resetSending: false,
			resetSent: false,
			resetFailed: false,
			newPassword: '',
			newPasswordSending: false,
			newPasswordState: '',
		}
	},

	computed: {
		/**
		 * @return {boolean} Whether the passkey button shows: the card turns it on and the browser has WebAuthn.
		 * @spec openspec/changes/passkey-sign-in-on-the-card/specs/portal-ways-in/spec.md#scenario-no-passkey-support-offers-no-button
		 */
		showPasskey() {
			return this.passkeyLabel !== '' && passkeySupported()
		},

		/**
		 * @return {{url: string, portal: string}} The portal's own reset, from the account route.
		 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
		 */
		reset() {
			return resetAddress(this.href)
		},

		/**
		 * @return {boolean} Whether "Vergeten?" opens the portal's own reset.
		 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
		 */
		ownReset() {
			return this.reset.url !== ''
		},

		/**
		 * @return {{userId: string, token: string}|null} The mailed link's account and token from the page's address.
		 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
		 */
		resetLink() {
			return this.mailedLink
		},

		/** @return {string} What the new-password form says about a failed try. */
		newPasswordMessage() {
			if (this.newPasswordState === 'refused') {
				return this.passwordRefusedLabel
			}
			return this.newPasswordState === 'invalid'
				? this.invalidLinkLabel
				: this.failedLabel
		},

		/**
		 * @return {{login: string, token: string, redirect: string}} The platform's addresses.
		 */
		addresses() {
			return platformAddresses(this.href)
		},

		/** @return {string} Where the form posts. */
		loginAction() {
			return this.addresses.login
		},

		/** @return {string} Where the platform sends the browser after signing in. */
		redirectUrl() {
			return this.addresses.redirect
		},

		/** @return {string} The visitor's time zone, as the platform's own form sends it. */
		timezone() {
			try {
				return Intl.DateTimeFormat().resolvedOptions().timeZone || ''
			} catch {
				return ''
			}
		},

		/** @return {string} The visitor's offset from UTC in hours, as the platform's own form sends it. */
		timezoneOffset() {
			return String(-new Date().getTimezoneOffset() / 60)
		},
	},

	methods: {
		/**
		 * Sign in with a passkey for the login name typed on the card, then
		 * return through the account route as the password form does. Every
		 * other ending shows the password form's own failure message.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/passkey-sign-in-on-the-card/specs/portal-ways-in/spec.md#scenario-a-resident-signs-in-with-a-passkey
		 * @spec openspec/changes/passkey-sign-in-on-the-card/specs/portal-ways-in/spec.md#scenario-a-failed-passkey-sign-in-says-so-plainly
		 */
		async sendPasskey() {
			const loginName = this.user.trim()
			if (loginName === '') {
				this.$refs.user.reportValidity()
				return
			}
			this.sending = true
			this.failed = false
			if ((await this.passkeySignedIn(loginName)) && this.redirectUrl !== '') {
				window.location.assign(this.redirectUrl)
				return
			}
			this.sending = false
			this.failed = true
		},

		/**
		 * Fetch the request token, then drive the instance's passwordless sign-in.
		 *
		 * @param {string} loginName The login name as typed on the card.
		 * @return {Promise<boolean>} True when the instance signed the resident in.
		 * @spec openspec/changes/passkey-sign-in-on-the-card/specs/portal-ways-in/spec.md#scenario-a-resident-signs-in-with-a-passkey
		 */
		async passkeySignedIn(loginName) {
			const token = await this.fetchToken()
			if (token === '') {
				return false
			}
			return signInWithPasskey({
				loginName,
				token,
				addresses: webauthnAddresses(this.addresses.login),
			})
		},

		/**
		 * Open or close the reset form, carrying the address already typed.
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
		 */
		toggleReset() {
			this.resetting = !this.resetting
			if (this.resetting && this.resetEmail === '') {
				this.resetEmail = this.user
			}
		},

		/**
		 * Ask the portal's own reset for a link.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
		 */
		async sendReset() {
			this.resetSending = true
			this.resetFailed = false
			const accepted = await requestReset({
				...this.reset,
				email: this.resetEmail.trim(),
			})
			this.resetSending = false
			this.resetSent = accepted
			this.resetFailed = !accepted
		},

		/**
		 * Set the new password with the mailed link's token. A refused password
		 * keeps the form for another try; a set password ends it.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
		 */
		async sendNewPassword() {
			this.newPasswordSending = true
			this.newPasswordState = ''
			this.newPasswordState = await setNewPassword({
				...this.reset,
				...this.resetLink,
				password: this.newPassword,
			})
			this.newPasswordSending = false
			if (this.newPasswordState === 'done') {
				this.newPassword = ''
			}
		},

		/**
		 * The request token from the platform's sign-in page, else from `/csrftoken`.
		 *
		 * @return {Promise<string>} The token, '' when neither gives one.
		 */
		async fetchToken() {
			try {
				const page = await fetch(this.addresses.login, {
					credentials: 'same-origin',
					headers: { Accept: 'text/html' },
				})
				const token = page.ok ? requestTokenFromPage(await page.text()) : ''
				if (token !== '') {
					return token
				}
			} catch {
				// Fall through to the platform's token route.
			}
			try {
				const response = await fetch(this.addresses.token, {
					credentials: 'same-origin',
					headers: { Accept: 'application/json' },
				})
				const body = response.ok ? await response.json() : null
				return String(body?.token || '')
			} catch {
				return ''
			}
		},

		/**
		 * Fetch the platform's request token, then send the form.
		 *
		 * @param {SubmitEvent} event The submit.
		 * @return {Promise<void>}
		 */
		async send(event) {
			if (this.token !== '') {
				return
			}
			event.preventDefault()
			this.sending = true
			this.failed = false
			this.token = await this.fetchToken()
			if (this.token === '') {
				this.sending = false
				this.failed = true
				return
			}
			await this.$nextTick()
			await this.signInInPage()
		},

		/**
		 * Post the card to the platform's sign-in from the page, so the visitor
		 * never sees the platform's own page: a wrong password stays on this card,
		 * a signed-in visitor goes on to the account route, and an account with a
		 * second step continues on the platform's challenge page, which comes back
		 * to the account route afterwards.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-nextcloud-account-login/spec.md#scenario-a-wrong-password-stays-on-the-portal-page
		 */
		async signInInPage() {
			const body = new URLSearchParams(new FormData(this.$refs.form))
			// The account route mints the session and its token travels in the
			// address fragment, so it is opened by the browser after this post.
			body.set('redirect_url', '')
			let outcome
			let finalUrl = ''
			try {
				const response = await fetch(this.addresses.login, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { Accept: 'text/html' },
					body,
				})
				finalUrl = response.url
				outcome = response.ok
					? loginOutcome(finalUrl, this.addresses.login)
					: 'wrong-password'
			} catch {
				outcome = 'wrong-password'
			}
			const back = this.redirectUrl || '/'
			if (outcome === 'signed-in') {
				window.location.assign(back)
				return
			}
			if (outcome === 'second-step') {
				const challenge = new URL(finalUrl, window.location.origin)
				challenge.searchParams.set('redirect_url', back)
				window.location.assign(challenge.pathname + challenge.search)
				return
			}
			this.sending = false
			this.failed = 'refused'
		},
	},
}
</script>
