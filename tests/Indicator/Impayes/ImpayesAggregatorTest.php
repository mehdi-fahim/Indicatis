<?php

declare(strict_types=1);

namespace App\Tests\Indicator\Impayes;

use App\Indicator\Impayes\ImpayesAggregator;
use App\Indicator\Impayes\ImpayesTabBuilder;
use App\Indicator\Impayes\ImpayesWideRowParser;
use PHPUnit\Framework\TestCase;

final class ImpayesAggregatorTest extends TestCase
{
    public function testBuildsTabsFromSampleAccounts(): void
    {
        $parser = new ImpayesWideRowParser();
        $path = dirname(__DIR__, 3).'/data/fixtures/impayes/IMPAYES_sample.csv';

        self::assertFileIsReadable($path);

        $state = new \App\Indicator\Impayes\ImpayesAggregationState();
        $content = (string) file_get_contents($path);
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];
        $headers = str_getcsv(array_shift($lines), ';', '"', '');
        $columnIndex = [];

        foreach ($headers as $i => $header) {
            $name = strtoupper(trim($header, " \t\n\r\"'"));

            if ('' !== $name) {
                $columnIndex[$name] = $i;
            }
        }

        foreach ($lines as $line) {
            if ('' === trim($line)) {
                continue;
            }

            $cells = str_getcsv($line, ';', '"', '');
            $row = [];

            foreach ($columnIndex as $name => $index) {
                $row[$name] = $cells[$index] ?? '';
            }

            $parser->feedRow($row, $state);
        }

        $result = (new ImpayesAggregator(new ImpayesTabBuilder()))->buildFromState($state);

        self::assertSame(3, $result['meta']['accounts_count']);
        self::assertGreaterThan(0, $result['meta']['total_montant']);
        self::assertArrayHasKey('global', $result['tabs']);
        self::assertArrayHasKey('impayes_evolution', $result['tabs']['global']['charts']);
        self::assertArrayHasKey('groupe_evolution', $result['tabs']['global']['charts']);
        self::assertNotEmpty($result['tabs']['global']['charts']['groupe_evolution']['groups']);
        self::assertNotEmpty($result['tabs']['synthesis']['agency_table']);
    }
}
