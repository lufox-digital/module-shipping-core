<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Unit\I18n;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TranslationFileTest extends TestCase
{
    /**
     * @return string[][]
     */
    public static function translationFiles(): array
    {
        $files = [];
        foreach (glob(__DIR__ . '/../../../i18n/*.csv') as $file) {
            $files[basename($file)] = [$file];
        }

        return $files;
    }

    /**
     * A doubled quote at the end of a CSV value is an escaped quote and ends up in the translated text.
     */
    #[DataProvider('translationFiles')]
    public function testTranslationsAddNoQuotesMissingInSource(string $file): void
    {
        $handle = fopen($file, 'rb');
        $line = 0;
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $line++;
            if (count($row) < 2) {
                continue;
            }

            [$source, $translation] = $row;
            self::assertLessThanOrEqual(
                substr_count($source, '"'),
                substr_count($translation, '"'),
                sprintf('%s line %d: translation "%s" contains a quote missing in the source.', basename($file), $line, $translation)
            );
        }

        fclose($handle);
    }
}
