<?php

namespace Tests\Feature\Support;

use App\Models\MessageThread;
use App\Notifications\Notice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecords;
use Tests\TestCase;

/** People can see what is waiting for them: bell count, menu counts, next steps, unread conversations. */
class VisibilityTest extends TestCase
{
    use BuildsRecords, RefreshDatabase;

    protected $seed = true;

    public function test_the_bell_counts_unread_notifications_and_the_dashboard_lists_them(): void
    {
        $owner = $this->owner();
        Notice::to($owner, 'Property H4R-APT-0009 was approved', 'Clients can now find it.');
        Notice::to($owner, 'Viewing booked', 'Tomorrow.');

        $this->actingAs($owner)->get(route('owner.dashboard'))
            ->assertSee('<span class="notif-bell-count" aria-hidden="true">2</span>', false)
            ->assertSee('What’s new')->assertSee('Property H4R-APT-0009 was approved');

        $this->actingAs($owner)->get(route('notifications.index'));
        $this->actingAs($owner)->get(route('owner.dashboard'))->assertDontSee('notif-bell-count')->assertDontSee('What’s new');
    }

    public function test_staff_menu_shows_waiting_work_and_the_front_desk_only_sees_its_own_queues(): void
    {
        $this->property(null, 'pending');
        $specialist = $this->staff('property_specialist');
        $reception = $this->staff('receptionist');

        $this->actingAs($specialist)->get(route('staff.dashboard'))
            ->assertSee('Properties to check')->assertSee('<span class="nav-count" aria-label="1 waiting">1</span>', false);

        $this->actingAs($reception)->get(route('staff.dashboard'))
            ->assertDontSee('Properties to check')->assertDontSee('Applications to review')->assertSee('Viewings to book');
    }

    public function test_new_owners_and_clients_are_told_what_to_do_first(): void
    {
        $this->actingAs($this->owner())->get(route('owner.dashboard'))->assertSee('Next steps')->assertSee('List your first property');

        $client = $this->client();
        $this->actingAs($client)->get(route('client.dashboard'))->assertSee('Set preferences')->assertSee('Search homes');
    }

    public function test_a_client_with_a_signed_lease_is_told_to_pay_the_advance_then_the_rent(): void
    {
        $client = $this->client(['max_monthly_rent' => 20000]);
        $lease = $this->lease($this->property(), $client, 'active', ['start_date' => today()->subMonth()->startOfMonth()]);

        $this->actingAs($client)->get(route('client.dashboard'))->assertSee('Pay the MVR 23,000 advance');

        $lease->payments()->forceCreate(['kind' => 'advance', 'amount' => 23000, 'payment_method_id' => $lease->payment_method_id, 'bank_reference' => 'X1', 'received_on' => today(), 'recorded_by_user_id' => $lease->executed_by_user_id]);
        $this->actingAs($client)->get(route('client.dashboard'))
            ->assertSee('Rent for '.today()->subMonth()->format('F Y').' on Rose Villa isn&#039;t recorded yet', false);
    }

    public function test_unread_conversations_are_counted_and_marked_until_opened(): void
    {
        $owner = $this->owner();
        $client = $this->client();
        $property = $this->property($owner);

        $this->actingAs($client)->post(route('messages.store'), ['property_id' => $property->id, 'subject' => 'Pets?', 'body' => 'Can I bring a cat?']);

        $this->actingAs($client)->get(route('messages.index'))->assertDontSee('badge-info">New');   // your own message isn't news
        $this->actingAs($owner)->get(route('messages.index'))
            ->assertSee('<span class="nav-count" aria-label="1 waiting">1</span>', false)->assertSee('badge-info">New', false);

        $this->actingAs($owner)->get(route('messages.show', MessageThread::sole()));
        $this->actingAs($owner)->get(route('messages.index'))->assertDontSee('nav-count')->assertDontSee('badge-info">New', false);
    }

    public function test_admin_finds_owners_and_clients_and_switches_one_off(): void
    {
        $admin = $this->staff('system_admin');
        $client = $this->client([], ['name' => 'Mariyam Test']);
        $this->owner(['name' => 'Ali Owner']);

        $this->actingAs($admin)->get(route('admin.people.index', ['role' => 'client']))->assertSee('Mariyam Test')->assertDontSee('Ali Owner');
        $this->actingAs($admin)->patch(route('admin.people.status', $client));
        $this->assertFalse($client->refresh()->is_active);

        $this->actingAs($admin)->patch(route('admin.people.status', $admin))->assertNotFound();   // staff are managed on the staff page
    }
}
