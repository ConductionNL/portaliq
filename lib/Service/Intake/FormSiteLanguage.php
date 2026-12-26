<?php

/**
 * Portaliq Form Site Language
 *
 * Gives the language a portal's form mails are written in.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\AppIdentity;
use OCP\IL10N;
use OCP\L10N\IFactory;

/**
 * The portal's first language, or Dutch when it names none.
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
class FormSiteLanguage
{
	private const DEFAULT_LANGUAGE = 'nl';

	/**
	 * Constructor.
	 *
	 * @param IFactory $l10nFactory Gives the portal's language.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly IFactory $l10nFactory,
	) {
	}//end __construct()

	/**
	 * The portal's language.
	 *
	 * @param array<string, mixed> $site The portal.
	 *
	 * @return IL10N
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	public function l10n(array $site): IL10N {
		$locales  = (array)($site['locales'] ?? []);
		$language = self::DEFAULT_LANGUAGE;
		if (is_string($locales[0] ?? null) === true && $locales[0] !== '') {
			$language = $locales[0];
		}

		return $this->l10nFactory->get(AppIdentity::APP_ID, $language);
	}//end l10n()
}//end class
