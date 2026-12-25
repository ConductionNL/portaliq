<?php

/**
 * Tests for ObjectAccountService: an account for a register object.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\Identity\AccountInvitation;
use OCA\Portaliq\Service\Identity\FirstPassword;
use OCA\Portaliq\Service\Identity\ObjectAccountInvitations;
use OCA\Portaliq\Service\Identity\ObjectAccountService;
use OCA\Portaliq\Service\Identity\ObjectAccountUser;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PublishedPortals;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\HintException;
use OCP\IAppConfig;
use OCP\IUser;
use OCP\IUserManager;
use OCP\Security\Events\GenerateSecurePasswordEvent;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class ObjectAccountServiceTest extends TestCase {
	/**
	 * The organisation object the clerk sees.
	 */
	private const OBJECT = [
		'id'        => 'org-uuid-1',
		'tradeName' => 'Bakkerij De Gouden Korst',
		'kvkNumber' => '90012345',
		'address'   => ['place' => 'Utrecht'],
	];

	/**
	 * The ask the dialog posts.
	 */
	private const ASK = [
		'register'    => 'dossiq',
		'schema'      => 'kvkCompany',
		'objectId'    => 'org-uuid-1',
		'portal'      => 'mijn-kvk',
		'email'       => 'Fenna@Example.org',
		'displayName' => 'Fenna Roelofs',
		'claimFields' => ['kvkNumber' => 'kvkNumber', 'place' => 'address.place', 'missing' => 'nope'],
	];

	/** @var PortalObjectReader&MockObject */
	private PortalObjectReader $reader;

	/** @var IUserManager&MockObject */
	private IUserManager $users;

	/** @var NextcloudAccountProvisionerInterface&MockObject */
	private NextcloudAccountProvisionerInterface $provisioner;

	/** @var PortalAccountServiceInterface&MockObject */
	private PortalAccountServiceInterface $accounts;

	/** @var AccountInvitation&MockObject */
	private AccountInvitation $invitation;

	/**
	 * The claims written, by name.
	 *
	 * @var array<string, string>
	 */
	private array $claims = [];

	/**
	 * Build the service with doubles.
	 *
	 * @return ObjectAccountService
	 */
	private function service(string $setting = '', array $authentication = [], ?IEventDispatcher $events = null): ObjectAccountService {
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturn('initial-secret-1');

		$portals = $this->createMock(PublishedPortals::class);
		$portal = ['slug' => 'mijn-kvk', 'organisation' => 'kvk'];
		if ($authentication !== []) {
			$portal['authentication'] = $authentication;
		}

		$portals->method('allPublishedPortals')->willReturn([$portal]);

		$this->accounts->method('claim')->willReturnCallback(
			function (string $subjectRef, string $appId, string $claimName, string $value): bool {
				$this->assertSame('fenna@example.org', $subjectRef);
				$this->assertSame('portaliq', $appId);
				$this->claims[$claimName] = $value;
				return true;
			}
		);

		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturn($setting);

		return new ObjectAccountService($this->reader, new ObjectAccountUser($this->users, new FirstPassword($random, $events)), $this->provisioner, $this->accounts, $portals, $appConfig, new ObjectAccountInvitations($this->accounts, $this->invitation));
	}//end service()

	/**
	 * Set up the doubles.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->claims = [];
		$this->reader = $this->createMock(PortalObjectReader::class);
		$this->users = $this->createMock(IUserManager::class);
		$this->provisioner = $this->createMock(NextcloudAccountProvisionerInterface::class);
		$this->accounts = $this->createMock(PortalAccountServiceInterface::class);
		$this->invitation = $this->createMock(AccountInvitation::class);
	}//end setUp()

	/**
	 * A new business account: user, active account, claims, password once.
	 *
	 * @return void
	 */
	public function testANewAccountCreatesTheUserAndWritesTheClaims(): void {
		$this->reader->expects($this->once())->method('readObjectAsUser')
			->with('dossiq', 'kvkCompany', 'org-uuid-1')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);

		$user = $this->createMock(IUser::class);
		$user->expects($this->once())->method('setDisplayName')->with('Fenna Roelofs');
		$user->expects($this->once())->method('setSystemEMailAddress')->with('fenna@example.org');
		$user->expects($this->never())->method('delete');
		$this->users->expects($this->once())->method('createUser')->with('fenna@example.org', 'initial-secret-1')->willReturn($user);

		$this->provisioner->expects($this->once())->method('provision')
			->with('portaliq', 'fenna@example.org', 'mijn-kvk', 'supplier', 'kvk', 'fenna@example.org', 'Fenna Roelofs')
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => true]);
		$this->invitation->method('isPending')->with($user)->willReturn(true);
		$this->invitation->expects($this->once())->method('send')
			->with($user, ['slug' => 'mijn-kvk', 'organisation' => 'kvk'])->willReturn(true);

		$answer = $this->service()->provision(ask: self::ASK);

		$this->assertIsArray($answer);
		$this->assertSame('fenna@example.org', $answer['loginName']);
		$this->assertSame('invited', $answer['state']);
		$this->assertArrayNotHasKey('initialPassword', $answer);
		$this->assertSame('Bakkerij De Gouden Korst', $answer['organisationName']);
		$this->assertSame(
			[
				'organisationName' => 'Bakkerij De Gouden Korst',
				'objectRegister'   => 'dossiq',
				'objectSchema'     => 'kvkCompany',
				'objectId'         => 'org-uuid-1',
				'kvkNumber'        => '90012345',
				'place'            => 'Utrecht',
			],
			$this->claims
		);
	}//end testANewAccountCreatesTheUserAndWritesTheClaims()

	/**
	 * Without an audience in the ask, the account takes the audience the
	 * portal gives its business contacts.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-account-for-a-register-object-takes-the-portals-business-audience-req-pis-obj-003
	 *
	 * @return void
	 */
	public function testThePortalsBusinessAudienceIsTheDefault(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn($this->createMock(IUser::class));
		$this->provisioner->expects($this->once())->method('provision')
			->with('portaliq', 'fenna@example.org', 'mijn-kvk', 'business', 'kvk', 'fenna@example.org', 'Fenna Roelofs')
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => false]);

		$answer = $this->service(authentication: ['modes' => ['nextcloud'], 'registration' => ['businessAudience' => ' business ']])->provision(ask: self::ASK);

		$this->assertIsArray($answer);
	}//end testThePortalsBusinessAudienceIsTheDefault()

	/**
	 * An audience in the ask wins over the portal's.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-account-for-a-register-object-takes-the-portals-business-audience-req-pis-obj-003
	 *
	 * @return void
	 */
	public function testTheAskedAudienceWins(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn($this->createMock(IUser::class));
		$this->provisioner->expects($this->once())->method('provision')
			->with('portaliq', 'fenna@example.org', 'mijn-kvk', 'supplier', 'kvk', 'fenna@example.org', 'Fenna Roelofs')
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => false]);

		$ask = self::ASK + ['audience' => 'supplier'];
		$answer = $this->service(authentication: ['registration' => ['businessAudience' => 'business']])->provision(ask: $ask);

		$this->assertIsArray($answer);
	}//end testTheAskedAudienceWins()

	/**
	 * An existing user keeps its password, name and address.
	 *
	 * @return void
	 */
	public function testAnExistingUserGetsNoPassword(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$user = $this->createMock(IUser::class);
		$user->expects($this->never())->method('setDisplayName');
		$user->expects($this->never())->method('setSystemEMailAddress');
		$this->users->method('get')->willReturn($user);
		$this->users->expects($this->never())->method('createUser');
		$this->provisioner->method('provision')->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => false]);

		$this->invitation->expects($this->never())->method('send');

		$answer = $this->service()->provision(ask: self::ASK);

		$this->assertIsArray($answer);
		$this->assertSame('active', $answer['state']);
		$this->assertArrayNotHasKey('initialPassword', $answer);
	}//end testAnExistingUserGetsNoPassword()

	/**
	 * The record's own address is vouched for, so the account's address is verified; a typed one is not.
	 *
	 * @return void
	 */
	public function testTheRecordsOwnAddressIsVerified(): void {
		$this->reader->method('readObjectAsUser')->willReturn(array_merge(self::OBJECT, ['email' => ' Fenna@Example.org ']));
		$this->users->method('get')->willReturn($this->createMock(IUser::class));
		$this->provisioner->expects($this->once())->method('provision')
			->with('portaliq', 'fenna@example.org', 'mijn-kvk', 'supplier', 'kvk', 'fenna@example.org', 'Fenna Roelofs', true)
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => false]);

		$this->assertIsArray($this->service()->provision(ask: self::ASK));
	}//end testTheRecordsOwnAddressIsVerified()

	/**
	 * An address only typed into the ask leaves the account unverified.
	 *
	 * @return void
	 */
	public function testATypedAddressStaysUnverified(): void {
		$this->reader->method('readObjectAsUser')->willReturn(array_merge(self::OBJECT, ['email' => 'someone.else@example.org']));
		$this->users->method('get')->willReturn($this->createMock(IUser::class));
		$this->provisioner->expects($this->once())->method('provision')
			->with('portaliq', 'fenna@example.org', 'mijn-kvk', 'supplier', 'kvk', 'fenna@example.org', 'Fenna Roelofs', false)
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => false]);

		$this->assertIsArray($this->service()->provision(ask: self::ASK));
	}//end testATypedAddressStaysUnverified()

	/**
	 * An existing user who never signed in gets the set-password mail too.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 *
	 * @return void
	 */
	public function testAnExistingUserWhoNeverSignedInIsInvited(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$user = $this->createMock(IUser::class);
		$this->users->method('get')->willReturn($user);
		$this->provisioner->method('provision')->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => false]);
		$this->invitation->method('isPending')->willReturn(true);
		$this->invitation->expects($this->once())->method('send')->willReturn(true);

		$answer = $this->service()->provision(ask: self::ASK);

		$this->assertIsArray($answer);
		$this->assertSame('invited', $answer['state']);
	}//end testAnExistingUserWhoNeverSignedInIsInvited()

	/**
	 * The mail does not leave: mail_not_sent, and the account stays for a re-send.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 *
	 * @return void
	 */
	public function testAMailThatDoesNotLeaveAnswersMailNotSent(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);
		$user = $this->createMock(IUser::class);
		$user->expects($this->never())->method('delete');
		$this->users->method('createUser')->willReturn($user);
		$this->provisioner->method('provision')->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => true]);
		$this->invitation->method('isPending')->willReturn(true);
		$this->invitation->method('send')->willReturn(false);

		$this->assertSame('mail_not_sent', $this->service()->provision(ask: self::ASK));
	}//end testAMailThatDoesNotLeaveAnswersMailNotSent()

	/**
	 * An object the clerk cannot read: nothing is written.
	 *
	 * @return void
	 */
	public function testAnUnreadableObjectWritesNothing(): void {
		$this->reader->method('readObjectAsUser')->willReturn(null);
		$this->users->expects($this->never())->method('createUser');
		$this->provisioner->expects($this->never())->method('provision');

		$this->assertSame('unknown_object', $this->service()->provision(ask: self::ASK));
	}//end testAnUnreadableObjectWritesNothing()

	/**
	 * A refusal deletes the user this call created.
	 *
	 * @return void
	 */
	public function testARefusalDeletesTheCreatedUser(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);
		$user = $this->createMock(IUser::class);
		$user->expects($this->once())->method('delete');
		$this->users->method('createUser')->willReturn($user);
		$this->provisioner->method('provision')->willReturn('mode_not_offered');
		$this->accounts->expects($this->never())->method('claim');

		$this->assertSame('mode_not_offered', $this->service()->provision(ask: self::ASK));
	}//end testARefusalDeletesTheCreatedUser()

	/**
	 * A missing field or a bad address is refused before anything is read.
	 *
	 * @return void
	 */
	public function testABadAskReadsNothing(): void {
		$this->reader->expects($this->never())->method('readObjectAsUser');

		$this->assertSame('refused', $this->service()->provision(ask: array_merge(self::ASK, ['portal' => ''])));
		$this->assertSame('invalid_email', $this->service()->provision(ask: array_merge(self::ASK, ['email' => 'not-an-address'])));
	}//end testABadAskReadsNothing()

	/**
	 * An unpublished portal is refused before a user is made.
	 *
	 * @return void
	 */
	public function testAnUnknownPortalMakesNoUser(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->expects($this->never())->method('createUser');

		$this->assertSame('unknown_portal', $this->service()->provision(ask: array_merge(self::ASK, ['portal' => 'elsewhere'])));
	}//end testAnUnknownPortalMakesNoUser()

	/**
	 * The configured portal counts only while it is published; an ask
	 * without a portal uses it.
	 *
	 * @return void
	 */
	public function testTheAskedPortalWinsAndMustBePublished(): void {
		$this->assertSame('mijn-kvk', $this->service()->availablePortal(slug: ' mijn-kvk '));
		$this->assertSame('', $this->service(setting: 'mijn-kvk')->availablePortal(slug: 'gone'));
		$this->assertSame('mijn-kvk', $this->service(setting: 'mijn-kvk')->availablePortal());
		$this->assertSame('', $this->service()->availablePortal());
	}//end testTheAskedPortalWinsAndMustBePublished()

	/**
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 *
	 * @return void
	 */
	public function testTheConfiguredPortalMustBePublished(): void {
		$this->assertSame('', $this->service()->configuredPortal());
		$this->assertSame('', $this->service(setting: 'gone')->configuredPortal());
		$this->assertSame('mijn-kvk', $this->service(setting: ' mijn-kvk ')->configuredPortal());

		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn($this->createMock(IUser::class));
		$this->provisioner->expects($this->once())->method('provision')
			->with('portaliq', 'fenna@example.org', 'mijn-kvk')
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => true]);

		$ask = self::ASK;
		unset($ask['portal']);
		$this->assertIsArray($this->service(setting: 'mijn-kvk')->provision(ask: $ask));
		$this->assertSame('refused', $this->service()->provision(ask: $ask));
	}//end testTheConfiguredPortalMustBePublished()

	/**
	 * The name comes from the named field, else the first filled default.
	 *
	 * @return void
	 */
	public function testTheObjectNameFollowsTheFields(): void {
		$service = $this->service();
		$this->assertSame('Groenwerk', (new \OCA\Portaliq\Service\Identity\ObjectAccountFields())->objectName(object: ['naam' => 'Groenwerk']));
		$this->assertSame('Utrecht', (new \OCA\Portaliq\Service\Identity\ObjectAccountFields())->objectName(object: self::OBJECT, nameField: 'address.place'));
		$this->assertSame('', (new \OCA\Portaliq\Service\Identity\ObjectAccountFields())->objectName(object: []));
	}//end testTheObjectNameFollowsTheFields()

	/**
	 * A password policy refuses the random password: the policy's own password is used.
	 *
	 * @return void
	 */
	public function testARefusedRandomPasswordIsReplacedByThePolicysPassword(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);

		$events = $this->createMock(IEventDispatcher::class);
		$events->expects($this->once())->method('dispatchTyped')->willReturnCallback(
			function (object $event): void {
				$this->assertInstanceOf(GenerateSecurePasswordEvent::class, $event);
				$event->setPassword('/&],#+#)*$');
			}
		);

		$user = $this->createMock(IUser::class);
		$this->users->expects($this->exactly(2))->method('createUser')->willReturnCallback(
			function (string $uid, string $password) use ($user): IUser {
				$this->assertSame('fenna@example.org', $uid);
				if ($password === 'initial-secret-1') {
					throw new HintException('Password needs to contain at least one special character.');
				}

				$this->assertSame('/&],#+#)*$', $password);
				return $user;
			}
		);
		$this->provisioner->method('provision')
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => true]);

		$answer = $this->service(events: $events)->provision(ask: self::ASK);

		$this->assertIsArray($answer);
		$this->assertArrayNotHasKey('initialPassword', $answer);
	}//end testARefusedRandomPasswordIsReplacedByThePolicysPassword()

	/**
	 * The random password is accepted: no policy password is asked for.
	 *
	 * @return void
	 */
	public function testAnAcceptedRandomPasswordAsksNoPolicy(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);

		$events = $this->createMock(IEventDispatcher::class);
		$events->expects($this->never())->method('dispatchTyped');

		$user = $this->createMock(IUser::class);
		$this->users->expects($this->once())->method('createUser')->with('fenna@example.org', 'initial-secret-1')->willReturn($user);
		$this->provisioner->method('provision')
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => true]);

		$answer = $this->service(events: $events)->provision(ask: self::ASK);

		$this->assertIsArray($answer);
		$this->assertArrayNotHasKey('initialPassword', $answer);
	}//end testAnAcceptedRandomPasswordAsksNoPolicy()

	/**
	 * A refused password and no policy that answers: unavailable, as before.
	 *
	 * @return void
	 */
	public function testARefusedPasswordWithoutAPolicyAnswerIsUnavailable(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);

		$events = $this->createMock(IEventDispatcher::class);
		$events->expects($this->once())->method('dispatchTyped');

		$this->users->expects($this->once())->method('createUser')
			->willThrowException(new HintException('Password needs to contain at least one special character.'));
		$this->provisioner->expects($this->never())->method('provision');

		$this->assertSame('unavailable', $this->service(events: $events)->provision(ask: self::ASK));
	}//end testARefusedPasswordWithoutAPolicyAnswerIsUnavailable()

	/**
	 * The policy's own password refused as well: unavailable, nothing provisioned.
	 *
	 * @return void
	 */
	public function testAPolicyPasswordThatIsRefusedTooIsUnavailable(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);

		$events = $this->createMock(IEventDispatcher::class);
		$events->method('dispatchTyped')->willReturnCallback(
			function (GenerateSecurePasswordEvent $event): void {
				$event->setPassword('policy-pass');
			}
		);
		$this->users->expects($this->exactly(2))->method('createUser')
			->willThrowException(new HintException('Refused.'));
		$this->provisioner->expects($this->never())->method('provision');

		$this->assertSame('unavailable', $this->service(events: $events)->provision(ask: self::ASK));
	}//end testAPolicyPasswordThatIsRefusedTooIsUnavailable()

	/**
	 * A refused password with no event dispatcher at all: unavailable.
	 *
	 * @return void
	 */
	public function testARefusedPasswordWithoutADispatcherIsUnavailable(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);
		$this->users->expects($this->once())->method('createUser')
			->willThrowException(new HintException('Refused.'));
		$this->provisioner->expects($this->never())->method('provision');

		$this->assertSame('unavailable', $this->service()->provision(ask: self::ASK));
	}//end testARefusedPasswordWithoutADispatcherIsUnavailable()

	/**
	 * A user manager that answers no user object: unavailable.
	 *
	 * @return void
	 */
	public function testAUserManagerThatCreatesNoUserIsUnavailable(): void {
		$this->reader->method('readObjectAsUser')->willReturn(self::OBJECT);
		$this->users->method('get')->willReturn(null);
		$this->users->expects($this->once())->method('createUser')->willReturn(false);
		$this->provisioner->expects($this->never())->method('provision');

		$this->assertSame('unavailable', $this->service()->provision(ask: self::ASK));
	}//end testAUserManagerThatCreatesNoUserIsUnavailable()

	/**
	 * An object without a name writes no empty `organisationName` claim, and
	 * a non-text `nameField` is read as no name field.
	 *
	 * @return void
	 */
	public function testAnEmptyClaimIsNotWritten(): void {
		$this->reader->method('readObjectAsUser')->willReturn(['id' => 'org-uuid-1', 'kvkNumber' => '90012345']);
		$this->users->method('get')->willReturn(null);
		$this->users->method('createUser')->willReturn($this->createMock(IUser::class));
		$this->provisioner->method('provision')
			->willReturn(['subjectRef' => 'fenna@example.org', 'status' => 'active', 'isNew' => true]);

		$answer = $this->service()->provision(ask: (['nameField' => ['tradeName']] + self::ASK));

		$this->assertIsArray($answer);
		$this->assertSame('', $answer['organisationName']);
		$this->assertArrayNotHasKey('organisationName', $this->claims);
		$this->assertSame('90012345', $this->claims['kvkNumber']);
	}//end testAnEmptyClaimIsNotWritten()

	/**
	 * An invited account on the portal's tenant whose user never signed in.
	 *
	 * @param bool   $pending      Whether the user never signed in.
	 * @param string $organisation The account's tenant.
	 *
	 * @return IUser
	 */
	private function heldAccount(bool $pending, string $organisation = 'kvk'): IUser {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('fenna@example.org');
		$this->users->method('get')->willReturn($user);
		$this->accounts->method('findBySubjectRef')->with('fenna@example.org')
			->willReturn(['subjectRef' => 'fenna@example.org', 'organisation' => $organisation, 'status' => 'active']);
		$this->invitation->method('isPending')->willReturn($pending);
		return $user;
	}//end heldAccount()

	/**
	 * The state follows the account in the portal's tenant and the first sign-in.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 *
	 * @return void
	 */
	public function testTheStateFollowsTheAccountAndTheFirstSignIn(): void {
		$this->heldAccount(pending: true);
		$this->assertSame('invited', $this->service()->state(portal: 'mijn-kvk', email: ' Fenna@Example.org '));
		$this->assertSame('none', $this->service()->state(portal: 'elsewhere', email: 'fenna@example.org'));
		$this->assertSame('none', $this->service()->state(portal: 'mijn-kvk', email: ''));
	}//end testTheStateFollowsTheAccountAndTheFirstSignIn()

	/**
	 * A signed-in account is active; another tenant's account is none.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 *
	 * @return void
	 */
	public function testASignedInAccountIsActiveAndAnotherTenantsIsNone(): void {
		$this->heldAccount(pending: false);
		$this->assertSame('active', $this->service()->state(portal: 'mijn-kvk', email: 'fenna@example.org'));

		$this->setUp();
		$this->heldAccount(pending: true, organisation: 'other');
		$this->assertSame('none', $this->service()->state(portal: 'mijn-kvk', email: 'fenna@example.org'));
	}//end testASignedInAccountIsActiveAndAnotherTenantsIsNone()

	/**
	 * Re-send mails an invited account, refuses an active one and an unknown one.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 *
	 * @return void
	 */
	public function testResendMailsOnlyAnInvitedAccount(): void {
		$user = $this->heldAccount(pending: true);
		$this->invitation->expects($this->once())->method('send')
			->with($user, ['slug' => 'mijn-kvk', 'organisation' => 'kvk'])->willReturn(true);
		$this->assertSame('sent', $this->service()->resend(portal: 'mijn-kvk', email: 'fenna@example.org'));

		$this->setUp();
		$this->heldAccount(pending: false);
		$this->invitation->expects($this->never())->method('send');
		$this->assertSame('already_active', $this->service()->resend(portal: 'mijn-kvk', email: 'fenna@example.org'));

		$this->setUp();
		$this->users->method('get')->willReturn(null);
		$this->assertSame('unknown_account', $this->service()->resend(portal: 'mijn-kvk', email: 'fenna@example.org'));
	}//end testResendMailsOnlyAnInvitedAccount()

	/**
	 * A re-send whose mail does not leave answers mail_not_sent.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 *
	 * @return void
	 */
	public function testAResendThatDoesNotLeaveIsMailNotSent(): void {
		$this->heldAccount(pending: true);
		$this->invitation->method('send')->willReturn(false);
		$this->assertSame('mail_not_sent', $this->service()->resend(portal: 'mijn-kvk', email: 'fenna@example.org'));
	}//end testAResendThatDoesNotLeaveIsMailNotSent()

	/**
	 * A reset mails an invited and an active holder, and nobody else.
	 *
	 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
	 *
	 * @return void
	 */
	public function testAResetMailsAHolderAndNobodyElse(): void {
		$user = $this->heldAccount(pending: false);
		$this->invitation->expects($this->once())->method('send')
			->with($user, ['slug' => 'mijn-kvk', 'organisation' => 'kvk'])->willReturn(true);
		$this->assertTrue($this->service()->reset(portal: 'mijn-kvk', email: 'Fenna@example.org'));

		$this->setUp();
		$this->heldAccount(pending: true);
		$this->invitation->expects($this->once())->method('send')->willReturn(true);
		$this->assertTrue($this->service()->reset(portal: 'mijn-kvk', email: 'fenna@example.org'));

		$this->setUp();
		$this->users->method('get')->willReturn(null);
		$this->invitation->expects($this->never())->method('send');
		$this->assertFalse($this->service()->reset(portal: 'mijn-kvk', email: 'fenna@example.org'));
	}//end testAResetMailsAHolderAndNobodyElse()
}//end class
