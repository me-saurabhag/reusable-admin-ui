<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServiceProviderIntegrationTest extends TestCase
{
    public function test_package_auth_routes_are_registered_with_expected_names(): void
    {
        $routes = Route::getRoutes();

        $this->assertNotNull($routes->getByName('admin-ui.login'));
        $this->assertNotNull($routes->getByName('admin-ui.register'));
        $this->assertNotNull($routes->getByName('admin-ui.forgot-password'));

        $this->assertSame('login', $routes->getByName('admin-ui.login')->uri());
        $this->assertSame('register', $routes->getByName('admin-ui.register')->uri());
        $this->assertSame('forgot-password', $routes->getByName('admin-ui.forgot-password')->uri());
    }

    public function test_package_configuration_and_namespaced_views_are_loaded(): void
    {
        $this->assertSame('light', config('admin-ui.theme.default'));
        $this->assertSame('classic', config('admin-ui.layout.sidebar'));
        $this->assertSame('v1', config('admin-ui.auth.login'));

        $this->assertTrue(view()->exists('admin-ui::components.button'));
        $this->assertTrue(view()->exists('admin-ui::components.layout'));
        $this->assertTrue(view()->exists('admin-ui::auth.login.v1'));
    }

    public function test_guest_auth_pages_render_successfully(): void
    {
        $this->withoutVite();

        $this->get('/login')->assertOk()->assertSee('Sign In');
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
    }
}
