<?php

/**
 * Unit tests for PortalSignInText.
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

use OCA\Portaliq\Service\Cms\PortalSignInText;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The public half of a portal's sign-in configuration: its texts, never anything else.
 */
#[CoversClass(PortalSignInText::class)]
#[CoversClass(\OCA\Portaliq\Service\Cms\PortalAccountHelpText::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\Cms\PortalSignInOverlay::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\Cms\PortalLinkSentText::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\Cms\SignInWords::class)]
class PortalSignInTextTest extends TestCase {

	/**
	 * The projection under test.
	 *
	 * @var PortalSignInText
	 */
	private PortalSignInText $text;


	/**
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->text = new PortalSignInText();
	}//end setUp()


	/**
	 * Mode cards keep their known text keys for known modes only, trimmed, and blank ones vanish.
	 *
	 * @return void
	 */
	public function testModeLabelsKeepKnownModesAndKeys(): void {
		$this->assertSame(
			['modeLabels' => ['digid' => ['title' => 'DigiD', 'button' => 'Inloggen', 'hint' => '2']]],
			$this->text->project(
				[
					'clientSecret' => 'never',
					'modeLabels'   => [
						'digid'   => ['title' => ' DigiD ', 'text' => '  ', 'button' => 'Inloggen', 'hint' => 2, 'secret' => 'x', 'icon' => ['a']],
						'ldap'    => ['title' => 'LDAP'],
						'eidas'   => 'eIDAS',
						'oidc'    => ['title' => ''],
					],
				]
			)
		);
	}//end testModeLabelsKeepKnownModesAndKeys()


	/**
	 * Nothing public is an empty projection.
	 *
	 * @return void
	 */
	public function testNothingPublicProjectsToNothing(): void {
		$this->assertSame([], $this->text->project([]));
		$this->assertSame([], $this->text->project(['modeLabels' => 'x', 'signInPage' => 'y']));
		$this->assertSame([], $this->text->project(['signInPage' => ['notice' => ['title' => 'No text']]]));
	}//end testNothingPublicProjectsToNothing()


	/**
	 * The page keeps its title and intro, a notice with text, and a staff link only with a label and a followable address.
	 *
	 * @return void
	 */
	public function testSignInPageTexts(): void {
		$page = $this->text->project(
			[
				'signInPage' => [
					'title'     => 'Inloggen',
					'intro'     => 'Kies hoe',
					'notice'    => ['title' => 'Let op', 'text' => 'Onderhoud vanavond'],
					'staffLink' => ['text' => 'Medewerker?', 'label' => 'Hier', 'href' => '/login'],
				],
			]
		)['signInPage'];

		$this->assertSame('Inloggen', $page['title']);
		$this->assertSame('Kies hoe', $page['intro']);
		$this->assertSame(['title' => 'Let op', 'text' => 'Onderhoud vanavond'], $page['notice']);
		$this->assertSame(['text' => 'Medewerker?', 'label' => 'Hier', 'href' => '/login'], $page['staffLink']);
	}//end testSignInPageTexts()


	/**
	 * A notice keeps its link only with a label and a followable destination.
	 *
	 * @return void
	 */
	public function testANoticeKeepsAFollowableLink(): void {
		$notice = fn (array $given): array => $this->text->project(['signInPage' => ['notice' => $given]])['signInPage']['notice'];

		$this->assertSame(
			['text' => 'Wilt u de demo zien?', 'linkLabel' => 'Toegang aanvragen', 'linkHref' => '/demo-toegang'],
			$notice(['text' => 'Wilt u de demo zien?', 'linkLabel' => 'Toegang aanvragen', 'linkHref' => '/demo-toegang'])
		);
		$this->assertSame(
			['text' => 'Wilt u de demo zien?'],
			$notice(['text' => 'Wilt u de demo zien?', 'linkLabel' => 'Toegang aanvragen', 'linkHref' => 'javascript:alert(1)'])
		);
		$this->assertSame(['text' => 'Wilt u de demo zien?'], $notice(['text' => 'Wilt u de demo zien?', 'linkHref' => '/demo-toegang']));
	}//end testANoticeKeepsAFollowableLink()


	/**
	 * The page keeps an eyebrow over its title as plain text; a blank one is dropped.
	 *
	 * @return void
	 */
	public function testSignInPageEyebrow(): void {
		$page = $this->text->project(['signInPage' => ['eyebrow' => ' platform.commonground.nu ', 'title' => 'Inloggen']])['signInPage'];
		$this->assertSame('platform.commonground.nu', $page['eyebrow']);

		$blank = $this->text->project(['signInPage' => ['eyebrow' => '  ', 'title' => 'Inloggen']])['signInPage'];
		$this->assertArrayNotHasKey('eyebrow', $blank);
	}//end testSignInPageEyebrow()


	/**
	 * A staff link to a protocol-relative, script or unlabelled address is dropped.
	 *
	 * @return void
	 */
	public function testAStaffLinkMustBeFollowableAndLabelled(): void {
		$link = fn (array $staff): bool => isset($this->text->project(['signInPage' => ['title' => 't', 'staffLink' => $staff]])['signInPage']['staffLink']);

		$this->assertTrue($link(['label' => 'x', 'href' => 'https://intranet.example']));
		$this->assertTrue($link(['label' => 'x', 'href' => 'mailto:it@example.nl']));
		$this->assertTrue($link(['label' => 'x', 'href' => 'TEL:+3112']));
		$this->assertFalse($link(['label' => 'x', 'href' => '//evil.example']));
		$this->assertFalse($link(['label' => 'x', 'href' => 'javascript:alert(1)']));
		$this->assertFalse($link(['href' => '/login']));
	}//end testAStaffLinkMustBeFollowableAndLabelled()


	/**
	 * A panel keeps its titled items; a panel with neither title nor items is dropped.
	 *
	 * @return void
	 */
	public function testPanelKeepsTitledItems(): void {
		$page = $this->text->project(
			[
				'signInPage' => [
					'panel' => ['items' => [['title' => 'Snel', 'text' => 'In 1 minuut', 'icon' => 'clock'], ['text' => 'no title'], 'x']],
				],
			]
		)['signInPage'];

		$this->assertSame(['title' => '', 'items' => [['title' => 'Snel', 'text' => 'In 1 minuut', 'icon' => 'clock']]], $page['panel']);
		$this->assertSame([], $this->text->project(['signInPage' => ['panel' => ['items' => [['text' => 'x']]]]]));
	}//end testPanelKeepsTitledItems()


	/**
	 * A panel keeps its eyebrow and text when written (board conduction/PtSignIn).
	 *
	 * @return void
	 */
	public function testPanelKeepsItsEyebrowAndText(): void {
		$page = $this->text->project(
			[
				'signInPage' => [
					'panel' => [
						'eyebrow' => 'Mijn Conduction',
						'title'   => 'Je omgeving op één plek.',
						'text'    => 'Het portaal voor klanten.',
						'items'   => [],
					],
				],
			]
		)['signInPage'];

		$this->assertSame(
			expected: ['title' => 'Je omgeving op één plek.', 'items' => [], 'eyebrow' => 'Mijn Conduction', 'text' => 'Het portaal voor klanten.'],
			actual: $page['panel']
		);
		$this->assertSame(
			expected: [],
			actual: $this->text->project(['signInPage' => ['panel' => ['eyebrow' => 'Alleen een regel']]])
		);
	}//end testPanelKeepsItsEyebrowAndText()


	/**
	 * The split layout, the panel's accent tone, its badges, its foot line and
	 * its hex-wave motif reach the page (board conduction/PtSignIn); anything else is dropped.
	 *
	 * @return void
	 */
	public function testSplitLayoutAndPanelFootReachThePage(): void {
		$page = $this->text->project(
			[
				'signInPage' => [
					'layout' => 'split',
					'panel'  => [
						'title'     => 'Je omgeving op één plek.',
						'tone'      => 'accent',
						'badges'    => ['ISO 27001', ' ', 'NEN 7510', 42, ['x']],
						'poweredBy' => 'Mogelijk gemaakt door Conduction',
						'motif'     => 'hex-wave',
					],
				],
			]
		)['signInPage'];

		$this->assertSame(expected: 'split', actual: $page['layout']);
		$this->assertSame(
			expected: [
				'title'     => 'Je omgeving op één plek.',
				'items'     => [],
				'tone'      => 'accent',
				'badges'    => ['ISO 27001', 'NEN 7510'],
				'poweredBy' => 'Mogelijk gemaakt door Conduction',
				'motif'     => 'hex-wave',
			],
			actual: $page['panel']
		);

		$other = $this->text->project(
			['signInPage' => ['layout' => 'grid', 'panel' => ['title' => 'Paneel', 'tone' => 'loud', 'badges' => 'ISO', 'motif' => 'stars']]]
		)['signInPage'];
		$this->assertArrayNotHasKey(key: 'layout', array: $other);
		$this->assertSame(expected: ['title' => 'Paneel', 'items' => []], actual: $other['panel']);
	}//end testSplitLayoutAndPanelFootReachThePage()

	/**
	 * The full-bleed panel layout and its wordmark reach the page (board
	 * conduction/PtSignIn); another layout is dropped.
	 *
	 * @return void
	 */
	public function testFullBleedPanelReachesThePage(): void {
		$panel = $this->text->project(
			['signInPage' => ['layout' => 'split', 'panel' => ['title' => 'Paneel', 'layout' => ' fullBleed ', 'wordmark' => ' Conduction ']]]
		)['signInPage']['panel'];
		$this->assertSame(expected: 'fullBleed', actual: $panel['layout']);
		$this->assertSame(expected: 'Conduction', actual: $panel['wordmark']);

		$other = $this->text->project(
			['signInPage' => ['panel' => ['title' => 'Paneel', 'layout' => 'grid', 'wordmark' => ['x']]]]
		)['signInPage']['panel'];
		$this->assertSame(expected: ['title' => 'Paneel', 'items' => []], actual: $other);
	}//end testFullBleedPanelReachesThePage()

	/**
	 * The panel's light logo reaches the page (board commonground/PtSignIn);
	 * another value is dropped.
	 *
	 * @return void
	 */
	public function testPanelLogoReachesThePage(): void {
		$panel = $this->text->project(
			['signInPage' => ['layout' => 'split', 'panel' => ['title' => 'Paneel', 'logo' => ' inverse ', 'wordmark' => 'Common Ground']]]
		)['signInPage']['panel'];
		$this->assertSame(expected: 'inverse', actual: $panel['logo']);
		$this->assertSame(expected: 'Common Ground', actual: $panel['wordmark']);

		$other = $this->text->project(
			['signInPage' => ['panel' => ['title' => 'Paneel', 'logo' => 'dark']]]
		)['signInPage']['panel'];
		$this->assertSame(expected: ['title' => 'Paneel', 'items' => []], actual: $other);
	}//end testPanelLogoReachesThePage()

	/**
	 * A panel that holds the help reaches the page (board
	 * commonground/PtSignIn); another value is dropped.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/sign-in-panel-holds-help/specs/portaliq-cms/spec.md#requirement-a-split-sign-in-panel-may-hold-the-explaining-text
	 */
	public function testPanelHoldsHelpReachesThePage(): void {
		$panel = $this->text->project(
			['signInPage' => ['layout' => 'split', 'panel' => ['title' => 'Paneel', 'holds' => ' help ']]]
		)['signInPage']['panel'];
		$this->assertSame(expected: 'help', actual: $panel['holds']);

		$other = $this->text->project(
			['signInPage' => ['panel' => ['title' => 'Paneel', 'holds' => 'everything']]]
		)['signInPage']['panel'];
		$this->assertSame(expected: ['title' => 'Paneel', 'items' => []], actual: $other);
	}//end testPanelHoldsHelpReachesThePage()

	/**
	 * The block on how to get an account reaches the page with its link; a
	 * link that cannot be followed is dropped, and a block without a title
	 * is left out.
	 *
	 * @return void
	 */
	public function testAccountHelpReachesThePage(): void {
		$help = [
			'title' => 'Nog geen account?',
			'text'  => 'De beheerder van je organisatie zet je erbij.',
			'link'  => ['text' => 'Nog geen klant?', 'label' => 'Neem contact met ons op', 'href' => 'https://www.conduction.nl/contact/'],
		];
		$page = $this->text->project(['signInPage' => ['accountHelp' => $help]])['signInPage'];
		$this->assertSame(expected: $help, actual: $page['accountHelp']);

		$unsafe = $help;
		$unsafe['link']['href'] = 'javascript:alert(1)';
		$page = $this->text->project(['signInPage' => ['accountHelp' => $unsafe]])['signInPage'];
		$this->assertSame(expected: ['title' => $help['title'], 'text' => $help['text']], actual: $page['accountHelp']);

		$untitled = $this->text->project(['signInPage' => ['title' => 'Inloggen', 'accountHelp' => ['text' => 'Alleen tekst.']]])['signInPage'];
		$this->assertArrayNotHasKey(key: 'accountHelp', array: $untitled);
	}//end testAccountHelpReachesThePage()


	/**
	 * A language's translation is written over the site's own text, part by part, and projected the same way.
	 *
	 * @return void
	 */
	public function testTranslationsOverlayTheSitesOwnText(): void {
		$public = $this->text->project(
			auth: [
				'modeLabels'   => ['digid' => ['title' => 'Met DigiD', 'button' => 'Inloggen met DigiD', 'hint' => 'Houd uw app bij de hand']],
				'signInPage'   => [
					'title'     => 'Inloggen',
					'intro'     => 'Log in met DigiD.',
					'staffLink' => ['text' => 'Werkt u hier?', 'label' => 'Inloggen medewerkers', 'href' => '/login'],
				],
				'translations' => [
					'en'      => [
						'modeLabels' => ['digid' => ['title' => 'With DigiD', 'button' => 'Log in with DigiD', 'secret' => 'x'], 'nope' => ['title' => 'x']],
						'signInPage' => ['title' => 'Log in', 'staffLink' => ['label' => 'Staff sign-in', 'href' => 'javascript:alert(1)']],
					],
					'english' => ['signInPage' => ['title' => 'x']],
					'de'      => 'x',
				],
			]
		);

		$this->assertSame(expected: ['en'], actual: array_keys(array: $public['translations']));
		$this->assertSame(
			expected: ['title' => 'With DigiD', 'button' => 'Log in with DigiD', 'hint' => 'Houd uw app bij de hand'],
			actual: $public['translations']['en']['modeLabels']['digid']
		);
		$this->assertSame(expected: 'Log in', actual: $public['translations']['en']['signInPage']['title']);
		$this->assertSame(expected: 'Log in met DigiD.', actual: $public['translations']['en']['signInPage']['intro']);
		$this->assertArrayNotHasKey(key: 'staffLink', array: $public['translations']['en']['signInPage']);
		$this->assertSame(expected: 'Met DigiD', actual: $public['modeLabels']['digid']['title']);
	}//end testTranslationsOverlayTheSitesOwnText()


	/**
	 * A translated staff line keeps the site's link when it names none.
	 *
	 * @return void
	 */
	public function testTranslatedStaffLineKeepsTheSitesLink(): void {
		$public = $this->text->project(
			auth: [
				'signInPage'   => ['staffLink' => ['label' => 'Medewerkers', 'href' => '/login']],
				'translations' => ['en' => ['signInPage' => ['staffLink' => ['label' => 'Staff']]]],
			]
		);

		$this->assertSame(expected: ['label' => 'Staff', 'href' => '/login'], actual: $public['translations']['en']['signInPage']['staffLink']);
		$this->assertArrayNotHasKey(key: 'translations', array: $this->text->project(auth: ['translations' => []]));
	}//end testTranslatedStaffLineKeepsTheSitesLink()

	/**
	 * A translation naming only a card title and a staff-line label keeps the
	 * site's own intro, card button and staff link in that language.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-chrome/spec.md#scenario-a-part-left-out
	 */
	public function testATranslationThatLeavesPartsOutKeepsTheSitesOwn(): void {
		$public = $this->text->project(
			auth: [
				'modeLabels'   => ['digid' => ['title' => 'Met DigiD', 'button' => 'Inloggen met DigiD']],
				'signInPage'   => [
					'title'     => 'Inloggen',
					'intro'     => 'Log in met DigiD.',
					'staffLink' => ['label' => 'Medewerkers', 'href' => '/login'],
				],
				'translations' => [
					'en' => [
						'modeLabels' => ['digid' => ['title' => 'With DigiD']],
						'signInPage' => ['staffLink' => ['label' => 'Staff']],
					],
				],
			]
		);

		$english = $public['translations']['en'];
		$this->assertSame(expected: ['title' => 'With DigiD', 'button' => 'Inloggen met DigiD'], actual: $english['modeLabels']['digid']);
		$this->assertSame(expected: 'Log in met DigiD.', actual: $english['signInPage']['intro']);
		$this->assertSame(expected: ['label' => 'Staff', 'href' => '/login'], actual: $english['signInPage']['staffLink']);
	}//end testATranslationThatLeavesPartsOutKeepsTheSitesOwn()

	/**
	 * A card for `public`, which is no way in, and a card for a mode with no
	 * text are not served.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-chrome/spec.md#scenario-the-content-api-drops-what-cannot-be-offered
	 */
	public function testACardForPublicOrWithoutTextIsNotServed(): void {
		$public = $this->text->project(
			auth: ['modeLabels' => ['public' => ['title' => 'Openbaar', 'button' => 'Verder'], 'digid' => ['title' => ' ', 'text' => '', 'button' => ''], 'eidas' => ['title' => 'Met eIDAS']]]
		);

		$this->assertSame(expected: ['eidas'], actual: array_keys(array: $public['modeLabels']));
		$this->assertSame(expected: [], actual: $this->text->project(auth: ['modeLabels' => ['public' => ['title' => 'Openbaar'], 'digid' => ['title' => '']]]));
	}//end testACardForPublicOrWithoutTextIsNotServed()

	/**
	 * The page's ground, the card of ways not offered and the blocks beside
	 * the cards reach the page; an unknown ground, an unlabelled button and
	 * a link that cannot be followed do not.
	 *
	 * @return void
	 */
	public function testGroundUnavailableAndBlocksReachThePage(): void {
		$page = $this->text->project(
			[
				'signInPage' => [
					'title'       => 'Inloggen',
					'ground'      => 'primary-light',
					'unavailable' => [
						'title'   => 'Met DigiD',
						'buttons' => [['label' => 'Inloggen met DigiD', 'icon' => 'ShieldAccount'], ['icon' => 'X']],
						'note'    => 'Werkt niet in deze demo.',
					],
					'blocks'      => [
						[
							'tone'    => 'inverse',
							'title'   => 'Hulp',
							'buttons' => [['label' => 'Vragen', 'href' => '/'], ['label' => 'Bel', 'href' => 'javascript:x']],
						],
						['tone' => 'card', 'title' => 'Nog geen account?', 'link' => ['label' => 'Inschrijven', 'href' => '//evil']],
						['tone' => 'card'],
					],
				],
			]
		)['signInPage'];

		$this->assertSame('primary-light', $page['ground']);
		$this->assertSame([['label' => 'Inloggen met DigiD', 'icon' => 'ShieldAccount']], $page['unavailable']['buttons']);
		$this->assertSame('Werkt niet in deze demo.', $page['unavailable']['note']);
		$this->assertCount(2, $page['blocks']);
		$this->assertSame([['label' => 'Vragen', 'href' => '/'], ['label' => 'Bel']], $page['blocks'][0]['buttons']);
		$this->assertArrayNotHasKey(key: 'link', array: $page['blocks'][1]);
		$this->assertArrayNotHasKey(
			key: 'ground',
			array: $this->text->project(['signInPage' => ['title' => 't', 'ground' => 'red']])['signInPage']
		);
	}//end testGroundUnavailableAndBlocksReachThePage()


	/**
	 * The account card keeps the fields of the in-page password form, a card
	 * may say it has no mark, and a page may stand without a trail; nothing
	 * else on the card is passed on (portal-sign-in-in-page).
	 *
	 * @return void
	 */
	public function testPasswordFormFieldsIconNoneAndNoBreadcrumbReachThePage(): void {
		$public = $this->text->project(
			[
				'modeLabels' => [
					'nextcloud' => [
						'title'             => 'Met je account',
						'form'              => 'password',
						'userLabel'         => ' E-mailadres ',
						'userPlaceholder'   => 'naam@voorbeeld.nl',
						'passwordLabel'     => 'Wachtwoord',
						'lostPasswordLabel' => 'Wachtwoord vergeten?',
						'resetButtonLabel'  => 'Stuur een link',
						'resetSentLabel'    => 'Kijk in je mail.',
						'wrongPasswordLabel' => 'Klopt niet.',
						'passkey'           => 'Inloggen met passkey',
						'icon'              => 'none',
						'password'          => 'never',
					],
				],
				'signInPage' => ['title' => 'Inloggen', 'breadcrumb' => false],
			]
		);

		$this->assertSame(
			expected: [
				'title'             => 'Met je account',
				'icon'              => 'none',
				'form'              => 'password',
				'userLabel'         => 'E-mailadres',
				'userPlaceholder'   => 'naam@voorbeeld.nl',
				'passwordLabel'     => 'Wachtwoord',
				'lostPasswordLabel' => 'Wachtwoord vergeten?',
				'resetButtonLabel'  => 'Stuur een link',
				'resetSentLabel'    => 'Kijk in je mail.',
				'wrongPasswordLabel' => 'Klopt niet.',
				'passkey'           => 'Inloggen met passkey',
			],
			actual: $public['modeLabels']['nextcloud']
		);
		$this->assertFalse(condition: $public['signInPage']['breadcrumb']);
		$this->assertArrayNotHasKey(
			key: 'breadcrumb',
			array: $this->text->project(['signInPage' => ['title' => 't', 'breadcrumb' => 'no']])['signInPage']
		);
	}//end testPasswordFormFieldsIconNoneAndNoBreadcrumbReachThePage()

	/**
	 * A sign-in page that says `chrome: true` keeps it; any other value is left out.
	 *
	 * @return void
	 */
	public function testChromeTrueReachesThePageAndOtherValuesDoNot(): void {
		$this->assertTrue(
			condition: $this->text->project(['signInPage' => ['title' => 't', 'chrome' => true]])['signInPage']['chrome']
		);
		foreach ([false, 'yes', 1, null] as $value) {
			$this->assertArrayNotHasKey(
				key: 'chrome',
				array: $this->text->project(['signInPage' => ['title' => 't', 'chrome' => $value]])['signInPage']
			);
		}
	}//end testChromeTrueReachesThePageAndOtherValuesDoNot()

	/**
	 * Each other language of the site gets the site's text with its own
	 * written over it; a tag that is no language, or no block, is left out.
	 *
	 * @return void
	 */
	public function testTranslationsWriteOverTheSitesOwnText(): void {
		$projected = $this->text->project(
			[
				'modeLabels'   => ['digid' => ['title' => 'DigiD', 'button' => 'Inloggen']],
				'signInPage'   => ['title' => 'Inloggen'],
				'translations' => [
					'en'      => ['modeLabels' => ['digid' => ['button' => 'Sign in']], 'signInPage' => ['title' => 'Sign in']],
					'en-GB'   => [],
					'english' => ['signInPage' => ['title' => 'Nope']],
					7         => ['signInPage' => ['title' => 'Nope']],
					'de'      => 'Anmelden',
				],
			]
		);

		$this->assertSame(['digid' => ['title' => 'DigiD', 'button' => 'Inloggen']], $projected['modeLabels']);
		$this->assertSame(['en', 'en-GB'], array_keys($projected['translations']));
		$this->assertSame(['digid' => ['title' => 'DigiD', 'button' => 'Sign in']], $projected['translations']['en']['modeLabels']);
		$this->assertSame(['title' => 'Sign in'], $projected['translations']['en']['signInPage']);
		$this->assertSame('Inloggen', $projected['translations']['en-GB']['signInPage']['title'], 'a language that leaves a part out keeps the site\'s own');
	}//end testTranslationsWriteOverTheSitesOwnText()


	/**
	 * Translations that are no map, or that say nothing, add nothing.
	 *
	 * @return void
	 */
	public function testTranslationsThatSayNothingAreLeftOut(): void {
		$this->assertArrayNotHasKey('translations', $this->text->project(['signInPage' => ['title' => 'Inloggen'], 'translations' => 'en']));
		$this->assertSame([], $this->text->project(['translations' => ['en' => ['signInPage' => ['notice' => 'x']]]]));
	}//end testTranslationsThatSayNothingAreLeftOut()


	/**
	 * A block's link is kept when it has a label and can be followed.
	 *
	 * @return void
	 */
	public function testABlockKeepsAFollowableLink(): void {
		$page = $this->text->project(
			[
				'signInPage' => [
					'blocks' => [
						['title' => 'Hulp', 'link' => ['label' => 'Contact', 'href' => 'https://gemeente.example/contact']],
						['title' => 'Script', 'link' => ['label' => 'Klik', 'href' => 'javascript:alert(1)']],
					],
				],
			]
		)['signInPage'];

		$this->assertSame(['label' => 'Contact', 'href' => 'https://gemeente.example/contact'], $page['blocks'][0]['link']);
		$this->assertArrayNotHasKey('link', $page['blocks'][1]);
	}//end testABlockKeepsAFollowableLink()

}//end class
