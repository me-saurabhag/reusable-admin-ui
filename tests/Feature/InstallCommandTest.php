<?php

namespace Tests\Feature;

use Tests\TestCase;

class InstallCommandTest extends TestCase
{
    private function prepareHostEntries(string $viteConfig): void
    {
        foreach ([resource_path('css'), resource_path('js'), base_path()] as $directory) {
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
        }

        file_put_contents(resource_path('css/app.css'), "@import 'tailwindcss';\n");
        file_put_contents(resource_path('js/app.js'), "console.log('host app');\n");
        file_put_contents(base_path('vite.config.js'), $viteConfig);
    }

    public function test_installer_adds_required_entries_to_a_supported_vite_input_array(): void
    {
        $viteConfig = <<<'JS'
            import { defineConfig } from 'vite';
            import laravel from 'laravel-vite-plugin';

            export default defineConfig({
                plugins: [
                    laravel({
                        input: [
                            'resources/css/app.css',
                            'resources/js/app.js',
                        ],
                        refresh: true,
                    }),
                ],
            });
            JS;

        $this->prepareHostEntries($viteConfig);

        $this->artisan('admin-ui:install')->assertExitCode(0);

        $updated = file_get_contents(base_path('vite.config.js'));

        foreach ([
            'resources/css/pages/auth/login.css',
            'resources/js/pages/LoginPage.js',
            'resources/css/pages/auth/register.css',
            'resources/js/pages/RegisterPage.js',
            'resources/css/pages/auth/forgot-password.css',
            'resources/js/pages/ForgotPasswordPage.js',
        ] as $entry) {
            $this->assertStringContainsString($entry, $updated);
        }

        $this->assertStringContainsString('refresh: true', $updated);
        $this->assertStringContainsString("console.log('host app')", file_get_contents(resource_path('js/app.js')));
    }

    public function test_installer_does_not_modify_an_unsupported_dynamic_vite_input(): void
    {
        $viteConfig = <<<'JS'
            import { defineConfig } from 'vite';

            export default defineConfig({
                plugins: [
                    laravel({
                        input: [
                            'resources/css/app.css',
                            'resources/js/app.js',
                            ...(process.env.EXTRA_ASSETS || []),
                        ],
                        refresh: true,
                    }),
                ],
            });
            JS;

        $this->prepareHostEntries($viteConfig);

        $this->artisan('admin-ui:install')->assertExitCode(0);

        $this->assertSame($viteConfig, file_get_contents(base_path('vite.config.js')));
    }
}
