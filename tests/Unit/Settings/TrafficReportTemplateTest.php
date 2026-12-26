<?php

/**
 * The traffic report template portaliq ships for OpenRegister's report engine.
 *
 * The template `traffic` in `lib/Settings/portaliq_register.json` replaces the
 * totals `TrafficReportNumbers::fold()` computes. This test evaluates each of
 * the template's total and metric sections over a fixture of daily roll-ups,
 * the way the engine defines them (count, sum of a field, and expressions over
 * SUM and SUMPRODUCT), and compares the result with the old code's figure for
 * the same fixture.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/traffic-report-template/specs/portal-traffic-reporting/spec.md#requirement-the-traffic-report-must-be-a-template-on-openregisters-report-engine
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use OCA\Portaliq\Service\Traffic\TrafficReportNumbers;
use PHPUnit\Framework\TestCase;

/**
 * The template's totals equal the old traffic report's on a fixture.
 *
 * @coversNothing
 */
final class TrafficReportTemplateTest extends TestCase {

	/**
	 * The template as the register ships it.
	 *
	 * @return array<string, mixed>
	 */
	private static function template(): array {
		$register = json_decode((string) file_get_contents(__DIR__.'/../../../lib/Settings/portaliq_register.json'), true);
		foreach ($register['components']['objects'] as $object) {
			if (($object['@self']['slug'] ?? '') === 'traffic' && ($object['@self']['schema'] ?? '') === 'report-templates') {
				return $object;
			}
		}

		self::fail(message: 'The register ships no report template `traffic`.');
	}//end template()

	/**
	 * Three daily roll-ups of one portal.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function fixture(): array {
		return [
			[
				'portal' => 'p', 'date' => '2026-12-01', 'pageViews' => 120, 'sessions' => 40,
				'visitors' => 31, 'engagedSessions' => 22, 'conversionRate' => 0.1,
			],
			[
				'portal' => 'p', 'date' => '2026-12-02', 'pageViews' => 95, 'sessions' => 35,
				'visitors' => 30, 'engagedSessions' => 14, 'conversionRate' => 0.2,
			],
			[
				'portal' => 'p', 'date' => '2026-12-03', 'pageViews' => 61, 'sessions' => 25,
				'visitors' => 20, 'engagedSessions' => 18, 'conversionRate' => 0.0,
			],
		];
	}//end fixture()

	/**
	 * The template reads the portal's daily roll-ups for a portal given at run time.
	 *
	 * @return void
	 */
	public function testTheTemplateReadsThePortalsDailyRollups(): void {
		$template = self::template();
		$this->assertSame(expected: 'portalTrafficDaily', actual: $template['dataSource']['schema']);
		$this->assertSame(expected: ['$param' => 'portal'], actual: $template['dataSource']['filters']['portal']);
		$this->assertSame(expected: 'portal', actual: $template['parameters'][0]['name']);
		$this->assertTrue(condition: $template['parameters'][0]['required']);
		$this->assertSame(expected: 'date', actual: $template['dateField']);
	}//end testTheTemplateReadsThePortalsDailyRollups()

	/**
	 * Every total and metric section equals the old code's figure of the same key.
	 *
	 * @return void
	 */
	public function testTheTotalsEqualTheOldReport(): void {
		$records = self::fixture();
		$old     = (new TrafficReportNumbers())->fold(records: $records);
		$checked = [];
		foreach (self::template()['sections'] as $section) {
			if (in_array(needle: $section['type'], haystack: ['total', 'metric'], strict: true) === false) {
				continue;
			}

			$value = self::evaluate(section: $section, records: $records);
			$this->assertEqualsWithDelta(expected: (float) $old[$section['key']], actual: $value, delta: 0.0005, message: $section['key']);
			$checked[] = $section['key'];
		}

		$this->assertSame(
			expected: ['days', 'pageViews', 'sessions', 'visitors', 'engagedSessions', 'bounceRate', 'conversionRate'],
			actual: $checked
		);
	}//end testTheTotalsEqualTheOldReport()

	/**
	 * One section's value over the records, as the engine defines it.
	 *
	 * @param array<string, mixed>             $section The section.
	 * @param array<int, array<string, mixed>> $records The records.
	 *
	 * @return float
	 */
	private static function evaluate(array $section, array $records): float {
		if ($section['type'] === 'total' && $section['metric'] === 'count') {
			return (float) count($records);
		}

		if ($section['type'] === 'total') {
			return self::sum(field: (string) $section['field'], records: $records);
		}

		$expression = preg_replace_callback(
			'/SUMPRODUCT\((\w+),\s*(\w+)\)|SUM\((\w+)\)/',
			static function (array $match) use ($records): string {
				if (($match[1] ?? '') !== '') {
					$total = 0.0;
					foreach ($records as $record) {
						$total += (float) ($record[$match[1]] ?? 0) * (float) ($record[$match[2]] ?? 0);
					}

					return (string) $total;
				}

				return (string) self::sum(field: $match[3], records: $records);
			},
			(string) $section['expression']
		);

		return round(self::arithmetic(expression: (string) $expression), (int) ($section['decimals'] ?? 1));
	}//end evaluate()

	/**
	 * The sum of one field over the records.
	 *
	 * @param string                           $field   The field.
	 * @param array<int, array<string, mixed>> $records The records.
	 *
	 * @return float
	 */
	private static function sum(string $field, array $records): float {
		return (float) array_sum(array_map(static fn (array $record): float => (float) ($record[$field] ?? 0), $records));
	}//end sum()

	/**
	 * The value of numbers joined by + - * / and brackets.
	 *
	 * @param string $expression The expression.
	 *
	 * @return float
	 */
	private static function arithmetic(string $expression): float {
		preg_match_all('/\d+(?:\.\d+)?(?:E[-+]?\d+)?|[-+*\/()]/i', $expression, $matches);
		$tokens = $matches[0];
		$pos    = 0;
		return self::terms(tokens: $tokens, pos: $pos);
	}//end arithmetic()

	/**
	 * A sum or difference of products.
	 *
	 * @param array<int, string> $tokens The tokens.
	 * @param int                $pos    The next token.
	 *
	 * @return float
	 */
	private static function terms(array $tokens, int &$pos): float {
		$value = self::factors(tokens: $tokens, pos: $pos);
		while (in_array(needle: ($tokens[$pos] ?? ''), haystack: ['+', '-'], strict: true) === true) {
			$op    = $tokens[$pos++];
			$right = self::factors(tokens: $tokens, pos: $pos);
			if ($op === '+') {
				$value += $right;
				continue;
			}

			$value -= $right;
		}

		return $value;
	}//end terms()

	/**
	 * A product or quotient of numbers and bracketed sums.
	 *
	 * @param array<int, string> $tokens The tokens.
	 * @param int                $pos    The next token.
	 *
	 * @return float
	 */
	private static function factors(array $tokens, int &$pos): float {
		$value = self::atom(tokens: $tokens, pos: $pos);
		while (in_array(needle: ($tokens[$pos] ?? ''), haystack: ['*', '/'], strict: true) === true) {
			$op    = $tokens[$pos++];
			$right = self::atom(tokens: $tokens, pos: $pos);
			if ($op === '*') {
				$value *= $right;
				continue;
			}

			$value /= $right;
		}

		return $value;
	}//end factors()

	/**
	 * A number or a bracketed sum.
	 *
	 * @param array<int, string> $tokens The tokens.
	 * @param int                $pos    The next token.
	 *
	 * @return float
	 */
	private static function atom(array $tokens, int &$pos): float {
		$token = $tokens[$pos++];
		if ($token === '(') {
			$value = self::terms(tokens: $tokens, pos: $pos);
			$pos++;
			return $value;
		}

		return (float) $token;
	}//end atom()
}//end class
