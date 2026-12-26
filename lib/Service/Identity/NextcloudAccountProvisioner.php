<?php

/**
 * Portaliq Nextcloud Account Provisioner (an-app-provisions-a-nextcloud-account)
 *
 * The `nextcloud` sign-in mode finds a portal account whose `subjectRef` IS
 * the Nextcloud user id, and refuses everyone else. Nothing could create
 * such an account: the provision event makes a pending account under a
 * freshly minted subjectRef, which this mode can never match. So a training
 * participant with a Nextcloud account could not sign in to the portal of
 * the course they were enrolled in (school portal proof, 06 Oct, item 15).
 *
 * This writes that account for an app, server side, once and idempotently:
 * active, its subjectRef the user id, in the organisation of a portal that
 * offers the mode. It never changes an account that exists: one under the
 * same id in another organisation or audience, or not active, is refused,
 * and so is a waiting account for the same address under another
 * subjectRef. Claims stay a separate, explicit step (the claim event).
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
 * @spec openspec/changes/archive/2026-11-24-an-app-provisions-a-nextcloud-account/specs/portal-identity-space/spec.md#requirement-an-app-may-provision-an-active-account-for-a-nextcloud-user
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use DateTimeImmutable;
use OCA\Portaliq\Auth\PortalAuthConfig;
use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PublishedPortals;
use OCP\IUserManager;

/**
 * Provisions an active `nextcloud`-mode portal account for an app.
 *
 * @spec openspec/changes/archive/2026-11-24-an-app-provisions-a-nextcloud-account/specs/portal-identity-space/spec.md#requirement-an-app-may-provision-an-active-account-for-a-nextcloud-user
 */
class NextcloudAccountProvisioner implements NextcloudAccountProvisionerInterface {
	/**
	 * The register and schema of a portal account.
	 */
	private const REGISTER = 'portaliq';
	private const SCHEMA = 'portalAccount';

	/**
	 * The sign-in mode the account is for.
	 */
	private const MODE = 'nextcloud';

	/**
	 * The status of an account that may sign in.
	 */
	private const STATUS_ACTIVE = 'active';

	/**
	 * The statuses of an account that no longer holds anything.
	 */
	private const CLOSED = ['void', 'removed'];

	/**
	 * Constructor.
	 *
	 * @param PortalObjectReader $reader  Looks accounts up.
	 * @param PortalObjectWriter $writer  Writes the new account.
	 * @param IUserManager       $users   Whether the Nextcloud user exists.
	 * @param PublishedPortals     $portals The published portals.
	 */
	public function __construct(
		private readonly PortalObjectReader $reader,
		private readonly PortalObjectWriter $writer,
		private readonly IUserManager $users,
		private readonly PublishedPortals $portals,
	) {
	}//end __construct()

	/**
	 * Provision, or find, the active account of a Nextcloud user.
	 *
	 * @param string $appId        The dispatching app.
	 * @param string $uid          The Nextcloud user id; becomes the subjectRef.
	 * @param string $portal       The slug of a published portal that offers the `nextcloud` mode.
	 * @param string $audience     The audience the account belongs to.
	 * @param string $organisation The tenant; must be the portal's. '' takes the portal's organisation.
	 * @param string $email        A contact address, or ''.
	 * @param string $displayName  The name to greet the person by, or ''.
	 * @param bool   $verifiedEmail True only when an operator vouches for the address out of band
	 *                              (occ portaliq:account:provision); an app's event never sets it.
	 *
	 * @return array{subjectRef: string, status: string, isNew: bool}|string The account, or a refusal word:
	 *         `refused`, `unknown_user`, `unknown_portal`, `portal_mismatch`, `mode_not_offered`,
	 *         `conflict`, `not_active`, `no_organisation` or `unavailable`.
	 *
	 * @spec openspec/changes/archive/2026-11-24-an-app-provisions-a-nextcloud-account/specs/portal-identity-space/spec.md#requirement-an-app-may-provision-an-active-account-for-a-nextcloud-user
	 * @spec openspec/changes/an-app-provisions-on-the-portals-organisation/specs/portal-identity-space/spec.md#requirement-an-app-may-leave-the-organisation-to-the-portal
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- one parameter per field
	 * of the account asked for, as on the provision event it answers.
	 *
	 * @SuppressWarnings(PHPMD.BooleanArgumentFlag) -- `verifiedEmail` is a field
	 * of the row, carried as is; only the operator's command sets it.
	 */
	public function provision(
		string $appId,
		string $uid,
		string $portal,
		string $audience,
		string $organisation,
		string $email = '',
		string $displayName = '',
		bool $verifiedEmail = false,
	): array|string {
		$organisation = $this->organisationAsked(portal: $portal, organisation: $organisation);
		$ask = ['appId' => $appId, 'uid' => $uid, 'portal' => $portal, 'audience' => $audience, 'organisation' => $organisation];
		$refusal = $this->refusal(ask: $ask);
		if ($refusal !== null) {
			return $refusal;
		}

		$contact = ['email' => $email, 'displayName' => $displayName, 'verifiedEmail' => $verifiedEmail];

		return $this->placed(ask: $ask, contact: $contact);
	}//end provision()

	/**
	 * Answer for an account that exists, refuse one whose address is held, else write the new one.
	 *
	 * @param array{appId: string, uid: string, portal: string, audience: string, organisation: string} $ask The dispatching
	 *        app (recorded as the provisioner), the Nextcloud user id, the portal slug (or ''), the audience and the tenant.
	 * @param array{email: string, displayName: string, verifiedEmail: bool} $contact The address, name and whether an operator vouched for the address.
	 *
	 * @return array{subjectRef: string, status: string, isNew: bool}|string
	 */
	private function placed(array $ask, array $contact): array|string {
		['uid' => $uid, 'audience' => $audience, 'organisation' => $organisation] = $ask;
		$lookup = new PortalAccountLookup(reader: $this->reader);
		$existing = $lookup->bySubjectRef(subjectRef: $uid);
		if ($existing !== null) {
			return $this->existingAnswer(existing: $existing, audience: $audience, organisation: $organisation);
		}

		// An account in this tenant that holds the address (an invitation's
		// waiting account, a citizen who signed in elsewhere) has its own
		// subjectRef. Writing a second account beside it would split the
		// person in two; taking it over would move its claims without the
		// claim step's checks. Either way: refused.
		if ($this->addressHeld(email: $contact['email'], organisation: $organisation) === true) {
			return 'conflict';
		}

		return $this->create(ask: $ask, contact: $contact);
	}//end placed()

	/**
	 * Why the request is refused before any account is looked up: no tenant, a missing field or an unusable portal.
	 *
	 * @param array{appId: string, uid: string, portal: string, audience: string, organisation: string} $ask The asking app, the
	 *        Nextcloud user, the portal slug (or ''), the audience and the tenant (or a refusal word from the tenant lookup).
	 *
	 * @return string|null The refusal word, or null to go on.
	 */
	private function refusal(array $ask): ?string {
		if (in_array($ask['organisation'], ['unknown_portal', 'no_organisation'], true) === true) {
			return $ask['organisation'];
		}

		$asked = $this->askRefusal(required: array_values($ask), uid: $ask['uid']);
		if ($asked !== null) {
			return $asked;
		}

		return $this->portalRefusal(slug: $ask['portal'], organisation: $ask['organisation']);
	}//end refusal()

	/**
	 * The tenant to provision in: the one asked for, else the portal's; a refusal word when the portal has none.
	 *
	 * @param string $portal       The portal slug, or ''.
	 * @param string $organisation The tenant asked for, or ''.
	 *
	 * @return string The organisation, `unknown_portal` or `no_organisation`.
	 *
	 * @spec openspec/changes/an-app-provisions-on-the-portals-organisation/specs/portal-identity-space/spec.md#requirement-an-app-may-leave-the-organisation-to-the-portal
	 */
	private function organisationAsked(string $portal, string $organisation): string {
		if ($organisation !== '' || $portal === '') {
			return $organisation;
		}

		$own = $this->portalOrganisation(slug: $portal);
		if ($own === null) {
			return 'unknown_portal';
		}

		if ($own === '') {
			return 'no_organisation';
		}

		return $own;
	}//end organisationAsked()

	/**
	 * Why the ask itself is refused: a required field is empty or the user is unknown; null when it holds.
	 *
	 * @param array<int, string> $required The required fields.
	 * @param string             $uid      The Nextcloud user id.
	 *
	 * @return string|null `refused`, `unknown_user`, or null.
	 *
	 * @spec openspec/changes/archive/2026-11-24-an-app-provisions-a-nextcloud-account/specs/portal-identity-space/spec.md#requirement-an-app-may-provision-an-active-account-for-a-nextcloud-user
	 */
	private function askRefusal(array $required, string $uid): string|null {
		if (in_array('', $required, true) === true) {
			return 'refused';
		}

		if ($this->users->userExists($uid) === false) {
			return 'unknown_user';
		}

		return null;
	}//end askRefusal()

	/**
	 * Whether a live account in the tenant already holds this address.
	 *
	 * Compared without regard to case (security review L4); a withdrawn or
	 * removed account no longer holds anything.
	 *
	 * @param string $email        The address, or ''.
	 * @param string $organisation The tenant.
	 *
	 * @return bool
	 */
	private function addressHeld(string $email, string $organisation): bool {
		if ($email === '') {
			return false;
		}

		foreach (array_unique([$email, strtolower($email)]) as $asked) {
			$rows = $this->reader->readCollection(
				register: self::REGISTER,
				schema: self::SCHEMA,
				scopeField: 'email',
				subjectRef: $asked,
				organisation: $organisation,
				limit: 5
			);
			foreach ($rows as $row) {
				if ($this->holdsAddress(row: $row, email: $email, organisation: $organisation) === true) {
					return true;
				}
			}
		}

		return false;
	}//end addressHeld()

	/**
	 * Whether one account row is a live account in the tenant holding the address.
	 *
	 * @param array<string, mixed> $row          The account row.
	 * @param string               $email        The address.
	 * @param string               $organisation The tenant.
	 *
	 * @return bool
	 */
	private function holdsAddress(array $row, string $email, string $organisation): bool {
		return strtolower((string)($row['email'] ?? '')) === strtolower($email)
			&& ($row['organisation'] ?? '') === $organisation
			&& in_array(($row['status'] ?? self::STATUS_ACTIVE), self::CLOSED, true) === false;
	}//end holdsAddress()

	/**
	 * Why the portal cannot take this account, or null when it can.
	 *
	 * A refusal on the memoised portal list is checked once more against a
	 * fresh read: in one long request (an occ example-set load) the portal may
	 * have been created or bound after the list was first read.
	 *
	 * @param string $slug         The portal's slug.
	 * @param string $organisation The account's tenant.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-portal-written-earlier-in-the-same-request-is-read-fresh-before-a-refusal
	 */
	private function portalRefusal(string $slug, string $organisation): ?string {
		$refusal = self::refusalFor(portal: self::bySlug(rows: $this->portals->allPublishedPortals(), slug: $slug), organisation: $organisation);
		if ($refusal === 'unknown_portal' || $refusal === 'portal_mismatch') {
			$refusal = self::refusalFor(portal: self::bySlug(rows: $this->portals->freshPublishedPortals(), slug: $slug), organisation: $organisation);
		}

		return $refusal;
	}//end portalRefusal()

	/**
	 * The organisation of the published portal with this slug, read fresh
	 * when the memoised list does not have the portal or has it unbound.
	 *
	 * @param string $slug The portal's slug.
	 *
	 * @return string|null The organisation, '' for a portal without one, null when no portal has the slug.
	 *
	 * @spec openspec/changes/an-app-provisions-on-the-portals-organisation/specs/portal-identity-space/spec.md#requirement-an-app-may-leave-the-organisation-to-the-portal
	 */
	private function portalOrganisation(string $slug): ?string {
		$portal = self::bySlug(rows: $this->portals->allPublishedPortals(), slug: $slug);
		if ($portal === null || trim((string)($portal['organisation'] ?? '')) === '') {
			$portal = self::bySlug(rows: $this->portals->freshPublishedPortals(), slug: $slug);
		}

		if ($portal === null) {
			return null;
		}

		return trim((string)($portal['organisation'] ?? ''));
	}//end portalOrganisation()

	/**
	 * The portal with this slug, or null.
	 *
	 * @param array  $rows The published portals.
	 * @param string $slug The portal's slug.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function bySlug(array $rows, string $slug): ?array {
		foreach ($rows as $row) {
			if (($row['slug'] ?? null) === $slug) {
				return $row;
			}
		}

		return null;
	}//end bySlug()

	/**
	 * Why this portal cannot take an account of this tenant, or null when it can.
	 *
	 * @param array<string, mixed>|null $portal       The portal, or null when none has the slug.
	 * @param string                    $organisation The account's tenant.
	 *
	 * @return string|null
	 */
	private static function refusalFor(?array $portal, string $organisation): ?string {
		if ($portal === null) {
			return 'unknown_portal';
		}

		if ((string)($portal['organisation'] ?? '') !== $organisation) {
			return 'portal_mismatch';
		}

		if (PortalAuthConfig::fromPortal(portal: $portal)->offers(mode: self::MODE) === false) {
			return 'mode_not_offered';
		}

		return null;
	}//end refusalFor()

	/**
	 * The answer for an account that already holds this subjectRef.
	 *
	 * The same tenant, the same audience and active: the call is a repeat and
	 * answers the account as it is. Anything else is somebody's account, or
	 * one a clerk closed, and is never changed from here.
	 *
	 * @param array<string, mixed> $existing     The stored account.
	 * @param string               $audience     The audience asked for.
	 * @param string               $organisation The tenant asked for.
	 *
	 * @return array{subjectRef: string, status: string, isNew: bool}|string
	 */
	private function existingAnswer(array $existing, string $audience, string $organisation): array|string {
		if ((string)($existing['organisation'] ?? '') !== $organisation || (string)($existing['audience'] ?? '') !== $audience) {
			return 'conflict';
		}

		$status = (string)($existing['status'] ?? self::STATUS_ACTIVE);
		if ($status !== self::STATUS_ACTIVE) {
			return 'not_active';
		}

		return ['subjectRef' => (string)$existing['subjectRef'], 'status' => $status, 'isNew' => false];
	}//end existingAnswer()

	/**
	 * Write the new, active account.
	 *
	 * @param array{appId: string, uid: string, portal: string, audience: string, organisation: string} $ask The dispatching
	 *        app (recorded as the provisioner), the Nextcloud user id, the portal slug (or ''), the audience and the tenant.
	 * @param array{email: string, displayName: string, verifiedEmail: bool} $contact The address, name and whether an operator vouched for the address.
	 *
	 * @return array{subjectRef: string, status: string, isNew: bool}|string
	 */
	private function create(array $ask, array $contact): array|string {
		$data = $this->rowData(ask: $ask, contact: $contact);

		$created = $this->writer->createObject(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: '',
			subjectRef: '',
			organisation: $ask['organisation'],
			data: $data
		);
		if ($created === null) {
			return 'unavailable';
		}

		return ['subjectRef' => $ask['uid'], 'status' => self::STATUS_ACTIVE, 'isNew' => true];
	}//end create()

	/**
	 * The account row: its identity, status and provenance, and the address when one was given.
	 *
	 * @param array{appId: string, uid: string, portal: string, audience: string, organisation: string} $ask The dispatching
	 *        app (recorded as the provisioner), the Nextcloud user id, the portal slug (or ''), the audience and the tenant.
	 * @param array{email: string, displayName: string, verifiedEmail: bool} $contact The address, name and whether an operator vouched for the address.
	 *
	 * @return array<string, mixed>
	 */
	private function rowData(array $ask, array $contact): array {
		return [
			'subjectRef'    => $ask['uid'],
			'audience'      => $ask['audience'],
			'organisation'  => $ask['organisation'],
			'displayName'   => $contact['displayName'],
			'status'        => self::STATUS_ACTIVE,
			'provisionedBy' => $ask['appId'],
			'provisionedAt' => (new DateTimeImmutable())->format(DATE_ATOM),
		] + $this->address(contact: $contact);
	}//end rowData()

	/**
	 * The address fields of the account row, or none when no address was given.
	 *
	 * Not verified unless an operator vouches for it: an app says where to
	 * write, not that the person proved the address, and a Nextcloud user can
	 * change their own address, so that is no proof either.
	 *
	 * @param array{email: string, displayName: string, verifiedEmail: bool} $contact The address, name and whether an operator vouched for the address.
	 *
	 * @return array{email?: string, verifiedEmail?: bool}
	 */
	private function address(array $contact): array {
		if ($contact['email'] === '') {
			return [];
		}

		return ['email' => $contact['email'], 'verifiedEmail' => $contact['verifiedEmail']];
	}//end address()
}//end class
