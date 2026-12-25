<?php

/**
 * Unit tests for PortalLinkSentText.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalLinkSentText;
use OCA\Portaliq\Service\Cms\PortalSignInOverlay;
use OCA\Portaliq\Service\Cms\PortalSignInText;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The page after "Send me a sign-in link" (board zuidwaard/PtSignIn): its text, never anything else.
 */
#[CoversClass(PortalLinkSentText::class)]
#[CoversClass(PortalSignInText::class)]
#[UsesClass(PortalSignInOverlay::class)]
#[UsesClass(\OCA\Portaliq\Service\Cms\PortalAccountHelpText::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\Cms\SignInWords::class)]
class PortalLinkSentTextTest extends TestCase {


	/**
	 * A full block keeps its text, trims it, and drops links that cannot be followed.
	 *
	 * @return void
	 */
	public function testAFullBlockKeepsItsTextAndOnlyFollowableLinks(): void {
		$sent = (new PortalLinkSentText())->project(
			source: [
				'title'     => ' Kijk in je mail ',
				'intro'     => 'We hebben je een inloglink gestuurd.',
				'steps'     => [['title' => 'Open de mail.', 'text' => 'Afzender: inloggen@zuidwaard.example'], ['text' => 'no title'], 'loose'],
				'help'      => ['title' => 'Geen mail?', 'text' => 'Kijk in je ongewenste mail.'],
				'card'      => ['title' => 'Inloglink gestuurd', 'sentLine' => 'verstuurd om {time}', 'resendWait' => 'Over {time}', 'secret' => 'x'],
				'tiles'     => [
					['title' => 'Geen wachtwoord', 'text' => 'Houd je mailbox veilig.', 'link' => ['label' => 'Lees meer', 'href' => '/over-deze-website']],
					['title' => 'Elke link is nieuw', 'link' => ['label' => 'Weg', 'href' => 'javascript:alert(1)']],
				],
				'staffLink' => ['text' => 'Werk je bij Zuidwaard?', 'label' => 'Ga naar de werkplek', 'href' => '/index.php/login'],
				'script'    => '<script>',
			]
		);

		$this->assertSame(
			expected: [
				'title'     => 'Kijk in je mail',
				'intro'     => 'We hebben je een inloglink gestuurd.',
				'card'      => ['title' => 'Inloglink gestuurd', 'sentLine' => 'verstuurd om {time}', 'resendWait' => 'Over {time}'],
				'steps'     => [['title' => 'Open de mail.', 'text' => 'Afzender: inloggen@zuidwaard.example']],
				'help'      => ['title' => 'Geen mail?', 'text' => 'Kijk in je ongewenste mail.'],
				'tiles'     => [
					['title' => 'Geen wachtwoord', 'text' => 'Houd je mailbox veilig.', 'link' => ['label' => 'Lees meer', 'href' => '/over-deze-website']],
					['title' => 'Elke link is nieuw'],
				],
				'staffLink' => ['text' => 'Werk je bij Zuidwaard?', 'label' => 'Ga naar de werkplek', 'href' => '/index.php/login'],
			],
			actual: $sent
		);
	}//end testAFullBlockKeepsItsTextAndOnlyFollowableLinks()


	/**
	 * Without a heading or a card title there is no page: the form keeps its sentence.
	 *
	 * @return void
	 */
	public function testWithoutAHeadingOrACardTitleThereIsNoPage(): void {
		$text = new PortalLinkSentText();
		$this->assertNull(actual: $text->project(source: null));
		$this->assertNull(actual: $text->project(source: 'Kijk in je mail'));
		$this->assertNull(actual: $text->project(source: ['title' => 'Kijk in je mail']));
		$this->assertNull(actual: $text->project(source: ['card' => ['title' => 'Inloglink gestuurd']]));
	}//end testWithoutAHeadingOrACardTitleThereIsNoPage()


	/**
	 * A text stored as a list or a map is left out, not cast.
	 *
	 * @return void
	 */
	public function testATextThatIsNotAScalarIsLeftOut(): void {
		$sent = (new PortalLinkSentText())->project(source: ['title' => 'T', 'intro' => ['We hebben', 'gestuurd'], 'card' => ['title' => 'C']]);

		$this->assertSame(expected: 'T', actual: $sent['title']);
		$this->assertArrayNotHasKey(key: 'intro', array: $sent);
	}//end testATextThatIsNotAScalarIsLeftOut()


	/**
	 * At most six steps or tiles are shown.
	 *
	 * @return void
	 */
	public function testAtMostSixStepsAreKept(): void {
		$steps = array_map(static fn (int $n): array => ['title' => 'Stap ' . $n], range(1, 9));
		$sent  = (new PortalLinkSentText())->project(source: ['title' => 'T', 'card' => ['title' => 'C'], 'steps' => $steps]);

		$this->assertCount(expectedCount: PortalLinkSentText::MAX_ITEMS, haystack: $sent['steps']);
	}//end testAtMostSixStepsAreKept()


	/**
	 * The sign-in page carries the block, and a language's block replaces the site's own.
	 *
	 * @return void
	 */
	public function testTheSignInPageCarriesItInEachLanguage(): void {
		$public = (new PortalSignInText())->project(
			auth: [
				'signInPage'   => ['linkSent' => ['title' => 'Kijk in je mail', 'card' => ['title' => 'Inloglink gestuurd']]],
				'translations' => ['en' => ['signInPage' => ['linkSent' => ['title' => 'Check your mail', 'card' => ['title' => 'Sign-in link sent']]]]],
			]
		);

		$this->assertSame(
			expected: ['title' => 'Kijk in je mail', 'card' => ['title' => 'Inloglink gestuurd']],
			actual: $public['signInPage']['linkSent']
		);
		$this->assertSame(
			expected: ['title' => 'Check your mail', 'card' => ['title' => 'Sign-in link sent']],
			actual: $public['translations']['en']['signInPage']['linkSent']
		);
	}//end testTheSignInPageCarriesItInEachLanguage()
}//end class
