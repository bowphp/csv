<?php

use Bow\Csv\CsvService;
use Bow\Database\Database;
use PHPUnit\Framework\TestCase;
use Tests\Stubs\User;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;

#[CoversClass(\Bow\Csv\Csv::class)]
#[CoversClass(CsvService::class)]
#[CoversFunction('app_import_csv_to_model')]
#[CoversFunction('app_export_model_to_csv')]
class CsvTest extends TestCase
{
    private array $tempFiles = [];

    public static function setUpBeforeClass(): void
    {
        Database::configure([
            'fetch' => PDO::FETCH_OBJ,
            'default' => 'sqlite',
            'connections' => [
                'sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            ],
        ]);
    }

    protected function setUp(): void
    {
        Database::statement('drop table if exists csv_users');
        Database::statement('create table csv_users (id integer primary key autoincrement, name text, email text)');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

    private function seed(): void
    {
        Database::insert('insert into csv_users (name, email) values (?, ?)', ['John Doe', 'john@example.com']);
        Database::insert('insert into csv_users (name, email) values (?, ?)', ['Jane Smith', 'jane@example.com']);
    }

    private function csvFile(string ...$lines): string
    {
        $file = tempnam(sys_get_temp_dir(), 'csv_import_');
        file_put_contents($file, implode(PHP_EOL, $lines) . PHP_EOL);

        return $this->tempFiles[] = $file;
    }

    private function rows(): array
    {
        return array_map(
            fn ($row) => (array) $row,
            Database::select('select id, name, email from csv_users order by id')
        );
    }

    public function test_can_get_a_csv()
    {
        $this->seed();

        $csv = (new User())->toCsv();

        $this->assertSame(
            "id,name,email\n1,\"John Doe\",john@example.com\n2,\"Jane Smith\",jane@example.com\n",
            $csv
        );
    }

    public function test_can_get_a_csv_with_custom_headers()
    {
        $this->seed();

        $user = new User();
        $user->setCsvHeaders(['name']);

        $this->assertSame("name\n\"John Doe\"\n\"Jane Smith\"\n", $user->toCsv());
    }

    public function test_export_of_empty_table_does_not_write_a_star_header()
    {
        $this->assertSame('', (new User())->toCsv());
    }

    public function test_import_inserts_one_row_per_csv_record()
    {
        $file = $this->csvFile('name,email', 'John Doe,john@example.com', 'Jane Smith,jane@example.com');

        $user = new User();
        $user->setCsvHeaders(['name', 'email']);
        $user->importCsv($file);

        $this->assertSame([
            ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com'],
        ], $this->rows());
    }

    public function test_import_with_default_headers_uses_every_csv_column()
    {
        $file = $this->csvFile('name,email', 'John Doe,john@example.com', 'Jane Smith,jane@example.com');

        (new User())->importCsv($file);

        $this->assertSame([
            ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com'],
        ], $this->rows());
    }

    public function test_import_with_custom_headers_only_keeps_those_columns()
    {
        $file = $this->csvFile('name,email', 'John Doe,john@example.com');

        (new CsvService())->import(new User(), $file, ['name']);

        $this->assertSame([['id' => 1, 'name' => 'John Doe', 'email' => null]], $this->rows());
    }

    public function test_helpers_round_trip()
    {
        $file = $this->csvFile('name,email', 'John Doe,john@example.com');

        app_import_csv_to_model(new User(), $file);

        $this->assertSame(
            "id,name,email\n1,\"John Doe\",john@example.com\n",
            app_export_model_to_csv(new User(), null)
        );
    }
}
