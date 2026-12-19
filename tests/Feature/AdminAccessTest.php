<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    // Cukup login, tidak harus admin.
    private const OWN_ACCOUNT = ['api/admin/profile', 'api/admin/logout'];

    public function test_every_admin_endpoint_rejects_requests_without_a_token(): void
    {
        foreach ($this->adminRoutes() as [$method, $uri]) {
            $this->call($method, $uri)->assertStatus(401);
        }
    }

    public function test_every_admin_endpoint_rejects_members(): void
    {
        Sanctum::actingAs(new User(['role' => 'member']));

        foreach ($this->adminRoutes() as [$method, $uri]) {
            if (! in_array($uri, self::OWN_ACCOUNT)) {
                $this->call($method, $uri)->assertStatus(403);
            }
        }
    }

    public function test_admins_are_let_through(): void
    {
        Sanctum::actingAs(new User(['role' => 'admin']));

        $this->getJson('/api/admin/status')->assertOk();
    }

    public function test_member_quiz_history_needs_a_token(): void
    {
        $this->getJson('/api/member/hasil-tes')->assertUnauthorized();
    }

    private function adminRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/admin')) {
                $routes[] = [$route->methods()[0], preg_replace('/\{\w+\}/', '1', $route->uri())];
            }
        }

        $this->assertGreaterThan(40, count($routes));

        return $routes;
    }
}
