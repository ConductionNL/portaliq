/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

// News as a notice kind (a-resident-opts-in-to-news, REQ-NAP-014): offered only
// when an app on the portal sends news, and off until the resident opts in.

/** A rule key of the news kind: an app's key whose last part is `news`. */
const NEWS_RULE = /^[a-z][a-z0-9_-]*\.(?:[A-Za-z0-9_-]+\.)*news$/

/**
 * Whether a rule key is of the news kind.
 *
 * @param {string} ruleKey The rule key.
 * @return {boolean} Whether it is news.
 * @spec openspec/changes/a-resident-opts-in-to-news/specs/portal-notifications-and-preferences/spec.md#requirement-news-reaches-a-resident-only-after-they-opt-in-req-nap-014
 */
export function isNewsRule(ruleKey) {
	return typeof ruleKey === 'string' && NEWS_RULE.test(ruleKey)
}

/**
 * Whether an app on the portal sends news: a contribution declares a
 * `<app>.news` rule, as a plain key or inside a rule object.
 *
 * @param {object|null} aggregate The portal's contributions.
 * @return {boolean} Whether news is a choice to offer.
 * @spec openspec/changes/a-resident-opts-in-to-news/specs/portal-notifications-and-preferences/spec.md#requirement-news-reaches-a-resident-only-after-they-opt-in-req-nap-014
 */
export function offersNews(aggregate) {
	return (aggregate?.contributions || []).some((contribution) =>
		(Array.isArray(contribution?.notifications)
			? contribution.notifications
			: []
		).some((rule) =>
			isNewsRule(typeof rule === 'string' ? rule : rule?.ruleKey),
		),
	)
}

/**
 * Whether a kind is on while the resident made no choice: every kind but news.
 *
 * @param {string} kind The kind.
 * @return {boolean} Its default.
 * @spec openspec/changes/a-resident-opts-in-to-news/specs/portal-notifications-and-preferences/spec.md#requirement-news-reaches-a-resident-only-after-they-opt-in-req-nap-014
 */
export function isOnByDefault(kind) {
	return kind !== 'news'
}
