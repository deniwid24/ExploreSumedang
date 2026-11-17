<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

trait UsesIsolatedDatabase
{
    protected function setUpUsesIsolatedDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();

        $this->beforeApplicationDestroyed(function (): void {
            DB::disconnect();
        });
    }
}
