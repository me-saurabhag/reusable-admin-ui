<?php

namespace Tests\Feature;

use Tests\TestCase;

class ComponentRenderingTest extends TestCase
{
    public function test_button_renders_variant_and_accessible_state(): void
    {
        $this->blade('<x-admin-ui::button variant="primary" disabled>Save changes</x-admin-ui::button>')
            ->assertSee('rai-btn--primary')
            ->assertSee('Save changes')
            ->assertSee('disabled', false);
    }

    public function test_form_components_render_their_expected_contracts(): void
    {
        $this->blade(<<<'BLADE'
            <x-admin-ui::input name="email" label="Email" />
            <x-admin-ui::date-picker name="published_at" label="Published at" />
            <x-admin-ui::pin-input name="transaction_pin" label="Transaction PIN" />
            BLADE)
            ->assertSee('name="email"', false)
            ->assertSee('data-rai-date-picker', false)
            ->assertSee('name="published_at"', false)
            ->assertSee('data-rai-pin-input', false)
            ->assertSee('name="transaction_pin"', false)
            ->assertSee('data-pin-value', false);
    }

    public function test_dropdown_trigger_and_menu_render_the_javascript_contract(): void
    {
        $this->blade(<<<'BLADE'
            <x-admin-ui::dropdown>
                <x-slot:trigger>
                    <button type="button" data-rai-dropdown-toggle>Actions</button>
                </x-slot:trigger>
                <x-admin-ui::dropdown-item href="/edit">Edit</x-admin-ui::dropdown-item>
            </x-admin-ui::dropdown>
            BLADE)
            ->assertSee('data-rai-dropdown', false)
            ->assertSee('data-rai-dropdown-toggle', false)
            ->assertSee('data-rai-dropdown-menu', false)
            ->assertSee('role="menuitem"', false)
            ->assertSee('Edit');
    }

    public function test_accordion_renders_trigger_and_panel_relationships(): void
    {
        $this->blade(<<<'BLADE'
            <x-admin-ui::accordion mode="single">
                <x-admin-ui::accordion-item title="Account details" open>
                    Account content
                </x-admin-ui::accordion-item>
            </x-admin-ui::accordion>
            BLADE)
            ->assertSee('data-rai-accordion', false)
            ->assertSee('data-rai-accordion-trigger', false)
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('data-rai-accordion-panel', false)
            ->assertSee('Account content');
    }

    public function test_offcanvas_renders_bootstrap_and_package_hooks(): void
    {
        $this->blade(<<<'BLADE'
            <x-admin-ui::offcanvas id="test-details" title="Details">
                Form content
            </x-admin-ui::offcanvas>
            BLADE)
            ->assertSee('id="test-details"', false)
            ->assertSee('data-rai-offcanvas', false)
            ->assertSee('data-bs-dismiss="offcanvas"', false)
            ->assertSee('data-rai-offcanvas-form', false)
            ->assertSee('data-rai-offcanvas-submit', false)
            ->assertSee('Form content');
    }

    public function test_upload_and_identity_components_render_their_hooks(): void
    {
        $this->blade(<<<'BLADE'
            <x-admin-ui::image-upload-card name="cover" label="Cover image" />
            <x-admin-ui::profile-photo-upload name="avatar" label="Profile photo" />
            <x-admin-ui::document-upload-card name="document" label="Document" />
            <x-admin-ui::id-card title="Identity card" />
            BLADE)
            ->assertSee('data-rai-image-upload', false)
            ->assertSee('data-rai-profile-photo', false)
            ->assertSee('data-rai-document-upload', false)
            ->assertSee('data-rai-id-card', false);
    }
}
