// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// V1 custom-component registry — kept for backward-compatibility reference.
//
// *** V2 WAY: use src/registry.js instead. ***
//
// This file is the v1 "page-only" registry consumed by CnAppRoot's
// `customComponents` prop. It works for v1 manifests and during the
// v1 → v2 transition period. Once the app fully migrates to a v2 manifest
// and no longer needs the `customComponents` prop, this file can be removed
// and the import in main.js deleted.
//
// CnAppRoot will emit a console.warn once per mount when a v2 manifest is
// loaded alongside a non-empty `customComponents` prop. That is expected
// behaviour during the transition; it does not break anything.
//
// Every COMPONENT entry here has an equivalent `kind: "page"` entry in
// src/registry.js. `openPortalSite` is the exception and the reason this file
// cannot be retired: it is a handler FUNCTION, not a component. The v2
// registry's five kinds are widget | modal | page | form-field | cell-renderer,
// none of which is a handler, and the manifest action dispatcher resolves
// `handler` strings against THIS map only (never `cnRegistry`). Retiring this
// file needs a handler kind in the library first.
//
// Resolution order at runtime (v1 path):
//   1. Built-in page types          (CnIndexPage, CnDetailPage, …)
//   2. Built-in widget types        (version-info, register-mapping, …)
//   3. customComponents (this file) ← consumer-injected components
//
// See hydra ADR-036 for the v2 registry design.

import { getCurrentUser } from '@nextcloud/auth'
import axios from '@nextcloud/axios'
import { translatePlural as n, translate as t } from '@nextcloud/l10n'
import { generateOcsUrl, generateUrl } from '@nextcloud/router'
import FormEmbedDialog from './dialogs/FormEmbedDialog.vue'
import InviteDialog from './dialogs/InviteDialog.vue'
import IssueAccountDialog from './dialogs/IssueAccountDialog.vue'
import LinkFormDialog from './dialogs/LinkFormDialog.vue'
import MailTemplateDialog from './dialogs/MailTemplateDialog.vue'
import NewPortalDialog from './dialogs/NewPortalDialog.vue'
import NewsItemDialog from './dialogs/NewsItemDialog.vue'
import ProvisionUserDialog from './dialogs/ProvisionUserDialog.vue'
import RefuseAccessRequestDialog from './dialogs/RefuseAccessRequestDialog.vue'
import RevealDecisionDialog from './dialogs/RevealDecisionDialog.vue'
import RevealedContactDialog from './dialogs/RevealedContactDialog.vue'
import { createPageSaver } from './editor/pageSaver.js'
import { createAccessRequestHandlers } from './lib/accessRequestActions.js'
import { createConnectionHandlers } from './lib/connectionRegistry.js'
import { spawnLookDialog } from './lib/dialogLook.js'
import { createFormBindingEmbed } from './lib/formBindingEmbed.js'
import { createFormBindingPreview } from './lib/formBindingPreview.js'
import {
	showConfirmation,
	showError,
	showInfo,
	showSuccess,
	showWarning,
} from './lib/lazyDialogs.js'
import { refreshList } from './lib/listRefresh.js'
import {
	createMailTemplateApi,
	createMailTemplateHandlers,
} from './lib/mailTemplateEditing.js'
import { createNewsApi, createNewsHandlers, NEWS_LIST } from './lib/newsAuthoring.js'
import { createOpenPortalSite } from './lib/openPortalSite.js'
import { createPageVisibilityHandlers } from './lib/pageVisibility.js'
import {
	createPortalProvisioning,
	createPortalProvisioningHandlers,
} from './lib/portalProvisioning.js'
import { portalOptionsOf, userOptionsOf } from './lib/provisionUserOptions.js'
import { createPublicationReportHandlers } from './lib/publicationReportActions.js'
import { createRevealHandlers } from './lib/revealActions.js'
import { createSessionHandlers } from './lib/sessionActions.js'
import { createSiteReloadHandlers } from './lib/siteReload.js'
import {
	createStaffAccountActions,
	createStaffAccountHandlers,
} from './lib/staffAccountActions.js'
import { createSubmissionHandlers } from './lib/submissionActions.js'

/**
 * The `Open portal` row action, wired to Nextcloud's URL generator, toast and
 * translator. The factory itself imports none of them so it stays loadable in
 * `tests/open-portal-site.spec.mjs` — see src/lib/openPortalSite.js.
 */
const openPortalSite = createOpenPortalSite({
	generateUrl,
	notify: showInfo,
	translate: (text) => t('portaliq', text),
})

/**
 * The Grant and Refuse row actions on the Access requests page (#797), wired
 * to the POST, the confirmation, the refusal dialog and the toasts. The
 * factory imports none of them so `tests/access-requests.spec.mjs` can run it
 * as a plain node script; see src/lib/accessRequestActions.js.
 */
const accessRequestHandlers = createAccessRequestHandlers({
	post: (url, body) => axios.post(url, body),
	generateUrl,
	confirmGrant: (row) =>
		showConfirmation({
			name: t('portaliq', 'Grant this request?'),
			text: t('portaliq', '{name} can then see the cases of {party}.', {
				name: row?.displayName || row?.subjectRef || '',
				party: row?.onBehalfOf || '',
			}),
			labelConfirm: t('portaliq', 'Grant'),
			labelReject: t('portaliq', 'Cancel'),
		}),
	askReason: () => spawnLookDialog(RefuseAccessRequestDialog),
	notify: showSuccess,
	notifyError: showError,
	translate: (text) => t('portaliq', text),
	// A row handler gets no handle on the list, so the page reloads to show
	// the answered request in its new state.
	reload: () => window.location.reload(),
})

/**
 * The Handled and Not applicable row actions on the Error reports page
 * (publication-error-reports-and-withheld-notices REQ-PER-002). See
 * src/lib/publicationReportActions.js.
 */
const publicationReportHandlers = createPublicationReportHandlers({
	post: (url, body) => axios.post(url, body),
	generateUrl,
	notify: showSuccess,
	notifyError: showError,
	translate: (text) => t('portaliq', text),
	reload: () => window.location.reload(),
})

/**
 * The `Check form` row action on the Request forms page
 * (portal-intake-form-as-an-object T03): says which form a binding opens
 * today, or that it opens none and why. See src/lib/formBindingPreview.js.
 */
const formBindingPreview = createFormBindingPreview({
	post: (url, body) => axios.post(url, body),
	generateUrl,
	notify: showSuccess,
	notifyWarning: showWarning,
	notifyError: showError,
	translate: (text, vars) => t('portaliq', text, vars),
})
/**
 * `Issue an account` and `Invite someone` on the Accounts and Invitations
 * pages, and `Withdraw invitation` on an Invitations row
 * (identity-staff-account-screens T04, T05). Each goes through
 * PortalAccountAdminController behind portal.provision. The dialogs submit
 * themselves so a refusal is shown where the clerk can correct it; see
 * src/lib/staffAccountActions.js.
 */
const formBindingEmbed = createFormBindingEmbed({
	post: (url, body) => axios.post(url, body),
	generateUrl,
	openDialog: (props) => spawnLookDialog(FormEmbedDialog, props),
	notifyError: showError,
	translate: (text) => t('portaliq', text),
})
const staffAccountHandlers = createStaffAccountHandlers({
	actions: createStaffAccountActions({
		post: (url, body) => axios.post(url, body),
		generateUrl,
		translate: (text, vars) => t('portaliq', text, vars),
		formatDate: (iso) => {
			const date = new Date(iso)
			return Number.isNaN(date.getTime()) ? iso : date.toLocaleDateString()
		},
	}),
	openIssue: (submit) => spawnLookDialog(IssueAccountDialog, { submit }),
	openInvite: (submit) => spawnLookDialog(InviteDialog, { submit }),
	// The twin of `occ portaliq:account:provision`: the portals come from
	// OpenRegister's portal list, the users from Nextcloud's own autocomplete.
	openProvisionUser: (submit) =>
		spawnLookDialog(ProvisionUserDialog, {
			submit,
			loadPortals: async () =>
				portalOptionsOf(
					(
						await axios.get(
							generateUrl(
								'/apps/openregister/api/objects/portaliq/portal',
							) + '?_limit=200',
						)
					)?.data?.results,
				),
			searchUsers: async (query) =>
				userOptionsOf(
					(
						await axios.get(generateOcsUrl('core/autocomplete/get'), {
							params: {
								search: query,
								itemType: ' ',
								itemId: ' ',
								'shareTypes[]': 0,
								limit: 20,
							},
						})
					)?.data,
				),
		}),
	confirmWithdrawInvitation: (row) =>
		showConfirmation({
			name: t('portaliq', 'Withdraw this invitation?'),
			text: t(
				'portaliq',
				'The link sent to {email} admits nobody after this.',
				{
					email: row?.email || '',
				},
			),
			labelConfirm: t('portaliq', 'Withdraw invitation'),
			labelReject: t('portaliq', 'Cancel'),
		}),
	notify: showSuccess,
	notifyError: showError,
	// A header or row handler gets no handle on the list, so it names the list
	// it changed and that list is fetched again in place; reloading the whole
	// page would drop the toast saying what happened (REQ-ISA-011). A list not
	// fetched on this page yet falls back to the page reload.
	reload: (list) => refreshList(list) || window.location.reload(),
})
/**
 * `Naar het account` and `Sessie intrekken` on a Sessions row
 * (staff-revoke-one-session). Revoking goes through SessionAdminController,
 * admin only; see src/lib/sessionActions.js.
 */
const sessionHandlers = createSessionHandlers({
	post: (url, body) => axios.post(url, body),
	generateUrl,
	confirmRevoke: () =>
		showConfirmation({
			name: t('portaliq', 'Revoke this session?'),
			text: t(
				'portaliq',
				'The device signed in with it is signed out at once.',
			),
			labelConfirm: t('portaliq', 'Revoke session'),
			labelReject: t('portaliq', 'Cancel'),
		}),
	notify: showSuccess,
	notifyError: showError,
	translate: (text) => t('portaliq', text),
	reload: () => window.location.reload(),
	open: (url) => window.location.assign(url),
})
/**
 * `Gesprek in Talk` and `Formulier koppelen` on a Submissions row
 * (submission-row-actions). Talk goes through OpenRegister's Talk links on
 * the submission; the form link writes `formBinding` only, and the write guard
 * refuses any change to a proof field. See src/lib/submissionActions.js.
 */
const submissionHandlers = createSubmissionHandlers({
	get: (url) => axios.get(url),
	post: (url, body) => axios.post(url, body),
	patch: (url, body) => axios.patch(url, body),
	generateUrl,
	open: (url) => window.open(url, '_blank', 'noopener'),
	chooseForm: (options, current) =>
		spawnLookDialog(LinkFormDialog, { options, current }),
	notify: showSuccess,
	notifyError: showError,
	translate: (text) => t('portaliq', text),
	reload: () =>
		refreshList('portaliq-portalSubmission') || window.location.reload(),
})
/**
 * `Ontwerp opnieuw laden` on a portal's detail page (example-site-reload):
 * loads the shipped site definition again, keeps what staff changed, and asks
 * before replacing objects installed before the install kept a record of them.
 */
const siteReloadHandlers = createSiteReloadHandlers({
	post: (url, body) => axios.post(url, body),
	generateUrl,
	confirmUnrecorded: (count) =>
		showConfirmation({
			name: t('portaliq', 'Replace objects without a record?'),
			text: n(
				'portaliq',
				'%n object was installed before changes were recorded. Replacing it also overwrites any change made to it.',
				'%n objects were installed before changes were recorded. Replacing them also overwrites any change made to them.',
				count,
			),
			labelConfirm: t('portaliq', 'Replace'),
			labelReject: t('portaliq', 'Keep them'),
		}),
	confirmPortalSettings: (paths) =>
		showConfirmation({
			name: t('portaliq', 'Take the shipped portal settings?'),
			text: t(
				'portaliq',
				'These portal settings differ from the shipped design: {settings}. Taking the shipped value overwrites what was set here.',
				{ settings: paths.join(', ') },
			),
			labelConfirm: t('portaliq', 'Take shipped settings'),
			labelReject: t('portaliq', 'Keep mine'),
		}),
	reload: () => window.location.reload(),
	translate: (text, vars) => t('portaliq', text, vars),
	notifyError: showError,
	notify: showSuccess,
})
/**
 * `Toestaan` and `Weigeren` on the Reveal requests page
 * (intake-report-pages T09). Each asks the reason and posts the custodian's
 * decision; an allowed reveal shows the contact once, in its own dialog.
 */
const revealHandlers = createRevealHandlers({
	post: (url, body) => axios.post(url, body),
	generateUrl,
	askReason: (allow) => spawnLookDialog(RevealDecisionDialog, { allow }),
	showContact: (contact) => spawnLookDialog(RevealedContactDialog, { contact }),
	notify: showSuccess,
	notifyError: showError,
	translate: (text) => t('portaliq', text),
	reload: () => window.location.reload(),
})
/**
 * `New news item`, `Change`, `Publish` and `Take back` on the News page
 * (staff-news-screen). Each goes through NewsController's staff routes, never
 * the object form; see src/lib/newsAuthoring.js.
 */
const newsHandlers = createNewsHandlers({
	api: createNewsApi({
		get: (url) => axios.get(url),
		post: (url, body) => axios.post(url, body),
		put: (url, body) => axios.put(url, body),
		generateUrl,
	}),
	openDialog: (props) => spawnLookDialog(NewsItemDialog, props),
	currentUser: () => getCurrentUser()?.uid || '',
	translate: (text, vars) => t('portaliq', text, vars),
	notify: showSuccess,
	notifyError: showError,
	// A handler gets no handle on the list, so the list is fetched again with
	// the page, sort and filters it had (news-list-keeps-its-page). Only a
	// list that was never fetched here falls back to reloading the page.
	reload: () => refreshList(NEWS_LIST) || window.location.reload(),
})

/**
 * `Take back to draft` on the Pages list (page-public-on-purpose): the page's
 * route then answers as one that does not exist. Version-checked like the
 * page designer's own writes; see src/lib/pageVisibility.js.
 */
const pageVisibilityHandlers = createPageVisibilityHandlers({
	saver: createPageSaver({
		get: (url) => axios.get(url),
		put: (url, payload, config) => axios.put(url, payload, config),
		url: (id) =>
			generateUrl(
				`/apps/openregister/api/objects/portaliq/page/${encodeURIComponent(id)}`,
			),
	}),
	translate: (text) => t('portaliq', text),
	notify: showSuccess,
	notifyError: showError,
	reload: () => window.location.reload(),
})

/**
 * `New portal` on the Portals page (operate-portals-per-organisation T07):
 * a draft portal for an organisation through PortalProvisionController,
 * instance administrators only; see src/lib/portalProvisioning.js.
 */
const portalProvisioningHandlers = createPortalProvisioningHandlers({
	provisioning: createPortalProvisioning({
		post: (url, body) => axios.post(url, body),
		generateUrl,
		translate: (text, vars) => t('portaliq', text, vars),
	}),
	openDialog: (submit) => spawnLookDialog(NewPortalDialog, { submit }),
	notify: showSuccess,
	reload: () => window.location.reload(),
})

/**
 * `New mail text`, `Change` and `Back to the default text` on the Mail
 * templates page (mail-templates-admin-screen T06). The editor checks a text
 * against its kind's variables before it is stored; see
 * src/lib/mailTemplateEditing.js.
 */
const mailTemplateHandlers = createMailTemplateHandlers({
	api: createMailTemplateApi({
		get: (url) => axios.get(url),
		post: (url, body) => axios.post(url, body),
		put: (url, body) => axios.put(url, body),
		del: (url) => axios.delete(url),
		generateUrl,
	}),
	openEditor: (props) => spawnLookDialog(MailTemplateDialog, props),
	confirmReset: () =>
		showConfirmation({
			name: t('portaliq', 'Put the default text back?'),
			text: t(
				'portaliq',
				'This portal sends the default text of this mail again.',
			),
			labelConfirm: t('portaliq', 'Put the default text back'),
			labelReject: t('portaliq', 'Cancel'),
		}),
	notify: showSuccess,
	notifyError: showError,
	translate: (text, vars) => t('portaliq', text, vars),
	reload: () => window.location.reload(),
})

export default {
	// Header-action handler: the Integrations page's Add integration
	// (adopt-connection-registry). A FUNCTION, because it leaves the app for
	// integriq's Connections overview and a header action's `navigate` only
	// pushes a route inside this app. The action dispatcher resolves a handler
	// name against this map only.
	...createConnectionHandlers({
		generateUrl,
		assign: (url) => window.location.assign(url),
	}),

	/**
	 * `Open portal` row action on the Portals index page. A manifest action
	 * with `type: "handler"` resolves its `handler` string against this map
	 * and calls it with `{ actionId, item: row }` — see src/lib/
	 * openPortalSite.js for why the destination cannot be a static
	 * `navigate` target.
	 */
	openPortalSite,
	/**
	 * `Grant` and `Refuse` row actions on the Access requests index page
	 * (#797). Handlers, not object edits: an answer goes through
	 * AccessRequestAdminController, and a grant also records the mandate.
	 */
	...accessRequestHandlers,
	...publicationReportHandlers,
	/**
	 * `Check form` row action on the Request forms index page.
	 */
	...formBindingPreview,
	...formBindingEmbed,
	/**
	 * `Issue an account`, `Invite someone` and `Withdraw invitation`
	 * (identity-staff-account-screens). Handlers, not the object form: the
	 * provision route de-duplicates the identity and the invite route mails
	 * the secret.
	 */
	...staffAccountHandlers,
	/**
	 * The News page's actions (staff-news-screen): handlers, not the object
	 * form, because news is written through NewsController's staff routes.
	 */
	...newsHandlers,
	/**
	 * The Pages list's `Take back to draft` (page-public-on-purpose).
	 */
	...pageVisibilityHandlers,
	/**
	 * The Sessions list's row actions (staff-revoke-one-session).
	 */
	...sessionHandlers,
	/**
	 * The Submissions list's Talk and form-link row actions (submission-row-actions).
	 */
	...submissionHandlers,
	/**
	 * The portal detail page's `Ontwerp opnieuw laden` (example-site-reload).
	 */
	...siteReloadHandlers,
	/**
	 * The Reveal requests page's row actions (intake-report-pages T09).
	 */
	...revealHandlers,
	...mailTemplateHandlers,
	/**
	 * The Portals page's `New portal` (operate-portals-per-organisation T07).
	 */
	...portalProvisioningHandlers,
}
