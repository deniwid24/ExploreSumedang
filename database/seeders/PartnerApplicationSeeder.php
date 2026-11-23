<?php

namespace Database\Seeders;

use App\Http\PartnerRegistration;
use App\Models\PartnerApplication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class PartnerApplicationSeeder extends Seeder
{
    public function run(PartnerRegistration $registration): void
    {
        if (! app()->environment('testing')
            || config('database.default') !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:'
            || $registration->termsVersion() === null) {
            throw new LogicException('Partner application fixtures require isolated SQLite testing and a test terms version.');
        }

        PartnerApplication::factory()->create();
    }
}
