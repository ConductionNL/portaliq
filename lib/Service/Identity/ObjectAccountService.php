<?php

/**
 * Portaliq ObjectAccountService
 *
 * An account for a register object: the Nextcloud user a person signs in
 * with, the active `nextcloud`-mode portal account under that user id, and
 * the claims that tie the account to the object it acts for (an
 * organisation, a household, a supplier). Nothing here knows which register
 * the object lives in; the caller names it.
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

use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\PublishedPortals;
use OCP\IAppConfig;
use OCP\IUser;

/**
 * Creates, or finds, the account a register object's person signs in with.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class ObjectAccountService {
	/**
	 * The app the account and its claims are attributed to.
	 */
	public const APP_ID = 'portaliq';

	/**
	 * The audience of an account when neither the caller nor the portal names one.
	 */
	public const DEFAULT_AUDIENCE = 'supplier';

	/**
	 * The app setting naming the portal these accounts sign in to. Empty (the
	 * default): no portal is named and the clerk's button stays hidden.
	 */
	public const PORTAL_SETTING = 'object_account_portal';

	/**
	 * Constructor.
	 *
	 * @param PortalObjectReader                   $reader      Reads the object as the clerk.
	 * @param ObjectAccountUser                    $users       Finds or creates the Nextcloud user.
	 * @param NextcloudAccountProvisionerInterface $provisioner Writes the active portal account.
	 * @param PortalAccountServiceInterface        $accounts    Writes the account's claims.
	 * @param PublishedPortals                     $portals     The published portals.
	 * @param IAppConfig                           $appConfig   The portal the deployment names.
	 * @param ObjectAccountInvitations             $invitations Mails the set-password link and reads the account's state.
	 * @param ObjectAccountFields                  $fields      Reads the name and claims off the object.
	 */
	public function __construct(
		private readonly PortalObjectReader $reader,
		private readonly ObjectAccountUser $users,
		private readonly NextcloudAccountProvisionerInterface $provisioner,
		private readonly PortalAccountServiceInterface $accounts,
		private readonly PublishedPortals $portals,
		private readonly IAppConfig $appConfig,
		private readonly ObjectAccountInvitations $invitations,
		private readonly ObjectAccountFields $fields = new ObjectAccountFields(),
	) {
	}//end __construct()

	/**
	 * Create, or find, the account for a register object.
	 *
	 * @param array<string, mixed> $ask `register`, `schema`, `objectId`, `email` (required);
	 *                                  `portal` (default: the configured portal); `displayName`, `audience`, `nameField`,
	 *                                  `claimFields` (claim name to object field path).
	 *
	 * @return array{subjectRef: string, loginName: string, organisationName: string, isNew: bool, status: string, state: string}|string
	 *         The account (`state` is `invited` when the set-password mail left, `active` for a
	 *         user who already signed in), or a refusal word: `refused`, `invalid_email`,
	 *         `unknown_object`, `unknown_portal`, `unavailable`, `mail_not_sent`, or one of the provisioner's.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	public function provision(array $ask): array|string {
		if ($this->text(ask: $ask, key: 'portal') === '') {
			$ask['portal'] = $this->configuredPortal();
		}

		$asked = $this->askRefusal(ask: $ask);
		if ($asked !== null) {
			return $asked;
		}

		$object = $this->reader->readObjectAsUser(
			register: $this->text(ask: $ask, key: 'register'),
			schema: $this->text(ask: $ask, key: 'schema'),
			id: $this->text(ask: $ask, key: 'objectId')
		);
		if ($object === null) {
			return 'unknown_object';
		}

		$portal = $this->publishedPortal(slug: $this->text(ask: $ask, key: 'portal'));
		if ($portal === null) {
			return 'unknown_portal';
		}

		if ($this->text(ask: $ask, key: 'audience') === '') {
			$ask['audience'] = $this->portalBusinessAudience(portal: $portal);
		}

		return $this->provisionFor(ask: $ask, object: $object, portal: $portal);
	}//end provision()

	/**
	 * Find or create the user, provision the account and write its claims.
	 *
	 * @param array<string, mixed> $ask          The checked ask.
	 * @param array<string, mixed> $object       The object, read as the clerk.
	 * @param array<string, mixed> $portal       The published portal.
	 *
	 * @return array{subjectRef: string, loginName: string, organisationName: string, isNew: bool, status: string, state: string}|string
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	private function provisionFor(array $ask, array $object, array $portal): array|string {
		$name = $this->fields->objectName(object: $object, nameField: $this->text(ask: $ask, key: 'nameField'));
		$email = strtolower($this->text(ask: $ask, key: 'email'));
		$displayName = $this->orDefault(value: $this->text(ask: $ask, key: 'displayName'), default: $name);

		$user = $this->users->findOrCreate(uid: $email, displayName: $displayName);
		if ($user === null) {
			return 'unavailable';
		}

		$answer = $this->provisionAccount(ask: $ask, object: $object, portal: $portal, email: $email, displayName: $displayName);
		if (is_string($answer) === true) {
			return $this->undo(refusal: $answer, user: $user);
		}

		$claims  = $this->fields->claims(ask: $ask, object: $object, name: $name);
		$account = ['loginName' => $email, 'organisationName' => $name];

		return $this->claimAndInvite(answer: $answer, user: $user, portal: $portal, claims: $claims, account: $account);
	}//end provisionFor()

	/**
	 * Provision the portal account for the user the address names.
	 *
	 * @param array<string, mixed> $ask         The checked ask.
	 * @param array<string, mixed> $object      The object, read as the clerk.
	 * @param array<string, mixed> $portal      The published portal.
	 * @param string               $email       The address, lower case (the user id).
	 * @param string               $displayName The account's display name.
	 *
	 * @return array{subjectRef: string, status: string, isNew: bool}|string The account, or the provisioner's refusal.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	private function provisionAccount(array $ask, array $object, array $portal, string $email, string $displayName): array|string {
		return $this->provisioner->provision(
			appId: self::APP_ID,
			uid: $email,
			portal: $this->text(ask: $ask, key: 'portal'),
			audience: $this->orDefault(value: $this->text(ask: $ask, key: 'audience'), default: self::DEFAULT_AUDIENCE),
			organisation: (string)($portal['organisation'] ?? ''),
			email: $email,
			displayName: $displayName,
			verifiedEmail: $this->fields->holdsAddress(object: $object, email: $email)
		);
	}//end provisionAccount()

	/**
	 * Write the account's claims and send the invitation.
	 *
	 * @param array{subjectRef: string, status: string, isNew: bool} $answer  The provisioned account.
	 * @param array{user: IUser, isNew: bool}                        $user    The user.
	 * @param array<string, mixed>                                   $portal  The published portal.
	 * @param array<string, string>                                  $claims  Claim name to value, read from the object.
	 * @param array{loginName: string, organisationName: string}    $account The login name and organisation name.
	 *
	 * @return array{subjectRef: string, loginName: string, organisationName: string, isNew: bool, status: string, state: string}|string
	 *         The account, or `mail_not_sent`.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	private function claimAndInvite(array $answer, array $user, array $portal, array $claims, array $account): array|string {
		$this->writeClaims(subjectRef: $answer['subjectRef'], claims: $claims);
		$state = $this->invitations->invite(user: $user['user'], portal: $portal);
		if ($state === 'mail_not_sent') {
			return $state;
		}

		return $account + ['state' => $state] + $answer;
	}//end claimAndInvite()

	/**
	 * A refusal leaves nothing behind: not a user nobody can use.
	 *
	 * @param string                           $refusal The provisioner's refusal.
	 * @param array{user: IUser, isNew: bool} $user    The user, and whether this call created it.
	 *
	 * @return string The refusal.
	 */
	private function undo(string $refusal, array $user): string {
		if ($user['isNew'] === true) {
			$user['user']->delete();
		}

		return $refusal;
	}//end undo()

	/**
	 * The state of the account for an address on a portal: `none` without an
	 * active account there, `invited` while its user never signed in,
	 * `active` after.
	 *
	 * @param string $portal The portal's slug.
	 * @param string $email  The address (the user id).
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	public function state(string $portal, string $email): string {
		$holder = $this->holderOn(portal: $portal, email: $email);
		if ($holder === null) {
			return 'none';
		}

		return $this->invitations->stateOf(portal: $holder['portal'], user: $holder['user']);
	}//end state()

	/**
	 * Mail a fresh set-password link to an invited account.
	 *
	 * @param string $portal The portal's slug.
	 * @param string $email  The account's address.
	 *
	 * @return string `sent`, or `unknown_account`, `already_active`, `mail_not_sent`.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	public function resend(string $portal, string $email): string {
		$holder = $this->holderOn(portal: $portal, email: $email);
		if ($holder === null) {
			return 'unknown_account';
		}

		return $this->invitations->resendTo(portal: $holder['portal'], user: $holder['user']);
	}//end resend()

	/**
	 * Mail a fresh set-password link to the holder of an address on a portal,
	 * from the portal's own "Vergeten?" form. Says nothing about whether the
	 * address has an account: the controller answers the same either way.
	 *
	 * @param string $portal The portal slug.
	 * @param string $email  The address as typed.
	 *
	 * @return bool True when a mail left.
	 *
	 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
	 */
	public function reset(string $portal, string $email): bool {
		$holder = $this->holderOn(portal: $portal, email: $email);
		if ($holder === null) {
			return false;
		}

		return $this->invitations->resetFor(portal: $holder['portal'], user: $holder['user']);
	}//end reset()

	/**
	 * The published portal and the Nextcloud user of an address, or null when
	 * either is missing.
	 *
	 * @param string $portal The portal's slug.
	 * @param string $email  The address (the user id).
	 *
	 * @return array{portal: array<string, mixed>, user: IUser}|null
	 */
	private function holderOn(string $portal, string $email): ?array {
		$published = $this->publishedPortal(slug: $portal);
		$user = $this->users->find(uid: strtolower(trim($email)));
		if ($published === null || $user === null) {
			return null;
		}

		return ['portal' => $published, 'user' => $user];
	}//end holderOn()

	/**
	 * A value, or the default when it is empty.
	 *
	 * @param string $value   The value.
	 * @param string $default The default.
	 *
	 * @return string
	 */
	private function orDefault(string $value, string $default): string {
		if ($value === '') {
			return $default;
		}

		return $value;
	}//end orDefault()

	/**
	 * The portal the deployment named for these accounts, when it is published.
	 *
	 * @return string The slug, or '' when none is named or it is not published.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 */
	public function configuredPortal(): string {
		$slug = trim($this->appConfig->getValueString(app: AppIdentity::APP_ID, key: self::PORTAL_SETTING, default: ''));
		if ($slug === '' || $this->publishedPortal(slug: $slug) === null) {
			return '';
		}

		return $slug;
	}//end configuredPortal()

	/**
	 * The portal an ask names when it is published, else the one the
	 * deployment named (client-account-invitation REQ-PIS-OBJ-002): a client
	 * names its own portal, and an ask without one keeps the old default.
	 *
	 * @param string $slug The portal the ask names, or ''.
	 *
	 * @return string The slug, or '' when it is not published.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 */
	public function availablePortal(string $slug=''): string {
		$slug = trim($slug);
		if ($slug === '') {
			return $this->configuredPortal();
		}

		if ($this->publishedPortal(slug: $slug) === null) {
			return '';
		}

		return $slug;
	}//end availablePortal()

	/**
	 * Why the ask is refused before anything is read, or null when it holds.
	 *
	 * @param array<string, mixed> $ask The ask.
	 *
	 * @return string|null `refused`, `invalid_email`, or null.
	 */
	private function askRefusal(array $ask): ?string {
		foreach (['register', 'schema', 'objectId', 'portal', 'email'] as $key) {
			if ($this->text(ask: $ask, key: $key) === '') {
				return 'refused';
			}
		}

		if (filter_var($this->text(ask: $ask, key: 'email'), FILTER_VALIDATE_EMAIL) === false) {
			return 'invalid_email';
		}

		return null;
	}//end askRefusal()

	/**
	 * The published portal with this slug, or null when there is none.
	 *
	 * @param string $slug The portal's slug.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	public function publishedPortal(string $slug): ?array {
		foreach ($this->portals->allPublishedPortals() as $portal) {
			if (is_array($portal) === true && ($portal['slug'] ?? null) === $slug) {
				return $portal;
			}
		}

		return null;
	}//end publishedPortal()

	/**
	 * The audience an account for a register object gets on this portal when
	 * the caller names none: the portal's
	 * `authentication.registration.businessAudience` (the audience its
	 * business contacts get), or `supplier`.
	 *
	 * The account acts for an organisation, so it takes the same audience a
	 * business contact who signs in to that portal gets. A portal for
	 * companies that names `business` there gives the clerk's accounts the
	 * company pages, not the procurement pages.
	 *
	 * @param array<string, mixed> $portal The portal's configuration row.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-account-for-a-register-object-takes-the-portals-business-audience-req-pis-obj-003
	 */
	private function portalBusinessAudience(array $portal): string {
		$authentication = ($portal['authentication'] ?? null);
		$registration = null;
		if (is_array($authentication) === true) {
			$registration = ($authentication['registration'] ?? null);
		}

		$audience = '';
		if (is_array($registration) === true && is_string($registration['businessAudience'] ?? null) === true) {
			$audience = trim($registration['businessAudience']);
		}

		return $this->orDefault(value: $audience, default: self::DEFAULT_AUDIENCE);
	}//end portalBusinessAudience()

	/**
	 * Write the claims, skipping an empty value.
	 *
	 * @param string                $subjectRef The account.
	 * @param array<string, string> $claims     Claim name to value.
	 *
	 * @return void
	 */
	private function writeClaims(string $subjectRef, array $claims): void {
		foreach ($claims as $claimName => $value) {
			if ($value === '') {
				continue;
			}

			$this->accounts->claim(subjectRef: $subjectRef, appId: self::APP_ID, claimName: $claimName, value: $value);
		}
	}//end writeClaims()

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
