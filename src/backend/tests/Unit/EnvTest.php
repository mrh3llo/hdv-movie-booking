<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Config\Env;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    public function testProcessEnvironmentWorksWithoutTemplateKey(): void
    {
        putenv('CINEMA_PROCESS_ONLY_TEST=available');
        try {
            self::assertSame('available', \App\Config\Env::get('CINEMA_PROCESS_ONLY_TEST'));
            self::assertSame('available', \App\Config\Env::raw('CINEMA_PROCESS_ONLY_TEST'));
        } finally {
            putenv('CINEMA_PROCESS_ONLY_TEST');
        }
    }
    public function testParseFileHandlesCommentsQuotesEmptyAndExport(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'cinema-env-');
        self::assertIsString($file);
        file_put_contents($file, <<<'ENV'
# comment
FOO=bar
QUOTED="a b"
SINGLE='x y'
EMPTY=
export EXPORTED=value
INVALID LINE
ENV);

        try {
            $result = Env::parseFile($file);
        } finally {
            @unlink($file);
        }

        self::assertSame('bar', $result['FOO']);
        self::assertSame('a b', $result['QUOTED']);
        self::assertSame('x y', $result['SINGLE']);
        self::assertSame('', $result['EMPTY']);
        self::assertSame('value', $result['EXPORTED']);
        self::assertArrayNotHasKey('INVALID LINE', $result);
    }

    public function testParseFileReturnsEmptyArrayForMissingFile(): void
    {
        self::assertSame([], Env::parseFile(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'missing-env-file'));
    }
}
