<?php

/**
 * Portaliq Notification Rule Normaliser (inbox-notifications-and-preferences)
 *
 * A contribution's `notifications` list holds plain rule keys
 * (`message.created`, `status.changed`) and, since this change, change rule
 * objects: a case app says which field of which of its collections a resident
 * should hear about when it changes.
 *
 *     {"ruleKey": "case.updated", "collection": "mijnZaken",
 *      "on": {"field": "status", "operator": "changed"}, "titleField": "identifier"}
 *
 * A rule is kept only when the listener can act on it safely. Its collection
 * must be one of the same contribution's collections and use default subject
 * scoping, so the record itself says whose it is (a `scopeClaim` or `via`
 * collection does not). Its field must be one the collection projects to the
 * resident, so a rule can never announce a change to a field the resident may
 * not see. Anything else is dropped, and the reason is returned so the caller
 * can log it.
 *
 * A rule MAY name its recipients by a claim and MAY carry its own message text
 * per new value (claim-addressed-change-notices, NoticeRecipientNormaliser):
 *
 *     {"ruleKey": "conference.answered", "collection": "parentConferenceSignups",
 *      "on": {"field": "lifecycle", "operator": "changed"},
 *      "recipients": {"field": "guardianRef", "claim": "guardianRef"},
 *      "messages": {"acknowledged": {"subject": {"nl": "..."}, "body": {"nl": "..."}}}}
 *
 * Such a rule may sit on a `scopeClaim` or `via` collection: the record holds
 * the value of the recipients' claim, and the listener still reads the record
 * as each recipient before telling them (ChangeRuleNotices).
 *
 * A plain rule key is kept only when something can fire it: one of the two
 * keys portaliq fires itself (`message.created`, `status.changed`), the key
 * of a change rule in the same list, or a key in the app's own namespace
 * (`<appId>.<key>`) that the app sends on a portalMessage it writes. Any
 * other key, such as a bare `tenderPublished` or another app's
 * `pipelinq.question.answered`, could never send anything, so it is dropped
 * and logged instead of being kept silently (#701).
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-case-app-declares-which-change-a-resident-hears-about-req-nap-001
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\Contracts\NotificationDispatchServiceInterface;
use OCA\Portaliq\Kernel\Contracts\NotificationRuleNormaliserInterface;
use Psr\Log\LoggerInterface;

/**
 * Keeps the plain rule keys and the change rules the listener can act on.
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-case-app-declares-which-change-a-resident-hears-about-req-nap-001
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- The total is the sum of small private steps; each method stays under the method thresholds.
 */
class NotificationRuleNormaliser implements NotificationRuleNormaliserInterface {

	/**
	 * The only operator a change rule may use.
	 *
	 * @var string
	 */
	public const OPERATOR_CHANGED = 'changed';

	/**
	 * The plain rule keys portaliq fires itself.
	 *
	 * @var array<int, string>
	 */
	private const BUILT_IN_RULE_KEYS = [
		NotificationDispatchServiceInterface::RULE_MESSAGE_CREATED,
		NotificationDispatchServiceInterface::RULE_STATUS_CHANGED,
	];

	/**
	 * Normalise a whole contribution's `notifications`, logging each dropped
	 * rule with the app that declared it. A contribution without the key is
	 * returned as it is.
	 *
	 * @param array<string, mixed> $contribution The normalised contribution.
	 * @param string               $appId        The app that contributed it.
	 * @param LoggerInterface      $logger       Where a dropped rule is reported.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-case-app-declares-which-change-a-resident-hears-about-req-nap-001
	 */
	public function normaliseContribution(array $contribution, string $appId, LoggerInterface $logger): array {
		if (array_key_exists('notifications', $contribution) === false) {
			return $contribution;
		}

		$result = $this->normalise(notifications: $contribution['notifications'], collections: (array)($contribution['collections'] ?? []), appId: $appId);
		foreach ($result['dropped'] as $reason) {
			$logger->warning('Portaliq: notification rule dropped', ['app' => $appId, 'rule' => $reason]);
		}

		$contribution['notifications'] = $result['kept'];

		return $contribution;
	}//end normaliseContribution()

	/**
	 * Normalise a contribution's `notifications` list.
	 *
	 * @param mixed                            $notifications The declared list.
	 * @param array<int, array<string, mixed>> $collections   The contribution's normalised collections.
	 * @param string                           $appId         The contributing app, whose claims a rule may address.
	 *
	 * @return array{kept: array<int, string|array<string, mixed>>, dropped: array<int, string>}
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-case-app-declares-which-change-a-resident-hears-about-req-nap-001
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
	 */
	public function normalise(mixed $notifications, array $collections, string $appId = ''): array {
		if (is_array($notifications) === false) {
			return ['kept' => [], 'dropped' => []];
		}

		$run = new NotificationNormaliseRun(collections: $collections, appId: $appId);
		foreach ($notifications as $entry) {
			$this->place(run: $run, entry: $entry);
		}

		$this->dropUnfiredKeys(run: $run);

		return ['kept' => array_values($run->kept), 'dropped' => $run->dropped];
	}//end normalise()

	/**
	 * Place one entry of the list: a plain key, a change rule, or nothing.
	 *
	 * @param NotificationNormaliseRun $run   The pass.
	 * @param mixed                    $entry The entry.
	 *
	 * @return void
	 */
	private function place(NotificationNormaliseRun $run, mixed $entry): void {
		if (is_string($entry) === true && $entry !== '') {
			// Placed now, judged once the change rules are known.
			$run->kept[] = $entry;
			$run->plainKeys[array_key_last($run->kept)] = $entry;
		}

		if (is_array($entry) === true) {
			$this->placeRule(run: $run, rule: $entry);
		}
	}//end place()

	/**
	 * Keep a change rule shaped, or drop it with its reason.
	 *
	 * @param NotificationNormaliseRun $run  The pass.
	 * @param array<string, mixed>     $rule The declared rule.
	 *
	 * @return void
	 */
	private function placeRule(NotificationNormaliseRun $run, array $rule): void {
		$reason = $this->refusal(rule: $rule, collections: $run->collections, appId: $run->appId);
		if ($reason !== null) {
			$run->dropped[] = $reason;
			return;
		}

		$run->kept[] = $this->shape(rule: $rule, collection: $this->collection(id: (string)$rule['collection'], collections: $run->collections))
			+ (new NoticeRecipientNormaliser())->shape(rule: $rule, appId: $run->appId);
	}//end placeRule()

	/**
	 * Drop the plain keys nothing fires, now that the kept rules are known.
	 *
	 * @param NotificationNormaliseRun $run The pass.
	 *
	 * @return void
	 */
	private function dropUnfiredKeys(NotificationNormaliseRun $run): void {
		$ruleKeys = array_column(array_filter($run->kept, 'is_array'), 'ruleKey');
		foreach ($run->plainKeys as $index => $key) {
			$reason = $this->keyRefusal(key: $key, appId: $run->appId, ruleKeys: $ruleKeys);
			if ($reason !== null) {
				$run->dropped[] = $reason;
				unset($run->kept[$index]);
			}
		}
	}//end dropUnfiredKeys()

	/**
	 * Why a plain rule key can never fire, or null when something fires it.
	 *
	 * @param string             $key      The plain rule key.
	 * @param string             $appId    The contributing app.
	 * @param array<int, string> $ruleKeys The keys of the change rules kept beside it.
	 *
	 * @return string|null The reason.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-case-app-declares-which-change-a-resident-hears-about-req-nap-001
	 */
	private function keyRefusal(string $key, string $appId, array $ruleKeys): ?string {
		if (in_array($key, self::BUILT_IN_RULE_KEYS, true) === true || in_array($key, $ruleKeys, true) === true) {
			return null;
		}

		return $this->unfiredReason(key: $key, appId: $appId, namespace: $this->namespaceOf(appId: $appId));
	}//end keyRefusal()

	/**
	 * The app's rule key namespace, `<appId>` when the app is unknown.
	 *
	 * @param string $appId The contributing app.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-case-app-declares-which-change-a-resident-hears-about-req-nap-001
	 */
	private function namespaceOf(string $appId): string {
		$namespace = $appId;
		if ($namespace === '') {
			$namespace = '<appId>';
		}

		return $namespace;
	}//end namespaceOf()

	/**
	 * Why a key no built-in or change rule fires can never fire, or null
	 * when it is this app's own message rule.
	 *
	 * @param string $key       The plain rule key.
	 * @param string $appId     The contributing app.
	 * @param string $namespace The app's rule key namespace.
	 *
	 * @return string|null The reason.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-case-app-declares-which-change-a-resident-hears-about-req-nap-001
	 */
	private function unfiredReason(string $key, string $appId, string $namespace): string|null {
		if (preg_match(self::APP_RULE_KEY_PATTERN, $key, $found) === 1) {
			return $this->foreignAppReason(key: $key, keyApp: $found[1], appId: $appId, namespace: $namespace);
		}

		return sprintf(
			'key %s: nothing fires it; declare %s, %s, a change rule with this ruleKey, or %s.%s sent on a portalMessage',
			$key,
			NotificationDispatchServiceInterface::RULE_MESSAGE_CREATED,
			NotificationDispatchServiceInterface::RULE_STATUS_CHANGED,
			$namespace,
			$key
		);
	}//end unfiredReason()

	/**
	 * Why an app message rule key of another app never fires here, or null for this app's own.
	 *
	 * @param string $key       The plain rule key.
	 * @param string $keyApp    The app the key names.
	 * @param string $appId     The contributing app.
	 * @param string $namespace The app's rule key namespace.
	 *
	 * @return string|null The reason.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-case-app-declares-which-change-a-resident-hears-about-req-nap-001
	 */
	private function foreignAppReason(string $key, string $keyApp, string $appId, string $namespace): string|null {
		if ($keyApp === $appId) {
			return null;
		}

		return sprintf('key %s: a portalMessage with it is sent for app "%s", never for this one; use %s.<key>', $key, $keyApp, $namespace);
	}//end foreignAppReason()

	/**
	 * Why a rule cannot be kept, or null when it can.
	 *
	 * @param array<string, mixed>             $rule        The rule.
	 * @param array<int, array<string, mixed>> $collections The collections.
	 * @param string                           $appId       The contributing app.
	 *
	 * @return string|null The reason.
	 */
	private function refusal(array $rule, array $collections, string $appId): ?string {
		$ruleKey = ($rule['ruleKey'] ?? null);
		$collectionId = ($rule['collection'] ?? null);
		if ($this->isName(value: $ruleKey) === false || $this->isName(value: $collectionId) === false) {
			return 'a change rule needs a ruleKey and a collection';
		}

		$label = sprintf('rule %s on %s', $ruleKey, $collectionId);
		$collection = $this->collection(id: $collectionId, collections: $collections);
		if ($collection === null) {
			return $label.': the collection is not one of this contribution\'s own';
		}

		if ($this->leavesOwnerUnsaid(rule: $rule, collection: $collection) === true) {
			return $label.': the collection is not scoped by the subject reference on the record';
		}

		return ($this->conditionRefusal(rule: $rule, collection: $collection, label: $label)
			?? (new NoticeRecipientNormaliser())->refusal(rule: $rule, collection: $collection, appId: $appId, label: $label));
	}//end refusal()

	/**
	 * Whether a value is a non-empty string.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isName(mixed $value): bool {
		return is_string($value) === true && $value !== '';
	}//end isName()

	/**
	 * Whether a record of the collection does not say whose it is: the collection
	 * is scoped by a claim or a join, and the rule names no recipients by a claim.
	 *
	 * @param array<string, mixed> $rule       The rule.
	 * @param array<string, mixed> $collection Its collection.
	 *
	 * @return bool
	 */
	private function leavesOwnerUnsaid(array $rule, array $collection): bool {
		return $this->scopedElsewhere(collection: $collection) === true && array_key_exists('recipients', $rule) === false;
	}//end leavesOwnerUnsaid()

	/**
	 * Whether a collection is scoped through a claim or a join rather than by
	 * the subject reference on the record. The change rule index asks the
	 * same question, so a rule the normaliser would drop is never acted on.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
	 */
	public function scopedElsewhere(array $collection): bool {
		return $this->filled(value: ($collection['scopeClaim'] ?? null)) || $this->filled(value: ($collection['via'] ?? null));
	}//end scopedElsewhere()

	/**
	 * Why a rule's `on` condition cannot be kept, or null when it can.
	 *
	 * @param array<string, mixed> $rule       The rule.
	 * @param array<string, mixed> $collection Its collection.
	 * @param string               $label      The rule, named for the log.
	 *
	 * @return string|null The reason.
	 */
	private function conditionRefusal(array $rule, array $collection, string $label): ?string {
		$condition = ($rule['on'] ?? null);
		if (is_array($condition) === false || (string)($condition['operator'] ?? '') !== self::OPERATOR_CHANGED) {
			return $label.': the only operator is "changed"';
		}

		$field = (string)($condition['field'] ?? '');
		if ($this->projects(collection: $collection, field: $field) === false) {
			return $label.': the field "'.$field.'" is not projected to the resident';
		}

		return null;
	}//end conditionRefusal()

	/**
	 * The kept rule, reduced to the keys the listener reads.
	 *
	 * @param array<string, mixed>      $rule       The rule.
	 * @param array<string, mixed>|null $collection Its collection.
	 *
	 * @return array<string, mixed>
	 */
	private function shape(array $rule, ?array $collection): array {
		$shaped = [
			'ruleKey' => (string)$rule['ruleKey'],
			'collection' => (string)$rule['collection'],
			'on' => ['field' => (string)$rule['on']['field'], 'operator' => self::OPERATOR_CHANGED],
		];

		// A title field is shown in the resident's inbox, so it has to be one
		// the resident may see. An unprojected one is left off; the collection
		// label stands in.
		$titleField = ($rule['titleField'] ?? null);
		if (is_string($titleField) === true && $collection !== null && $this->projects(collection: $collection, field: $titleField) === true) {
			$shaped['titleField'] = $titleField;
		}

		return $shaped;
	}//end shape()

	/**
	 * The collection with this id, or null.
	 *
	 * @param string                           $id          The collection id.
	 * @param array<int, array<string, mixed>> $collections The collections.
	 *
	 * @return array<string, mixed>|null
	 */
	private function collection(string $id, array $collections): ?array {
		foreach ($collections as $collection) {
			if (is_array($collection) === true && (string)($collection['id'] ?? '') === $id) {
				return $collection;
			}
		}

		return null;
	}//end collection()

	/**
	 * Whether the collection projects this field to the resident.
	 *
	 * @param array<string, mixed> $collection The collection.
	 * @param string               $field      The field.
	 *
	 * @return bool
	 */
	private function projects(array $collection, string $field): bool {
		$fields = ($collection['fields'] ?? null);
		if ($field === '' || is_array($fields) === false) {
			return false;
		}

		return in_array($field, $fields, true);
	}//end projects()

	/**
	 * Whether a scoping key carries a value.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function filled(mixed $value): bool {
		return $value !== null && $value !== '' && $value !== [];
	}//end filled()
}//end class
