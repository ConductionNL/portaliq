<?php

/**
 * Portaliq Reference Lookup
 *
 * Asks one app what it holds for a reference and a postcode, for a visitor
 * who is not signed in ("je afspraak volgen zonder in te loggen"). The pair
 * is the proof: the app answers only when the record with that reference
 * belongs to an address with that postcode, and says nothing otherwise.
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
 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Kernel\Contracts\PublicDetailShapeInterface;
use OCA\Portaliq\Kernel\Contracts\ReferenceLookupInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Checks the input, asks the app, and keeps only the title, the facts and the
 * sections of its answer: no documents, dates or actions reach a visitor who
 * only proved a reference and a postcode. Nothing is cached.
 *
 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-1
 */
class ReferenceLookup implements ReferenceLookupInterface {

	/**
	 * A reference: letters, digits and dashes, 3 to 40 characters.
	 *
	 * @var string
	 */
	private const REFERENCE = '/^[A-Za-z0-9][A-Za-z0-9-]{1,38}[A-Za-z0-9]$/';

	/**
	 * A Dutch postcode once spaces are gone and letters are capitals.
	 *
	 * @var string
	 */
	private const POSTCODE = '/^[1-9][0-9]{3}[A-Z]{2}$/';

	/**
	 * An app id.
	 *
	 * @var string
	 */
	private const APP = '/^[a-z][a-z0-9_]{0,63}$/';

	/**
	 * The languages a page may ask in; anything else asks in Dutch.
	 *
	 * @var string[]
	 */
	private const LOCALES = ['nl', 'en'];

	/**
	 * Constructor.
	 *
	 * @param PortalProviderLocatorInterface $locator The provider of each app.
	 * @param PublicDetailShapeInterface     $shape   Holds an answer to the detail shape.
	 * @param LoggerInterface                $logger  Records an app that failed.
	 */
	public function __construct(
		private readonly PortalProviderLocatorInterface $locator,
		private readonly PublicDetailShapeInterface $shape,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * What the app answers, or null for bad input, an app without the
	 * method, an app that failed, or no match.
	 *
	 * @param string $portal    The portal slug.
	 * @param string $app       The app asked.
	 * @param string $reference The reference the visitor typed.
	 * @param string $postcode  The postcode the visitor typed.
	 * @param string $locale    The page language.
	 *
	 * @return array<string, mixed>|null `{title?, facts, sections}`.
	 *
	 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-1
	 */
	public function answerFor(string $portal, string $app, string $reference, string $postcode, string $locale): ?array {
		$reference = strtoupper(trim($reference));
		$postcode  = self::postcode(value: $postcode);
		if ($this->accepts(app: $app, reference: $reference, postcode: $postcode) === false) {
			return null;
		}

		$provider = $this->providerFor(app: $app);
		if ($provider === null) {
			return null;
		}

		$language = $this->languageOf(locale: $locale);

		try {
			$answer = $provider->{self::METHOD}($portal, $reference, $postcode, $language);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: reference lookup failed', ['app' => $app, 'reason' => $e->getMessage()]);
			return null;
		}

		return $this->kept(answer: $this->shape->detail(answer: $answer));
	}//end answerFor()

	/**
	 * Whether the app, reference and postcode all have the shape a lookup needs.
	 *
	 * @param string      $app       The provider app id.
	 * @param string      $reference The normalised reference.
	 * @param string|null $postcode  The normalised postcode, null when it was not one.
	 *
	 * @return bool
	 */
	private function accepts(string $app, string $reference, ?string $postcode): bool {
		if ($postcode === null) {
			return false;
		}

		return preg_match(self::APP, $app) === 1 && preg_match(self::REFERENCE, $reference) === 1;
	}//end accepts()

	/**
	 * The provider of an app when it answers reference lookups, else null.
	 *
	 * @param string $app The provider app id.
	 *
	 * @return object|null
	 */
	private function providerFor(string $app): ?object {
		$provider = $this->locator->locate(appId: $app);
		if ($provider === null || method_exists($provider, self::METHOD) === false) {
			return null;
		}

		return $provider;
	}//end providerFor()

	/**
	 * The visitor's locale when the portal has it, else Dutch.
	 *
	 * @param string $locale The requested locale.
	 *
	 * @return string
	 */
	private function languageOf(string $locale): string {
		if (in_array($locale, self::LOCALES, true) === true) {
			return $locale;
		}

		return 'nl';
	}//end languageOf()

	/**
	 * A postcode as `1234AB`, or null when it is not one.
	 *
	 * @param string $value What the visitor typed.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-1
	 */
	public static function postcode(string $value): ?string {
		$plain = strtoupper((string)preg_replace('/\s+/', '', $value));
		if (preg_match(self::POSTCODE, $plain) !== 1) {
			return null;
		}

		return $plain;
	}//end postcode()

	/**
	 * The title, facts and sections of a shaped answer; null when it has
	 * none of them, so an empty answer reads as no match.
	 *
	 * @param array<string, mixed>|null $answer The shaped answer.
	 *
	 * @return array<string, mixed>|null
	 */
	private function kept(?array $answer): ?array {
		if ($answer === null) {
			return null;
		}

		$out = [
			'facts'    => ($answer['facts'] ?? []),
			'sections' => ($answer['sections'] ?? []),
		];
		if (isset($answer['title']) === true) {
			$out['title'] = $answer['title'];
		}

		if (isset($out['title']) === false && $out['facts'] === [] && $out['sections'] === []) {
			return null;
		}

		return $out;
	}//end kept()
}//end class
