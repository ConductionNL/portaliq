<?php

/**
 * Portaliq Content Lookup Controller
 *
 * `GET /api/content/lookup`: what one app answers for a reference and a
 * postcode, for a visitor who is not signed in ("Je afspraak of storing
 * volgen zonder in te loggen"). Gated like the rest of `/api/content`.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\ReferenceLookupInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\BruteForceProtection;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Serves one reference lookup.
 *
 * Every miss (bad input, unknown app, unknown reference, a postcode that does
 * not match) answers the same 404 and counts toward the brute-force throttle,
 * so references cannot be walked; the anonymous rate limit caps the rest.
 * Answers are never cached: they are about one household.
 *
 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-2
 */
class ContentLookupController extends Controller {
	use PublicContentGate;

	/**
	 * The brute-force action a miss counts toward.
	 *
	 * @var string
	 */
	private const THROTTLE = 'portaliq_reference_lookup';

	/**
	 * Constructor.
	 *
	 * @param string                         $appName  The app name.
	 * @param IRequest                       $request  The request.
	 * @param PortalResolverInterface        $resolver Resolves the portal of the request.
	 * @param BearerSessionResolverInterface $session  Resolves a bearer, for a portal that is not public.
	 * @param ReferenceLookupInterface       $lookup   Asks the app.
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly PortalResolverInterface $resolver,
		private readonly BearerSessionResolverInterface $session,
		private readonly ReferenceLookupInterface $lookup,
	) {
		parent::__construct(appName: $appName, request: $request);
	}//end __construct()

	/**
	 * What the app answers for the reference and the postcode.
	 *
	 * @param string|null $portal    The portal slug; else resolved from the request.
	 * @param string      $app       The app asked, e.g. `planninq`.
	 * @param string      $reference The reference the visitor typed.
	 * @param string      $postcode  The postcode the visitor typed.
	 * @param string      $locale    The page language.
	 *
	 * @return JSONResponse `{answer: {title?, facts, sections}}`, or 401 / 403 / 404.
	 *
	 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-2
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 300)]
	#[BruteForceProtection(action: self::THROTTLE)]
	public function show(
		?string $portal=null,
		string $app='',
		string $reference='',
		string $postcode='',
		string $locale='nl'
	): JSONResponse {
		$resolved = $this->permittedPortal(portal: $portal);
		if ($resolved instanceof JSONResponse) {
			return $resolved;
		}

		$ask = compact('app', 'reference', 'postcode', 'locale');

		return $this->answerResponse(portal: (string)$resolved['slug'], ask: $ask);
	}//end show()

	/**
	 * The response to a lookup: the answer, or a throttled 404 when there is none.
	 *
	 * @param string                $portal The resolved portal's slug.
	 * @param array<string, string> $ask    The app, reference, postcode and locale asked for.
	 *
	 * @return JSONResponse
	 */
	private function answerResponse(string $portal, array $ask): JSONResponse {
		$answer = $this->lookup->answerFor(
			portal: $portal,
			app: $ask['app'],
			reference: $ask['reference'],
			postcode: $ask['postcode'],
			locale: $ask['locale']
		);
		if ($answer === null) {
			return $this->notFound();
		}

		return $this->uncached(response: new JSONResponse(['answer' => $answer]));
	}//end answerResponse()

	/**
	 * The not-found response of a lookup, never cached and counted against the brute-force throttle.
	 *
	 * @return JSONResponse
	 */
	private function notFound(): JSONResponse {
		$response = $this->uncached(response: new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND));
		$response->throttle(['action' => self::THROTTLE]);

		return $response;
	}//end notFound()

	/**
	 * A response that no cache may keep.
	 *
	 * @param JSONResponse $response The response.
	 *
	 * @return JSONResponse The same response, marked private and no-store.
	 */
	private function uncached(JSONResponse $response): JSONResponse {
		$response->addHeader('Cache-Control', 'private, no-store');

		return $response;
	}//end uncached()
}//end class
