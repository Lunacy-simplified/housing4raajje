<?php

namespace Tests\Feature\Support;

use App\Models\Escalation;
use App\Models\LeaseTerm;
use App\Models\MessageThread;
use App\Models\Viewing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\BuildsRecords;
use Tests\TestCase;

/** Who hears about each step of the rental flow. */
class NotificationsTest extends TestCase
{
    use BuildsRecords, RefreshDatabase;

    protected $seed = true;

    private function titles(User $user): Collection
    {
        return $user->notifications()->get()->pluck('data.title');
    }

    public function test_branch_staff_hear_about_new_properties_viewings_and_applications(): void
    {
        $specialist = $this->staff('property_specialist');
        $manager = $this->staff('branch_manager');
        $reception = $this->staff('receptionist');
        $elsewhere = $this->staff('property_specialist', 'HLM');
        $owner = $this->owner();
        $draft = $this->property($owner, 'draft');

        $this->actingAs($owner)->post(route('owner.properties.submit', $draft));
        $this->assertTrue($this->titles($specialist)->contains("New property to check: {$draft->reference}"));
        $this->assertCount(1, $this->titles($manager));
        $this->assertCount(0, $this->titles($reception));    // the front desk can't approve listings
        $this->assertCount(0, $this->titles($elsewhere));    // only the property's own branch

        $property = $this->property($owner);
        $client = $this->client();
        $this->actingAs($client)->post(route('client.viewings.store', $property));
        $this->assertTrue($this->titles($reception)->contains("Viewing to book: {$property->reference}"));
        $this->assertTrue($this->titles($owner)->contains("Someone asked to view {$property->reference}"));

        $this->actingAs($reception)->patch(route('staff.viewings.schedule', Viewing::sole()), ['scheduled_for' => now()->addDay()->format('Y-m-d H:i')]);
        $this->assertTrue($this->titles($owner)->contains("Viewing booked at {$property->reference}"));

        $this->actingAs($client)->post(route('client.applications.store', $property), [
            'lease_term_id' => LeaseTerm::where('months', 12)->value('id'),
            'requested_start_date' => today()->addWeek()->toDateString(),
            'occupants' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertTrue($this->titles($specialist)->contains(fn ($t) => str_starts_with($t, 'New application')));
        $this->assertTrue($this->titles($owner)->contains("{$client->name} applied to rent {$property->reference}"));

        $this->actingAs($specialist)->patch(route('staff.applications.decide', $client->applications()->sole()), ['decision' => 'approved']);
        $this->assertTrue($this->titles($owner)->contains("Application for {$property->reference} was approved"));
    }

    public function test_each_signature_is_announced_to_the_other_side_and_the_lease_officer(): void
    {
        $client = $this->client();
        $owner = $this->owner();
        $lease = $this->lease($this->property($owner), $client, 'pending_signature');
        $officer = $lease->executedBy;

        $this->actingAs($client)->post(route('leases.sign', $lease), ['password' => 'password']);
        $this->assertTrue($this->titles($owner)->contains("{$client->name} signed lease {$lease->reference}"));
        $this->assertTrue($this->titles($officer)->contains("{$client->name} signed lease {$lease->reference}"));

        $this->actingAs($owner)->post(route('leases.sign', $lease), ['password' => 'password']);
        $this->assertTrue($this->titles($officer)->contains("Lease {$lease->reference} is active"));
        $this->assertFalse($this->titles($client)->contains("{$owner->name} signed lease {$lease->reference}"));   // they get "now active" instead
    }

    public function test_staff_hear_about_repairs_and_new_conversations_and_join_when_they_reply(): void
    {
        $reception = $this->staff('receptionist');
        $owner = $this->owner();
        $client = $this->client();
        $property = $this->property($owner);
        $this->lease($property, $client);

        $this->actingAs($client)->post(route('maintenance.store'), [
            'property_id' => $property->id, 'category' => 'electrical', 'priority' => 'urgent', 'description' => 'No power.',
        ]);
        $this->assertTrue($this->titles($reception)->contains("Repair reported at {$property->reference}: urgent priority"));

        $this->actingAs($client)->post(route('messages.store'), ['property_id' => $property->id, 'subject' => 'Parking?', 'body' => 'Is there parking?']);
        $this->assertTrue($this->titles($reception)->contains('New conversation: Parking?'));

        $thread = MessageThread::sole();
        $this->actingAs($reception)->post(route('messages.reply', $thread), ['body' => 'Yes, one space.']);
        $this->actingAs($client)->post(route('messages.reply', $thread), ['body' => 'Thanks!']);
        $this->assertTrue($this->titles($reception)->contains('New message: Parking?'));
    }

    public function test_the_client_and_owner_hear_the_managers_decision(): void
    {
        $manager = $this->staff('branch_manager');
        $client = $this->client();
        $owner = $this->owner();
        $property = $this->property($owner);
        $lease = $this->lease($property, $client);

        $this->actingAs($this->staff('property_specialist'))->post(route('staff.escalations.store'), [
            'subject_type' => 'lease', 'subject_id' => $lease->id, 'reason' => 'Deposit dispute.',
        ]);
        $this->actingAs($manager)->patch(route('manager.escalations.resolve', Escalation::sole()), ['resolution' => 'Deposit stays as signed.']);

        foreach ([$client, $owner] as $party) {
            $this->assertSame('Deposit stays as signed.', $party->notifications()->first()->data['body']);
        }
    }
}
