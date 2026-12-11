<?php

declare(strict_types=1);

namespace App\Support;

final class Router
{
    /**
     * @var list<array{method: string, path: string, regex: string, params: list<string>, handler: callable}>
     */
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        $method = strtoupper($method);
        $path = $path === '/' ? '/' : rtrim($path, '/');
        [$regex, $params] = self::compile($path);

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'regex' => $regex,
            'params' => $params,
            'handler' => $handler,
        ];
    }

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function patch(string $path, callable $handler): void
    {
        $this->add('PATCH', $path, $handler);
    }

    public function delete(string $path, callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    public function dispatch(Request $request): Response
    {
        $requestMethod = $request->method() === 'HEAD' ? 'GET' : $request->method();
        $allowed = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $request->path(), $matches) !== 1) {
                continue;
            }

            if ($route['method'] !== $requestMethod) {
                $allowed[] = $route['method'];
                continue;
            }

            $params = [];
            foreach ($route['params'] as $index => $name) {
                $params[$name] = $matches[$index + 1] ?? null;
            }

            return ($route['handler'])($request, $params);
        }

        if ($allowed !== []) {
            $allowed = array_values(array_unique($allowed));
            sort($allowed);

            return Response::error(
                405,
                'METHOD_NOT_ALLOWED',
                'Phương thức HTTP không được hỗ trợ cho đường dẫn này.',
                null,
                ['Allow' => implode(', ', $allowed)]
            );
        }

        return Response::error(404, 'NOT_FOUND', 'Không tìm thấy tài nguyên.');
    }

    /**
     * @return array{0: string, 1: list<string>}
     */
    private static function compile(string $path): array
    {
        $params = [];
        $pattern = '';
        $offset = 0;

        if (preg_match_all('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', $path, $matches, PREG_OFFSET_CAPTURE) !== false) {
            foreach ($matches[0] as $index => $match) {
                $literal = substr($path, $offset, $match[1] - $offset);
                $pattern .= preg_quote($literal, '#');
                $params[] = $matches[1][$index][0];
                $pattern .= '([^/]+)';
                $offset = $match[1] + strlen($match[0]);
            }
        }

        $pattern .= preg_quote(substr($path, $offset), '#');

        return ['#^' . $pattern . '$#', $params];
    }
}
