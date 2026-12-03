<?php

namespace Tests\Feature;

use App\Models\Scholar;
use App\Models\Scholarship;
use App\Models\User;
use App\Support\ErrorPages;
use Database\Seeders\ProviderAccountSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Friendly error pages (2026-12-03): 404 / 405 / 413 / 419 / 429 on the shared card (errors/page), 500 / 503
 * standalone, JSON with a readable message for fetch() callers.
 */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Provider-Test-Pass-2026';

    protected function setUp(): void
    {
        parent::setUp();

        foreach (array_keys(config('providers.accounts')) as $key) {
            config([
                "providers.accounts.{$key}.email" => "{$key}@provider.test",
                "providers.accounts.{$key}.password" => self::PASSWORD,
            ]);
        }
        $this->seed(ScholarshipSeeder::class);
        $this->seed(ProviderAccountSeeder::class);
    }

    private function provider(string $key): User
    {
        return User::where('email', "{$key}@provider.test")->firstOrFail();
    }

    private function dostScholar(): Scholar
    {
        $u = new User;
        $u->name = 'Maria Dostrial Santos';
        $u->email = 'maria.dost@example.test';
        $u->password = Hash::make('ScholarPass123');
        $u->role = 'scholar';
        $u->status = 'active';
        $u->save();

        return Scholar::create([
            'user_id' => $u->id,
            'full_name' => 'Maria Dostrial Santos',
            'scholarship_id' => Scholarship::where('slug', 'dost-sei')->value('id'),
            'status' => 'active',
        ]);
    }

    public function test_another_providers_scholar_is_a_friendly_404_that_reveals_nothing(): void
    {
        $scholar = $this->dostScholar();

        $this->actingAs($this->provider('ched'))
            ->get("/provider/scholars/{$scholar->id}")
            ->assertNotFound()
            ->assertSee("We couldn't find that page")
            ->assertSee('not available to your account')
            ->assertSee(route('provider.dashboard'), false)
            ->assertSee('Go to my provider dashboard')
            ->assertSee('Error 404')
            ->assertDontSee('Dostrial')
            ->assertDontSee('App\\Models', false)
            ->assertDontSee('No query results');
    }

    public function test_a_guest_on_an_unknown_address_gets_404_with_back_to_home(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee("We couldn't find that page")
            ->assertSee('Back to home')
            ->assertSee(url('/'), false)
            ->assertDontSee('Go to my');
    }

    public function test_an_expired_form_token_gets_the_friendly_419_page(): void
    {
        // CSRF checks are off in tests by default; turn them on for this one.
        $this->app->bind(PreventRequestForgery::class, function ($app) {
            return new class($app, $app['encrypter']) extends PreventRequestForgery
            {
                protected function runningUnitTests()
                {
                    return false;
                }
            };
        });

        $this->withHeader('referer', url('/studentLogin'))
            ->post('/studentLogin', ['email' => 'someone@example.test', 'password' => 'x'])
            ->assertStatus(419)
            ->assertSee('Your session expired')
            ->assertSee('Reload and try again')
            ->assertSee(url('/studentLogin'), false)
            ->assertSee(route('student.login'), false);
    }

    public function test_too_many_login_tries_get_the_friendly_429_page(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/providerLogin', ['email' => 'nobody@provider.test', 'password' => 'wrong']);
        }

        $this->post('/providerLogin', ['email' => 'nobody@provider.test', 'password' => 'wrong'])
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertSee('Too many tries')
            ->assertSee('seconds, then try again')
            ->assertSee('Error 429');
    }

    public function test_a_json_request_for_another_providers_record_gets_json_404(): void
    {
        $scholar = $this->dostScholar();

        $response = $this->actingAs($this->provider('ched'))
            ->getJson("/provider/scholars/{$scholar->id}")
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('message', ErrorPages::MESSAGES[404]);

        $this->assertStringNotContainsString('Scholar', (string) $response->json('message'));
        $this->assertStringNotContainsString('<html', $response->getContent());
    }

    public function test_a_wrong_method_gets_the_friendly_405_page(): void
    {
        $this->get('/contact/x')->assertNotFound();   // sanity: unknown is 404, not 405

        $this->put('/contact')
            ->assertStatus(405)
            ->assertSee("That can't be done this way")
            ->assertSee('Error 405');
    }

    public function test_a_server_error_hides_the_exception_and_needs_no_layout(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_test/boom', fn () => throw new RuntimeException('secret SQL detail'));

        $this->get('/_test/boom')
            ->assertStatus(500)
            ->assertSee('Something went wrong on our side')
            ->assertSee('Try again')
            ->assertSee('Back to home')
            ->assertDontSee('secret SQL detail')
            ->assertDontSee('RuntimeException');

        $this->getJson('/_test/boom')
            ->assertStatus(500)
            ->assertJsonPath('message', ErrorPages::MESSAGES[500]);
    }

    public function test_pdo_errors_go_through_the_pdo_handling_where_it_applies(): void
    {
        config(['app.debug' => false]);

        // The database cannot be reached (PDO 2002 inside a QueryException): DatabaseStatus's own 503 page,
        // not the new 500 / 503 pages, and its JSON message is kept as it is.
        $refused = new PDOException('SQLSTATE[HY000] [2002] No connection could be made because the target machine actively refused it');
        $refused->errorInfo = ['HY000', 2002, 'refused'];
        Route::middleware('web')->get('/_test/db-off', fn () => throw new QueryException('mysql', 'select * from users', [], $refused));

        $this->get('/_test/db-off')
            ->assertStatus(503)
            ->assertSee('Server error')
            ->assertDontSee('BAKR is being updated')
            ->assertDontSee('Error 500')
            ->assertDontSee('SQLSTATE');
        $this->getJson('/_test/db-off')
            ->assertStatus(503)
            ->assertJsonPath('message', 'BAKR is having a server problem at the moment. Please try again in a few minutes.');

        // Any other PDO / SQL error (a bug in a query) is a 500 on the new page, never the SQL or the PDO message.
        $bug = new PDOException("SQLSTATE[42S02]: Base table or view not found: 1146 Table 'bakr.nope' doesn't exist");
        Route::middleware('web')->get('/_test/db-bug', fn () => throw new QueryException('mysql', 'select * from nope', [], $bug));

        $this->get('/_test/db-bug')
            ->assertStatus(500)
            ->assertSee('Something went wrong on our side')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('nope');
        $this->getJson('/_test/db-bug')
            ->assertStatus(500)
            ->assertJsonPath('message', ErrorPages::MESSAGES[500]);
    }

    public function test_maintenance_gets_the_being_updated_page(): void
    {
        Route::get('/_test/down', fn () => throw new HttpException(503, 'down', null, ['Retry-After' => '120']));

        $this->get('/_test/down')
            ->assertStatus(503)
            ->assertSee('BAKR is being updated')
            ->assertSee('about 2 minutes')
            ->assertDontSee('Server error');
    }

    public function test_too_large_and_expired_json_answers_are_readable(): void
    {
        Route::post('/_test/big', fn () => abort(413));

        $this->postJson('/_test/big')->assertStatus(413)->assertJsonPath('message', ErrorPages::MESSAGES[413]);
        $this->post('/_test/big')->assertStatus(413)->assertSee('That file is too large')->assertSee('smaller file');
    }
}
