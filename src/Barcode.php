<?php

declare(strict_types=1);

namespace Madorin\Barcode;

/**
 * Symbologies and renderers by name, so which barcode and which format can live in a config:
 *     Barcode::render('qr', $data, 'svg', ['level' => 'Q'], ['size' => 300]);
 * The options are those of each class's constructor, by name. As they come from a config rather than from code, a wrong
 * name, key or type is an \InvalidArgumentException here, not the \Error PHP would throw.
 */
final class Barcode
{

    private const array SYMBOLOGIES = [
        'qr'         => Qr\Encoder::class,
        'ean'        => Ean\Encoder::class,
        'code128'    => Code128\Encoder::class,
        'datamatrix' => DataMatrix\Encoder::class,
        'code39'     => Code39\Encoder::class,
        'itf14'      => Itf\Encoder::class,
        'pdf417'     => Pdf417\Encoder::class,
        'aztec'      => Aztec\Encoder::class,
    ];

    private const array RENDERERS = ['svg' => Render\Svg::class, 'png' => Render\Png::class];

    /** @throws \InvalidArgumentException for a name not known or an option the symbology does not take */
    static public function symbology(string $name, mixed ...$options): Symbology
    {
        return self::make('symbology', self::SYMBOLOGIES, $name, $options);
    }

    /** @throws \InvalidArgumentException for a name not known or an option the renderer does not take */
    static public function renderer(string $name, mixed ...$options): Render\Renderer
    {
        return self::make('renderer', self::RENDERERS, $name, $options);
    }

    /**
     * @param array<string, mixed> $symbologyOptions
     * @param array<string, mixed> $rendererOptions
     * @throws \LengthException when the data does not fit the largest symbol allowed
     * @throws \InvalidArgumentException
     */
    static public function render(string $symbology, string $data, string $renderer = 'svg',
                                  array $symbologyOptions = [], array $rendererOptions = []): string
    {
        $drawer = self::make('renderer', self::RENDERERS, $renderer, $rendererOptions);

        return $drawer->render(self::make('symbology', self::SYMBOLOGIES, $symbology, $symbologyOptions)->encode($data));
    }

    /**
     * @template T of object
     * @param array<string, class-string<T>> $classes
     * @param array<mixed> $options
     * @return T
     */
    static private function make(string $kind, array $classes, string $name, array $options): object
    {
        $class = $classes[strtolower($name)] ?? throw new \InvalidArgumentException(
            "unknown $kind '$name', known: " . implode(', ', array_keys($classes)),
        );
        $parameters = [];
        foreach (new \ReflectionMethod($class, '__construct')->getParameters() as $parameter) {
            $parameters[$parameter->getName()] = $parameter;
        }
        foreach (array_keys($options) as $key) {
            if (!isset($parameters[$key])) {
                throw new \InvalidArgumentException(is_int($key)
                    ? "$name: options are given by name, got one at position $key"
                    : "$name: unknown option '$key', known: " . implode(', ', array_keys($parameters)));
            }
        }
        foreach ($parameters as $key => $parameter) {
            if (!$parameter->isOptional() && !array_key_exists($key, $options)) {
                throw new \InvalidArgumentException("$name: option '$key' is required");
            }
        }

        try {
            return new $class(...$options);
        } catch (\TypeError $e) {
            // Only a wrong type of an option; any other error is a bug and goes through as it is.
            if (!str_starts_with($e->getMessage(), "$class::__construct(): Argument #")) {
                throw $e;
            }
            $message = preg_replace('/, called in .*$/s', '', $e->getMessage());
            throw new \InvalidArgumentException("$name: $message", 0, $e);
        }
    }
}
