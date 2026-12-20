<?php

namespace Tests\Feature\Support;

use App\Models\AuditLog;
use App\Models\MaintenanceRequest;
use App\Models\PaymentMethod;
use App\Models\Viewing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsRecords;
use Tests\TestCase;

/** The smaller fixes from the UX walkthrough. */
class ReviewFixesTest extends TestCase
{
    use BuildsRecords, RefreshDatabase;

    protected $seed = true;

    public function test_guests_browse_listed_homes_and_signed_in_users_go_to_their_dashboard(): void
    {
        Storage::fake('local');
        $listed = $this->property(null, 'approved', ['house_name' => 'Sea Breeze']);
        $draft = $this->property(null, 'draft', ['house_name' => 'Secret Draft']);
        $listedPhoto = $listed->photos()->create(['file_path' => UploadedFile::fake()->create('a.jpg', 200, 'image/jpeg')->store('property-photos', 'local'), 'sort_order' => 0]);
        $draftPhoto = $draft->photos()->create(['file_path' => UploadedFile::fake()->create('b.jpg', 200, 'image/jpeg')->store('property-photos', 'local'), 'sort_order' => 0]);

        $this->get(route('home'))->assertOk()->assertSee('Sea Breeze')->assertDontSee('Secret Draft')->assertSee('Create an account');
        $this->get(route('photos.show', $listedPhoto))->assertOk();
        $this->get(route('photos.show', $draftPhoto))->assertNotFound();

        $this->actingAs($this->owner())->get(route('home'))->assertRedirect(route('owner.dashboard'));
    }

    public function test_terms_are_public_and_linked_from_registration(): void
    {
        $this->get(route('terms'))->assertOk()->assertSee('Standard lease terms')->assertSee('Rent is due by the 5th');
        $this->get(route('register', 'client'))->assertSee(route('terms'));
    }

    public function test_search_finds_homes_with_at_least_the_rooms_asked_for_and_sorts_by_newest(): void
    {
        $this->property(null, 'approved', ['house_name' => 'Two Room', 'rooms' => 2]);
        $this->property(null, 'approved', ['house_name' => 'Older Four', 'rooms' => 4, 'monthly_rent' => 9000])->forceFill(['verified_at' => now()->subWeek()])->save();
        $this->property(null, 'approved', ['house_name' => 'Newer Three', 'rooms' => 3, 'monthly_rent' => 20000])->forceFill(['verified_at' => now()])->save();

        $this->actingAs($this->client())->get(route('client.properties.index', ['rooms' => 3, 'sort' => 'newest']))
            ->assertDontSee('Two Room')->assertSeeInOrder(['Newer Three', 'Older Four']);
    }

    public function test_owner_describes_the_home_and_adds_several_photos_at_once(): void
    {
        Storage::fake('local');
        $owner = $this->owner();
        $property = $this->property($owner, 'draft');

        $this->actingAs($owner)->put(route('owner.properties.update', $property), [
            'district_id' => $property->district_id, 'house_name' => 'Rose Villa', 'road' => 'Majeedhee Magu',
            'property_type' => 'apartment', 'rooms' => 3, 'monthly_rent' => 15000,
            'description' => 'Fully furnished, sea view, two minutes from the ferry.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Fully furnished, sea view, two minutes from the ferry.', $property->refresh()->description);

        $photos = fn (int $n) => array_map(fn ($i) => UploadedFile::fake()->create("p{$i}.jpg", 200, 'image/jpeg'), range(1, $n));
        $this->actingAs($owner)->post(route('owner.properties.photos.store', $property), ['photos' => $photos(4)])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('owner.properties.photos.store', $property), ['photos' => $photos(3)])
            ->assertSessionHasErrors(['photos' => 'A property can have up to 6 photos. You can add 2 more.']);
        $this->assertSame(4, $property->photos()->count());

        $property->forceFill(['verification_status' => 'approved', 'availability_status' => 'available'])->save();
        $this->actingAs($this->client())->get(route('client.properties.show', $property))->assertSee('sea view');
    }

    public function test_clients_say_when_suits_them_and_staff_cannot_double_book_a_property(): void
    {
        $property = $this->property();
        $this->actingAs($this->client())->post(route('client.viewings.store', $property), ['client_note' => 'Weekday evenings']);
        $this->actingAs($this->client())->post(route('client.viewings.store', $property));
        [$first, $second] = Viewing::orderBy('id')->get();
        $reception = $this->staff('receptionist');

        $this->actingAs($reception)->get(route('staff.viewings.index'))->assertSee('Suits them: Weekday evenings');

        $at = now()->addDays(2)->setTime(17, 0);
        $this->actingAs($reception)->patch(route('staff.viewings.schedule', $first), ['scheduled_for' => $at->format('Y-m-d H:i')])->assertSessionHasNoErrors();
        $this->actingAs($reception)->patch(route('staff.viewings.schedule', $second), ['scheduled_for' => $at->copy()->addMinutes(30)->format('Y-m-d H:i')])
            ->assertSessionHasErrors('scheduled_for');
        $this->actingAs($reception)->patch(route('staff.viewings.schedule', $second), ['scheduled_for' => $at->copy()->addHour()->format('Y-m-d H:i')])
            ->assertSessionHasNoErrors();
    }

    public function test_a_repair_photo_reaches_the_branch_and_the_reporter_sees_who_handles_it(): void
    {
        Storage::fake('local');
        $client = $this->client();
        $property = $this->property();
        $this->lease($property, $client);

        $this->actingAs($client)->post(route('maintenance.store'), [
            'property_id' => $property->id, 'category' => 'plumbing', 'priority' => 'high', 'description' => 'Leak under the sink.',
            'photo' => UploadedFile::fake()->create('leak.jpg', 200, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $repair = MaintenanceRequest::sole();

        $specialist = $this->staff('property_specialist');
        $plumberContact = $this->staff('receptionist');
        $this->actingAs($specialist)->get(route('maintenance.photo', $repair))->assertOk();
        $this->actingAs($this->staff('property_specialist', 'VIL'))->get(route('maintenance.photo', $repair))->assertNotFound();
        $this->actingAs($this->client())->get(route('maintenance.photo', $repair))->assertNotFound();

        $this->actingAs($specialist)->patch(route('staff.maintenance.update', $repair), [
            'status' => 'assigned', 'assigned_to_user_id' => $plumberContact->id, 'staff_note' => 'Plumber comes Tuesday morning.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($client)->get(route('maintenance.index'))
            ->assertSee("Handled by {$plumberContact->name}")->assertSee('Plumber comes Tuesday morning.');
        $this->assertSame('Plumber comes Tuesday morning.', $client->notifications()->first()->data['body']);
    }

    public function test_approving_an_application_goes_straight_to_the_lease_form(): void
    {
        $property = $this->property();
        $application = $this->application($property, $this->client());
        $specialist = $this->staff('property_specialist');

        $this->actingAs($specialist)->get(route('staff.applications.index'))->assertSee("Hasn't viewed it", false)->assertSee('Sent '.today()->format('j M Y'));
        $this->actingAs($specialist)->patch(route('staff.applications.decide', $application), ['decision' => 'approved'])
            ->assertRedirect(route('staff.leases.create', $application));
    }

    public function test_the_manager_picks_a_month_downloads_it_and_sees_front_desk_work(): void
    {
        $manager = $this->staff('branch_manager');
        $lease = $this->lease($this->property(), $this->client());
        $reception = $this->staff('receptionist');
        $lease->payments()->forceCreate(['kind' => 'rent', 'period_month' => now()->startOfMonth(), 'amount' => 15000, 'payment_method_id' => $lease->payment_method_id,
            'bank_reference' => 'S1', 'received_on' => today(), 'recorded_by_user_id' => $reception->id]);

        $this->actingAs($manager)->get(route('manager.dashboard'))->assertSee('Payments recorded')->assertSee('15,000.00');
        $this->actingAs($manager)->get(route('manager.dashboard', ['month' => now()->subMonth()->format('Y-m')]))
            ->assertSee(now()->subMonth()->format('F Y'))->assertDontSee('15,000.00');

        $csv = $this->actingAs($manager)->get(route('manager.dashboard', ['format' => 'csv']));
        $csv->assertOk()->assertDownload('branch-report-'.now()->format('Y-m').'.csv');
        $this->assertStringContainsString($reception->name, $csv->streamedContent());
    }

    public function test_only_the_manager_amends_a_running_lease_and_both_sides_hear_why(): void
    {
        $manager = $this->staff('branch_manager');
        $client = $this->client();
        $lease = $this->lease($this->property(), $client);
        $form = ['monthly_rent' => 14000, 'advance_amount' => 23000, 'payment_method_id' => PaymentMethod::where('code', 'bank_deposit')->value('id'), 'reason' => 'Agreed discount for repairs.'];

        $this->actingAs($this->staff('property_specialist'))->patch(route('manager.leases.amend', $lease), $form)->assertForbidden();
        $this->actingAs($manager)->get(route('staff.leases.show', $lease))->assertSee('Amend lease');
        $this->actingAs($manager)->patch(route('manager.leases.amend', $lease), $form)->assertSessionHasNoErrors();

        $this->assertEquals(14000, $lease->refresh()->monthly_rent);
        $this->assertSame('lease.amend', AuditLog::latest('id')->value('action'));
        $this->assertStringContainsString('Agreed discount for repairs.', $client->notifications()->first()->data['body']);
    }

    public function test_the_lease_page_shows_terms_what_is_owed_and_how_to_pay(): void
    {
        $client = $this->client();
        $lease = $this->lease($this->property(), $client);

        $this->actingAs($client)->get(route('leases.show', $lease))
            ->assertSee('Rent is due by the 5th')->assertSee('MVR 23,000.00 still to pay')->assertSee("quoting {$lease->reference}")->assertSee('print-btn');
    }

    public function test_settings_use_plain_names(): void
    {
        $this->actingAs($this->staff('system_admin'))->get(route('admin.settings.index'))
            ->assertSee('Management fee')->assertSee('Renewal reminder')->assertDontSee('management_fee_percent');
    }
}
