<?php

declare(strict_types=1);

namespace App\Support;

final class Cli
{
    /**
     * Phân tích tham số dạng --key=value và --flag.
     *
     * @param list<string> $argv
     * @return array<string, string|bool>
     */
    public static function options(array $argv): array
    {
        $options = [];
        foreach (array_slice($argv, 1) as $argument) {
            if (!str_starts_with($argument, '--')) {
                continue;
            }
            $argument = substr($argument, 2);
            if (str_contains($argument, '=')) {
                [$key, $value] = explode('=', $argument, 2);
                $options[$key] = $value;
                continue;
            }
            $options[$argument] = true;
        }

        return $options;
    }

    /**
     * @param array<string, string|bool> $options
     */
    public static function applyEnv(array $options): void
    {
        if (isset($options['env']) && is_string($options['env']) && $options['env'] !== '') {
            putenv('APP_ENV=' . $options['env']);
            $_ENV['APP_ENV'] = $options['env'];
            $_SERVER['APP_ENV'] = $options['env'];
        }
    }

    public static function line(string $message = ''): void
    {
        fwrite(STDOUT, $message . PHP_EOL);
    }

    public static function error(string $message): void
    {
        fwrite(STDERR, $message . PHP_EOL);
    }
}
