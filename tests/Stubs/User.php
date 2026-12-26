<?php

namespace Tests\Stubs;

use Bow\Csv\Csv;
use Bow\Database\Barry\Model;

class User extends Model
{
    use Csv;

    protected string $table = 'csv_users';

    protected bool $timestamps = false;
}
