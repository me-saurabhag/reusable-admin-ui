<?php

namespace Tests\Feature;

use Tests\TestCase;

class AssetPublishingTest extends TestCase
{
    public function test_admin_ui_assets_can_be_published_to_the_host_application(): void
    {
        $this->artisan('vendor:publish', [
            '--tag' => 'admin-ui-assets',
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertFileExists(resource_path('css/vendor/admin-ui/admin-ui.css'));
        $this->assertFileExists(resource_path('js/vendor/admin-ui/admin-ui.js'));
        $this->assertFileExists(public_path('vendor/admin-ui/icons.svg'));
    }
}
