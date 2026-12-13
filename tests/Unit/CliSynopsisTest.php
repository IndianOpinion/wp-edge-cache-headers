<?php

declare(strict_types=1);

namespace IndianOpinion\EdgeCacheHeaders\Tests\Unit;

use IndianOpinion\EdgeCacheHeaders\WordPress\Cli\Command;
use PHPUnit\Framework\TestCase;

/**
 * WP-CLI builds each subcommand's synopsis from the lines of its docblock
 * that are followed by a ": description" line, and drops any token its
 * parser cannot classify, with a warning on every run. A dropped option can
 * never be passed: WP-CLI then reports it as an unknown parameter.
 *
 * The grammar below mirrors WP-CLI's SynopsisParser: a value placeholder is
 * letters, digits, "-", "_", "|" and ",", and nothing else.
 */
final class CliSynopsisTest extends TestCase
{
    private const VALUE = '<[a-zA-Z\-_|,0-9]+>';
    private const NAME = '[a-z\-_0-9]+';

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function synopses(): array
    {
        $out = [];
        foreach ((new \ReflectionClass(Command::class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $doc = (string) $method->getDocComment();
            if ($method->isStatic() || $method->isConstructor() || $doc === '') {
                continue;
            }
            $text = (string) preg_replace('/^[\t ]*\* ?/m', '', $doc);
            preg_match_all('/(.+?)[\r\n]+:/', $text, $m);
            $tokens = array_values(array_filter(preg_split('/\s+/', implode(' ', $m[1])) ?: []));
            $out[$method->getName()] = [$method->getName(), $tokens];
        }
        return $out;
    }

    /**
     * @param list<string> $tokens
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('synopses')]
    public function testEverySynopsisTokenIsOneWpCliAccepts(string $method, array $tokens): void
    {
        $value = self::VALUE;
        $name = self::NAME;
        $pattern = "/^\\[?(?:{$value}|--(?:\\[no-\\])?{$name}(?:={$value}|\\[={$value}\\])?)\\]?(?:\\.\\.\\.)?$/D";
        foreach ($tokens as $token) {
            self::assertMatchesRegularExpression($pattern, $token, sprintf('%s: WP-CLI would drop the synopsis part %s', $method, $token));
        }
        self::assertIsArray($tokens);
    }

    public function testExplainDeclaresTheHeaderOption(): void
    {
        self::assertContains('[--header=<header>]', self::synopses()['explain'][1]);
    }
}
