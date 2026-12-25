/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Issue an account, invite someone, withdraw an invitation and withdraw a
 * pending account, from the admin app (identity-staff-account-screens
 * T04-T06).
 *
 * WHY THE GUARDED ROUTES AND NOT THE OBJECT FORM. Every one of these goes
 * through `PortalAccountAdminController` behind `portal.provision`: the
 * provision route de-duplicates the identity, the invite route mails the
 * secret so the clerk never sees it, and void and revoke refuse what is no
 * longer theirs to undo. A generic object form would skip all of that.
 *
 * WHY THIS MODULE IMPORTS NOTHING. The POST, the URL generator, the
 * translator and the date format are handed in by `src/customComponents.js`
 * and the widgets, so `tests/staff-account-screens.spec.mjs` runs it as a
 * plain node script, the same shape as `accessRequestActions.js`.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-issue-and-withdraw-accounts-through-the-validated-actions-req-isa-003
 */

/**
 * The sentence for a refusal, by the server's error code, then by status.
 */
const REFUSALS = {
	refused:
		'The account could not be issued. Check the organisation and the identity.',
	already_accepted:
		'This invitation was already accepted, so it cannot be withdrawn.',
	not_found: 'This invitation was not found in its organisation.',
	not_pending: 'Only an account that was never used can be withdrawn.',
	not_active: 'Only an active account can be closed.',
	reason_required: 'Give a reason.',
	mail_not_sent:
		'The invitation mail could not be sent, so nobody was invited. Try again.',
	withdrawn: 'This invitation was withdrawn. Invite the address again instead.',
}

/**
 * The sentence for a refusal of the provision-user route, by the
 * provisioner's word (NextcloudAccountProvisionerInterface).
 */
const PROVISION_USER_REFUSALS = {
	refused: 'Give the portal and the user.',
	unknown_user: 'There is no Nextcloud user with this id.',
	unknown_portal: 'There is no published portal with this name.',
	no_organisation:
		'This portal belongs to no organisation, so it has no accounts.',
	portal_mismatch: 'This portal belongs to another organisation.',
	mode_not_offered:
		'This portal does not offer sign-in with a Nextcloud account. Turn it on in the portal settings first.',
	conflict:
		'Another account already holds this user or this address. Nothing was changed.',
	not_active:
		'This user has an account that is not active. A clerk closed it, so nothing was changed.',
	unavailable: 'OpenRegister is not available, so nothing was saved.',
	verified_needs_email: 'Give the address you checked.',
}

/**
 * Refusals that read differently when an invitation is sent again.
 */
const RESEND_REFUSALS = {
	already_accepted:
		'This invitation was already accepted, so it is not sent again.',
}

/**
 * The English source sentence for a failed call.
 *
 * @param {object} error The rejected request.
 * @return {string}
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-issue-and-withdraw-accounts-through-the-validated-actions-req-isa-003
 */
export function failureKey(error) {
	const status = error?.response?.status ?? 0
	if (status === 403) {
		return 'You may not issue or withdraw portal accounts. Ask an administrator for this right.'
	}
	const code = String(error?.response?.data?.error || '')
	return REFUSALS[code] || 'The change could not be saved. Try again.'
}

/**
 * Whether an account can still be withdrawn: only one nobody used yet.
 *
 * @param {object|null} account The account row.
 * @return {boolean}
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-issue-and-withdraw-accounts-through-the-validated-actions-req-isa-003
 */
export function canWithdrawAccount(account) {
	return account?.status === 'pending'
}

/**
 * Whether an account can be closed: only one that is active, in use.
 *
 * @param {object|null} account The account row.
 * @return {boolean}
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
export function canCloseAccount(account) {
	return account?.status === 'active'
}

/**
 * A row's id, wherever the register put it.
 *
 * @param {object} row The row.
 * @return {string}
 */
function idOf(row) {
	return String(row?.uuid || row?.id || row?.['@self']?.id || '')
}

/**
 * A trimmed string.
 *
 * @param {unknown} value The value.
 * @return {string}
 */
function text(value) {
	return String(value ?? '').trim()
}

/**
 * What the provision route is sent for the dialog's fields: trimmed, the
 * audience a client unless the dialog says otherwise.
 *
 * @param {object|null} fields The dialog's fields.
 * @return {object} The body.
 */
function provisionBody(fields) {
	return {
		audience: text(fields?.audience) || 'client',
		organisation: text(fields?.organisation),
		identityType: text(fields?.identityType),
		identityRef: text(fields?.identityRef),
		email: text(fields?.email),
		verifiedEmail: fields?.verifiedEmail === true,
		displayName: text(fields?.displayName),
	}
}

/**
 * What the provision-user route is sent for the dialog's fields.
 *
 * @param {object|null} fields The dialog's fields.
 * @return {object} The body.
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
function provisionUserBody(fields) {
	return {
		portal: text(fields?.portal),
		uid: text(fields?.uid),
		email: text(fields?.email),
		verifiedEmail: fields?.verifiedEmail === true,
		audience: text(fields?.audience) || 'client',
	}
}

/**
 * What the ask still lacks: the portal and user, and an address for the tick.
 *
 * @param {object} body The provision-user body.
 * @return {string} The English source sentence, or ''.
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
function missingForProvisionUser(body) {
	if (body.portal === '' || body.uid === '') {
		return PROVISION_USER_REFUSALS.refused
	}
	return body.verifiedEmail && body.email === ''
		? PROVISION_USER_REFUSALS.verified_needs_email
		: ''
}

/**
 * What the admin is told after the route answered.
 *
 * @param {object} body The sent body.
 * @param {object} data The route's answer.
 * @param {(text: string, vars?: object) => string} translate Translator.
 * @return {{ok: boolean, message: string}}
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
function provisionedOutcome(body, data, translate) {
	const vars = { uid: body.uid, portal: body.portal }
	const key =
		data.isNew === false
			? '{uid} already has an active account on {portal}. Nothing was changed.'
			: '{uid} can now sign in to {portal} with their Nextcloud account.'
	return { ok: true, message: translate(key, vars) }
}

/**
 * What the invitation route is sent for the dialog's fields: trimmed, the
 * audience a client unless the dialog says otherwise.
 *
 * @param {object|null} fields The dialog's fields.
 * @return {{email: string, organisation: string, audience: string}} The body.
 */
function invitationBody(fields) {
	return {
		email: text(fields?.email),
		organisation: text(fields?.organisation),
		audience: text(fields?.audience) || 'client',
	}
}

/**
 * What an issue still lacks before it may be sent: the organisation, then an
 * identity reference or an e-mail address; '' when nothing.
 *
 * @param {object} body The provision body.
 * @return {string} The English source sentence, or ''.
 */
function missingForIssue(body) {
	if (body.organisation === '') {
		return 'Give the organisation the account belongs to.'
	}
	if (body.identityRef === '' && body.email === '') {
		return 'Give an identity reference or an e-mail address.'
	}
	return ''
}

/**
 * @param {object} error The refused call's error.
 * @param {Record<string, string>} refusals The sentences of the refusals the caller knows, by code.
 * @return {string} The caller's own sentence for the refusal, else the general one.
 */
function refusalKey(error, refusals) {
	const own = refusals[String(error?.response?.data?.error || '')]
	return own || failureKey(error)
}

/**
 * The calls behind the dialogs and row actions.
 *
 * @param {object} deps Collaborators.
 * @param {(url: string, body: object) => Promise<object>} deps.post POSTs JSON; rejects with `{response: {status, data}}` on a non-2xx.
 * @param {(path: string, params?: object) => string} deps.generateUrl Nextcloud's URL generator.
 * @param {(text: string, vars?: object) => string} deps.translate Translator.
 * @param {(iso: string) => string} deps.formatDate Formats a date for the clerk.
 * @return {object} `issue`, `invite`, `withdrawInvitation`, `voidAccount`, `closeAccount`, each answering `{ok, message}`.
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-issue-and-withdraw-accounts-through-the-validated-actions-req-isa-003
 */
export function createStaffAccountActions({
	post,
	generateUrl,
	translate,
	formatDate,
}) {
	/**
	 * Post, and turn a refusal into a sentence.
	 *
	 * @param {string} path The app path.
	 * @param {object} params URL parameters.
	 * @param {object} body The JSON body.
	 * @param refusals
	 * @return {Promise<{ok: boolean, data?: object, message?: string}>}
	 */
	async function send(path, params, body, refusals = {}) {
		try {
			const response = await post(generateUrl(path, params), body)
			return { ok: true, data: response?.data || {} }
		} catch (error) {
			return { ok: false, message: translate(refusalKey(error, refusals)) }
		}
	}

	/**
	 * What the desk is told after the provision answered: issued, or refused
	 * because the identity already has an account.
	 *
	 * @param {object} data The provision's answer.
	 * @return {{ok: boolean, message: string}} The outcome.
	 */
	function issuedOutcome(data) {
		if (data.isNew === false) {
			return {
				ok: false,
				message: translate(
					'An account for this identity already exists, so no second account was made.',
				),
			}
		}
		return {
			ok: true,
			message: translate(
				'The account is issued. It becomes active when its owner signs in for the first time.',
			),
		}
	}

	/**
	 * What the desk is told after an invitation went out: to whom, and until
	 * when it is valid.
	 *
	 * @param {string} email The invited address.
	 * @param {object} data The invitation route's answer.
	 * @return {{ok: boolean, message: string}} The outcome.
	 */
	function invitedOutcome(email, data) {
		return {
			ok: true,
			message: translate(
				'Invitation sent to {email}. It is valid until {date}.',
				{
					email,
					date: formatDate(String(data.expiresAt || '')),
				},
			),
		}
	}

	return {
		/**
		 * Give an existing Nextcloud user an active account on a portal that
		 * offers sign-in with a Nextcloud account (the twin of
		 * `occ portaliq:account:provision`).
		 *
		 * @param {object} fields `portal`, `uid`, `email`, `verifiedEmail`.
		 * @return {Promise<{ok: boolean, message: string}>}
		 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
		 */
		async provisionUser(fields) {
			const body = provisionUserBody(fields)
			const missing = missingForProvisionUser(body)
			if (missing !== '') {
				return { ok: false, message: translate(missing) }
			}
			const sent = await send(
				'/apps/portaliq/api/accounts/provision-user',
				{},
				body,
				PROVISION_USER_REFUSALS,
			)
			return sent.ok ? provisionedOutcome(body, sent.data, translate) : sent
		},

		/**
		 * Issue an account at the desk, through the provision route.
		 *
		 * @param {object} fields The dialog's fields.
		 * @return {Promise<{ok: boolean, message: string}>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-issue-and-withdraw-accounts-through-the-validated-actions-req-isa-003
		 */
		async issue(fields) {
			const body = provisionBody(fields)
			const missing = missingForIssue(body)
			if (missing !== '') {
				return { ok: false, message: translate(missing) }
			}
			const sent = await send(
				'/apps/portaliq/api/accounts/provision',
				{},
				body,
			)
			if (sent.ok === false) {
				return sent
			}
			return issuedOutcome(sent.data)
		},

		/**
		 * Invite an address. The answer carries the expiry, never the link.
		 *
		 * @param {object} fields `email`, `organisation`, `audience`.
		 * @return {Promise<{ok: boolean, message: string}>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-invite-an-address-and-portaliq-mails-it-req-isa-001
		 */
		async invite(fields) {
			const body = invitationBody(fields)
			if (body.email === '' || body.organisation === '') {
				return {
					ok: false,
					message: translate('Give the address and the organisation.'),
				}
			}
			const sent = await send('/apps/portaliq/api/invitations', {}, body)
			if (sent.ok === false) {
				return sent
			}
			return invitedOutcome(body.email, sent.data)
		},

		/**
		 * Withdraw an invitation that was not accepted.
		 *
		 * @param {object} row The invitation row.
		 * @return {Promise<{ok: boolean, message: string}>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-see-and-withdraw-invitations-req-isa-002
		 */
		async withdrawInvitation(row) {
			const id = idOf(row)
			if (id === '') {
				return { ok: false, message: translate(failureKey(null)) }
			}
			const sent = await send(
				'/apps/portaliq/api/invitations/{id}/revoke',
				{ id },
				{
					organisation: text(row?.organisation),
				},
			)
			return sent.ok
				? {
						ok: true,
						message: translate(
							'The invitation is withdrawn. Its link admits nobody now.',
						),
					}
				: sent
		},

		/**
		 * Send an invitation that was not accepted again, with a new link.
		 *
		 * @param {object} row The invitation row.
		 * @return {Promise<{ok: boolean, message: string}>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-send-an-invitation-again-req-isa-011
		 */
		async resendInvitation(row) {
			const id = idOf(row)
			if (id === '') {
				return { ok: false, message: translate(failureKey(null)) }
			}
			const sent = await send(
				'/apps/portaliq/api/invitations/{id}/resend',
				{ id },
				{ organisation: text(row?.organisation) },
				RESEND_REFUSALS,
			)
			if (sent.ok === false) {
				return sent
			}
			return {
				ok: true,
				message: translate(
					'Invitation sent again to {email}. It is valid until {date}.',
					{
						email: text(row?.email),
						date: formatDate(String(sent.data.expiresAt || '')),
					},
				),
			}
		},

		/**
		 * Withdraw a pending account, with the reason on the row.
		 *
		 * @param {object} account The account row.
		 * @param {string} reason Why.
		 * @return {Promise<{ok: boolean, message: string}>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-issue-and-withdraw-accounts-through-the-validated-actions-req-isa-003
		 */
		async voidAccount(account, reason) {
			if (text(reason) === '') {
				return { ok: false, message: translate('Give a reason.') }
			}
			const sent = await send(
				'/apps/portaliq/api/accounts/void',
				{},
				{
					subjectRef: text(account?.subjectRef),
					reason: text(reason),
				},
			)
			return sent.ok
				? { ok: true, message: translate('The account is withdrawn.') }
				: sent
		},

		/**
		 * Close an active account, with the reason on it; its sessions are
		 * revoked by the route.
		 *
		 * @param {object} account The account row.
		 * @param {string} reason Why it is closed.
		 * @return {Promise<{ok: boolean, message: string}>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
		 */
		async closeAccount(account, reason) {
			if (text(reason) === '') {
				return { ok: false, message: translate('Give a reason.') }
			}
			const sent = await send(
				'/apps/portaliq/api/accounts/close',
				{},
				{
					subjectRef: text(account?.subjectRef),
					reason: text(reason),
				},
			)
			return sent.ok
				? {
						ok: true,
						message: translate(
							'The account is closed and signed out everywhere.',
						),
					}
				: sent
		},
	}
}

/**
 * The object-store list each staff action changes, handed to `reload` so the
 * host can fetch that list again in place (a full page reload would drop the
 * toast that says what happened, REQ-ISA-011).
 */
export const INVITATION_LIST = 'portaliq-portalInvitation'
export const ACCOUNT_LIST = 'portaliq-portalAccount'

/**
 * The header and row actions the manifest names by handler.
 *
 * Issue and invite open a dialog that submits itself, so a refusal is shown
 * in the dialog and the clerk can correct it; the dialog closes with the
 * success sentence, or with null when cancelled.
 *
 * @param {object} deps Collaborators.
 * @param {object} deps.actions What `createStaffAccountActions` returns.
 * @param {(submit: Function) => Promise<string|null>} deps.openIssue Opens IssueAccountDialog.
 * @param {(submit: Function) => Promise<string|null>} deps.openInvite Opens InviteDialog.
 * @param {(submit: Function) => Promise<string|null>} [deps.openProvisionUser] Opens ProvisionUserDialog.
 * @param {(row: object) => Promise<boolean>} deps.confirmWithdrawInvitation Asks before withdrawing.
 * @param {(text: string) => void} deps.notify Success toast.
 * @param {(text: string) => void} deps.notifyError Error toast.
 * @param {(list: string) => void} deps.reload Fetches the named list (INVITATION_LIST, ACCOUNT_LIST) again.
 * @return {{issueAccount: Function, inviteSomeone: Function, resendInvitation: Function, withdrawInvitation: Function}}
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-see-and-withdraw-invitations-req-isa-002
 */
export function createStaffAccountHandlers({
	actions,
	openIssue,
	openInvite,
	openProvisionUser,
	confirmWithdrawInvitation,
	notify,
	notifyError,
	reload,
}) {
	/**
	 * Report a dialog's outcome.
	 *
	 * @param {string|null} message The success sentence, or null.
	 * @param {string} list The list the action changed.
	 * @return {boolean}
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-send-an-invitation-again-req-isa-011
	 */
	function closed(message, list) {
		if (typeof message !== 'string' || message === '') {
			return false
		}
		notify(message)
		reload(list)
		return true
	}

	return {
		/**
		 * `Issue an account` on the Accounts page.
		 *
		 * @return {Promise<boolean>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-issue-and-withdraw-accounts-through-the-validated-actions-req-isa-003
		 */
		async issueAccount() {
			return closed(
				await openIssue((fields) => actions.issue(fields)),
				ACCOUNT_LIST,
			)
		},

		/**
		 * `Give a Nextcloud user access` on the Accounts page.
		 *
		 * @return {Promise<boolean>}
		 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
		 */
		async provisionNextcloudUser() {
			if (typeof openProvisionUser !== 'function') {
				return false
			}
			return closed(
				await openProvisionUser((fields) => actions.provisionUser(fields)),
				ACCOUNT_LIST,
			)
		},

		/**
		 * `Invite someone` on the Accounts and Invitations pages.
		 *
		 * @return {Promise<boolean>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-invite-an-address-and-portaliq-mails-it-req-isa-001
		 */
		async inviteSomeone() {
			return closed(
				await openInvite((fields) => actions.invite(fields)),
				INVITATION_LIST,
			)
		},

		/**
		 * `Opnieuw versturen` on an Invitations row.
		 *
		 * @param {{item: object}} payload The row action payload.
		 * @return {Promise<boolean>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-send-an-invitation-again-req-isa-011
		 */
		async resendInvitation({ item }) {
			const outcome = await actions.resendInvitation(item)
			if (outcome.ok === false) {
				notifyError(outcome.message)
				return false
			}
			notify(outcome.message)
			reload(INVITATION_LIST)
			return true
		},

		/**
		 * `Withdraw invitation` on an Invitations row.
		 *
		 * @param {{item: object}} payload The row action payload.
		 * @return {Promise<boolean>}
		 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-see-and-withdraw-invitations-req-isa-002
		 */
		async withdrawInvitation({ item }) {
			if ((await confirmWithdrawInvitation(item)) !== true) {
				return false
			}
			const outcome = await actions.withdrawInvitation(item)
			if (outcome.ok === false) {
				notifyError(outcome.message)
				return false
			}
			notify(outcome.message)
			reload(INVITATION_LIST)
			return true
		},
	}
}
