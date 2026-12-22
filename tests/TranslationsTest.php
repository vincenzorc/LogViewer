<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests;

use PHPUnit\Framework\Attributes\Test;

class TranslationsTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function every_locale_file_contains_all_translation_keys(): void
    {
        $english = $this->loadTranslations('en');

        static::assertNotEmpty($english);

        foreach ($this->viewTranslationKeys() as $key) {
            static::assertArrayHasKey($key, $english, "The [en] translation file is missing the [$key] key.");
        }

        foreach (static::$locales as $locale) {
            $translations = $this->loadTranslations($locale);

            static::assertEqualsCanonicalizing(
                array_keys($english),
                array_keys($translations),
                "The [$locale] translation file does not have the same keys as [en]."
            );

            foreach ($english as $key => $value) {
                static::assertNotSame(
                    '',
                    trim($translations[$key]),
                    "The [$locale] translation for [$key] is empty."
                );

                foreach ($this->placeholders($key) as $placeholder) {
                    static::assertStringContainsString(
                        $placeholder,
                        $translations[$key],
                        "The [$locale] translation for [$key] is missing the [$placeholder] placeholder."
                    );
                }
            }
        }
    }

    #[Test]
    public function it_translates_ui_strings_and_replaces_placeholders(): void
    {
        $this->app->setLocale('es');

        static::assertSame('Panel', trans('Dashboard'));
        static::assertSame('Eliminar archivo de log', trans('Delete log file'));
        static::assertSame('5 resultados', trans(':count results', ['count' => 5]));
        static::assertSame('No se pudo eliminar el archivo de log.', trans('Unable to delete the log file.'));
        static::assertSame(
            'No hay entradas de log que coincidan con tu búsqueda.',
            trans('No log entries match your search.')
        );
        static::assertSame('Buscar', trans('Search'));
        static::assertSame('Ver log', trans('View log'));
        static::assertSame(
            'Página 1 de 3',
            __('Page :current of :last', ['current' => 1, 'last' => 3])
        );
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    /**
     * @return array<string, string>
     */
    private function loadTranslations(string $locale): array
    {
        $path = realpath(__DIR__.'/../translations/'.$locale.'.json');

        static::assertNotFalse($path, "Missing translation file for [$locale].");

        $translations = json_decode(file_get_contents($path), true);

        static::assertIsArray($translations, "Invalid JSON in [$locale].");

        return $translations;
    }

    /**
     * @return array<int, string>
     */
    private function viewTranslationKeys(): array
    {
        $keys = [];

        foreach (glob(__DIR__.'/../views/*/*.blade.php') as $file) {
            preg_match_all('/(?:@lang|__)\(\'([^\']+)\'/', file_get_contents($file), $matches);
            $keys = array_merge($keys, $matches[1]);
        }

        // Framework-owned pagination labels are translated by Laravel, not by the package.
        $keys = array_filter($keys, fn (string $key) => ! str_starts_with($key, 'pagination.'));

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /**
     * @return array<int, string>
     */
    private function placeholders(string $key): array
    {
        preg_match_all('/:[a-z]+/', $key, $matches);

        return array_values(array_unique($matches[0]));
    }
}
