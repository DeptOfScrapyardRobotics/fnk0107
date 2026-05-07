<?php

namespace DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\Log;

use Lorisleiva\Actions\Concerns\AsAction;

class ReadStatLog
{
    use AsAction;

    /**
     * Read the last $num_lines rows from a stat CSV log and return them as
     * an array of associative arrays keyed by the CSV header columns.
     *
     * @return array<int, array<string, string>>
     */
    public function handle(string $path, int $num_lines = 50): array
    {
        if (! file_exists($path) || ! is_readable($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if (empty($lines)) {
            return [];
        }

        $headers = str_getcsv(array_shift($lines));

        if (empty($lines)) {
            return [];
        }

        $header_count = count($headers);
        $rows = array_slice($lines, -$num_lines);

        $mapped = [];

        foreach ($rows as $line) {
            $values = str_getcsv($line);

            if (count($values) !== $header_count) {
                continue;
            }

            $mapped[] = array_combine($headers, $values);
        }

        return $mapped;
    }
}
