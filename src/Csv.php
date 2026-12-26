<?php

namespace Bow\Csv;

trait Csv
{
    /**
     * Define the CSV headers
     *
     * @var array
     */
    protected $csv_headers = ["*"];

    /**
     * Set the CSV headers
     *
     * @param array $headers
     * @return void
     */
    public function setCsvHeaders(array $headers)
    {
        $this->csv_headers = $headers;
    }

    /**
     * Export Csv
     *
     * @param ?string $filename When given, the CSV is sent as a download
     * @return string|int The CSV string, or the number of bytes sent on download
     */
    public function toCsv(?string $filename = null): string|int
    {
        return (new CsvService())->export($this, $filename, $this->csv_headers);
    }

    /**
     * Import data from csv, using the headers set with setCsvHeaders()
     *
     * @param string $filename
     * @return void
     */
    public function importCsv(string $filename): void
    {
        (new CsvService())->import($this, $filename, $this->csv_headers);
    }
}
