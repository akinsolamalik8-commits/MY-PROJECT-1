<?php
declare(strict_types=1);

/** Maps  METHOD + path  to a controller method. */
final class Router
{
    /** @var array<int,array{0:string,1:string,2:array}> */
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler): void
    {
        $this->routes[] = [$method, '#^' . $pattern . '$#', $handler];
    }

    public function dispatch(string $method, string $path): never
    {
        $pathMatched = false;
        foreach ($this->routes as [$m, $regex, $handler]) {
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($m !== $method) {
                continue;
            }
            array_shift($matches);
            $args = array_map(static fn($x) => ctype_digit($x) ? (int) $x : $x, $matches);
            $handler(...$args);
            Http::ok();   // handlers normally exit themselves
        }
        if ($pathMatched) {
            Http::error('Method not allowed.', 405);
        }
        Http::error('Endpoint not found.', 404);
    }
}
