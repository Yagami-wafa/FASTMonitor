<?php

namespace Tests\Feature;

use App\Enums\ContentType;
use App\Enums\Role;
use App\Enums\WorkflowStatus;
use App\Models\ActivityLog;
use App\Models\ContentItem;
use App\Models\Keyword;
use App\Models\User;
use App\Notifications\TaskReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MonitorTest extends TestCase
{
    use RefreshDatabase;

    private function item(array $attributes = []): ContentItem
    {
        return ContentItem::factory()->ofType(ContentType::Artikel)->create($attributes);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_pic_sees_the_whole_stream_they_own(): void
    {
        $pic = User::factory()->role(Role::PicArtikel)->create(['name' => 'Dewi']);
        $this->item(['title' => 'Artikel Noval', 'pic' => 'Noval', 'scheduled_date' => today()]);
        ContentItem::factory()->ofType(ContentType::Video)->create(['title' => 'Video Sari', 'pic' => 'Sari', 'scheduled_date' => today()]);

        $this->actingAs($pic)
            ->get(route('tasks.mine'))
            ->assertOk()
            ->assertSee('Artikel Noval')
            ->assertDontSee('Video Sari');
    }

    public function test_status_change_is_logged_and_completes_item(): void
    {
        $leader = User::factory()->leader()->create(['name' => 'Keyla']);
        $item = $this->item(['pic' => 'Noval']);

        foreach (array_keys(ContentType::Artikel->statusColumns()) as $column) {
            $this->actingAs($leader)
                ->post(route('items.status', $item), ['column' => $column, 'status' => WorkflowStatus::Sudah->value])
                ->assertRedirect();
        }

        $item->refresh();

        $this->assertTrue($item->isComplete());
        $this->assertNotNull($item->completed_at);
        $this->assertSame(2, ActivityLog::query()->where('action', 'status_change')->count());
        $this->assertDatabaseHas('activity_logs', [
            'user_name' => 'Keyla',
            'old_value' => 'BELUM BUAT',
            'new_value' => 'SUDAH',
        ]);
    }

    public function test_pic_cannot_change_status_of_a_type_their_role_does_not_own(): void
    {
        $videoPic = User::factory()->role(Role::PicVideo)->create(['name' => 'Sari']);
        $item = $this->item(['pic' => 'Noval']);

        $this->actingAs($videoPic)
            ->post(route('items.status', $item), ['column' => 'design_status', 'status' => 'SUDAH'])
            ->assertForbidden();
    }

    public function test_pic_owns_every_row_of_their_stream(): void
    {
        $artikelPic = User::factory()->role(Role::PicArtikel)->create(['name' => 'Dewi']);
        $item = $this->item(['pic' => 'Noval']);

        $this->actingAs($artikelPic)
            ->post(route('items.status', $item), ['column' => 'design_status', 'status' => 'SUDAH'])
            ->assertRedirect();

        $this->assertSame('SUDAH', $item->refresh()->design_status);
    }

    public function test_pic_cannot_open_the_editor_of_another_stream(): void
    {
        $videoPic = User::factory()->role(Role::PicVideo)->create(['name' => 'Sari']);
        $item = $this->item(['pic' => 'Noval']);

        $this->actingAs($videoPic)->get(route('schedule.edit', ['artikel', $item]))->assertForbidden();
    }

    public function test_pic_can_edit_their_own_stream_schedule(): void
    {
        $artikelPic = User::factory()->role(Role::PicArtikel)->create(['name' => 'Dewi']);
        $item = $this->item(['pic' => 'Noval']);

        $this->actingAs($artikelPic)->get(route('schedule.edit', ['artikel', $item]))->assertOk();
        $this->actingAs($artikelPic)->get(route('schedule.index', 'artikel'))->assertOk();
        $this->actingAs($artikelPic)->get(route('schedule.index', 'video'))->assertForbidden();
    }

    public function test_pic_only_sees_their_own_content_streams(): void
    {
        $videoPic = User::factory()->role(Role::PicVideo)->create(['name' => 'Sari']);
        ContentItem::factory()->ofType(ContentType::Video)->create(['title' => 'Video Sari']);
        $this->item(['title' => 'Artikel Dewi']);

        $this->actingAs($videoPic)
            ->get(route('tasks.mine'))
            ->assertOk()
            ->assertSee('Video Sari')
            ->assertDontSee('Artikel Dewi');
    }

    public function test_admin_reaches_every_stream(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin']);

        foreach (ContentType::cases() as $type) {
            $this->actingAs($admin)->get(route('schedule.index', $type->value))->assertOk();
            $this->actingAs($admin)->get(route('schedule.create', $type->value))->assertOk();
        }
    }

    public function test_video_code_is_generated_sequentially(): void
    {
        $first = ContentItem::factory()->ofType(ContentType::Video)->create();
        $second = ContentItem::factory()->ofType(ContentType::Video)->create();

        $this->assertSame('VD0001', $first->code);
        $this->assertSame('VD0002', $second->code);
    }

    public function test_item_past_deadline_is_flagged_overdue(): void
    {
        Carbon::setTestNow('2026-03-10 19:00:00');

        $item = $this->item(['scheduled_date' => '2026-03-10']);

        $this->assertTrue($item->isOverdue());
        $this->assertSame('overdue', $item->alertLevel());

        $item->update(['design_status' => 'SUDAH', 'upload_status' => 'SUDAH']);

        $this->assertSame('done', $item->refresh()->alertLevel());
    }

    public function test_leader_sees_every_pic_on_dashboard(): void
    {
        $leader = User::factory()->leader()->create(['name' => 'Keyla']);
        $this->item(['pic' => 'Noval', 'scheduled_date' => today()]);
        $this->item(['pic' => 'Rafi', 'scheduled_date' => today()]);

        $this->actingAs($leader)->get(route('dashboard'))->assertOk()->assertSee('Noval')->assertSee('Rafi');
    }

    public function test_calendar_and_reports_render(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin']);
        $this->item(['pic' => 'Noval', 'scheduled_date' => today()]);

        $this->actingAs($admin)->get(route('calendar'))->assertOk();
        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
        $this->actingAs($admin)->get(route('audit.index'))->assertOk();
        $this->actingAs($admin)->get(route('reports.export'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_prompt_generator_uses_bank_keywords(): void
    {
        $admin = User::factory()->admin()->create();
        Keyword::factory()->create(['bank' => 'RN001', 'keyword' => 'pajak progresif']);

        $this->actingAs($admin)
            ->postJson(route('keywords.prompt'), ['theme' => 'Perpajakan', 'bank' => 'RN001', 'type' => 'artikel'])
            ->assertOk()
            ->assertJsonPath('keywords.0', 'pajak progresif');
    }

    public function test_reminder_command_sends_only_for_incomplete_items(): void
    {
        Notification::fake();

        $pic = User::factory()->create(['name' => 'Noval']);
        $this->item(['pic' => 'Noval', 'scheduled_date' => today()]);
        ContentItem::factory()->ofType(ContentType::Artikel)->done()->create(['pic' => 'Noval', 'scheduled_date' => today()]);

        $this->artisan('monitor:remind', ['--stage' => 'today'])->assertSuccessful();

        Notification::assertSentTo($pic, TaskReminder::class, 1);
    }
}
