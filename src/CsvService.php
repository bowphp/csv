<?php

namespace Bow\Csv;

use Bow\Database\Barry\Model;
use InvalidArgumentException;
use League\Csv\Reader;
use League\Csv\Writer as LeagueCsvWriter;

class CsvService
{
    /**
     * Import csv filename into model, one new row per CSV record
     *
     * @param Model $model
     * @param string $filename
     * @param array $headers Columns to import; ['*'] or [] imports every CSV column
     */
    public function import(Model $model, string $filename, array $headers = ['*']): void
    {
        $csv = Reader::from($filename)->setHeaderOffset(0);
        $allColumns = $this->isWildcard($headers);

        // By setting the header offset we index all records
        // With the header record and remove it from the iteration
        foreach ($csv as $record) {
            $data = $allColumns ? $record : [];

            if (!$allColumns) {
                foreach ($headers as $header) {
                    $data[$header] = $record[$header] ?? null;
                }
            }

            // A fresh instance per record: reusing one model would keep the
            // first inserted primary key and turn every later row into an update
            $row = new ($model::class)();
            $row->setAttributes($data);
            $row->persist();
        }
    }

    /**
     * Export csv
     *
     * @param Model $model
     * @param ?string $filename When given, the CSV is sent as a download
     * @param array $headers Columns to export; ['*'] or [] exports every column
     * @return string|int The CSV string, or the number of bytes sent on download
     */
    public function export(Model $model, ?string $filename = null, array $headers = ['*']): string|int
    {
        $writer = LeagueCsvWriter::fromString('');

        if (!method_exists($model, 'toCsv')) {
            throw new InvalidArgumentException('Model must use \Bow\Csv\Csv::class trait');
        }

        $results = $model->select($headers)->get();

        $resolvedHeaders = $headers;

        if ($this->isWildcard($headers)) {
            // Without rows there is no way to know the columns: export nothing
            // rather than a literal "*" header
            if (!$results->count()) {
                return is_null($filename) ? '' : $writer->download($filename);
            }

            $resolvedHeaders = array_keys($results->first()->toArray());
        }

        // Insert the header
        $writer->insertOne($resolvedHeaders);

        // Insert all the records
        $records = [];
        foreach ($results as $result) {
            $row = $result->toArray();
            $records[] = array_map(fn (string $header) => $row[$header] ?? null, $resolvedHeaders);
        }

        $writer->insertAll($records);

        if (!is_null($filename)) {
            return $writer->download($filename);
        }

        return $writer->toString();
    }

    /**
     * Whether the headers mean "every column"
     *
     * @param array $headers
     * @return bool
     */
    private function isWildcard(array $headers): bool
    {
        return count($headers) == 0 || $headers == ['*'];
    }
}
