<?php

namespace Tests\Feature\Views;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Slate error pages in resources/views/errors/ (layout: layouts/error.blade.php).
 *
 * Where possible each page is reached the real way (a wrong address, a wrong role, too many
 * sign-in attempts). 419, 500 and 503 can't be triggered safely in a test, so those views
 * are rendered directly.
 */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /** Every error page uses the Slate stylesheets, the logo and a way home. */
    private function assertSlateErrorPage($response, string $code): void
    {
        $response->assertSee(asset('css/redesign.css'), false);
        $response->assertSee(asset('css/error-pages.css'), false);
        $response->assertSee('aria-label="H4R home"', false);
        $response->assertSee("Error {$code}");
        $response->assertSee('Need a hand? Contact your branch or an administrator.');
    }

    public function test_unknown_address_shows_the_404_page(): void
    {
        $response = $this->get('/this-page-does-not-exist')->assertNotFound();

        $this->assertSlateErrorPage($response, '404');
        $response->assertSee('Well, this is awkward.');
        $response->assertSee('error-primary', false);
        $response->assertSee('href="' . url('/') . '"', false);
        $response->assertSee('Go back');
    }

    public function test_wrong_role_shows_the_403_page(): void
    {
        $client = User::factory()->role('client')->create();

        $response = $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();

        $this->assertSlateErrorPage($response, '403');
        $response->assertSee("This door isn't for you.");
        $response->assertSee('error-danger', false);
    }

    public function test_too_many_sign_in_attempts_show_the_429_page(): void
    {
        // The sign-in route allows 5 attempts a minute; the 6th is refused.
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => 'nobody@h4r.local', 'password' => 'wrong-password']);
        }

        $response = $this->post(route('login'), ['email' => 'nobody@h4r.local', 'password' => 'wrong-password'])
            ->assertStatus(429);

        $this->assertSlateErrorPage($response, '429');
        $response->assertSee('Easy there, speedy.');
        $response->assertSee('error-warning', false);
    }

    public function test_419_500_and_503_pages_render(): void
    {
        $pages = [
            '419' => ['That page went stale.', 'error-warning'],
            '500' => ['Something broke on our side.', 'error-danger'],
            '503' => ["We're doing some upkeep.", 'error-neutral'],
        ];

        foreach ($pages as $code => [$heading, $tone]) {
            $view = $this->view("errors.{$code}");

            $view->assertSee("Error {$code}");
            $view->assertSee($heading);
            $view->assertSee($tone, false);
            $view->assertSee(asset('css/error-pages.css'), false);
        }
    }

    public function test_error_pages_have_the_right_buttons(): void
    {
        // 419: going back to the form is the fix, so it's the main button.
        $this->view('errors.419')->assertSeeInOrder(['btn btn-primary', 'Go back', 'Back to home'], false);
        // 500: offer a retry.
        $this->view('errors.500')->assertSee('location.reload()', false);
        // 503: the whole site is down, so "home" wouldn't help; only "Try again".
        $this->view('errors.503')->assertSee('Try again')->assertDontSee('Back to home');
    }

    public function test_500_page_never_shows_technical_details(): void
    {
        $this->view('errors.500')
            ->assertDontSee('Exception')
            ->assertDontSee('Stack trace')
            ->assertDontSee('storage/logs');
    }
}
