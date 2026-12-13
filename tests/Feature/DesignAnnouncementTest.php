<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_shows_the_default_announcement_when_none_saved(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="strip"', false)
            ->assertSee('Free shipping on orders above ₹5,000');
    }

    public function test_admin_can_save_announcement_and_storefront_renders_it(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.design.update'), [
            'type'                  => 'announcement',
            'announcement_enabled'  => '1',
            'announcement_messages' => "  Diwali sale is live  \r\n\r\nFree gift wrap <b>today</b>\n",
            'announcement_link'     => '/collection',
        ])->assertRedirect(route('admin.design.index'));

        $saved = Setting::get('announcement_settings');
        $this->assertTrue($saved['enabled']);
        $this->assertSame(['Diwali sale is live', 'Free gift wrap <b>today</b>'], $saved['messages']);
        $this->assertSame('/collection', $saved['link']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Diwali sale is live')
            ->assertSee('Free gift wrap &lt;b&gt;today&lt;/b&gt;', false)
            ->assertDontSee('Free gift wrap <b>today</b>', false)
            ->assertSee('href="/collection"', false)
            ->assertDontSee('Free shipping on orders above');

        $this->actingAs($admin)->get(route('admin.design.index'))
            ->assertOk()
            ->assertSee('Announcement Bar')
            ->assertSee('Diwali sale is live');
    }

    public function test_disabling_the_announcement_hides_the_strip(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.design.update'), [
            'type'                  => 'announcement',
            'announcement_messages' => 'Hidden message',
        ])->assertRedirect(route('admin.design.index'));

        $this->assertFalse(Setting::get('announcement_settings')['enabled']);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="strip"', false)
            ->assertDontSee('Hidden message');
    }

    public function test_ajax_save_returns_json(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.design.update'), [
            'type'                  => 'announcement',
            'announcement_enabled'  => '1',
            'announcement_messages' => 'Hello',
        ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_javascript_link_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.design.update'), [
            'type'                  => 'announcement',
            'announcement_enabled'  => '1',
            'announcement_messages' => 'Hello',
            'announcement_link'     => 'javascript:alert(1)',
        ])->assertSessionHasErrors('announcement_link');

        $this->assertNull(Setting::get('announcement_settings'));
    }
}
