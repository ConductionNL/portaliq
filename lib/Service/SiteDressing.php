<?php

/**
 * Portaliq Site Dressing
 *
 * What the site shell adds around a portal: its organisation, the instance's house style and the signed-in reader's language.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\SiteOrganisationInterface;
use OCA\Portaliq\Service\Theme\PortalHouseStyle;
use OCP\IUserSession;
use OCP\L10N\IFactory;

/**
 * The site shell's optional dressing, each part null when it is not wired.
 *
 * The reader's language travels in the shell's config so the site never asks
 * `/ocs/v2.php/cloud/user`: on a portal host that path is not the site's, and
 * the page's Content-Security-Policy blocks the call the host sends on.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */
final class SiteDressing {

	/**
	 * Constructor.
	 *
	 * @param SiteOrganisationInterface|null $organisation Names the portal's organisation in the head's creator.
	 * @param PortalHouseStyle|null          $houseStyle   Puts the instance's house style on a portal that follows it.
	 * @param IUserSession|null              $userSession  The signed-in reader, if any.
	 * @param IFactory|null                  $l10nFactory  Reads that reader's Nextcloud language.
	 */
	public function __construct(
		public readonly ?SiteOrganisationInterface $organisation=null,
		public readonly ?PortalHouseStyle $houseStyle=null,
		private readonly ?IUserSession $userSession=null,
		private readonly ?IFactory $l10nFactory=null,
	) {
	}//end __construct()

	/**
	 * The signed-in reader's Nextcloud language: '' when signed out, null when it cannot be read here.
	 *
	 * @return string|null The language, such as `nl`.
	 *
	 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
	 */
	public function userLanguage(): ?string {
		if ($this->userSession === null || $this->l10nFactory === null) {
			return null;
		}

		$user = $this->userSession->getUser();
		if ($user === null) {
			return '';
		}

		return $this->l10nFactory->getUserLanguage(user: $user);
	}//end userLanguage()
}//end class
