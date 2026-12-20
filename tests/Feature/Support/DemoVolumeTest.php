<?php

namespace Tests\Feature\Support;

use App\Models\Lease;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The bulk demo seeder must keep working as the schema changes; it runs here without downloading photos. */
class DemoVolumeTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_it_fills_the_database_with_a_realistic_mix(): void
    {
        $this->seed(DemoUserSeeder::class);

        $this->artisan('h4r:demo-volume', ['--properties' => 25, '--no-photos' => true])->assertSuccessful();

        $this->assertSame(25, Property::count());
        $this->assertGreaterThan(0, Property::where('verification_status', 'approved')->count());
        $this->assertSame(Lease::where('status', 'active')->count(), Property::where('availability_status', 'rented')->count());
        $this->assertGreaterThan(25, User::where('email', 'like', '%@volume.h4r.local')->count());
    }
}
