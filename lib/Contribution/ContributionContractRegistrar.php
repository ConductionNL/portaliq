<?php

/**
 * Bindings of the Kernel contracts to their Contribution implementations
 *
 * @category  Contribution
 * @package   OCA\Portaliq\Contribution
 * @author    Conduction b.v. <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @version   GIT: <git_id>
 * @link      https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract wiring, no functional requirement.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\Contracts\AttachedActionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\CaseStatusLabelFieldInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenDocumentUploadInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWriteConfigNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\ConfirmationMailKeysInterface;
use OCA\Portaliq\Kernel\Contracts\CreateActionMatcherInterface;
use OCA\Portaliq\Kernel\Contracts\CreateBodyInterface;
use OCA\Portaliq\Kernel\Contracts\CrossRefConfigNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\FileFieldConfigNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\FormStepsNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\GuestActionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\InboxMessageFieldsInterface;
use OCA\Portaliq\Kernel\Contracts\MessageContactsKeysInterface;
use OCA\Portaliq\Kernel\Contracts\NoticeRecipientNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\NotificationRuleNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\PageChoiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionFilterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Kernel\Contracts\ProviderAudiencesInterface;
use OCA\Portaliq\Kernel\Contracts\PublicDetailShapeInterface;
use OCA\Portaliq\Kernel\Contracts\PublicIndexKindsInterface;
use OCA\Portaliq\Kernel\Contracts\PublicRecordsNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\RowActionFilesInterface;
use OCA\Portaliq\Kernel\Contracts\RowActionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\RowIdentifierInterface;
use OCA\Portaliq\Kernel\Contracts\StepsProviderMethodInterface;
use OCA\Portaliq\Kernel\Contracts\ThemeChoiceInterface;
use OCA\Portaliq\Kernel\Contracts\TimelineProviderMethodInterface;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * Nextcloud autowires concrete classes but not interfaces, so every contract
 * in OCA\Portaliq\Kernel\Contracts that a caller type-hints needs an alias to
 * the class that implements it. An alias resolves to the same shared instance
 * as the implementation itself.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 *
 * @spec exclude Structural contract wiring, no functional requirement.
 */
final class ContributionContractRegistrar {

	/**
	 * Every contract and the class that implements it.
	 *
	 * @var array<class-string, class-string>
	 */
	private const ALIASES = [
		AttachedActionResolverInterface::class => AttachedActionResolver::class,
		CaseStatusLabelFieldInterface::class => CaseStatusLabelField::class,
		CitizenDocumentUploadInterface::class => CitizenDocumentUpload::class,
		CitizenWriteConfigNormaliserInterface::class => CitizenWriteConfigNormaliser::class,
		ConfirmationMailKeysInterface::class => ConfirmationMailKeys::class,
		CreateActionMatcherInterface::class => CreateActionMatcher::class,
		CreateBodyInterface::class => CreateBody::class,
		CrossRefConfigNormaliserInterface::class => CrossRefConfigNormaliser::class,
		FileFieldConfigNormaliserInterface::class => FileFieldConfigNormaliser::class,
		FormStepsNormaliserInterface::class => FormStepsNormaliser::class,
		GuestActionRegistryInterface::class => GuestActionRegistry::class,
		InboxMessageFieldsInterface::class => InboxMessageFields::class,
		MessageContactsKeysInterface::class => MessageContactsKeys::class,
		NoticeRecipientNormaliserInterface::class => NoticeRecipientNormaliser::class,
		NotificationRuleNormaliserInterface::class => NotificationRuleNormaliser::class,
		PageChoiceInterface::class => PageChoice::class,
		PortalContributionFilterInterface::class => PortalContributionFilter::class,
		PortalContributionRegistryInterface::class => PortalContributionRegistry::class,
		PortalProviderLocatorInterface::class => PortalProviderLocator::class,
		ProviderAudiencesInterface::class => ProviderAudiences::class,
		PublicDetailShapeInterface::class => PublicDetailShape::class,
		PublicIndexKindsInterface::class => PublicIndexKinds::class,
		PublicRecordsNormaliserInterface::class => PublicRecordsNormaliser::class,
		RowActionFilesInterface::class => RowActionFiles::class,
		RowActionResolverInterface::class => RowActionResolver::class,
		RowIdentifierInterface::class => RowIdentifier::class,
		StepsProviderMethodInterface::class => StepsProviderMethod::class,
		ThemeChoiceInterface::class => ThemeChoice::class,
		TimelineProviderMethodInterface::class => TimelineProviderMethod::class,
	];

	/**
	 * Alias every contract to its implementation.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	public function register(IRegistrationContext $context): void {
		foreach (self::ALIASES as $contract => $implementation) {
			$context->registerServiceAlias($contract, $implementation);
		}
	}//end register()
}//end class
