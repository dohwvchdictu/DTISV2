<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginPage;
use App\Services\ApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

/** HRIS login, refresh and logout, with the API faked. No database needed. */
class HrisAuthTest extends TestCase
{
    private const EMPLOYEE = ['id' => 271, 'employeeId' => 'T-1', 'office' => ['id' => 3]];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            // A cached config ignores phpunit.xml; never write the fake
            // directory into the real cache.
            'cache.default' => 'array',
            'session.driver' => 'array',
            'services.api.base_url' => 'https://hris.test/api/',
            'services.api.client_id' => 'dtis',
            'session.revalidate_minutes' => 15,
            'session.absolute_lifetime' => 720,
        ]);
        Http::preventStrayRequests();

        Route::middleware(['web', 'jwt.auth'])->get('/_probe', fn () => 'ok');
    }

    /** A signed-in session that is due for its periodic re-check. */
    private function signedIn(?string $cookie = 'refresh-1'): array
    {
        return array_filter([
            'jwt_token' => 'access',
            'user' => self::EMPLOYEE,
            'token_created_at' => time(),
            'revalidated_at' => time() - 3600,
            ApiService::REFRESH_COOKIE_KEY => $cookie ? Crypt::encryptString($cookie) : null,
        ]);
    }

    private function directory(array $employee = self::EMPLOYEE): array
    {
        return ['*/auth/get-all-employees' => Http::response(['employeesList' => [$employee]])];
    }

    private function sentTo(string $path): callable
    {
        return fn (Request $request) => $request->url() === 'https://hris.test/api/' . $path
            && $request->hasHeader('X-HRIS-Client', 'dtis');
    }

    public function test_login_sends_the_client_header_and_keeps_the_refresh_cookie(): void
    {
        Http::fake(['*/auth/login' => Http::response(
            ['token' => 'access', 'employee' => self::EMPLOYEE],
            200,
            ['Set-Cookie' => 'hrisRefreshToken_dtis=refresh-1; Path=/api/auth; Max-Age=604800; Secure; HttpOnly'],
        )]);

        Livewire::test(LoginPage::class)
            ->set('email', 'someone@example.gov')
            ->set('password', 'secret-password')
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));

        $this->assertSame('refresh-1', app(ApiService::class)->sessionRefreshCookie());
        $this->assertNotSame('refresh-1', session(ApiService::REFRESH_COOKIE_KEY));
        Http::assertSent($this->sentTo('auth/login'));
    }

    public function test_rejected_refresh_token_signs_the_user_out_without_calling_logout(): void
    {
        Http::fake(['*/auth/refresh' => Http::response(['statusCode' => 401], 401)]);

        $this->withSession($this->signedIn())->get('/_probe')
            ->assertRedirect(route('login'))
            ->assertSessionMissing('jwt_token');

        Http::assertSent(fn (Request $request) => $request->hasHeader('Cookie', 'hrisRefreshToken_dtis=refresh-1'));
        Http::assertSentCount(1);
    }

    public function test_hris_errors_keep_the_user_signed_in(): void
    {
        Http::fake(['*/auth/refresh' => Http::response([], 500)] + $this->directory());

        $this->withSession($this->signedIn())->get('/_probe')->assertOk();
    }

    public function test_directory_is_still_checked_after_a_successful_refresh(): void
    {
        Http::fake(['*/auth/refresh' => Http::response(['token' => 'new'])]
            + $this->directory(['office' => ['id' => 9]] + self::EMPLOYEE));

        $this->withSession($this->signedIn())->get('/_probe')->assertOk();

        $this->assertSame(9, session('user')['office']['id']);
        $this->assertSame('refresh-1', app(ApiService::class)->sessionRefreshCookie());
    }

    public function test_session_without_a_refresh_cookie_is_not_signed_out(): void
    {
        Http::fake($this->directory());

        $this->withSession($this->signedIn(null))->get('/_probe')->assertOk();

        Http::assertNotSent($this->sentTo('auth/refresh'));
    }

    public function test_logout_revokes_the_token_at_hris(): void
    {
        Http::fake(['*/auth/logout' => Http::response([])]);

        $this->withSession(['revalidated_at' => time()] + $this->signedIn())
            ->post('/logout')
            ->assertRedirect(route('login'))
            ->assertSessionMissing('jwt_token');

        Http::assertSent($this->sentTo('auth/logout'));
    }

    public function test_logout_works_when_hris_is_unreachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));

        $this->withSession(['revalidated_at' => time()] + $this->signedIn())
            ->post('/logout')
            ->assertRedirect(route('login'))
            ->assertSessionMissing('jwt_token');
    }
}
