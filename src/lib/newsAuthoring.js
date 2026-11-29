/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The News page's actions, without the page (staff-news-screen T3, T4).
 *
 * Staff write a news item, choose who it is for (the whole school or one or
 * more groups), change it and publish it. Every write goes through the staff
 * authoring routes of `NewsController` (`POST /api/news`, `PUT
 * /api/news/{id}`, `PUT /api/news/{id}/publish|unpublish`), never through the
 * object API: those routes check the target and keep the read receipts and
 * translations the server owns. The list itself is the manifest's News index
 * page, which reads the news schema like any other index page.
 *
 * WHY THIS MODULE IMPORTS NOTHING. The transport, the URL generator, the
 * dialog and the toasts are handed in by `src/customComponents.js`, so
 * `tests/news-authoring.spec.mjs` runs it as a plain node script, the same
 * shape as `staffAccountActions.js`.
 *
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */

/** The audience kinds the screen offers, plus the one it only keeps. */
/**
 * The News page's list in the shared object store: `<register>-<schema>` of
 * the manifest page.
 */
export const NEWS_LIST = 'portaliq-newsItem'

export const AUDIENCE_SCHOOL = 'school'
export const AUDIENCE_GROUPS = 'groups'
export const AUDIENCE_CHILDREN = 'children'

/**
 * The English source sentence for a failed call, by status and error code.
 *
 * @param {object} error The rejected request.
 * @return {string}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */
export function failureKey(error) {
	const status = error?.response?.status ?? 0
	if (status === 401 || status === 403) {
		return 'You may not write news. Ask an administrator for this right.'
	}
	if (status === 404) {
		return 'This news item no longer exists.'
	}
	if (error?.response?.data?.error === 'invalid_target') {
		return 'Give a title, a text and who the news is for.'
	}
	return 'The news item could not be saved. Try again.'
}

/**
 * A trimmed string.
 *
 * @param {unknown} value The value.
 * @return {string}
 */
function text(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The non-empty strings of a list.
 *
 * @param {unknown} value The value.
 * @return {Array<string>}
 */
function strings(value) {
	return Array.isArray(value)
		? value.filter((entry) => typeof entry === 'string' && entry !== '')
		: []
}

/**
 * A row's id, wherever the register put it.
 *
 * @param {object} row The row.
 * @return {string}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */
export function idOf(row) {
	return String(row?.id || row?.uuid || row?.['@self']?.id || '')
}

/**
 * An empty form for a new news item.
 *
 * @return {object}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */
export function emptyForm() {
	return {
		title: '',
		body: '',
		audience: AUDIENCE_SCHOOL,
		schoolRef: '',
		groupRefs: [],
		childRefs: [],
		eventRef: '',
	}
}

/**
 * The form for an existing news item. An item written for specific children
 * (only the API can do that) keeps its children: the screen shows that and
 * does not offer to change them.
 *
 * @param {object} item The news item.
 * @return {object}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */
export function formFromItem(item) {
	const target = item?.target && typeof item.target === 'object' ? item.target : {}
	const groupRefs = strings(target.groupRefs)
	const childRefs = strings(target.childRefs)
	return {
		title: text(item?.title),
		body: typeof item?.body === 'string' ? item.body : '',
		audience: audienceOfTarget(target),
		schoolRef: text(target.schoolRef),
		groupRefs,
		childRefs,
		eventRef: text(item?.eventRef),
	}
}

/**
 * Who a target addresses: its groups when it names any, else specific
 * children when it names children and no school, else the whole school.
 *
 * @param {object} target The item's target.
 * @return {string} One of the AUDIENCE_ values.
 */
function audienceOfTarget(target) {
	if (strings(target.groupRefs).length > 0) {
		return AUDIENCE_GROUPS
	}
	if (text(target.schoolRef) === '' && strings(target.childRefs).length > 0) {
		return AUDIENCE_CHILDREN
	}
	return AUDIENCE_SCHOOL
}

/**
 * The API target for a form: one dimension, the one the form chose.
 *
 * @param {object} form The form.
 * @return {object}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */
export function targetFromForm(form) {
	if (form.audience === AUDIENCE_GROUPS) {
		return { groupRefs: strings(form.groupRefs) }
	}
	if (form.audience === AUDIENCE_CHILDREN) {
		return { childRefs: strings(form.childRefs) }
	}
	return { schoolRef: text(form.schoolRef) }
}

/**
 * What is missing before a form can be saved, as English source sentences.
 * Empty when it can be saved.
 *
 * @param {object} form The form.
 * @return {Array<string>}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */
export function missingFields(form) {
	const missing = []
	if (text(form.title) === '') {
		missing.push('Give the news item a title.')
	}
	if (text(form.body) === '') {
		missing.push('Write the text of the news item.')
	}
	if (!hasTarget(form)) {
		missing.push(
			form.audience === AUDIENCE_GROUPS
				? 'Choose at least one group.'
				: 'Choose the school.',
		)
	}
	return missing
}

/**
 * Whether the form's chosen audience names anyone.
 *
 * @param {object} form The form.
 * @return {boolean} True when a school, a group or a child is chosen.
 */
function hasTarget(form) {
	return Object.values(targetFromForm(form)).some((value) =>
		Array.isArray(value) ? value.length > 0 : value !== '',
	)
}

/**
 * Who a news item is for, as `{kind, names}`, with the school and group
 * names from the choices when they are known and the reference otherwise.
 *
 * @param {object} item The news item.
 * @param {{schools: Array, groups: Array}} options The audience choices.
 * @return {{kind: string, names: Array<string>}}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */
export function audienceOf(item, options = { schools: [], groups: [] }) {
	const form = formFromItem(item)
	const label = (list, ref) =>
		(list || []).find((option) => option.id === ref)?.label || ref
	if (form.audience === AUDIENCE_GROUPS) {
		return {
			kind: AUDIENCE_GROUPS,
			names: form.groupRefs.map((ref) => label(options.groups, ref)),
		}
	}
	if (form.audience === AUDIENCE_CHILDREN) {
		return { kind: AUDIENCE_CHILDREN, names: [] }
	}
	return {
		kind: AUDIENCE_SCHOOL,
		names: form.schoolRef ? [label(options.schools, form.schoolRef)] : [],
	}
}

/**
 * What a save sends for a form: the title, the text and the target.
 *
 * @param {object} form The form.
 * @return {{title: string, body: string, target: object}} The body.
 */
function newsBody(form) {
	return {
		title: text(form.title),
		body: form.body.trim(),
		target: targetFromForm(form),
		eventRef: text(form.eventRef),
	}
}

/**
 * How an event reads in the picker: its title, and the day it starts.
 *
 * @param {object} event An event from GET /api/events.
 * @return {string} The label.
 */
function eventLabel(event) {
	const title = text(event.title) || text(event.id)
	const day = text(event.start).slice(0, 10)
	return day === '' ? title : `${title} (${day})`
}

/**
 * The News screen's calls over an injected transport.
 *
 * @param {object} deps The collaborators.
 * @param {Function} deps.get url => Promise<{data}>
 * @param {Function} deps.post (url, body) => Promise<{data}>
 * @param {Function} deps.put (url, body) => Promise<{data}>
 * @param {Function} deps.generateUrl path => url, Nextcloud's URL generator
 * @return {object}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
 */
export function createNewsApi({ get, post, put, generateUrl }) {
	const route = (path, id) =>
		generateUrl(path.replace('{id}', encodeURIComponent(id || '')))

	return {
		/**
		 * The school and group choices.
		 *
		 * @return {Promise<{schools: Array, groups: Array}>}
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
		 */
		async audiences() {
			const { data } = await get(route('/apps/portaliq/api/news/audiences'))
			return {
				schools: Array.isArray(data?.schools) ? data.schools : [],
				groups: Array.isArray(data?.groups) ? data.groups : [],
			}
		},

		/**
		 * The events an item may carry the sign-up of, latest start first.
		 *
		 * @return {Promise<Array<{id: string, label: string}>>} The choices.
		 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/tasks.md#task-4
		 */
		async events() {
			const { data } = await get(route('/apps/portaliq/api/events'))
			return (Array.isArray(data?.events) ? data.events : [])
				.filter((event) => text(event?.id) !== '')
				.map((event) => ({ id: text(event.id), label: eventLabel(event) }))
		},

		/**
		 * Save a form: a new draft, or the changes to an existing item.
		 *
		 * @param {object} form The form.
		 * @param {string} id The item id, '' for a new item.
		 * @param {string} authorRef The signed-in staff member, for a new item.
		 * @return {Promise<object>} The saved item.
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
		 */
		async save(form, id, authorRef) {
			const body = newsBody(form)
			if (id) {
				const { data } = await put(
					route('/apps/portaliq/api/news/{id}', id),
					body,
				)
				return data
			}
			const { data } = await post(route('/apps/portaliq/api/news'), {
				...body,
				authorRef,
			})
			return data
		},

		/**
		 * Publish an item, or take it back to a draft.
		 *
		 * @param {string} id The item id.
		 * @param {boolean} published True to publish.
		 * @return {Promise<object>} The item.
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T3
		 */
		async setPublished(id, published) {
			const path = published
				? '/apps/portaliq/api/news/{id}/publish'
				: '/apps/portaliq/api/news/{id}/unpublish'
			const { data } = await put(route(path, id))
			return data
		},
	}
}

/**
 * What staff read after publishing an item or taking it back.
 *
 * @param {boolean} published True when it was published.
 * @return {string} The English source sentence.
 */
function publishedSentence(published) {
	return published
		? 'The news item is published.'
		: 'The news item is back to a draft. Parents no longer see it.'
}

/**
 * The News page's header and row handlers (`newNewsItem`, `changeNewsItem`,
 * `publishNewsItem`, `unpublishNewsItem`), resolved by the manifest's action
 * dispatcher from `src/customComponents.js`. The dialog saves through
 * `submit` so a refusal is shown where staff can correct it, the same shape
 * as `createStaffAccountHandlers`.
 *
 * @param {object} deps The collaborators.
 * @param {object} deps.api The calls, from createNewsApi().
 * @param {Function} deps.openDialog ({item, options, submit}) => Promise<string|null>, the success sentence or null
 * @param {Function} deps.currentUser () => string, the signed-in staff member
 * @param {Function} deps.translate (text, vars) => string
 * @param {Function} deps.notify Shows a success sentence.
 * @param {Function} deps.notifyError Shows a failure sentence.
 * @param {Function} deps.reload Shows the changed list (a handler gets no handle on it).
 * @return {object}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
 */
export function createNewsHandlers({
	api,
	openDialog,
	currentUser,
	translate,
	notify,
	notifyError,
	reload,
}) {
	/**
	 * Open the dialog for a new item (null) or an existing one.
	 *
	 * @param {object|null} item The news item.
	 * @return {Promise<boolean>} Whether something was saved.
	 */
	async function edit(item) {
		const message = await openDialog({
			item,
			options: await audienceChoices(),
			events: await eventChoices(),
			submit: (form) => saveFromDialog(item, form),
		})
		if (typeof message !== 'string' || message === '') {
			return false
		}
		notify(message)
		reload()
		return true
	}

	/**
	 * The school and group choices, or none when they cannot be read.
	 *
	 * @return {Promise<{schools: Array, groups: Array}>} The choices.
	 */
	async function audienceChoices() {
		try {
			return await api.audiences()
		} catch {
			// No choices: the dialog asks for a reference instead.
			return { schools: [], groups: [] }
		}
	}

	/**
	 * The events an item may carry the sign-up of, or none when they cannot be read.
	 *
	 * @return {Promise<Array<{id: string, label: string}>>} The choices.
	 */
	async function eventChoices() {
		try {
			return await api.events()
		} catch {
			// No choices: the dialog offers no event.
			return []
		}
	}

	/**
	 * Save the dialog's form, and say how that went.
	 *
	 * @param {object|null} item The news item, null for a new one.
	 * @param {object} form The dialog's form.
	 * @return {Promise<{ok: boolean, message: string}>} The outcome.
	 */
	async function saveFromDialog(item, form) {
		try {
			await api.save(form, item ? idOf(item) : '', currentUser())
		} catch (error) {
			return { ok: false, message: translate(failureKey(error)) }
		}
		return {
			ok: true,
			message: translate(
				item
					? 'The news item is changed.'
					: 'The news item is saved as a draft. Publish it when it is ready.',
			),
		}
	}

	/**
	 * Publish an item or take it back.
	 *
	 * @param {object} item The news item.
	 * @param {boolean} published True to publish.
	 * @return {Promise<boolean>}
	 */
	async function publish(item, published) {
		try {
			await api.setPublished(idOf(item), published)
		} catch (error) {
			notifyError(translate(failureKey(error)))
			return false
		}
		notify(translate(publishedSentence(published)))
		reload()
		return true
	}

	return {
		/**
		 * `New news item` on the News page.
		 *
		 * @return {Promise<boolean>}
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
		 */
		newNewsItem: () => edit(null),

		/**
		 * `Change` on a News row.
		 *
		 * @param {{item: object}} payload The row action payload.
		 * @return {Promise<boolean>}
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
		 */
		changeNewsItem: ({ item }) => edit(item),

		/**
		 * `Publish` on a draft News row.
		 *
		 * @param {{item: object}} payload The row action payload.
		 * @return {Promise<boolean>}
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
		 */
		publishNewsItem: ({ item }) => publish(item, true),

		/**
		 * `Take back` on a published News row.
		 *
		 * @param {{item: object}} payload The row action payload.
		 * @return {Promise<boolean>}
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
		 */
		unpublishNewsItem: ({ item }) => publish(item, false),
	}
}

/**
 * Who a news item is for, as one translated line.
 *
 * @param {object} item The news item.
 * @param {{schools: Array, groups: Array}} options The audience choices.
 * @param {Function} translate (text, vars) => string
 * @return {string}
 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
 */
export function audienceLine(item, options, translate) {
	const { kind, names } = audienceOf(item, options)
	if (kind === AUDIENCE_CHILDREN) {
		return translate('Specific children')
	}
	if (kind === AUDIENCE_GROUPS) {
		return translate('Groups: {names}', { names: names.join(', ') })
	}
	return names.length > 0
		? translate('Whole school: {name}', { name: names[0] })
		: translate('Whole school')
}
