# Design: account-for-a-register-object

## Route

`POST /apps/portaliq/api/accounts/for-object`, `#[NoAdminRequired]`, CSRF as every staff route.
Controller `ObjectAccountController::create()`; the caller must hold `portal.provision`
(`ActionAuthService`), the same right as `/api/accounts/provision`.

Body: `register`, `schema`, `objectId`, `email` (required); `portal` (default: the setting); `displayName`, `audience`
(default `supplier`), `nameField`, `claimFields` (object: claim name to object field path,
dotted) optional.

Answers:

| Status | Body | When |
|---|---|---|
| 200 | `{subjectRef, loginName, initialPassword, organisationName, isNew, status, message}` | provisioned or found |
| 400 | `{error: refused \| invalid_email}` | a required field is empty, the address is no address |
| 401/403 | `{error: not_authenticated \| forbidden}` | no user, no right |
| 404 | `{error: unknown_object \| unknown_portal}` | the clerk cannot read the object, the portal is not published |
| 409 | `{error: conflict \| not_active \| portal_mismatch \| mode_not_offered}` | the provisioner's refusals |
| 503 | `{error: unavailable}` | the user or the account could not be written |

`initialPassword` is `''` unless this call created the Nextcloud user.

`GET` on the same path (`ObjectAccountController::availability()`): `{available, portal}`, true
only for a caller with the right while `object_account_portal` names a published portal.

## Service

`Service\Identity\ObjectAccountService::provision(array $ask): array|string`, one method per step:
`readObject`, `objectName`, `portalOrganisation`, `nextcloudUser`, then the provisioner
(`NextcloudAccountProvisionerInterface`, app id `portaliq`) and the claims
(`PortalAccountServiceInterface::claim`). A claim value that is not a scalar is skipped. A created
user is deleted when the provisioner refuses.

## Security

- The object is read through `PortalObjectReader::readObjectAsUser` (RBAC on): a clerk cannot
  mint an account for a record they cannot see.
- The password comes from `ISecureRandom` (16 human-readable characters), goes into the answer
  once and nowhere else.
- An existing Nextcloud user is never given a password, and its display name and address are
  left alone.
