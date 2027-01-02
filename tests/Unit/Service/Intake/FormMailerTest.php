<?php

/**
 * Unit tests for FormMailer: the portal text step the intake form mails share.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\FormMailer;
use OCA\Portaliq\Service\Mail\MailTemplateRenderer;
use OCP\L10N\IFactory;
use OCP\Mail\IMailer;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
class FormMailerTest extends TestCase {
	/**
	 * A form mail with the given renderer, exposing the shared text step.
	 *
	 * @param MailTemplateRenderer|null $renderer The portal text renderer.
	 *
	 * @return FormMailer
	 */
	private function mailer(?MailTemplateRenderer $renderer): FormMailer {
		return new class(
			mailer: $this->createMock(IMailer::class),
			l10nFactory: $this->createMock(IFactory::class),
			logger: $this->createMock(LoggerInterface::class),
			renderer: $renderer
		) extends FormMailer {
			/**
			 * @param array<string, mixed>                 $site    The portal.
			 * @param string                               $key     The template key.
			 * @param array<string, string>                $values  The variables.
			 * @param array{subject: string, body: string} $default The default text.
			 *
			 * @return array{subject: string, body: string}
			 */
			public function text(array $site, string $key, array $values, array $default): array {
				return $this->portalText(site: $site, key: $key, values: $values, default: $default);
			}
		};
	}//end mailer()

	/**
	 * Without a renderer the default text is sent as it is.
	 *
	 * @return void
	 */
	public function testWithoutARendererTheDefaultTextIsUsed(): void {
		$default = ['subject' => 'Your code', 'body' => 'Code: 1234'];

		$this->assertSame(expected: $default, actual: $this->mailer(renderer: null)->text(['slug' => 'gemeente'], 'form-email-code', ['code' => '1234'], $default));
	}//end testWithoutARendererTheDefaultTextIsUsed()

	/**
	 * With a renderer the portal's own text is asked for, under the trimmed portal slug.
	 *
	 * @return void
	 */
	public function testTheRendererGetsThePortalSlugAndTheDefaults(): void {
		$renderer = $this->createMock(MailTemplateRenderer::class);
		$renderer->expects($this->once())->method('render')
			->with('gemeente', 'form-cosign', ['name' => 'Anna'], 'Please co-sign', 'Body')
			->willReturn(['subject' => 'Graag meetekenen', 'body' => 'Tekst']);

		$text = $this->mailer(renderer: $renderer)->text(['slug' => ' gemeente '], 'form-cosign', ['name' => 'Anna'], ['subject' => 'Please co-sign', 'body' => 'Body']);

		$this->assertSame(expected: ['subject' => 'Graag meetekenen', 'body' => 'Tekst'], actual: $text);
	}//end testTheRendererGetsThePortalSlugAndTheDefaults()
}//end class
