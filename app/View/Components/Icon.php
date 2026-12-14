<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * Renders one of the design-system icons from resources/svg/icons inline,
 * so it can be tinted with `text-*` utilities and sized with `size-*`.
 */
class Icon extends Component
{
    /**
     * Parsed icon markup keyed by icon name, shared across renders.
     *
     * @var array<string, array{viewBox: string, body: string}>
     */
    protected static array $cache = [];

    public function __construct(public string $name) {}

    public function render(): View
    {
        return view('components.icon', self::load($this->name));
    }

    /**
     * @return array{viewBox: string, body: string}
     */
    public static function load(string $name): array
    {
        if (isset(self::$cache[$name])) {
            return self::$cache[$name];
        }

        $path = resource_path("svg/icons/{$name}.svg");

        if (! is_file($path)) {
            throw new InvalidArgumentException("Icon [{$name}] does not exist.");
        }

        $svg = file_get_contents($path);

        preg_match('/viewBox="([^"]+)"/', $svg, $viewBox);
        preg_match('/<svg[^>]*>(.*)<\/svg>/s', $svg, $body);

        return self::$cache[$name] = [
            'viewBox' => $viewBox[1] ?? '0 0 24 24',
            'body' => trim($body[1] ?? ''),
        ];
    }
}
