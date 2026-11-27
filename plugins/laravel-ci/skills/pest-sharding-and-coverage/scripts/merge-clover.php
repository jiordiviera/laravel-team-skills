<?php

/*
 * Merge Clover coverage reports produced by test shards into one line-coverage figure.
 *
 *   php merge-clover.php [--cobertura=out.xml] clover-1.xml clover-2.xml ...
 *
 * Each shard only knows the lines its own tests executed, so a line is covered when ANY report
 * covers it. Only statement lines count (like PHPUnit's "Lines"). Prints:
 *
 *   Lines: 81.20% (4060/5000)
 *
 * Plain PHP with SimpleXML: no Composer, no framework, memory proportional to the number of lines.
 */

$cobertura = null;
$reports = [];

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--cobertura=')) {
        $cobertura = substr($arg, strlen('--cobertura='));
    } else {
        $reports[] = $arg;
    }
}

if ($reports === []) {
    fwrite(STDERR, "Usage: php merge-clover.php [--cobertura=FILE] clover.xml...\n");
    exit(2);
}

/** @var array<string, array<int, bool>> $coverage path => line => covered */
$coverage = [];

foreach ($reports as $report) {
    $xml = @simplexml_load_file($report);

    if ($xml === false) {
        fwrite(STDERR, "Cannot read {$report}\n");
        exit(1);
    }

    foreach ($xml->xpath('//file') as $file) {
        $path = (string) $file['name'];

        foreach ($file->line as $line) {
            if ((string) $line['type'] !== 'stmt') {
                continue; // "method" entries repeat a statement line
            }

            $number = (int) $line['num'];
            $coverage[$path][$number] = ($coverage[$path][$number] ?? false) || (int) $line['count'] > 0;
        }
    }
}

$total = 0;
$covered = 0;

foreach ($coverage as $lines) {
    $total += count($lines);
    $covered += count(array_filter($lines));
}

if ($total === 0) {
    fwrite(STDERR, "No statement line found in the reports.\n");
    exit(1);
}

if ($cobertura !== null) {
    $root = getcwd();
    $doc = new SimpleXMLElement('<coverage/>');
    $doc->addAttribute('line-rate', (string) round($covered / $total, 4));
    $doc->addAttribute('lines-covered', (string) $covered);
    $doc->addAttribute('lines-valid', (string) $total);
    $doc->addAttribute('version', '1');
    $doc->addAttribute('timestamp', (string) time());
    $doc->addChild('sources')->addChild('source', $root);
    $package = $doc->addChild('packages')->addChild('package');
    $package->addAttribute('name', 'app');
    $classes = $package->addChild('classes');

    foreach ($coverage as $path => $lines) {
        ksort($lines);
        $class = $classes->addChild('class');
        $class->addAttribute('name', basename($path, '.php'));
        $class->addAttribute('filename', ltrim(str_replace($root, '', $path), '/'));
        $class->addAttribute('line-rate', (string) round(count(array_filter($lines)) / max(1, count($lines)), 4));
        $xmlLines = $class->addChild('lines');

        foreach ($lines as $number => $hit) {
            $node = $xmlLines->addChild('line');
            $node->addAttribute('number', (string) $number);
            $node->addAttribute('hits', $hit ? '1' : '0');
        }
    }

    $doc->asXML($cobertura);
}

printf("Files: %d, reports merged: %d\n", count($coverage), count($reports));
printf("Lines: %.2f%% (%d/%d)\n", 100 * $covered / $total, $covered, $total);
