<?php

namespace App\Core;

use App\Services\Auth;

/** Mapuje adresy na metódy kontrolérov a stráži prístup. */
final class Router
{
    /** @var list<array{method: string, pattern: string, handler: array, access: string, csrf: bool}> */
    private array $routes = [];

    /**
     * @param string $access 'public' (ktokoľvek), 'guest' (len neprihlásený), 'user', 'admin'
     */
    public function add(string $method, string $path, array $handler, string $access = 'user', bool $csrf = true): void
    {
        // {id} zodpovedá číslu, {slug} čomukoľvek bez lomky.
        $pattern = preg_replace_callback('/\{(\w+)\}/', function ($m) {
            return '(?P<' . $m[1] . '>' . ($m[1] === 'slug' || $m[1] === 'key' ? '[^/]+' : '\d+') . ')';
        }, $path);
        $this->routes[] = ['method' => $method, 'pattern' => '#^' . $pattern . '$#', 'handler' => $handler, 'access' => $access, 'csrf' => $csrf];
    }

    public function get(string $path, array $handler, string $access = 'user'): void
    {
        $this->add('GET', $path, $handler, $access);
    }

    public function post(string $path, array $handler, string $access = 'user', bool $csrf = true): void
    {
        $this->add('POST', $path, $handler, $access, $csrf);
    }

    public function dispatch(): void
    {
        $method = Http::method() === 'HEAD' ? 'GET' : Http::method();
        $path = Http::path();
        $pathExists = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }
            $pathExists = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $this->guard($route);
            $params = array_map(
                fn ($value) => ctype_digit($value) ? (int) $value : $value,
                array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY),
            );
            [$class, $action] = $route['handler'];
            (new $class())->$action(...$params);
            return;
        }
        Http::fail($pathExists ? 405 : 404, $pathExists ? 'Túto akciu tu nemožno vykonať.' : 'Stránka sa nenašla.');
    }

    private function guard(array $route): void
    {
        if ($route['method'] === 'POST' && $route['csrf'] && !Csrf::check()) {
            Http::fail(403, 'Stránka bola otvorená príliš dlho. Obnov ju a skús to znova.');
        }
        App::$user = Auth::currentUser();

        if ($route['access'] === 'guest' && App::$user) {
            Http::redirect('/katalog');
        }
        if (in_array($route['access'], ['user', 'admin'], true) && !App::$user) {
            if (Http::wantsJson()) {
                Http::jsonResponse(['error' => 'Prihlásenie vypršalo. Prihlás sa znova.', 'code' => 'login'], 401);
            }
            Http::redirect('/prihlasenie');
        }
        if ($route['access'] === 'admin' && !App::isAdmin()) {
            Http::fail(403, 'Táto časť je len pre správcu.');
        }
    }
}
