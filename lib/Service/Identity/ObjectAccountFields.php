<?php

/**
 * Portaliq ObjectAccountFields
 *
 * What an account for a register object reads off that object: its name and
 * the claims that tie the account to it. Nothing here knows which register
 * the object lives in.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * Reads an object's name and the account's claims off a register object.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class ObjectAccountFields {
	/**
	 * The fields an object's name is read from, in order, when the caller names none.
	 */
	public const NAME_FIELDS = ['tradeName', 'naam', 'name', 'title', 'displayName'];

	/**
	 * Constructor.
	 *
	 * @param ObjectPathText $path Reads values and list text off the object.
	 */
	public function __construct(
		private readonly ObjectPathText $path = new ObjectPathText(),
	) {
	}//end __construct()

	/**
	 * The object's name: the named field, else the first filled name field.
	 *
	 * @param array<string, mixed> $object    The object.
	 * @param string               $nameField The field the caller names, or ''.
	 *
	 * @return string The name, or ''.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	public function objectName(array $object, string $nameField = ''): string {
		$fields = self::NAME_FIELDS;
		if ($nameField !== '') {
			$fields = [$nameField];
		}

		foreach ($fields as $field) {
			$value = $this->path->readPath(object: $object, path: $field);
			if (is_string($value) === true && trim($value) !== '') {
				return mb_substr(trim($value), 0, 200);
			}
		}

		return '';
	}//end objectName()

	/**
	 * Whether the address is the one the operator's own record holds.
	 *
	 * The object is the operator's register entry, so an address it already
	 * carries is vouched for out of band; an address only typed into the ask
	 * is not, and its account stays unverified.
	 *
	 * @param array<string, mixed> $object The object.
	 * @param string               $email  The account's address, lower case.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-records-own-address-is-a-verified-address-req-pis-obj-008
	 */
	public function holdsAddress(array $object, string $email): bool {
		$value = $this->path->readPath(object: $object, path: 'email');
		return $email !== '' && is_string($value) === true && strtolower(trim($value)) === $email;
	}//end holdsAddress()

	/**
	 * The claims that tie the account to its object.
	 *
	 * @param array<string, mixed> $ask    The ask (`claimFields`: claim name to a path, a `{path}` template or a list field).
	 * @param array<string, mixed> $object The object.
	 * @param string               $name   The object's name.
	 *
	 * @return array<string, string> Claim name to value.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	public function claims(array $ask, array $object, string $name): array {
		$claims = ['organisationName' => $name] + $this->objectClaims(ask: $ask, object: $object);

		return array_replace($claims, $this->mappedClaims(mapped: ($ask['claimFields'] ?? []), object: $object));
	}//end claims()

	/**
	 * The claims every account carries: the object's register, schema and id.
	 *
	 * @param array<string, mixed> $ask    The account-creation ask.
	 * @param array<string, mixed> $object The object.
	 *
	 * @return array<string, string>
	 */
	private function objectClaims(array $ask, array $object): array {
		return [
			'objectRegister' => $this->text(ask: $ask, key: 'register'),
			'objectSchema'   => $this->text(ask: $ask, key: 'schema'),
			'objectId'       => (string)($object['id'] ?? $object['uuid'] ?? $this->text(ask: $ask, key: 'objectId')),
		];
	}//end objectClaims()

	/**
	 * The ask's `claimFields` read from the object: a claim per named entry whose value is not empty.
	 *
	 * @param mixed                $mapped The declared claim fields, by claim name.
	 * @param array<string, mixed> $object The object.
	 *
	 * @return array<string, string>
	 */
	private function mappedClaims(mixed $mapped, array $object): array {
		if (is_array($mapped) === false) {
			return [];
		}

		$named  = array_filter($mapped, static fn (mixed $claimName): bool => is_string($claimName) === true && $claimName !== '', ARRAY_FILTER_USE_KEY);
		$claims = [];
		foreach ($named as $claimName => $field) {
			$value = $this->claimValue(object: $object, field: $field);
			if ($value !== '') {
				$claims[$claimName] = $value;
			}
		}

		return $claims;
	}//end mappedClaims()

	/**
	 * One claim's text, from the way the caller names its field.
	 *
	 * A path (`legalForm`, `address.place`) reads one value. A text with
	 * `{path}` placeholders (`{address.street} {address.number}, {address.city}`)
	 * reads each and drops what is empty. A path with `*` (`officers.*.name`),
	 * or `{ path, where?, join? }`, reads every item of a list, keeps those whose
	 * fields equal `where`, and joins them with `join` (", " by default).
	 *
	 * @param array<string, mixed> $object The object.
	 * @param mixed                $field  The path, template or list field.
	 *
	 * @return string The text, or '' when there is none.
	 *
	 * @spec openspec/changes/object-account-composed-claims/specs/portal-identity-space/spec.md
	 */
	private function claimValue(array $object, mixed $field): string {
		if (is_array($field) === true) {
			return $this->listFieldValue(object: $object, field: $field);
		}

		if ($this->isPath(field: $field) === false) {
			return '';
		}

		if (str_contains($field, '{') === true) {
			return $this->templateText(object: $object, template: $field);
		}

		if (str_contains($field, '*') === true) {
			return $this->path->listText(object: $object, path: $field, where: [], join: ', ');
		}

		return $this->path->scalarText(value: $this->path->readPath(object: $object, path: $field));
	}//end claimValue()

	/**
	 * Whether a declared claim field is a non-blank path or template string.
	 *
	 * @param mixed $field The declared field.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true string $field
	 */
	private function isPath(mixed $field): bool {
		return is_string($field) === true && trim($field) !== '';
	}//end isPath()

	/**
	 * A `{ path, where?, join? }` field: every item of the list at `path` whose
	 * fields equal `where`, joined with `join` (", " by default).
	 *
	 * @param array<string, mixed> $object The object.
	 * @param array<mixed>         $field  The list field.
	 *
	 * @return string The text, or '' without a path.
	 *
	 * @spec openspec/changes/object-account-composed-claims/specs/portal-identity-space/spec.md
	 */
	private function listFieldValue(array $object, array $field): string {
		$path = $field['path'] ?? null;
		if (is_string($path) === false || $path === '') {
			return '';
		}

		$join = $field['join'] ?? ', ';
		if (is_string($join) === false) {
			$join = ', ';
		}

		return $this->path->listText(object: $object, path: $path, where: $this->whereOf(field: $field), join: $join);
	}//end listFieldValue()

	/**
	 * A list field's `where`: the field values an item must equal, or none.
	 *
	 * @param array<mixed> $field The list field.
	 *
	 * @return array<mixed> The conditions.
	 */
	private function whereOf(array $field): array {
		$where = $field['where'] ?? [];
		if (is_array($where) === false) {
			return [];
		}

		return $where;
	}//end whereOf()

	/**
	 * A template with each `{path}` filled; empty parts leave no stray separators.
	 *
	 * @param array<string, mixed> $object   The object.
	 * @param string               $template The template.
	 *
	 * @return string The text, or '' when every placeholder is empty.
	 */
	private function templateText(array $object, string $template): string {
		$filled = false;
		$text   = (string)preg_replace_callback(
			'/\{([A-Za-z0-9_.*]+)\}/',
			function (array $match) use ($object, &$filled): string {
				$value  = $this->claimValue(object: $object, field: $match[1]);
				$filled = $filled || $value !== '';

				return $value;
			},
			$template
		);

		if ($filled === false) {
			return '';
		}

		return $this->tidy(text: $text);
	}//end templateText()

	/**
	 * A filled template without the gaps its empty placeholders left: single spaces, no empty list items.
	 *
	 * @param string $text The filled template.
	 *
	 * @return string
	 */
	private function tidy(string $text): string {
		$text = (string)preg_replace('/\s+/', ' ', $text);
		$text = (string)preg_replace('/\s*,(\s*,)+/', ',', $text);
		return trim($text, " ,\t\n");
	}//end tidy()

	/**
	 * A trimmed string value of the ask.
	 *
	 * @param array<string, mixed> $ask The ask.
	 * @param string               $key The key.
	 *
	 * @return string The value, or ''.
	 */
	private function text(array $ask, string $key): string {
		$value = $ask[$key] ?? '';
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end text()
}//end class
