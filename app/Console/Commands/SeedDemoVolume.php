<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\Branch;
use App\Models\District;
use App\Models\FeedbackCategory;
use App\Models\Inquiry;
use App\Models\Lease;
use App\Models\LeaseTerm;
use App\Models\MaintenanceRequest;
use App\Models\Message;
use App\Models\MessageThread;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use App\Models\Viewing;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fills a LOCAL database with a realistic amount of data, so screens can be judged with real volume:
 * owners, clients, properties at every review stage with photos, viewings, applications,
 * active leases with payments, repairs, inquiries and conversations.
 *
 *   php artisan h4r:demo-volume                     60 properties, up to 4 photos each
 *   php artisan h4r:demo-volume --properties=150 --photos=6
 *   php artisan h4r:demo-volume --no-photos
 *   php artisan h4r:demo-volume --backfill-photos   only adds photos to properties that have none
 *
 * Photos are openly licensed pictures of staged and empty rooms from Wikimedia Commons categories.
 * They are downloaded once into storage/app/private/demo-photo-cache and reused on later runs.
 * Every account it makes ends in @volume.h4r.local (password DemoVolume123!), so it can run again
 * and add more. It refuses to run outside the local environment.
 */
class SeedDemoVolume extends Command
{
    protected $signature = 'h4r:demo-volume {--properties=60} {--photos=4} {--no-photos} {--backfill-photos}';

    protected $description = 'Seed a realistic volume of demo data with photos (local only)';

    private const PASSWORD = 'DemoVolume123!';

    private const AGENT = 'H4R-demo-seeder/1.0 (local development seeding; https://www.mediawiki.org/wiki/API:Etiquette)';

    /** Wikimedia Commons categories of staged and empty homes: rooms a tenant would actually see, nothing else. */
    private const PHOTO_CATEGORIES = [
        'living' => 'Living rooms in showflats', 'bedroom' => 'Bedrooms in showflats', 'kitchen' => 'Kitchens in showflats',
        'bathroom' => 'Bathrooms in showflats', 'empty' => 'Empty bedrooms',
    ];

    private const FIRST = ['Ahmed', 'Mohamed', 'Ibrahim', 'Hassan', 'Ali', 'Hussain', 'Ismail', 'Abdulla', 'Yoosuf', 'Moosa',
        'Aishath', 'Fathimath', 'Mariyam', 'Hawwa', 'Aminath', 'Khadeeja', 'Shiuna', 'Zeena', 'Mausooma', 'Raufa', 'Nashid', 'Shifa'];

    private const LAST = ['Rasheed', 'Naseem', 'Shareef', 'Waheed', 'Saleem', 'Latheef', 'Manik', 'Didi', 'Zahir', 'Faiz',
        'Hameed', 'Shakir', 'Riyaz', 'Adam', 'Mohamed', 'Ibrahim', 'Jaleel', 'Hilmy'];

    private const HOUSES = ['Rose Villa', 'Sea Breeze', 'Coral Court', 'Palm Residence', 'Blue Lagoon', 'Sunset View', 'Reef House',
        'Moonlight', 'Lily Garden', 'Ocean Pearl', 'Hiyaa Residence', 'Kanmathi', 'Fehi Villa', 'Dhoorihaa', 'Sosun Villa',
        'Asurumaage', 'Finifenmaa', 'Huvandhu', 'Golden Sand', 'Harbour View', 'Breeze Tower', 'Maaveyo', 'Kurangi', 'Thari Villa'];

    private const ROADS = ['Majeedhee Magu', 'Sosun Magu', 'Boduthakurufaanu Magu', 'Ameenee Magu', 'Chandhanee Magu', 'Orchid Magu',
        'Fareedhee Magu', 'Nikagas Magu', 'Lily Magu', 'Nirolhu Magu', 'Hithafinivaa Magu', 'Kaashidhoo Magu'];

    private const DESCRIPTIONS = [
        'Bright %d-room %s with good airflow, a separate kitchen and a small balcony. Close to shops and a bus stop.',
        'Well kept %d-room %s on a quiet lane. Air conditioning in the bedrooms and a covered drying area.',
        'Freshly painted %d-room %s with new fittings in the kitchen and bathrooms. Water included in the rent.',
        'Spacious %d-room %s near the park, suitable for a family. Lift in the building and a shared rooftop.',
    ];

    private int $phone = 7300000;

    private array $cache = [];

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('This only runs with APP_ENV=local.');

            return self::FAILURE;
        }

        $male = Branch::where('code', 'MLE')->firstOrFail();
        $staff = fn (string $email) => User::where('email', $email)->first();
        $specialist = $staff('specialist@h4r.local');
        $receptionist = $staff('reception@h4r.local');
        if (! $specialist || ! $receptionist) {
            $this->error('Run the normal seeders first (php artisan db:seed): the demo staff accounts are needed.');

            return self::FAILURE;
        }

        if ($this->option('backfill-photos')) {
            $pool = $this->photoPool();
            if (! $pool) {
                $this->error('No photos could be downloaded; try again later.');

                return self::FAILURE;
            }
            $bare = Property::doesntHave('photos')->get();
            foreach ($bare as $property) {
                $this->attachPhotos($property, $pool, random_int(1, max(1, (int) $this->option('photos'))));
            }
            $this->info("Added photos to {$bare->count()} properties.");

            return self::SUCCESS;
        }

        $this->phone += User::where('email', 'like', '%@volume.h4r.local')->count();
        $count = max(1, (int) $this->option('properties'));
        $photoPool = $this->option('no-photos') ? [] : $this->photoPool();

        $owners = collect(range(1, max(2, intdiv($count, 4))))->map(fn () => $this->person('owner'));
        $clients = collect(range(1, max(4, $count)))->map(fn () => $this->person('client'));
        $freeClients = $clients->shuffle()->values();

        $districts = District::with('branch')->get();
        $maleDistricts = $districts->where('branch_id', $male->id)->values();
        $categories = FeedbackCategory::pluck('id')->all();
        $term = LeaseTerm::orderBy('months')->get();
        $method = PaymentMethod::where('code', 'bank_deposit')->value('id') ?? PaymentMethod::value('id');

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        for ($i = 0; $i < $count; $i++) {
            DB::transaction(function () use ($i, $owners, $clients, $freeClients, $districts, $maleDistricts, $categories, $term, $method, $specialist, $receptionist, $photoPool) {
                // Most homes sit in the Malé branch, where the demo staff work, so their queues fill up too.
                $district = (random_int(1, 10) <= 7 ? $maleDistricts : $districts)->random();
                $stage = $this->pick(['approved' => 62, 'pending' => 14, 'changes_requested' => 8, 'draft' => 10, 'rejected' => 6]);
                $property = $this->property($owners->random(), $district, $stage, $specialist);

                if ($photoPool) {
                    $this->attachPhotos($property, $photoPool, random_int(1, max(1, (int) $this->option('photos'))));
                }

                if ($stage !== 'approved') {
                    return;
                }

                $this->viewings($property, $clients, $categories, $specialist, $receptionist);

                $roll = random_int(1, 100);
                if ($roll <= 35 && $freeClients->isNotEmpty()) {
                    $this->lease($property, $freeClients->shift(), $term->random(), $method, $specialist, $receptionist);
                } elseif ($roll <= 55) {
                    $this->application($property, $clients->random(), $term->random(), $this->pick(['submitted' => 6, 'under_review' => 2, 'rejected' => 1, 'withdrawn' => 1]));
                } elseif ($roll <= 60) {
                    $property->forceFill(['availability_status' => 'under_maintenance'])->save();
                }

                if (random_int(1, 4) === 1) {
                    $this->thread($property, $clients->random(), $specialist);
                }
            });
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->inquiries($male, $receptionist);

        $this->info("Done. {$count} properties, {$owners->count()} owners, {$clients->count()} clients.");
        $this->line('Every new account uses the password '.self::PASSWORD.' (emails end in @volume.h4r.local).');

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- people

    private function person(string $role): User
    {
        $first = Arr::random(self::FIRST);
        $last = Arr::random(self::LAST);
        $n = ++$this->phone;

        $user = new User([
            'name' => "{$first} {$last}",
            'email' => Str::lower("{$first}.{$last}.{$n}@volume.h4r.local"),
            'phone' => (string) $n,
            'password' => self::PASSWORD,
        ]);
        $user->role_id = Role::where('code', $role)->value('id');
        $user->email_verified_at = now();
        $user->phone_verified_at = now();
        $user->last_login_at = now()->subHours(random_int(1, 24 * 40));
        $user->save();

        if ($role === 'owner') {
            $user->ownerProfile()->create([
                'national_id_or_passport' => 'V'.$n,
                'bank_name' => Arr::random(['Bank of Maldives', 'MIB', 'SBI Maldives']),
                'bank_account_name' => $user->name,
                'bank_account_no' => '77'.random_int(10000000000, 99999999999),
            ]);
        } else {
            $user->clientProfile()->create([
                'max_monthly_rent' => Arr::random([9000, 12000, 15000, 18000, 25000]),
                'preferred_rooms' => random_int(1, 4),
                'preferred_term_months' => 12,
            ]);
        }

        return $user;
    }

    // ---------------------------------------------------------------- homes

    private function property(User $owner, District $district, string $stage, User $verifier): Property
    {
        $rooms = $this->pick([1 => 15, 2 => 35, 3 => 30, 4 => 15, 5 => 5]);
        $type = random_int(1, 3) === 1 ? 'flat' : 'apartment';
        $submitted = now()->subDays(random_int(2, 120));

        $property = new Property([
            'district_id' => $district->id,
            'house_name' => Arr::random(self::HOUSES),
            'road' => Arr::random(self::ROADS),
            'unit_no' => random_int(1, 3) === 1 ? null : (string) random_int(1, 12).Arr::random(['A', 'B', 'C']),
            'floor' => random_int(1, 12),
            'property_type' => $type,
            'rooms' => $rooms,
            'monthly_rent' => round((4500 + $rooms * 3800 + random_int(-1500, 3500)) / 500) * 500,
            'description' => sprintf(Arr::random(self::DESCRIPTIONS), $rooms, $type),
        ]);
        $property->forceFill([
            'owner_user_id' => $owner->id,
            'branch_id' => $district->branch_id,
            'verification_status' => $stage,
            'submitted_at' => $stage === 'draft' ? null : $submitted,
            'availability_status' => $stage === 'approved' ? 'available' : null,
            'verified_by_user_id' => in_array($stage, ['approved', 'rejected'], true) ? $verifier->id : null,
            'verified_at' => in_array($stage, ['approved', 'rejected'], true) ? $submitted->copy()->addDays(2) : null,
        ])->save();

        return $property;
    }

    private function viewings(Property $property, $clients, array $categories, User $specialist, User $receptionist): void
    {
        foreach (range(1, random_int(0, 4)) as $_) {
            $status = $this->pick(['completed' => 5, 'scheduled' => 2, 'requested' => 2, 'no_show' => 1, 'cancelled' => 1]);
            $when = $status === 'scheduled' ? now()->addDays(random_int(1, 10))->setTime(random_int(9, 16), 0)
                : now()->subDays(random_int(1, 60))->setTime(random_int(9, 16), 0);

            $viewing = new Viewing([
                'scheduled_for' => $status === 'requested' ? null : $when,
                'staff_note' => $status === 'completed' ? Arr::random(['Liked the layout', 'Thinks it is a little expensive', 'Wants a higher floor', 'Will discuss with family', 'Keen to apply']) : null,
            ]);
            $viewing->forceFill([
                'property_id' => $property->id,
                'client_user_id' => $clients->random()->id,
                'status' => $status,
                'requested_at' => $when->copy()->subDays(2),
                'scheduled_by_user_id' => $status === 'requested' ? null : $receptionist->id,
                'feedback_category_id' => $status === 'completed' ? Arr::random($categories) : null,
                'logged_by_user_id' => $status === 'completed' ? $specialist->id : null,
                'logged_at' => $status === 'completed' ? $when : null,
            ])->save();
        }
    }

    private function application(Property $property, User $client, LeaseTerm $term, string $status, ?User $reviewer = null): Application
    {
        $application = new Application([
            'lease_term_id' => $term->id,
            'requested_start_date' => now()->addDays(random_int(7, 45)),
            'occupants' => random_int(1, 5),
            'employer' => Arr::random(['Maldives Ports Limited', 'STO', 'Dhiraagu', 'Ministry of Health', 'Self-employed', 'Bank of Maldives', 'IGMH']),
            'income_bracket' => Arr::random(['15,000 to 30,000', '30,000 to 50,000', 'Over 50,000']),
        ]);
        $application->forceFill([
            'property_id' => $property->id,
            'client_user_id' => $client->id,
            'status' => $status,
            'submitted_at' => now()->subDays(random_int(1, 20)),
            'reviewed_at' => $reviewer ? now()->subDays(random_int(1, 10)) : null,
            'reviewed_by_user_id' => $reviewer?->id,
        ])->save();

        return $application;
    }

    private function lease(Property $property, User $client, LeaseTerm $term, ?int $method, User $specialist, User $receptionist): void
    {
        $start = now()->subMonths(random_int(0, min(10, $term->months - 1)))->startOfMonth();
        $application = $this->application($property, $client, $term, 'approved', $specialist);
        $rent = (float) $property->monthly_rent;

        $lease = new Lease([
            'start_date' => $start,
            'term_months' => $term->months,
            'monthly_rent' => $rent,
            'advance_amount' => $rent * 2,
            'payment_method_id' => $method,
        ]);
        $lease->forceFill([
            'application_id' => $application->id,
            'property_id' => $property->id,
            'client_user_id' => $client->id,
            'owner_user_id' => $property->owner_user_id,
            'executed_by_user_id' => $specialist->id,
            'executed_at' => $start->copy()->subDays(5),
            'activated_at' => $start->copy()->subDays(3),
            'status' => 'active',
        ])->save();
        $property->forceFill(['availability_status' => 'rented'])->save();

        foreach (['client' => $client->id, 'owner' => $property->owner_user_id] as $party => $signer) {
            DB::table('lease_signatures')->insert([
                'lease_id' => $lease->id, 'party' => $party, 'signed_by_user_id' => $signer,
                'signed_at' => $start->copy()->subDays(4), 'verification_method' => 'password', 'ip_address' => '127.0.0.1',
            ]);
        }

        // The advance, then rent for every month so far; the current month is sometimes still unpaid.
        $this->payment($lease, 'advance', null, $rent * 2, $start->copy()->subDays(4), $receptionist);
        for ($month = $start->copy(); $month->lte(now()->startOfMonth()); $month->addMonth()) {
            if ($month->isSameMonth(now()) && random_int(1, 2) === 1) {
                break;
            }
            $this->payment($lease, 'rent', $month->copy(), $rent, $month->copy()->addDays(random_int(0, 6)), $receptionist);
        }

        if (random_int(1, 3) === 1) {
            $request = new MaintenanceRequest([
                'category' => Arr::random(['plumbing', 'electrical', 'appliance', 'structural', 'other']),
                'priority' => $this->pick(['low' => 2, 'medium' => 4, 'high' => 2, 'urgent' => 1]),
                'description' => Arr::random(['The kitchen tap leaks when turned off.', 'Bedroom air conditioner is not cooling.',
                    'Water stain spreading on the bathroom ceiling.', 'Front door lock is stiff and hard to open.', 'Two sockets in the hall stopped working.']),
            ]);
            $request->forceFill([
                'property_id' => $property->id, 'lease_id' => $lease->id, 'raised_by_user_id' => $client->id,
                'status' => $this->pick(['submitted' => 3, 'in_progress' => 2, 'resolved' => 2]),
            ])->save();
        }
    }

    private function payment(Lease $lease, string $kind, ?Carbon $month, float $amount, Carbon $receivedOn, User $recorder): void
    {
        $payment = new Payment([
            'kind' => $kind,
            'period_month' => $month,
            'amount' => $amount,
            'payment_method_id' => $lease->payment_method_id,
            'bank_reference' => 'SLIP-'.random_int(10000, 99999),
            'received_on' => $receivedOn,
        ]);
        $payment->forceFill(['lease_id' => $lease->id, 'recorded_by_user_id' => $recorder->id])->save();
    }

    private function thread(Property $property, User $client, User $specialist): void
    {
        $thread = new MessageThread(['subject' => Arr::random(['Is water included?', 'Can I see it this weekend?', 'Is parking available?', 'Are pets allowed?', 'Is the furniture included?'])]);
        $thread->forceFill(['branch_id' => $property->branch_id, 'property_id' => $property->id, 'created_by_user_id' => $client->id])->save();
        $thread->participants()->sync([$client->id, $property->owner_user_id]);

        $lines = [[$client->id, 'Hello, I have a question about '.$property->house_name.'.'], [$property->owner_user_id, 'Sure, happy to help.'], [$specialist->id, 'We can go through it at the viewing too.']];
        foreach (array_slice($lines, 0, random_int(1, 3)) as [$sender, $body]) {
            (new Message(['body' => $body]))->forceFill(['thread_id' => $thread->id, 'sender_user_id' => $sender])->save();
        }
    }

    private function inquiries(Branch $branch, User $receptionist): void
    {
        foreach (range(1, 8) as $_) {
            $inquiry = new Inquiry([
                'channel' => Arr::random(['walk_in', 'phone', 'email']),
                'contact_name' => Arr::random(self::FIRST).' '.Arr::random(self::LAST),
                'contact_phone' => (string) random_int(7400000, 7999999),
                'subject' => Arr::random(['Looking for a 2-room flat', 'Wants a family apartment in Henveiru', 'Asking about rent payment by transfer', 'Needs a place near IGMH']),
                'details' => 'Budget around MVR '.number_format(Arr::random([10000, 13000, 16000, 20000])).'.',
            ]);
            $inquiry->forceFill(['branch_id' => $branch->id, 'logged_by_user_id' => $receptionist->id])->save();
        }
    }

    // ---------------------------------------------------------------- photos

    /** Downloads a pool of openly licensed room photos once, and returns their cached paths. */
    private function photoPool(): array
    {
        $disk = Storage::disk('local');
        $dir = 'demo-photo-cache';
        $have = collect($disk->files($dir))->filter(fn ($f) => str_ends_with($f, '.jpg'))->values()->all();
        if (count($have) >= 40) {
            return $have;
        }

        $this->info('Downloading demo photos from Wikimedia Commons (once, about one a second)...');
        foreach (self::PHOTO_CATEGORIES as $room => $category) {
            $response = Http::withUserAgent(self::AGENT)->timeout(30)->get('https://commons.wikimedia.org/w/api.php', [
                'action' => 'query', 'format' => 'json', 'generator' => 'categorymembers', 'gcmtype' => 'file',
                'gcmtitle' => 'Category:'.$category, 'gcmlimit' => 50, 'prop' => 'imageinfo', 'iiprop' => 'url|mime|size', 'iiurlwidth' => 960,
            ]);
            foreach ($response->json('query.pages', []) as $page) {
                $info = $page['imageinfo'][0] ?? [];
                // Landscape JPEGs only, so the 4:3 cards crop them well.
                if (($info['mime'] ?? '') !== 'image/jpeg' || empty($info['thumburl']) || ($info['width'] ?? 0) <= ($info['height'] ?? 0)) {
                    continue;
                }
                $name = $dir.'/'.$room.'-'.md5($info['thumburl']).'.jpg';
                if ($disk->exists($name)) {
                    continue;
                }
                $image = $this->download($info['thumburl']);
                if ($image && $image->successful() && str_starts_with((string) $image->header('Content-Type'), 'image/jpeg')) {
                    $disk->put($name, $image->body());
                    $have[] = $name;
                }
            }
        }
        $this->info(count($have).' photos ready.');

        return $have;
    }

    /** Wikimedia asks bots to go slowly: one image a second, and a pause when it answers 429 (too many requests). */
    private function download(string $url): ?\Illuminate\Http\Client\Response
    {
        foreach ([0, 5, 15, 30] as $wait) {
            sleep($wait ?: 1);
            try {
                $response = Http::withUserAgent(self::AGENT)->timeout(30)->get($url);
            } catch (\Throwable) {
                return null;
            }
            if ($response->status() !== 429) {
                return $response;
            }
            $this->line("  Wikimedia asked us to slow down; waiting {$wait}s...");
        }

        return null;
    }

    private function attachPhotos(Property $property, array $pool, int $count): void
    {
        if (! $pool) {
            return;
        }
        // The cover is a living room or bedroom; the rest can be any room.
        $covers = array_values(array_filter($pool, fn ($f) => preg_match('#/(living|bedroom)-#', $f))) ?: $pool;
        $cover = Arr::random($covers);
        $rest = Arr::random(array_values(array_diff($pool, [$cover])), min($count - 1, count($pool) - 1));
        foreach ([$cover, ...$rest] as $order => $cached) {
            $path = 'property-photos/'.Str::random(40).'.jpg';
            Storage::disk('local')->copy($cached, $path);
            $property->photos()->create(['file_path' => $path, 'sort_order' => $order]);
        }
    }

    // ---------------------------------------------------------------- helpers

    /** Picks a key at random, weighted by its value: ['a' => 3, 'b' => 1] returns 'a' three times as often. */
    private function pick(array $weights): string|int
    {
        $roll = random_int(1, array_sum($weights));
        foreach ($weights as $key => $weight) {
            if (($roll -= $weight) <= 0) {
                return $key;
            }
        }

        return array_key_first($weights);
    }
}
