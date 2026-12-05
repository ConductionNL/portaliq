<?php

/**
 * Bindings of the Kernel contracts to their Service implementations
 *
 * @category  Service
 * @package   OCA\Portaliq\Service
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

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\AccessibilityFramingInterface;
use OCA\Portaliq\Kernel\Contracts\AccessibilityMeasurementsInterface;
use OCA\Portaliq\Kernel\Contracts\AccessibilityRunInterface;
use OCA\Portaliq\Kernel\Contracts\AccessibilityStatementInterface;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ActionDraftInterface;
use OCA\Portaliq\Kernel\Contracts\ActionReminderServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ActivityContributionServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ActivityFeedReaderInterface;
use OCA\Portaliq\Kernel\Contracts\ActivityPlacesInterface;
use OCA\Portaliq\Kernel\Contracts\ActivitySignupServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ActivityStoreInterface;
use OCA\Portaliq\Kernel\Contracts\AdminMenuAccessInterface;
use OCA\Portaliq\Kernel\Contracts\ArticleServiceInterface;
use OCA\Portaliq\Kernel\Contracts\AuditTrailServiceInterface;
use OCA\Portaliq\Kernel\Contracts\AvailabilityProbeInterface;
use OCA\Portaliq\Kernel\Contracts\AvailabilityReportInterface;
use OCA\Portaliq\Kernel\Contracts\AvailabilityRollupInterface;
use OCA\Portaliq\Kernel\Contracts\AvailabilityStoreInterface;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\BranchChoiceInterface;
use OCA\Portaliq\Kernel\Contracts\BrokerLoginInterface;
use OCA\Portaliq\Kernel\Contracts\CaseRowMarkerInterface;
use OCA\Portaliq\Kernel\Contracts\CaseTypeColumnSettingsInterface;
use OCA\Portaliq\Kernel\Contracts\CaseTypeNamesInterface;
use OCA\Portaliq\Kernel\Contracts\CaseTypeReaderInterface;
use OCA\Portaliq\Kernel\Contracts\CaseTypeVisibilityInterface;
use OCA\Portaliq\Kernel\Contracts\ChangeRuleNoticesInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenCaseDocumentsInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenCaseProjectionInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWritableSetResolverInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWriteRecorderInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWriteThrottleInterface;
use OCA\Portaliq\Kernel\Contracts\CmsPublishValidatorInterface;
use OCA\Portaliq\Kernel\Contracts\CmsReaderInterface;
use OCA\Portaliq\Kernel\Contracts\CollectionDocumentsInterface;
use OCA\Portaliq\Kernel\Contracts\ColumnOverridesInterface;
use OCA\Portaliq\Kernel\Contracts\ContactAddressValuesInterface;
use OCA\Portaliq\Kernel\Contracts\ContactConfirmationMailerInterface;
use OCA\Portaliq\Kernel\Contracts\ContributionCensusInterface;
use OCA\Portaliq\Kernel\Contracts\DemoDataServiceInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationDraftInterface;
use OCA\Portaliq\Kernel\Contracts\BindingJourneyAuthorInterface;
use OCA\Portaliq\Kernel\Contracts\FormRunDraftsInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationIntakeInterface;
use OCA\Portaliq\Kernel\Contracts\FormUploadGrantsInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationLookupInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationMappingInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkAddressInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkEligibilityInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkLimitsInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkSenderInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkSettingInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkTokensInterface;
use OCA\Portaliq\Kernel\Contracts\EventFeedReaderInterface;
use OCA\Portaliq\Kernel\Contracts\EventRsvpServiceInterface;
use OCA\Portaliq\Kernel\Contracts\EventSignupServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleResidentRemoverInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleResidentSignInInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteRemoverInterface;
use OCA\Portaliq\Kernel\Contracts\FormBindingCounterInterface;
use OCA\Portaliq\Kernel\Contracts\FormConfirmationMailerInterface;
use OCA\Portaliq\Kernel\Contracts\FormStatementsInterface;
use OCA\Portaliq\Kernel\Contracts\GeoRefreshServiceInterface;
use OCA\Portaliq\Kernel\Contracts\GlossaryRelationsInterface;
use OCA\Portaliq\Kernel\Contracts\GuardianAudienceFixtureReaderInterface;
use OCA\Portaliq\Kernel\Contracts\GuardianMessageTranslatorInterface;
use OCA\Portaliq\Kernel\Contracts\HostRootRedirectInterface;
use OCA\Portaliq\Kernel\Contracts\IntakeQueueDrainInterface;
use OCA\Portaliq\Kernel\Contracts\InternalBaseUrlInterface;
use OCA\Portaliq\Kernel\Contracts\LandingPageProvisioningServiceInterface;
use OCA\Portaliq\Kernel\Contracts\LandingSubmissionDrainInterface;
use OCA\Portaliq\Kernel\Contracts\MailLogInterface;
use OCA\Portaliq\Kernel\Contracts\MailTemplateRendererInterface;
use OCA\Portaliq\Kernel\Contracts\MandatedCaseReaderInterface;
use OCA\Portaliq\Kernel\Contracts\MandatePartiesInterface;
use OCA\Portaliq\Kernel\Contracts\MediaFileInterface;
use OCA\Portaliq\Kernel\Contracts\MediaLibraryReaderInterface;
use OCA\Portaliq\Kernel\Contracts\MediaUsageInterface;
use OCA\Portaliq\Kernel\Contracts\MessageBoxChannelInterface;
use OCA\Portaliq\Kernel\Contracts\MessageBoxSenderInterface;
use OCA\Portaliq\Kernel\Contracts\MessageBoxStatusInterface;
use OCA\Portaliq\Kernel\Contracts\MessageContactReaderInterface;
use OCA\Portaliq\Kernel\Contracts\NewsAudienceOptionsInterface;
use OCA\Portaliq\Kernel\Contracts\NewsFeedReaderInterface;
use OCA\Portaliq\Kernel\Contracts\NewsletterPreflightServiceInterface;
use OCA\Portaliq\Kernel\Contracts\NewsReadReceiptServiceInterface;
use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCA\Portaliq\Kernel\Contracts\NextcloudRegistrationDoorInterface;
use OCA\Portaliq\Kernel\Contracts\NotificationChannelsInterface;
use OCA\Portaliq\Kernel\Contracts\NotificationDispatchServiceInterface;
use OCA\Portaliq\Kernel\Contracts\OidcClaimMapperServiceInterface;
use OCA\Portaliq\Kernel\Contracts\OidcClientServiceInterface;
use OCA\Portaliq\Kernel\Contracts\OidcStateStoreServiceInterface;
use OCA\Portaliq\Kernel\Contracts\OnBehalfFillingInterface;
use OCA\Portaliq\Kernel\Contracts\OrganisationLoginConfigInterface;
use OCA\Portaliq\Kernel\Contracts\OrganisationTypeOptionsInterface;
use OCA\Portaliq\Kernel\Contracts\OwnSessionsInterface;
use OCA\Portaliq\Kernel\Contracts\PageEditorServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PageHistoryInterface;
use OCA\Portaliq\Kernel\Contracts\PartnerAskServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PendingPushServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PlainPageRendererInterface;
use OCA\Portaliq\Kernel\Contracts\PlanEndReminderServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PlanFilesInterface;
use OCA\Portaliq\Kernel\Contracts\PollServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccessRequestServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountActivationServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalActionServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAddressLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAdminGrantsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAdminWriteGateInterface;
use OCA\Portaliq\Kernel\Contracts\PortalApplicantPrefillInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAuditHookInterface;
use OCA\Portaliq\Kernel\Contracts\PortalBindingPreviewInterface;
use OCA\Portaliq\Kernel\Contracts\PortalBranchScopeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCaseAccessGuardInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCaseListReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCaseTypeCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\PortalNavigationCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\AccountHiddenPagesInterface;
use OCA\Portaliq\Contribution\PortalNavigationCatalogue;
use OCA\Portaliq\Contribution\AccountHiddenPages;
use OCA\Portaliq\Kernel\Contracts\PortalCaseTypeChoicesInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCatalogueReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalChallengeServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalChangeRuleIndexInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContactAddressServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContactServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCosignInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCrossRefGuardInterface;
use OCA\Portaliq\Kernel\Contracts\PortalDeepLinkBuilderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalDomainVerifierInterface;
use OCA\Portaliq\Kernel\Contracts\PortalDraftDrainInterface;
use OCA\Portaliq\Kernel\Contracts\PortalDraftStoreInterface;
use OCA\Portaliq\Kernel\Contracts\PortalEmailVerificationInterface;
use OCA\Portaliq\Kernel\Contracts\PortalEmbedGuardInterface;
use OCA\Portaliq\Kernel\Contracts\PortalEmbedSnippetDescriptionInterface;
use OCA\Portaliq\Kernel\Contracts\PortalEmbedThrottleInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFamilyMembersInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFeeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileFieldPolicyInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileWriterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormAvailabilityInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormCalculatorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormDecisionInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormFetchInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormValidatorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalHomePageInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIdentityMailerInterface;
use OCA\Portaliq\Kernel\Contracts\PortalImageChoiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalInboxReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakeConfirmationInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakePaymentsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakeQueueInterface;
use OCA\Portaliq\Kernel\Contracts\PortalInvitationServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalItemReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalJwtServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalMandateAdminServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalMandateServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalNoticeLanguageInterface;
use OCA\Portaliq\Kernel\Contracts\PortalNoticeReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectWriterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalOrganisationConfigServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalOrganisationRestampInterface;
use OCA\Portaliq\Kernel\Contracts\PortalOverviewInterface;
use OCA\Portaliq\Kernel\Contracts\PortalPartyTreeResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalPdfExportInterface;
use OCA\Portaliq\Kernel\Contracts\AccountExportInterface;
use OCA\Portaliq\Service\Export\AccountExport;
use OCA\Portaliq\Kernel\Contracts\PortalPlanServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalProvisioningServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRateLimitInterface;
use OCA\Portaliq\Kernel\Contracts\PortalReferenceCaseServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalReferenceLinkServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRegisterContextInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRegisteredDetailsLinksInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRegisteredDetailsServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRegistrationPolicyServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRuntimeConfigResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSchemaReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSelfServiceServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSigninSettingsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSubmissionChecksInterface;
use OCA\Portaliq\Kernel\Contracts\PortalTaskGatewayInterface;
use OCA\Portaliq\Kernel\Contracts\PortalThemeChoiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalThemeOverviewInterface;
use OCA\Portaliq\Kernel\Contracts\PortalThemeResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalTimelineReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalUserDisplayNamesInterface;
use OCA\Portaliq\Kernel\Contracts\PortalWriteContextInterface;
use OCA\Portaliq\Kernel\Contracts\ProposalServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PublicAssistantChannelInterface;
use OCA\Portaliq\Kernel\Contracts\PublicCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\PublicCatalogueQueryInterface;
use OCA\Portaliq\Kernel\Contracts\PublicNewsReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PublicRecordReaderInterface;
use OCA\Portaliq\Kernel\Contracts\ReferenceLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PublicSourceScopeInterface;
use OCA\Portaliq\Kernel\Contracts\PublishedPortalsInterface;
use OCA\Portaliq\Kernel\Contracts\PushDeliveryServiceInterface;
use OCA\Portaliq\Kernel\Contracts\QuietHoursPolicyInterface;
use OCA\Portaliq\Kernel\Contracts\RawRequestBodyInterface;
use OCA\Portaliq\Kernel\Contracts\RecipientMaskInterface;
use OCA\Portaliq\Kernel\Contracts\ReportIntakeServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ReportProjectionInterface;
use OCA\Portaliq\Kernel\Contracts\ReportTermsServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ReportThreadFactsInterface;
use OCA\Portaliq\Kernel\Contracts\ReportThreadServiceInterface;
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;
use OCA\Portaliq\Kernel\Contracts\RequiredFieldsGuardInterface;
use OCA\Portaliq\Kernel\Contracts\RevealServiceInterface;
use OCA\Portaliq\Kernel\Contracts\RowIdLookupInterface;
use OCA\Portaliq\Kernel\Contracts\SchemaTenancyInterface;
use OCA\Portaliq\Kernel\Contracts\ServiceRegistrarInterface;
use OCA\Portaliq\Kernel\Contracts\SessionTrustInterface;
use OCA\Portaliq\Kernel\Contracts\SettingsServiceInterface;
use OCA\Portaliq\Kernel\Contracts\SharedBlockPlacementsInterface;
use OCA\Portaliq\Kernel\Contracts\SharedBlockPortalsInterface;
use OCA\Portaliq\Kernel\Contracts\ShillinqContributionRaiserInterface;
use OCA\Portaliq\Kernel\Contracts\SignInAddressChangeInterface;
use OCA\Portaliq\Kernel\Contracts\SiteHeadInterface;
use OCA\Portaliq\Kernel\Contracts\SiteOrganisationInterface;
use OCA\Portaliq\Kernel\Contracts\SiteReturnAddressInterface;
use OCA\Portaliq\Kernel\Contracts\SiteShellInterface;
use OCA\Portaliq\Kernel\Contracts\SubmissionReceiptServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TeacherInboxServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficAggregationServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficBackfillServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficConfigResolverInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficEventStoreInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficEventValidatorInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficExportInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficIngestServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficLogImporterInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficLogParserInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficPagePathInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficPageReportInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficPathServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficPathsInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficRecordingServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficReportDeliveryInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficReportNumbersInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficReportServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficServerBatchInterface;
use OCA\Portaliq\Kernel\Contracts\TrafficServerTokenInterface;
use OCA\Portaliq\Kernel\Contracts\UploadedFileInterface;
use OCA\Portaliq\Kernel\Contracts\VisibleFromGateInterface;
use OCA\Portaliq\Kernel\Contracts\WaitingAccountInvitationInterface;
use OCA\Portaliq\Kernel\Contracts\WriteRefusalInterface;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCA\Portaliq\Kernel\Support\PortalBranchScope;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCA\Portaliq\Kernel\Support\UploadedFile;
use OCA\Portaliq\Service\Actions\PortalActionService;
use OCA\Portaliq\Service\Articles\ArticleService;
use OCA\Portaliq\Service\Assistant\PublicAssistantChannel;
use OCA\Portaliq\Service\Assistant\PublicSourceScope;
use OCA\Portaliq\Service\Availability\AvailabilityProbe;
use OCA\Portaliq\Service\Availability\AvailabilityReport;
use OCA\Portaliq\Service\Availability\AvailabilityRollup;
use OCA\Portaliq\Service\Availability\AvailabilityStore;
use OCA\Portaliq\Service\Branch\BranchChoice;
use OCA\Portaliq\Service\CaseTypeColumns\CaseTypeColumnSettings;
use OCA\Portaliq\Service\CaseTypeColumns\ColumnOverrides;
use OCA\Portaliq\Service\Cms\AccessibilityFraming;
use OCA\Portaliq\Service\Cms\AccessibilityMeasurements;
use OCA\Portaliq\Service\Cms\AccessibilityRun;
use OCA\Portaliq\Service\Cms\AccessibilityStatement;
use OCA\Portaliq\Service\Cms\CmsPublishValidator;
use OCA\Portaliq\Service\Cms\GlossaryRelations;
use OCA\Portaliq\Service\Cms\MediaFile;
use OCA\Portaliq\Service\Cms\MediaLibraryReader;
use OCA\Portaliq\Service\Cms\MediaUsage;
use OCA\Portaliq\Service\Cms\PageHistory;
use OCA\Portaliq\Service\Cms\PlainPageRenderer;
use OCA\Portaliq\Service\Cms\PortalDomainVerifier;
use OCA\Portaliq\Service\Cms\PortalHomePage;
use OCA\Portaliq\Service\Cms\PortalImageChoice;
use OCA\Portaliq\Service\Cms\SharedBlockPlacements;
use OCA\Portaliq\Service\Cms\SharedBlockPortals;
use OCA\Portaliq\Service\Cms\SiteHead;
use OCA\Portaliq\Service\ExampleResident\ExampleResidentRemover;
use OCA\Portaliq\Service\ExampleResident\ExampleResidentSignIn;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteCatalogue;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteInstaller;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteRemover;
use OCA\Portaliq\Service\Identity\ContactAddressValues;
use OCA\Portaliq\Service\Identity\ContactConfirmationMailer;
use OCA\Portaliq\Service\Identity\EmailLink\EmailLinkAddress;
use OCA\Portaliq\Service\Identity\EmailLink\EmailLinkEligibility;
use OCA\Portaliq\Service\Identity\EmailLink\EmailLinkLimits;
use OCA\Portaliq\Service\Identity\EmailLink\EmailLinkSender;
use OCA\Portaliq\Service\Identity\EmailLink\EmailLinkSetting;
use OCA\Portaliq\Service\Identity\EmailLink\EmailLinkTokens;
use OCA\Portaliq\Service\Identity\EmailLink\SignInAddressChange;
use OCA\Portaliq\Service\Identity\MandateParties;
use OCA\Portaliq\Service\Identity\NextcloudAccountProvisioner;
use OCA\Portaliq\Service\Identity\NextcloudRegistrationDoor;
use OCA\Portaliq\Service\Identity\PortalAccessRequestService;
use OCA\Portaliq\Service\Identity\PortalAccountActivationService;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Identity\PortalChallengeService;
use OCA\Portaliq\Service\Identity\PortalContactAddressService;
use OCA\Portaliq\Service\Identity\PortalContactService;
use OCA\Portaliq\Service\Identity\PortalIdentityMailer;
use OCA\Portaliq\Service\Identity\PortalInvitationService;
use OCA\Portaliq\Service\Identity\PortalMandateAdminService;
use OCA\Portaliq\Service\Identity\PortalMandateService;
use OCA\Portaliq\Service\Identity\PortalPartyTreeResolver;
use OCA\Portaliq\Service\Identity\PortalReferenceCaseService;
use OCA\Portaliq\Service\Identity\PortalReferenceLinkService;
use OCA\Portaliq\Service\Identity\PortalRegisteredDetailsLinks;
use OCA\Portaliq\Service\Identity\PortalRegisteredDetailsService;
use OCA\Portaliq\Service\Identity\PortalRegistrationPolicyService;
use OCA\Portaliq\Service\Identity\PortalSelfServiceService;
use OCA\Portaliq\Service\Identity\WaitingAccountInvitation;
use OCA\Portaliq\Service\Intake\ActionDraft;
use OCA\Portaliq\Service\Intake\DestinationDraft;
use OCA\Portaliq\Service\Intake\BindingJourneyAuthor;
use OCA\Portaliq\Service\Intake\FormRunDrafts;
use OCA\Portaliq\Service\Intake\DestinationIntake;
use OCA\Portaliq\Service\Intake\FormUploadGrants;
use OCA\Portaliq\Service\Intake\DestinationLookup;
use OCA\Portaliq\Service\Intake\DestinationMapping;
use OCA\Portaliq\Service\Intake\FormBindingCounter;
use OCA\Portaliq\Service\Intake\FormConfirmationMailer;
use OCA\Portaliq\Service\Intake\FormStatements;
use OCA\Portaliq\Service\Intake\IntakeQueueDrain;
use OCA\Portaliq\Service\Intake\LandingSubmissionDrain;
use OCA\Portaliq\Service\Intake\OnBehalfFilling;
use OCA\Portaliq\Service\Intake\PortalAddressLookup;
use OCA\Portaliq\Service\Intake\PortalApplicantPrefill;
use OCA\Portaliq\Service\Intake\PortalBindingPreview;
use OCA\Portaliq\Service\Intake\PortalCaseTypeChoices;
use OCA\Portaliq\Service\Intake\PortalCatalogueReader;
use OCA\Portaliq\Service\Intake\PortalCosign;
use OCA\Portaliq\Service\Intake\PortalDraftDrain;
use OCA\Portaliq\Service\Intake\PortalDraftStore;
use OCA\Portaliq\Service\Intake\PortalEmailVerification;
use OCA\Portaliq\Service\Intake\PortalEmbedGuard;
use OCA\Portaliq\Service\Intake\PortalEmbedSnippetDescription;
use OCA\Portaliq\Service\Intake\PortalEmbedThrottle;
use OCA\Portaliq\Service\Intake\PortalFamilyMembers;
use OCA\Portaliq\Service\Intake\PortalFee;
use OCA\Portaliq\Service\Intake\PortalFormAvailability;
use OCA\Portaliq\Service\Intake\PortalFormBindingResolver;
use OCA\Portaliq\Service\Intake\PortalFormCalculator;
use OCA\Portaliq\Service\Intake\PortalFormDecision;
use OCA\Portaliq\Service\Intake\PortalFormFetch;
use OCA\Portaliq\Service\Intake\PortalFormValidator;
use OCA\Portaliq\Service\Intake\PortalIntakeConfirmation;
use OCA\Portaliq\Service\Intake\PortalIntakePayments;
use OCA\Portaliq\Service\Intake\PortalIntakeQueue;
use OCA\Portaliq\Service\Intake\PortalSubmissionChecks;
use OCA\Portaliq\Service\Mail\MailLog;
use OCA\Portaliq\Service\Mail\MailTemplateRenderer;
use OCA\Portaliq\Service\Mail\RecipientMask;
use OCA\Portaliq\Service\Messaging\GuardianMessageTranslator;
use OCA\Portaliq\Service\Messaging\MessageContactReader;
use OCA\Portaliq\Service\Notifications\ChangeRuleNotices;
use OCA\Portaliq\Service\Notifications\MessageBoxChannel;
use OCA\Portaliq\Service\Notifications\MessageBoxSender;
use OCA\Portaliq\Service\Notifications\MessageBoxStatus;
use OCA\Portaliq\Service\Notifications\NotificationChannels;
use OCA\Portaliq\Service\Notifications\PendingPushService;
use OCA\Portaliq\Service\Notifications\PortalChangeRuleIndex;
use OCA\Portaliq\Service\Notifications\PortalNoticeLanguage;
use OCA\Portaliq\Service\Notifications\PushDeliveryService;
use OCA\Portaliq\Service\Notifications\QuietHoursPolicy;
use OCA\Portaliq\Service\OrganisationTypeOptions;
use OCA\Portaliq\Service\Session\OwnSessions;
use OCA\Portaliq\Service\Overview\PortalOverview;
use OCA\Portaliq\Service\Plans\PlanEndReminderService;
use OCA\Portaliq\Service\Plans\PlanFiles;
use OCA\Portaliq\Service\Plans\PortalPlanService;
use OCA\Portaliq\Service\Proposals\ProposalService;
use OCA\Portaliq\Service\Reports\ReportIntakeService;
use OCA\Portaliq\Service\Reports\ReportProjection;
use OCA\Portaliq\Service\Reports\ReportTermsService;
use OCA\Portaliq\Service\Reports\ReportThreadFacts;
use OCA\Portaliq\Service\Reports\ReportThreadService;
use OCA\Portaliq\Service\Reports\RevealService;
use OCA\Portaliq\Service\Signin\BrokerLogin;
use OCA\Portaliq\Service\Signin\OrganisationLoginConfig;
use OCA\Portaliq\Service\Signin\PortalSigninSettings;
use OCA\Portaliq\Service\Signin\SiteReturnAddress;
use OCA\Portaliq\Service\Tasks\PartnerAskService;
use OCA\Portaliq\Service\Tasks\PortalCaseAccessGuard;
use OCA\Portaliq\Service\Tenancy\PortalAdminGrants;
use OCA\Portaliq\Service\Tenancy\PortalAdminWriteGate;
use OCA\Portaliq\Service\Tenancy\PortalOrganisationRestamp;
use OCA\Portaliq\Service\Tenancy\PortalProvisioningService;
use OCA\Portaliq\Service\Tenancy\SchemaTenancy;
use OCA\Portaliq\Service\Theme\PortalThemeChoice;
use OCA\Portaliq\Service\Theme\PortalThemeOverview;
use OCA\Portaliq\Service\Traffic\Geo\GeoRefreshService;
use OCA\Portaliq\Service\Traffic\RawRequestBody;
use OCA\Portaliq\Service\Traffic\TrafficEventStore;
use OCA\Portaliq\Service\Traffic\TrafficExport;
use OCA\Portaliq\Service\Traffic\TrafficLogImporter;
use OCA\Portaliq\Service\Traffic\TrafficLogParser;
use OCA\Portaliq\Service\Traffic\TrafficPagePath;
use OCA\Portaliq\Service\Traffic\TrafficPageReport;
use OCA\Portaliq\Service\Traffic\TrafficPaths;
use OCA\Portaliq\Service\Traffic\TrafficPathService;
use OCA\Portaliq\Service\Traffic\TrafficRecordingService;
use OCA\Portaliq\Service\Traffic\TrafficReportDelivery;
use OCA\Portaliq\Service\Traffic\TrafficReportNumbers;
use OCA\Portaliq\Service\Traffic\TrafficServerBatch;
use OCA\Portaliq\Service\Traffic\TrafficServerToken;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * Nextcloud autowires concrete classes but not interfaces, so every contract
 * in OCA\Portaliq\Kernel\Contracts that a caller type-hints needs an alias to
 * the class that implements it. An alias resolves to the same shared instance
 * as the implementation itself.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 *
 * @spec exclude Structural contract wiring, no functional requirement.
 */
final class ContractRegistrar {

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
		$this->aliasAccessibilityFramingThroughPortalFamilyMembers(context: $context);
		$this->aliasPortalFeeThroughWriteRefusal(context: $context);
		$this->aliasFormBindingCounterToPortalImageChoice(context: $context);
		$this->aliasArticleServiceToTrafficExport(context: $context);
	}//end register()

	/**
	 * Alias the contracts ArticleService to TrafficExport.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasArticleServiceToTrafficExport(IRegistrationContext $context): void {
		$context->registerServiceAlias(ArticleServiceInterface::class, ArticleService::class);
		$context->registerServiceAlias(OnBehalfFillingInterface::class, OnBehalfFilling::class);
		$context->registerServiceAlias(OrganisationTypeOptionsInterface::class, OrganisationTypeOptions::class);
		$context->registerServiceAlias(OwnSessionsInterface::class, OwnSessions::class);
		$context->registerServiceAlias(PlainPageRendererInterface::class, PlainPageRenderer::class);
		$context->registerServiceAlias(PortalAdminGrantsInterface::class, PortalAdminGrants::class);
		$context->registerServiceAlias(PortalCosignInterface::class, PortalCosign::class);
		$context->registerServiceAlias(TrafficExportInterface::class, TrafficExport::class);
	}//end aliasArticleServiceToTrafficExport()

	/**
	 * Alias the contracts FormBindingCounter to PortalImageChoice.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasFormBindingCounterToPortalImageChoice(IRegistrationContext $context): void {
		$context->registerServiceAlias(FormBindingCounterInterface::class, FormBindingCounter::class);
		$context->registerServiceAlias(GuardianMessageTranslatorInterface::class, GuardianMessageTranslator::class);
		$context->registerServiceAlias(PortalAdminWriteGateInterface::class, PortalAdminWriteGate::class);
		$context->registerServiceAlias(PortalFormAvailabilityInterface::class, PortalFormAvailability::class);
		$context->registerServiceAlias(PortalImageChoiceInterface::class, PortalImageChoice::class);
	}//end aliasFormBindingCounterToPortalImageChoice()

	/**
	 * Alias the contracts AccessibilityFraming through PortalFamilyMembers.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasAccessibilityFramingThroughPortalFamilyMembers(IRegistrationContext $context): void {
		$this->aliasAccessibilityFramingToActivityRoster(context: $context);
		$this->aliasActivitySignupServiceToCaseTypeNames(context: $context);
		$this->aliasCaseTypeReaderToContactAddressValues(context: $context);
		$this->aliasContactConfirmationMailerToEmailLinkTokens(context: $context);
		$this->aliasEventFeedReaderToGuardianAudienceFixtureReader(context: $context);
		$this->aliasHostRootRedirectToMessageBoxChannel(context: $context);
		$this->aliasMessageBoxSenderToOidcClientService(context: $context);
		$this->aliasOidcStateStoreServiceToPortalAccountService(context: $context);
		$this->aliasPortalActionForwarderToPortalChallengeService(context: $context);
		$this->aliasPortalChangeRuleIndexToPortalFamilyMembers(context: $context);
	}//end aliasAccessibilityFramingThroughPortalFamilyMembers()

	/**
	 * Alias the contracts AccessibilityFraming to ActivityRoster.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasAccessibilityFramingToActivityRoster(IRegistrationContext $context): void {
		$context->registerServiceAlias(AccessibilityFramingInterface::class, AccessibilityFraming::class);
		$context->registerServiceAlias(AccessibilityMeasurementsInterface::class, AccessibilityMeasurements::class);
		$context->registerServiceAlias(AccessibilityRunInterface::class, AccessibilityRun::class);
		$context->registerServiceAlias(AccessibilityStatementInterface::class, AccessibilityStatement::class);
		$context->registerServiceAlias(ActionAuthServiceInterface::class, ActionAuthService::class);
		$context->registerServiceAlias(ActionDraftInterface::class, ActionDraft::class);
		$context->registerServiceAlias(ActionReminderServiceInterface::class, ActionReminderService::class);
		$context->registerServiceAlias(ActivityContributionServiceInterface::class, ActivityContributionService::class);
		$context->registerServiceAlias(ActivityFeedReaderInterface::class, ActivityFeedReader::class);
		$context->registerServiceAlias(ActivityPlacesInterface::class, ActivityPlaces::class);
	}//end aliasAccessibilityFramingToActivityRoster()

	/**
	 * Alias the contracts ActivitySignupService to CaseTypeNames.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasActivitySignupServiceToCaseTypeNames(IRegistrationContext $context): void {
		$context->registerServiceAlias(ActivitySignupServiceInterface::class, ActivitySignupService::class);
		$context->registerServiceAlias(ActivityStoreInterface::class, ActivityStore::class);
		$context->registerServiceAlias(AdminMenuAccessInterface::class, AdminMenuAccess::class);
		$context->registerServiceAlias(AuditTrailServiceInterface::class, AuditTrailService::class);
		$context->registerServiceAlias(AvailabilityProbeInterface::class, AvailabilityProbe::class);
		$context->registerServiceAlias(AvailabilityReportInterface::class, AvailabilityReport::class);
		$context->registerServiceAlias(AvailabilityRollupInterface::class, AvailabilityRollup::class);
		$context->registerServiceAlias(AvailabilityStoreInterface::class, AvailabilityStore::class);
		$context->registerServiceAlias(BearerSessionResolverInterface::class, BearerSessionResolver::class);
		$context->registerServiceAlias(BranchChoiceInterface::class, BranchChoice::class);
		$context->registerServiceAlias(BrokerLoginInterface::class, BrokerLogin::class);
		$context->registerServiceAlias(CaseRowMarkerInterface::class, CaseRowMarker::class);
		$context->registerServiceAlias(CaseTypeColumnSettingsInterface::class, CaseTypeColumnSettings::class);
		$context->registerServiceAlias(CaseTypeNamesInterface::class, CaseTypeNames::class);
	}//end aliasActivitySignupServiceToCaseTypeNames()

	/**
	 * Alias the contracts CaseTypeReader to ContactAddressValues.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasCaseTypeReaderToContactAddressValues(IRegistrationContext $context): void {
		$context->registerServiceAlias(CaseTypeReaderInterface::class, CaseTypeReader::class);
		$context->registerServiceAlias(CaseTypeVisibilityInterface::class, CaseTypeVisibility::class);
		$context->registerServiceAlias(ChangeRuleNoticesInterface::class, ChangeRuleNotices::class);
		$context->registerServiceAlias(CitizenCaseDocumentsInterface::class, CitizenCaseDocuments::class);
		$context->registerServiceAlias(CitizenCaseProjectionInterface::class, CitizenCaseProjection::class);
		$context->registerServiceAlias(CitizenWritableSetResolverInterface::class, CitizenWritableSetResolver::class);
		$context->registerServiceAlias(CitizenWriteRecorderInterface::class, CitizenWriteRecorder::class);
		$context->registerServiceAlias(CitizenWriteThrottleInterface::class, CitizenWriteThrottle::class);
		$context->registerServiceAlias(CmsPublishValidatorInterface::class, CmsPublishValidator::class);
		$context->registerServiceAlias(CmsReaderInterface::class, CmsReader::class);
		$context->registerServiceAlias(CollectionDocumentsInterface::class, CollectionDocuments::class);
		$context->registerServiceAlias(ColumnOverridesInterface::class, ColumnOverrides::class);
		$context->registerServiceAlias(ContactAddressValuesInterface::class, ContactAddressValues::class);
	}//end aliasCaseTypeReaderToContactAddressValues()

	/**
	 * Alias the contracts ContactConfirmationMailer to EmailLinkTokens.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasContactConfirmationMailerToEmailLinkTokens(IRegistrationContext $context): void {
		$context->registerServiceAlias(ContactConfirmationMailerInterface::class, ContactConfirmationMailer::class);
		$context->registerServiceAlias(ContributionCensusInterface::class, ContributionCensus::class);
		$context->registerServiceAlias(DemoDataServiceInterface::class, DemoDataService::class);
		$context->registerServiceAlias(DestinationDraftInterface::class, DestinationDraft::class);
		$context->registerServiceAlias(FormRunDraftsInterface::class, FormRunDrafts::class);
		$context->registerServiceAlias(BindingJourneyAuthorInterface::class, BindingJourneyAuthor::class);
		$context->registerServiceAlias(DestinationIntakeInterface::class, DestinationIntake::class);
		$context->registerServiceAlias(FormUploadGrantsInterface::class, FormUploadGrants::class);
		$context->registerServiceAlias(DestinationLookupInterface::class, DestinationLookup::class);
		$context->registerServiceAlias(DestinationMappingInterface::class, DestinationMapping::class);
		$context->registerServiceAlias(EmailLinkAddressInterface::class, EmailLinkAddress::class);
		$context->registerServiceAlias(EmailLinkEligibilityInterface::class, EmailLinkEligibility::class);
		$context->registerServiceAlias(EmailLinkLimitsInterface::class, EmailLinkLimits::class);
		$context->registerServiceAlias(EmailLinkSenderInterface::class, EmailLinkSender::class);
		$context->registerServiceAlias(EmailLinkSettingInterface::class, EmailLinkSetting::class);
		$context->registerServiceAlias(EmailLinkTokensInterface::class, EmailLinkTokens::class);
	}//end aliasContactConfirmationMailerToEmailLinkTokens()

	/**
	 * Alias the contracts EventFeedReader to GuardianAudienceFixtureReader.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasEventFeedReaderToGuardianAudienceFixtureReader(IRegistrationContext $context): void {
		$context->registerServiceAlias(EventFeedReaderInterface::class, EventFeedReader::class);
		$context->registerServiceAlias(EventRsvpServiceInterface::class, EventRsvpService::class);
		$context->registerServiceAlias(EventSignupServiceInterface::class, EventSignupService::class);
		$context->registerServiceAlias(ExampleResidentRemoverInterface::class, ExampleResidentRemover::class);
		$context->registerServiceAlias(ExampleResidentSignInInterface::class, ExampleResidentSignIn::class);
		$context->registerServiceAlias(ExampleSiteCatalogueInterface::class, ExampleSiteCatalogue::class);
		$context->registerServiceAlias(ExampleSiteInstallerInterface::class, ExampleSiteInstaller::class);
		$context->registerServiceAlias(ExampleSiteRemoverInterface::class, ExampleSiteRemover::class);
		$context->registerServiceAlias(FormConfirmationMailerInterface::class, FormConfirmationMailer::class);
		$context->registerServiceAlias(FormStatementsInterface::class, FormStatements::class);
		$context->registerServiceAlias(GeoRefreshServiceInterface::class, GeoRefreshService::class);
		$context->registerServiceAlias(GlossaryRelationsInterface::class, GlossaryRelations::class);
		$context->registerServiceAlias(GuardianAudienceFixtureReaderInterface::class, GuardianAudienceFixtureReader::class);
	}//end aliasEventFeedReaderToGuardianAudienceFixtureReader()

	/**
	 * Alias the contracts HostRootRedirect to MessageBoxChannel.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasHostRootRedirectToMessageBoxChannel(IRegistrationContext $context): void {
		$context->registerServiceAlias(HostRootRedirectInterface::class, HostRootRedirect::class);
		$context->registerServiceAlias(IntakeQueueDrainInterface::class, IntakeQueueDrain::class);
		$context->registerServiceAlias(InternalBaseUrlInterface::class, InternalBaseUrl::class);
		$context->registerServiceAlias(LandingPageProvisioningServiceInterface::class, LandingPageProvisioningService::class);
		$context->registerServiceAlias(LandingSubmissionDrainInterface::class, LandingSubmissionDrain::class);
		$context->registerServiceAlias(MailLogInterface::class, MailLog::class);
		$context->registerServiceAlias(MailTemplateRendererInterface::class, MailTemplateRenderer::class);
		$context->registerServiceAlias(MandatePartiesInterface::class, MandateParties::class);
		$context->registerServiceAlias(MandatedCaseReaderInterface::class, MandatedCaseReader::class);
		$context->registerServiceAlias(MediaFileInterface::class, MediaFile::class);
		$context->registerServiceAlias(MediaLibraryReaderInterface::class, MediaLibraryReader::class);
		$context->registerServiceAlias(MediaUsageInterface::class, MediaUsage::class);
		$context->registerServiceAlias(MessageBoxChannelInterface::class, MessageBoxChannel::class);
	}//end aliasHostRootRedirectToMessageBoxChannel()

	/**
	 * Alias the contracts MessageBoxSender to OidcClientService.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasMessageBoxSenderToOidcClientService(IRegistrationContext $context): void {
		$context->registerServiceAlias(MessageBoxSenderInterface::class, MessageBoxSender::class);
		$context->registerServiceAlias(MessageBoxStatusInterface::class, MessageBoxStatus::class);
		$context->registerServiceAlias(MessageContactReaderInterface::class, MessageContactReader::class);
		$context->registerServiceAlias(NewsAudienceOptionsInterface::class, NewsAudienceOptions::class);
		$context->registerServiceAlias(NewsFeedReaderInterface::class, NewsFeedReader::class);
		$context->registerServiceAlias(NewsReadReceiptServiceInterface::class, NewsReadReceiptService::class);
		$context->registerServiceAlias(NewsletterPreflightServiceInterface::class, NewsletterPreflightService::class);
		$context->registerServiceAlias(NextcloudAccountProvisionerInterface::class, NextcloudAccountProvisioner::class);
		$context->registerServiceAlias(NextcloudRegistrationDoorInterface::class, NextcloudRegistrationDoor::class);
		$context->registerServiceAlias(NotificationChannelsInterface::class, NotificationChannels::class);
		$context->registerServiceAlias(NotificationDispatchServiceInterface::class, NotificationDispatchService::class);
		$context->registerServiceAlias(OidcClaimMapperServiceInterface::class, OidcClaimMapperService::class);
		$context->registerServiceAlias(OidcClientServiceInterface::class, OidcClientService::class);
	}//end aliasMessageBoxSenderToOidcClientService()

	/**
	 * Alias the contracts OidcStateStoreService to PortalAccountService.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasOidcStateStoreServiceToPortalAccountService(IRegistrationContext $context): void {
		$context->registerServiceAlias(OidcStateStoreServiceInterface::class, OidcStateStoreService::class);
		$context->registerServiceAlias(OrganisationLoginConfigInterface::class, OrganisationLoginConfig::class);
		$context->registerServiceAlias(PageEditorServiceInterface::class, PageEditorService::class);
		$context->registerServiceAlias(PageHistoryInterface::class, PageHistory::class);
		$context->registerServiceAlias(PartnerAskServiceInterface::class, PartnerAskService::class);
		$context->registerServiceAlias(PendingPushServiceInterface::class, PendingPushService::class);
		$context->registerServiceAlias(PlanEndReminderServiceInterface::class, PlanEndReminderService::class);
		$context->registerServiceAlias(PlanFilesInterface::class, PlanFiles::class);
		$context->registerServiceAlias(PollServiceInterface::class, PollService::class);
		$context->registerServiceAlias(PortalAccessRequestServiceInterface::class, PortalAccessRequestService::class);
		$context->registerServiceAlias(PortalAccountActivationServiceInterface::class, PortalAccountActivationService::class);
		$context->registerServiceAlias(PortalAccountLookupInterface::class, PortalAccountLookup::class);
		$context->registerServiceAlias(PortalAccountServiceInterface::class, PortalAccountService::class);
	}//end aliasOidcStateStoreServiceToPortalAccountService()

	/**
	 * Alias the contracts PortalActionForwarder to PortalChallengeService.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasPortalActionForwarderToPortalChallengeService(IRegistrationContext $context): void {
		$context->registerServiceAlias(PortalActionForwarderInterface::class, PortalActionForwarder::class);
		$context->registerServiceAlias(PortalActionServiceInterface::class, PortalActionService::class);
		$context->registerServiceAlias(PortalAddressLookupInterface::class, PortalAddressLookup::class);
		$context->registerServiceAlias(PortalApplicantPrefillInterface::class, PortalApplicantPrefill::class);
		$context->registerServiceAlias(PortalAuditHookInterface::class, PortalAuditHook::class);
		$context->registerServiceAlias(PortalBindingPreviewInterface::class, PortalBindingPreview::class);
		$context->registerServiceAlias(PortalBranchScopeInterface::class, PortalBranchScope::class);
		$context->registerServiceAlias(PortalCaseAccessGuardInterface::class, PortalCaseAccessGuard::class);
		$context->registerServiceAlias(PortalCaseListReaderInterface::class, PortalCaseListReader::class);
		$context->registerServiceAlias(PortalCaseTypeCatalogueInterface::class, PortalCaseTypeCatalogue::class);
		$context->registerServiceAlias(PortalNavigationCatalogueInterface::class, PortalNavigationCatalogue::class);
		$context->registerServiceAlias(AccountHiddenPagesInterface::class, AccountHiddenPages::class);
		$context->registerServiceAlias(PortalCaseTypeChoicesInterface::class, PortalCaseTypeChoices::class);
		$context->registerServiceAlias(PortalCatalogueReaderInterface::class, PortalCatalogueReader::class);
		$context->registerServiceAlias(PortalChallengeServiceInterface::class, PortalChallengeService::class);
	}//end aliasPortalActionForwarderToPortalChallengeService()

	/**
	 * Alias the contracts PortalChangeRuleIndex to PortalFamilyMembers.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasPortalChangeRuleIndexToPortalFamilyMembers(IRegistrationContext $context): void {
		$context->registerServiceAlias(PortalChangeRuleIndexInterface::class, PortalChangeRuleIndex::class);
		$context->registerServiceAlias(PortalContactAddressServiceInterface::class, PortalContactAddressService::class);
		$context->registerServiceAlias(PortalContactServiceInterface::class, PortalContactService::class);
		$context->registerServiceAlias(PortalCrossRefGuardInterface::class, PortalCrossRefGuard::class);
		$context->registerServiceAlias(PortalDeepLinkBuilderInterface::class, PortalDeepLinkBuilder::class);
		$context->registerServiceAlias(PortalDomainVerifierInterface::class, PortalDomainVerifier::class);
		$context->registerServiceAlias(PortalDraftDrainInterface::class, PortalDraftDrain::class);
		$context->registerServiceAlias(PortalDraftStoreInterface::class, PortalDraftStore::class);
		$context->registerServiceAlias(PortalEmailVerificationInterface::class, PortalEmailVerification::class);
		$context->registerServiceAlias(PortalEmbedGuardInterface::class, PortalEmbedGuard::class);
		$context->registerServiceAlias(PortalEmbedSnippetDescriptionInterface::class, PortalEmbedSnippetDescription::class);
		$context->registerServiceAlias(PortalEmbedThrottleInterface::class, PortalEmbedThrottle::class);
		$context->registerServiceAlias(PortalFamilyMembersInterface::class, PortalFamilyMembers::class);
	}//end aliasPortalChangeRuleIndexToPortalFamilyMembers()

	/**
	 * Alias the contracts PortalFee through WriteRefusal.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasPortalFeeThroughWriteRefusal(IRegistrationContext $context): void {
		$this->aliasPortalFeeToPortalIntakePayments(context: $context);
		$this->aliasPortalIntakeQueueToPortalOverview(context: $context);
		$this->aliasPortalPartyTreeResolverToPortalRuntimeConfigResolver(context: $context);
		$this->aliasPortalSchemaReaderToProposalService(context: $context);
		$this->aliasPublicAssistantChannelToReportProjection(context: $context);
		$this->aliasReportTermsServiceToSignInAddressChange(context: $context);
		$this->aliasSiteHeadToTrafficLogImporter(context: $context);
		$this->aliasTrafficLogParserToVisibleFromGate(context: $context);
		$this->aliasWaitingAccountInvitationToWriteRefusal(context: $context);
	}//end aliasPortalFeeThroughWriteRefusal()

	/**
	 * Alias the contracts PortalFee to PortalIntakePayments.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasPortalFeeToPortalIntakePayments(IRegistrationContext $context): void {
		$context->registerServiceAlias(PortalFeeInterface::class, PortalFee::class);
		$context->registerServiceAlias(PortalFileFieldPolicyInterface::class, PortalFileFieldPolicy::class);
		$context->registerServiceAlias(PortalFileReaderInterface::class, PortalFileReader::class);
		$context->registerServiceAlias(PortalFileWriterInterface::class, PortalFileWriter::class);
		$context->registerServiceAlias(PortalFormBindingResolverInterface::class, PortalFormBindingResolver::class);
		$context->registerServiceAlias(PortalFormCalculatorInterface::class, PortalFormCalculator::class);
		$context->registerServiceAlias(PortalFormDecisionInterface::class, PortalFormDecision::class);
		$context->registerServiceAlias(PortalFormFetchInterface::class, PortalFormFetch::class);
		$context->registerServiceAlias(PortalFormValidatorInterface::class, PortalFormValidator::class);
		$context->registerServiceAlias(PortalHomePageInterface::class, PortalHomePage::class);
		$context->registerServiceAlias(PortalIdentityMailerInterface::class, PortalIdentityMailer::class);
		$context->registerServiceAlias(PortalInboxReaderInterface::class, PortalInboxReader::class);
		$context->registerServiceAlias(PortalIntakeConfirmationInterface::class, PortalIntakeConfirmation::class);
		$context->registerServiceAlias(PortalIntakePaymentsInterface::class, PortalIntakePayments::class);
	}//end aliasPortalFeeToPortalIntakePayments()

	/**
	 * Alias the contracts PortalIntakeQueue to PortalOverview.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasPortalIntakeQueueToPortalOverview(IRegistrationContext $context): void {
		$context->registerServiceAlias(PortalIntakeQueueInterface::class, PortalIntakeQueue::class);
		$context->registerServiceAlias(PortalInvitationServiceInterface::class, PortalInvitationService::class);
		$context->registerServiceAlias(PortalItemReaderInterface::class, PortalItemReader::class);
		$context->registerServiceAlias(PortalJwtServiceInterface::class, PortalJwtService::class);
		$context->registerServiceAlias(PortalMandateAdminServiceInterface::class, PortalMandateAdminService::class);
		$context->registerServiceAlias(PortalMandateServiceInterface::class, PortalMandateService::class);
		$context->registerServiceAlias(PortalNoticeLanguageInterface::class, PortalNoticeLanguage::class);
		$context->registerServiceAlias(PortalNoticeReaderInterface::class, PortalNoticeReader::class);
		$context->registerServiceAlias(PortalObjectReaderInterface::class, PortalObjectReader::class);
		$context->registerServiceAlias(PortalObjectWriterInterface::class, PortalObjectWriter::class);
		$context->registerServiceAlias(PortalOrganisationConfigServiceInterface::class, PortalOrganisationConfigService::class);
		$context->registerServiceAlias(PortalOrganisationRestampInterface::class, PortalOrganisationRestamp::class);
		$context->registerServiceAlias(PortalOverviewInterface::class, PortalOverview::class);
	}//end aliasPortalIntakeQueueToPortalOverview()

	/**
	 * Alias the contracts PortalPartyTreeResolver to PortalRuntimeConfigResolver.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasPortalPartyTreeResolverToPortalRuntimeConfigResolver(IRegistrationContext $context): void {
		$context->registerServiceAlias(PortalPartyTreeResolverInterface::class, PortalPartyTreeResolver::class);
		$context->registerServiceAlias(PortalPdfExportInterface::class, PortalPdfExport::class);
		$context->registerServiceAlias(AccountExportInterface::class, AccountExport::class);
		$context->registerServiceAlias(PortalPlanServiceInterface::class, PortalPlanService::class);
		$context->registerServiceAlias(PortalProvisioningServiceInterface::class, PortalProvisioningService::class);
		$context->registerServiceAlias(PortalRateLimitInterface::class, PortalRateLimit::class);
		$context->registerServiceAlias(PortalReferenceCaseServiceInterface::class, PortalReferenceCaseService::class);
		$context->registerServiceAlias(PortalReferenceLinkServiceInterface::class, PortalReferenceLinkService::class);
		$context->registerServiceAlias(PortalRegisterContextInterface::class, PortalRegisterContext::class);
		$context->registerServiceAlias(PortalRegisteredDetailsLinksInterface::class, PortalRegisteredDetailsLinks::class);
		$context->registerServiceAlias(PortalRegisteredDetailsServiceInterface::class, PortalRegisteredDetailsService::class);
		$context->registerServiceAlias(PortalRegistrationPolicyServiceInterface::class, PortalRegistrationPolicyService::class);
		$context->registerServiceAlias(PortalResolverInterface::class, PortalResolver::class);
		$context->registerServiceAlias(PortalRuntimeConfigResolverInterface::class, PortalRuntimeConfigResolver::class);
	}//end aliasPortalPartyTreeResolverToPortalRuntimeConfigResolver()

	/**
	 * Alias the contracts PortalSchemaReader to ProposalService.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasPortalSchemaReaderToProposalService(IRegistrationContext $context): void {
		$context->registerServiceAlias(PortalSchemaReaderInterface::class, PortalSchemaReader::class);
		$context->registerServiceAlias(PortalSelfServiceServiceInterface::class, PortalSelfServiceService::class);
		$context->registerServiceAlias(PortalSessionServiceInterface::class, PortalSessionService::class);
		$context->registerServiceAlias(PortalSigninSettingsInterface::class, PortalSigninSettings::class);
		$context->registerServiceAlias(PortalSubmissionChecksInterface::class, PortalSubmissionChecks::class);
		$context->registerServiceAlias(PortalTaskGatewayInterface::class, PortalTaskGateway::class);
		$context->registerServiceAlias(PortalThemeChoiceInterface::class, PortalThemeChoice::class);
		$context->registerServiceAlias(PortalThemeOverviewInterface::class, PortalThemeOverview::class);
		$context->registerServiceAlias(PortalThemeResolverInterface::class, PortalThemeResolver::class);
		$context->registerServiceAlias(PortalTimelineReaderInterface::class, PortalTimelineReader::class);
		$context->registerServiceAlias(PortalUserDisplayNamesInterface::class, PortalUserDisplayNames::class);
		$context->registerServiceAlias(PortalWriteContextInterface::class, PortalWriteContext::class);
		$context->registerServiceAlias(ProposalServiceInterface::class, ProposalService::class);
	}//end aliasPortalSchemaReaderToProposalService()

	/**
	 * Alias the contracts PublicAssistantChannel to ReportProjection.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasPublicAssistantChannelToReportProjection(IRegistrationContext $context): void {
		$context->registerServiceAlias(PublicAssistantChannelInterface::class, PublicAssistantChannel::class);
		$context->registerServiceAlias(PublicCatalogueInterface::class, PublicCatalogue::class);
		$context->registerServiceAlias(PublicCatalogueQueryInterface::class, PublicCatalogueQuery::class);
		$context->registerServiceAlias(PublicNewsReaderInterface::class, PublicNewsReader::class);
		$context->registerServiceAlias(PublicRecordReaderInterface::class, PublicRecordReader::class);
		$context->registerServiceAlias(ReferenceLookupInterface::class, ReferenceLookup::class);
		$context->registerServiceAlias(PublicSourceScopeInterface::class, PublicSourceScope::class);
		$context->registerServiceAlias(PublishedPortalsInterface::class, PublishedPortals::class);
		$context->registerServiceAlias(PushDeliveryServiceInterface::class, PushDeliveryService::class);
		$context->registerServiceAlias(QuietHoursPolicyInterface::class, QuietHoursPolicy::class);
		$context->registerServiceAlias(RawRequestBodyInterface::class, RawRequestBody::class);
		$context->registerServiceAlias(RecipientMaskInterface::class, RecipientMask::class);
		$context->registerServiceAlias(ReportIntakeServiceInterface::class, ReportIntakeService::class);
		$context->registerServiceAlias(ReportProjectionInterface::class, ReportProjection::class);
	}//end aliasPublicAssistantChannelToReportProjection()

	/**
	 * Alias the contracts ReportTermsService to SignInAddressChange.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasReportTermsServiceToSignInAddressChange(IRegistrationContext $context): void {
		$context->registerServiceAlias(ReportTermsServiceInterface::class, ReportTermsService::class);
		$context->registerServiceAlias(ReportThreadServiceInterface::class, ReportThreadService::class);
		$context->registerServiceAlias(ReportThreadFactsInterface::class, ReportThreadFacts::class);
		$context->registerServiceAlias(RequestedPortalInterface::class, RequestedPortal::class);
		$context->registerServiceAlias(RequiredFieldsGuardInterface::class, RequiredFieldsGuard::class);
		$context->registerServiceAlias(RevealServiceInterface::class, RevealService::class);
		$context->registerServiceAlias(RowIdLookupInterface::class, RowIdLookup::class);
		$context->registerServiceAlias(SchemaTenancyInterface::class, SchemaTenancy::class);
		$context->registerServiceAlias(ServiceRegistrarInterface::class, ServiceRegistrar::class);
		$context->registerServiceAlias(SessionTrustInterface::class, SessionTrust::class);
		$context->registerServiceAlias(SettingsServiceInterface::class, SettingsService::class);
		$context->registerServiceAlias(SharedBlockPlacementsInterface::class, SharedBlockPlacements::class);
		$context->registerServiceAlias(SharedBlockPortalsInterface::class, SharedBlockPortals::class);
		$context->registerServiceAlias(ShillinqContributionRaiserInterface::class, ShillinqContributionRaiser::class);
		$context->registerServiceAlias(SignInAddressChangeInterface::class, SignInAddressChange::class);
	}//end aliasReportTermsServiceToSignInAddressChange()

	/**
	 * Alias the contracts SiteHead to TrafficLogImporter.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasSiteHeadToTrafficLogImporter(IRegistrationContext $context): void {
		$context->registerServiceAlias(SiteHeadInterface::class, SiteHead::class);
		$context->registerServiceAlias(SiteOrganisationInterface::class, SiteOrganisation::class);
		$context->registerServiceAlias(SiteReturnAddressInterface::class, SiteReturnAddress::class);
		$context->registerServiceAlias(SiteShellInterface::class, SiteShell::class);
		$context->registerServiceAlias(SubmissionReceiptServiceInterface::class, SubmissionReceiptService::class);
		$context->registerServiceAlias(TeacherInboxServiceInterface::class, TeacherInboxService::class);
		$context->registerServiceAlias(TrafficAggregationServiceInterface::class, TrafficAggregationService::class);
		$context->registerServiceAlias(TrafficBackfillServiceInterface::class, TrafficBackfillService::class);
		$context->registerServiceAlias(TrafficConfigResolverInterface::class, TrafficConfigResolver::class);
		$context->registerServiceAlias(TrafficEventStoreInterface::class, TrafficEventStore::class);
		$context->registerServiceAlias(TrafficEventValidatorInterface::class, TrafficEventValidator::class);
		$context->registerServiceAlias(TrafficIngestServiceInterface::class, TrafficIngestService::class);
		$context->registerServiceAlias(TrafficLogImporterInterface::class, TrafficLogImporter::class);
	}//end aliasSiteHeadToTrafficLogImporter()

	/**
	 * Alias the contracts TrafficLogParser to VisibleFromGate.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasTrafficLogParserToVisibleFromGate(IRegistrationContext $context): void {
		$context->registerServiceAlias(TrafficLogParserInterface::class, TrafficLogParser::class);
		$context->registerServiceAlias(TrafficPagePathInterface::class, TrafficPagePath::class);
		$context->registerServiceAlias(TrafficPageReportInterface::class, TrafficPageReport::class);
		$context->registerServiceAlias(TrafficPathServiceInterface::class, TrafficPathService::class);
		$context->registerServiceAlias(TrafficPathsInterface::class, TrafficPaths::class);
		$context->registerServiceAlias(TrafficRecordingServiceInterface::class, TrafficRecordingService::class);
		$context->registerServiceAlias(TrafficReportDeliveryInterface::class, TrafficReportDelivery::class);
		$context->registerServiceAlias(TrafficReportNumbersInterface::class, TrafficReportNumbers::class);
		$context->registerServiceAlias(TrafficReportServiceInterface::class, TrafficReportService::class);
		$context->registerServiceAlias(TrafficServerBatchInterface::class, TrafficServerBatch::class);
		$context->registerServiceAlias(TrafficServerTokenInterface::class, TrafficServerToken::class);
		$context->registerServiceAlias(UploadedFileInterface::class, UploadedFile::class);
		$context->registerServiceAlias(VisibleFromGateInterface::class, VisibleFromGate::class);
	}//end aliasTrafficLogParserToVisibleFromGate()

	/**
	 * Alias the contracts WaitingAccountInvitation to WriteRefusal.
	 *
	 * @param IRegistrationContext $context Registration context
	 *
	 * @return void
	 *
	 * @spec exclude Structural contract wiring, no functional requirement.
	 */
	private function aliasWaitingAccountInvitationToWriteRefusal(IRegistrationContext $context): void {
		$context->registerServiceAlias(WaitingAccountInvitationInterface::class, WaitingAccountInvitation::class);
		$context->registerServiceAlias(WriteRefusalInterface::class, WriteRefusal::class);
	}//end aliasWaitingAccountInvitationToWriteRefusal()
}//end class
