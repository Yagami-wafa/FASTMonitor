<?php

namespace Tests\Feature;

use App\Enums\ContentType;
use App\Enums\WorkflowStatus;
use App\Models\ActivityLog;
use App\Models\ContentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    public function test_pic_can_only_see_their_own_tasks(): void
    {
        $pic = User::factory()->create(['name' => 'Noval']);
        $this->item(['pic' => 'Noval']);
        $this->item(['pic' => 'Rafi']);

        $this->actingAs($pic)
            ->get(route('tasks.mine'))
            ->assertOk()
            ->assertSee('Noval')
            ->assertDontSee('Rafi');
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

    public function test_pic_cannot_change_status_of_another_pics_task(): void
    {
        $pic = User::factory()->create(['name' => 'Noval']);
        $item = $this->item(['pic' => 'Rafi']);

        $this->actingAs($pic)
            ->post(route('items.status', $item), ['column' => 'design_status', 'status' => 'SUDAH'])
            ->assertForbidden();
    }

    public function test_pic_cannot_open_schedule_editor(): void
    {
        $pic = User::factory()->create(['name' => 'Noval']);
        $item = $this->item(['pic' => 'Noval']);

        $this->actingAs($pic)->get(route('schedule.edit', ['artikel', $item]))->assertForbidden();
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
        \App\Models\Keyword::factory()->create(['bank' => 'RN001', 'keyword' => 'pajak progresif']);

        $this->actingAs($admin)
            ->postJson(route('keywords.prompt'), ['theme' => 'Perpajakan', 'bank' => 'RN001', 'type' => 'artikel'])
            ->assertOk()
            ->assertJsonPath('keywords.0', 'pajak progresif');
    }

    public function test_reminder_command_sends_only_for_incomplete_items(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $pic = User::factory()->create(['name' => 'Noval']);
        $this->item(['pic' => 'Noval', 'scheduled_date' => today()]);
        ContentItem::factory()->ofType(ContentType::Artikel)->done()->create(['pic' => 'Noval', 'scheduled_date' => today()]);

        $this->artisan('monitor:remind', ['--stage' => 'today'])->assertSuccessful();

        \Illuminate\Support\Facades\Notification::assertSentTo($pic, \App\Notifications\TaskReminder::class, 1);
    }
}