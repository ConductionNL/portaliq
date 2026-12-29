<?php

/**
 * Portaliq Own Display Scheme
 *
 * Reads and stores how the portal shows itself to one signed-in person:
 * light, dark, or following their device. The choice lives on the person's
 * own portal account, so it holds on every device they sign in on.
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
 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * The display scheme a person chose for the portal.
 *
 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
 */
final class OwnDisplayScheme {
	/**
	 * Follow the device's colour scheme: the default when nothing was chosen.
	 */
	public const DEVICE = 'device';

	/**
	 * The schemes a person can choose.
	 */
	public const SCHEMES = [self::DEVICE, 'light', 'dark'];

	/**
	 * The account field the choice is stored in.
	 */
	private const FIELD = 'displayScheme';

	/**
	 * Constructor.
	 *
	 * @param OwnAccountRows $rows The person's own account row.
	 */
	public function __construct(
		private readonly OwnAccountRows $rows,
	) {
	}//end __construct()

	/**
	 * The scheme the person chose, the device's when they chose none or the
	 * stored value is not a known scheme; null when there is no such account.
	 *
	 * @param string $subjectRef The person's own account.
	 *
	 * @return string|null One of SCHEMES, or null without an account.
	 *
	 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
	 */
	public function read(string $subjectRef): ?string {
		$account = $this->rows->find(subjectRef: $subjectRef);
		if ($account === null) {
			return null;
		}

		return self::known(scheme: $account[self::FIELD] ?? null) ?? self::DEVICE;
	}//end read()

	/**
	 * Store the scheme the person chose on their own account.
	 *
	 * @param string $subjectRef The person's own account.
	 * @param string $scheme     The chosen scheme, one of SCHEMES.
	 *
	 * @return string|null The stored scheme, or null when there is no such
	 *                     account, the scheme is unknown or the write failed.
	 *
	 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
	 */
	public function choose(string $subjectRef, string $scheme): ?string {
		$known = self::known(scheme: $scheme);
		if ($known === null) {
			return null;
		}

		$account = $this->rows->find(subjectRef: $subjectRef);
		if ($account === null) {
			return null;
		}

		if ($this->rows->update(id: self::idOf(account: $account), data: [self::FIELD => $known]) === false) {
			return null;
		}

		return $known;
	}//end choose()

	/**
	 * The scheme when it is a known one, else null.
	 *
	 * @param mixed $scheme A stored or asked value.
	 *
	 * @return string|null
	 */
	private static function known(mixed $scheme): ?string {
		if (is_string($scheme) === true && in_array($scheme, self::SCHEMES, true) === true) {
			return $scheme;
		}

		return null;
	}//end known()

	/**
	 * The account row's id, from the row or its `@self` block; '' without one.
	 *
	 * @param array<string, mixed> $account The account row.
	 *
	 * @return string
	 */
	private static function idOf(array $account): string {
		$self = (array)($account['@self'] ?? []);
		return (string)($account['uuid'] ?? $account['id'] ?? $self['uuid'] ?? $self['id'] ?? '');
	}//end idOf()
}//end class
