<?php

/**
 * Portaliq Request Locale Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\RequestLocale;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The language a request asks for: the visitor's `?lang=` switch when it is a
 * well-formed tag, else the first `Accept-Language` tag.
 *
 * @covers \OCA\Portaliq\Service\RequestLocale
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
 */
class RequestLocaleTest extends TestCase {

	private function locale(mixed $lang, string $header = ''): RequestLocale {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(static fn (string $name): mixed => ($name === 'lang') ? $lang : null);
		$request->method('getHeader')->willReturn($header);

		return new RequestLocale($request);
	}

	public function testAWellFormedChosenLanguageIsLowerCasedAndTrimmed(): void {
		$this->assertSame('fr', $this->locale(' FR ')->chosen());
		$this->assertSame('pt-br', $this->locale('pt-BR')->chosen());
		$this->assertSame('nld', $this->locale('nld')->chosen());
		$this->assertSame('zh-hant-tw', $this->locale('zh-Hant-TW')->chosen());
	}//end testAWellFormedChosenLanguageIsLowerCasedAndTrimmed()

	public function testAnythingElseIsNoChosenLanguage(): void {
		$this->assertSame('', $this->locale(null)->chosen());
		$this->assertSame('', $this->locale(['fr'])->chosen());
		$this->assertSame('', $this->locale(5)->chosen());
		$this->assertSame('', $this->locale('')->chosen());
		$this->assertSame('', $this->locale('e')->chosen());
		$this->assertSame('', $this->locale('english')->chosen());
		$this->assertSame('', $this->locale('en_US')->chosen());
		$this->assertSame('', $this->locale('nl"><script>')->chosen());
		$this->assertSame('', $this->locale('en-')->chosen());
	}//end testAnythingElseIsNoChosenLanguage()

	public function testTheAcceptedLanguageIsTheFirstTagWithoutItsWeight(): void {
		$this->assertSame('nl-NL', $this->locale(null, 'nl-NL,nl;q=0.9,en;q=0.8')->accepted());
		$this->assertSame('en', $this->locale(null, ' en ;q=0.5, fr')->accepted());
		$this->assertSame('de', $this->locale(null, 'de')->accepted());
		$this->assertSame('', $this->locale(null, '')->accepted());
	}//end testTheAcceptedLanguageIsTheFirstTagWithoutItsWeight()
}//end class
