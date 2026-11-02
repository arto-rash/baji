<?php

namespace Tests\Feature;

use App\Events\ConversationUpdated;
use App\Models\Article;
use App\Models\Chapter;
use App\Models\Consultant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Filament\Actions\Testing\TestAction;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class BajiTest extends TestCase
{
    use RefreshDatabase;

    private function tr(string $text): array
    {
        return ['az' => "$text az", 'ru' => "$text ru", 'en' => "$text en"];
    }

    private function chapter(string $slug, string $audience = 'all'): Chapter
    {
        return Chapter::create(['slug' => $slug, 'position' => 1, 'audience' => $audience, 'title' => $this->tr('t'), 'intro' => $this->tr('i')]);
    }

    private function article(Chapter $chapter, string $slug, string $tier = 'free', string $text = 'body'): Article
    {
        return Article::create([
            'chapter_id' => $chapter->id, 'slug' => $slug, 'position' => 1, 'tier' => $tier,
            'title' => $this->tr($slug), 'summary' => $this->tr($text), 'body' => $this->tr('b'),
            'see_doctor' => $this->tr('d'),
        ]);
    }

    private function consultant(string $kind = 'advisor'): Consultant
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'consultant'])->save();

        return Consultant::create(['user_id' => $user->id, 'name' => 'C', 'kind' => $kind, 'bio' => $this->tr('b'), 'languages' => ['az']]);
    }

    private function member(string $plan = 'free', string $age = 'adult'): User
    {
        $user = User::factory()->create(['age_group' => $age]);
        $user->forceFill(['plan' => $plan])->save();

        return $user;
    }

    public function test_register_then_read_me_with_token(): void
    {
        $token = $this->postJson('/api/auth/register', [
            'nickname' => 'Aysu', 'email' => 'A@x.az', 'password' => 'secret123',
            'age_group' => '14_17', 'reader' => 'self', 'locale' => 'az', 'accept_terms' => 'on',
        ])->assertCreated()->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()
            ->assertJsonPath('user.plan', 'free')->assertJsonPath('user.chats_left', 1);
    }

    public function test_register_cannot_set_plan_or_role(): void
    {
        $this->postJson('/api/auth/register', [
            'nickname' => 'Aysu', 'email' => 'a@x.az', 'password' => 'secret123', 'age_group' => 'adult',
            'reader' => 'self', 'locale' => 'az', 'plan' => 'pro', 'role' => 'consultant', 'accept_terms' => 'on',
        ])->assertCreated()->assertJsonPath('user.plan', 'free')->assertJsonPath('user.role', 'member');
    }

    public function test_plus_article_is_paywalled_on_free_and_readable_on_plus(): void
    {
        $article = $this->article($this->chapter('c'), 'deep', 'plus');

        $this->getJson("/api/articles/$article->slug")->assertOk()
            ->assertJsonPath('data.paywalled', true)->assertJsonPath('data.body', null);

        Sanctum::actingAs($this->member('plus'));
        $this->getJson("/api/articles/$article->slug")->assertJsonPath('data.paywalled', false)
            ->assertJsonPath('data.body', 'b az');
    }

    public function test_every_chapter_is_open_to_every_age(): void
    {
        $article = $this->article($this->chapter('adult', 'adult'), 'adult-one', 'free', 'aybasi kontrasepsiya');

        $this->getJson("/api/articles/$article->slug")->assertOk()->assertJsonPath('data.body', 'b az');

        Sanctum::actingAs($this->member('free', 'under_14'));
        $this->getJson('/api/chapters')->assertJsonCount(1, 'data');
        $this->getJson('/api/chapters/adult')->assertJsonCount(1, 'data.articles');
        $this->getJson("/api/articles/$article->slug")->assertOk();
    }

    public function test_search_ignores_azerbaijani_letters(): void
    {
        $this->article($this->chapter('a'), 'cramps', 'free', 'aybasi sancilari');

        $this->getJson('/api/search?q='.urlencode('AYBAŞI'))->assertJsonCount(1, 'data');
    }

    public function test_free_plan_gets_one_chat_a_month_and_no_gynecologist(): void
    {
        $advisor = $this->consultant();
        $gyn = $this->consultant('gynecologist');
        Sanctum::actingAs($this->member());
        $body = ['subject' => 'Question', 'body' => 'My question'];

        $this->postJson('/api/conversations', $body + ['consultant_id' => $gyn->id])
            ->assertStatus(402)->assertJsonPath('message', 'gynecologist_needs_pro');
        $this->postJson('/api/conversations', $body + ['consultant_id' => $advisor->id])->assertCreated()->assertJsonPath('data.status', 'waiting');
        $this->postJson('/api/conversations', $body + ['consultant_id' => $advisor->id])
            ->assertStatus(402)->assertJsonPath('message', 'chat_limit_reached');
    }

    public function test_pro_reaches_gynecologist_and_consultant_replies_without_seeing_email(): void
    {
        $gyn = $this->consultant('gynecologist');
        $member = $this->member('pro');
        Sanctum::actingAs($member);
        $id = $this->postJson('/api/conversations', ['consultant_id' => $gyn->id, 'subject' => 'Question', 'body' => 'Hello there'])
            ->assertCreated()->json('data.id');

        Sanctum::actingAs($gyn->user);
        $response = $this->postJson("/api/conversations/$id/messages", ['body' => 'Hi'])->assertCreated()
            ->assertJsonPath('data.status', 'answered')->assertJsonCount(2, 'data.messages');
        $this->assertStringNotContainsString($member->email, $response->getContent());
    }

    public function test_conversations_are_private(): void
    {
        $advisor = $this->consultant();
        Sanctum::actingAs($this->member('pro'));
        $id = $this->postJson('/api/conversations', ['consultant_id' => $advisor->id, 'subject' => 'Question', 'body' => 'Hello there'])->json('data.id');

        Sanctum::actingAs($this->member('pro'));
        $this->getJson("/api/conversations/$id")->assertNotFound();
        $this->postJson("/api/conversations/$id/messages", ['body' => 'x'])->assertNotFound();

        Sanctum::actingAs($this->consultant()->user);
        $this->getJson("/api/conversations/$id")->assertNotFound();
    }

    public function test_order_totals_follow_the_plan(): void
    {
        Product::create(['slug' => 'p', 'category' => 'period', 'art' => 'pad', 'name' => $this->tr('n'), 'description' => $this->tr('d'), 'price' => 1000]);
        $payload = ['zone' => 'regions', 'items' => [['slug' => 'p', 'quantity' => 2]], 'recipient' => 'Ana', 'phone' => '+994 50 000 00 00', 'address' => 'Gəncə, küçə 1'];

        Sanctum::actingAs($this->member('free'));
        $this->postJson('/api/orders', $payload)->assertCreated()->assertJsonPath('data.total', 2600)->assertJsonPath('data.status', 'placed');

        Sanctum::actingAs($this->member('plus'));
        $this->postJson('/api/orders', $payload)->assertJsonPath('data.discount', 100)->assertJsonPath('data.total', 2500);

        Sanctum::actingAs($this->member('pro'));
        $this->postJson('/api/orders', $payload)->assertJsonPath('data.delivery', 0)->assertJsonPath('data.total', 1800);
    }

    public function test_price_comes_from_server_not_client(): void
    {
        Product::create(['slug' => 'p', 'category' => 'period', 'art' => 'pad', 'name' => $this->tr('n'), 'description' => $this->tr('d'), 'price' => 1000]);

        $this->postJson('/api/orders/quote', ['zone' => 'baku', 'items' => [['slug' => 'p', 'quantity' => 1, 'price' => 1]]])
            ->assertJsonPath('data.subtotal', 1000);
    }

    public function test_demo_login_is_off_by_default_and_only_for_demo_accounts(): void
    {
        $real = $this->member();
        $this->postJson('/api/auth/demo', ['email' => 'aysu@baji.demo'])->assertNotFound();

        config(['baji.demo_logins' => true]);
        $this->postJson('/api/auth/demo', ['email' => $real->email])->assertUnprocessable();
        $this->postJson('/api/auth/demo', ['email' => 'nobody@baji.demo'])->assertNotFound();
    }

    public function test_demo_accounts_list_shows_translated_plan_names(): void
    {
        config(['baji.demo_logins' => true]);
        User::factory()->create(['email' => 'aysu@baji.demo', 'nickname' => 'Aysu']);

        $this->getJson('/api/auth/demo?lang=az')->assertOk()
            ->assertJsonPath('data.0.nickname', 'Aysu')->assertJsonPath('data.0.plan', 'Pulsuz');
    }

    public function test_demo_member_starts_clean(): void
    {
        config(['baji.demo_logins' => true]);
        $advisor = $this->consultant();
        $user = User::factory()->create(['email' => 'aysu@baji.demo']);
        $user->forceFill(['plan' => 'pro'])->save();
        $user->conversations()->create(['consultant_id' => $advisor->id, 'subject' => 'Old']);

        $this->postJson('/api/auth/demo', ['email' => 'aysu@baji.demo'])->assertOk()
            ->assertJsonPath('user.plan', 'free')->assertJsonPath('user.chats_left', 1);
    }

    public function test_register_requires_accepting_terms_and_records_when(): void
    {
        $body = ['nickname' => 'Aysu', 'email' => 'a@x.az', 'password' => 'secret123', 'age_group' => 'adult', 'reader' => 'self', 'locale' => 'az'];

        $this->postJson('/api/auth/register', $body)->assertUnprocessable();
        $this->postJson('/api/auth/register', $body + ['accept_terms' => 'on'])->assertCreated();
        $this->assertNotNull(User::where('email', 'a@x.az')->value('terms_accepted_at'));
    }

    public function test_delete_account_removes_chats_and_orders_but_not_demo_or_consultants(): void
    {
        $advisor = $this->consultant();
        $user = $this->member();
        $chat = $user->conversations()->create(['consultant_id' => $advisor->id, 'subject' => 'Q']);
        $chat->messages()->create(['sender_id' => $user->id, 'body' => 'private']);
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/me')->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('messages', ['body' => 'private']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        Sanctum::actingAs($advisor->user);
        $this->deleteJson('/api/me')->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['email' => 'aysu@baji.demo']));
        $this->deleteJson('/api/me')->assertForbidden();
    }

    public function test_admin_changes_reach_the_app(): void
    {
        \App\Models\Plan::where('key', 'plus')->update(['price' => 700]);
        \App\Models\Setting::whereKey('delivery_baku')->update(['value' => 100]);
        Product::create(['slug' => 'p', 'category' => 'period', 'art' => 'pad', 'name' => $this->tr('n'), 'description' => $this->tr('d'), 'price' => 1000]);

        $this->getJson('/api/plans?lang=en')->assertJsonPath('data.1.price', 700)->assertJsonPath('data.1.name', 'Plus');
        $this->postJson('/api/orders/quote', ['zone' => 'baku', 'items' => [['slug' => 'p', 'quantity' => 1]]])->assertJsonPath('data.delivery', 100);
    }

    public function test_deleting_a_plan_moves_members_to_free(): void
    {
        $user = $this->member('plus');
        \App\Models\Plan::where('key', 'plus')->first()->delete();

        $this->assertSame('free', $user->fresh()->plan);
    }

    public function test_deleting_a_product_keeps_old_orders(): void
    {
        $product = Product::create(['slug' => 'p', 'category' => 'period', 'art' => 'pad', 'name' => $this->tr('n'), 'description' => $this->tr('d'), 'price' => 1000]);
        $user = $this->member();
        Sanctum::actingAs($user);
        $this->postJson('/api/orders', ['zone' => 'baku', 'items' => [['slug' => 'p', 'quantity' => 1]], 'recipient' => 'Ana', 'phone' => '+994 50 000 00 00', 'address' => 'Bakı, küçə 1'])->assertCreated();

        $product->delete();

        $this->getJson('/api/orders')->assertOk()->assertJsonPath('data.0.items.0.name', 'n az');
    }

    public function test_only_admins_reach_the_panel(): void
    {
        $this->actingAs($this->member())->get('/admin')->assertForbidden();

        $admin = $this->member();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_every_admin_section_opens(): void
    {
        $this->seed(\Database\Seeders\SiteSeeder::class);
        $admin = $this->member();
        $admin->forceFill(['role' => 'admin'])->save();

        foreach (['chapters', 'articles', 'myths', 'products', 'categories', 'orders', 'users', 'consultants', 'conversations', 'plans', 'settings', 'help-lines', 'clinics', 'pages', 'ui-strings'] as $section) {
            $this->actingAs($admin)->get("/admin/$section")->assertOk();
        }
    }

    private function admin(): User
    {
        $admin = $this->member();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);

        return $admin;
    }

    public function test_admin_can_add_edit_and_delete_through_the_panel(): void
    {
        $this->admin();
        $tr = fn (string $v) => ['az' => $v, 'ru' => $v, 'en' => $v];

        Livewire::test(\App\Filament\Resources\Clinics\Pages\ManageClinics::class)
            ->callAction('create', ['name' => 'New clinic', 'city' => 'Bakı', 'area' => $tr('A'), 'focus' => $tr('F')])
            ->assertHasNoActionErrors();
        $clinic = \App\Models\Clinic::where('name', 'New clinic')->firstOrFail();
        $this->assertSame('F', $clinic->focus['ru']);

        Livewire::test(\App\Filament\Resources\Clinics\Pages\ManageClinics::class)
            ->callAction(TestAction::make('edit')->table($clinic), ['city' => 'Gəncə'])
            ->assertHasNoActionErrors();
        $this->assertSame('Gəncə', $clinic->fresh()->city);

        Livewire::test(\App\Filament\Resources\Clinics\Pages\ManageClinics::class)
            ->callAction(TestAction::make('delete')->table($clinic));
        $this->assertModelMissing($clinic);
    }

    public function test_admin_article_edit_updates_search(): void
    {
        $this->admin();
        $article = $this->article($this->chapter('c'), 'a');

        Livewire::test(\App\Filament\Resources\Articles\Pages\ManageArticles::class)
            ->callAction(TestAction::make('edit')->table($article), ['body' => ['az' => 'yeni mətn', 'ru' => 'b', 'en' => 'b']])
            ->assertHasNoActionErrors();

        $this->getJson('/api/search?q=yeni')->assertJsonCount(1, 'data');
    }

    public function test_admin_can_change_a_plan_and_site_text(): void
    {
        $this->admin();
        $this->seed(\Database\Seeders\SiteSeeder::class);
        $plan = \App\Models\Plan::where('key', 'plus')->first();
        $text = \App\Models\UiString::where('key', 'home.h1')->first();

        $this->travel(2)->seconds();

        Livewire::test(\App\Filament\Resources\Plans\Pages\ManagePlans::class)
            ->callAction(TestAction::make('edit')->table($plan), ['price' => 600])
            ->assertHasNoActionErrors();
        Livewire::test(\App\Filament\Resources\UiStrings\Pages\ManageUiStrings::class)
            ->callAction(TestAction::make('edit')->table($text), ['az' => 'Yeni başlıq'])
            ->assertHasNoActionErrors();

        $this->assertSame(600, $plan->fresh()->price);
        $ui = $this->getJson('/api/ui')->json('data');
        $this->assertSame('Yeni başlıq', $ui['home.h1']['az']);
        $this->assertCount(1, $ui);
    }

    public function test_dashboard_shows_business_numbers(): void
    {
        $this->admin();
        $this->member('pro');

        Livewire::test(\App\Filament\Widgets\BusinessStats::class)
            ->assertSee('Paying members')->assertSee('14,00 ₼')->assertSee('1,40 ₼');
    }

    public function test_profile_settings(): void
    {
        Storage::fake('public');
        $user = $this->member();
        $user->update(['password' => 'oldpassword']);
        Sanctum::actingAs($user);

        $this->patchJson('/api/me', ['nickname' => 'Ay', 'email' => 'NEW@x.az', 'locale' => 'ru'])->assertOk()
            ->assertJsonPath('user.email', 'new@x.az')->assertJsonPath('user.locale', 'ru');

        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
        $path = $this->postJson('/api/me/avatar', ['image' => $png])->assertOk()->json('user.avatar');
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $path));

        $this->postJson('/api/me/avatar', ['image' => 'data:image/png;base64,'.base64_encode('<?php echo 1;')])->assertUnprocessable();

        $this->deleteJson('/api/me/avatar')->assertOk()->assertJsonPath('user.avatar', null);
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $path));
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $user = $this->member();
        $user->update(['password' => 'oldpassword']);
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->postJson('/api/me/password', ['current_password' => 'wrong', 'password' => 'newpassword'])->assertUnprocessable();
        $this->withToken($token)->postJson('/api/me/password', ['current_password' => 'oldpassword', 'password' => 'newpassword'])->assertOk();
        $this->assertTrue(Hash::check('newpassword', $user->fresh()->password));
    }

    public function test_shared_demo_accounts_keep_their_login(): void
    {
        Sanctum::actingAs(User::factory()->create(['email' => 'aysu@baji.demo']));

        $this->patchJson('/api/me', ['email' => 'x@y.az'])->assertForbidden();
        $this->postJson('/api/me/password', ['current_password' => 'password', 'password' => 'newpassword'])->assertForbidden();
    }

    public function test_tracker_predicts_from_the_average_cycle(): void
    {
        $user = $this->member();
        Sanctum::actingAs($user);
        $user->periodLogs()->create(['started_on' => '2026-08-01', 'ended_on' => '2026-08-05']);
        $user->periodLogs()->create(['started_on' => '2026-08-31', 'ended_on' => '2026-09-03']);
        $user->periodLogs()->create(['started_on' => '2026-10-01', 'ended_on' => '2026-10-06']);

        $this->getJson('/api/period-logs')->assertOk()
            ->assertJsonPath('data.stats.average_cycle', 31)->assertJsonPath('data.stats.average_length', 5)
            ->assertJsonPath('data.stats.estimated', false)
            ->assertJsonPath('data.stats.predicted.0.start', '2026-11-01')->assertJsonPath('data.stats.predicted.0.end', '2026-11-05');
    }

    public function test_tracker_is_free_starts_with_defaults_and_ignores_missed_months(): void
    {
        $user = $this->member('free', '14_17');
        Sanctum::actingAs($user);

        $this->getJson('/api/period-logs')->assertOk()->assertJsonPath('data.stats.predicted', []);

        $date = now()->subDays(100)->toDateString();
        $this->postJson('/api/period-logs', ['started_on' => $date])->assertCreated()
            ->assertJsonPath('data.stats.average_cycle', 28)->assertJsonPath('data.stats.estimated', true);
        $this->postJson('/api/period-logs', ['started_on' => $date])->assertUnprocessable();
        $this->postJson('/api/period-logs', ['started_on' => now()->addDays(5)->toDateString()])->assertUnprocessable();
        $this->postJson('/api/period-logs', ['started_on' => now()->subDays(3)->toDateString()])->assertCreated()
            ->assertJsonPath('data.stats.estimated', true);
    }

    public function test_tracker_rejects_bad_ranges_and_keeps_logs_private(): void
    {
        $owner = $this->member();
        $log = $owner->periodLogs()->create(['started_on' => now()->subDays(40)->toDateString()]);

        Sanctum::actingAs($this->member());
        $this->getJson('/api/period-logs')->assertJsonCount(0, 'data.logs');
        $this->patchJson("/api/period-logs/$log->id", ['ended_on' => now()->subDays(38)->toDateString()])->assertNotFound();
        $this->deleteJson("/api/period-logs/$log->id")->assertNotFound();

        Sanctum::actingAs($owner);
        $this->patchJson("/api/period-logs/$log->id", ['ended_on' => now()->subDays(41)->toDateString()])->assertUnprocessable();
        $this->patchJson("/api/period-logs/$log->id", ['ended_on' => now()->subDays(10)->toDateString()])->assertUnprocessable();
        $this->patchJson("/api/period-logs/$log->id", ['ended_on' => now()->subDays(36)->toDateString()])->assertOk();
    }

    public function test_anonymous_chat_hides_the_nickname_from_the_consultant(): void
    {
        $advisor = $this->consultant();
        $member = $this->member('pro');
        $member->update(['nickname' => 'Gizli']);
        Sanctum::actingAs($member);
        $id = $this->postJson('/api/conversations', ['consultant_id' => $advisor->id, 'subject' => 'Sual', 'body' => 'Salam', 'anonymous' => true])
            ->assertCreated()->json('data.id');

        Sanctum::actingAs($advisor->user);
        $list = $this->getJson('/api/conversations')->assertJsonPath('data.0.anonymous', true);
        $chat = $this->getJson("/api/conversations/$id")->assertJsonPath('data.member.nickname', null);
        $this->assertStringNotContainsString('Gizli', $list->getContent().$chat->getContent());
    }

    public function test_messages_are_announced_but_a_websocket_outage_does_not_lose_them(): void
    {
        Event::fake([ConversationUpdated::class]);
        $advisor = $this->consultant();
        Sanctum::actingAs($this->member('pro'));
        $this->postJson('/api/conversations', ['consultant_id' => $advisor->id, 'subject' => 'Sual', 'body' => 'Salam'])->assertCreated();
        Event::assertDispatched(ConversationUpdated::class);

        Broadcast::shouldReceive('event')->andThrow(new \RuntimeException('reverb down'));
        $this->postJson('/api/conversations', ['consultant_id' => $advisor->id, 'subject' => 'Sual', 'body' => 'İkinci'])->assertCreated();
        $this->assertDatabaseHas('messages', ['body' => 'İkinci']);
    }

    public function test_channel_access_matches_chat_access(): void
    {
        $advisor = $this->consultant();
        $owner = $this->member();
        $chat = $owner->conversations()->create(['consultant_id' => $advisor->id, 'subject' => 'Q']);

        $this->assertTrue($chat->isVisibleTo($owner));
        $this->assertTrue($chat->isVisibleTo($advisor->user));
        $this->assertFalse($chat->isVisibleTo($this->member()));
        $this->assertFalse($chat->isVisibleTo($this->consultant()->user));
    }

    public function test_a_message_alone_starts_a_chat_with_the_least_busy_consultant(): void
    {
        $busy = $this->consultant();
        $free = $this->consultant();
        $this->consultant('gynecologist');
        $this->member('pro')->conversations()->create(['consultant_id' => $busy->id, 'subject' => 'Q']);
        Sanctum::actingAs($this->member());

        $this->getJson('/api/conversations/current')->assertOk()->assertJsonPath('data', null);

        $this->postJson('/api/conversations', ['body' => 'Salam'])->assertCreated()
            ->assertJsonPath('data.consultant.id', $free->id)->assertJsonPath('data.subject', 'Salam');

        $this->getJson('/api/conversations/current')->assertJsonPath('data.messages.0.body', 'Salam');
    }

    public function test_search_understands_a_whole_sentence_with_word_endings(): void
    {
        $this->article($this->chapter('a'), 'aybasi-sancilari', 'free', 'aybaşı ağrısı');
        $this->article($this->chapter('b'), 'dostluq', 'free', 'çox yaxşı dostluq');

        $this->getJson('/api/search?q='.urlencode('Aybaşım çox ağrılıdır, normaldır?'))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'aybasi-sancilari');
    }

    public function test_myth_game_questions_come_from_the_database(): void
    {
        $this->getJson('/api/myths?lang=en')->assertOk()->assertJsonCount(8, 'data')
            ->assertJsonPath('data.0.is_true', false)->assertJsonPath('data.2.is_true', true);

        foreach (\App\Models\Myth::all() as $myth) {
            foreach (['az', 'ru', 'en'] as $lang) {
                $this->assertNotEmpty($myth->statement[$lang]);
                $this->assertNotEmpty($myth->explanation[$lang]);
            }
        }
    }

    public function test_myth_links_open_real_articles(): void
    {
        $this->seed(\Database\Seeders\ContentSeeder::class);

        foreach (\App\Models\Myth::all() as $m) {
            $this->getJson("/api/articles/$m->article_slug")->assertOk();
        }
    }

    public function test_quote_returns_validation_error_for_unknown_product(): void
    {
        $this->postJson('/api/orders/quote', ['zone' => 'baku', 'items' => [['slug' => 'nope', 'quantity' => 1]]])
            ->assertUnprocessable();
    }

    public function test_shop_lists_products_in_category_order(): void
    {
        Product::query()->delete();
        \App\Models\Category::query()->delete();
        \App\Models\Category::create(['key' => 'period', 'position' => 2, 'name' => $this->tr('Period')]);
        \App\Models\Category::create(['key' => 'hair', 'position' => 0, 'name' => $this->tr('Hair')]);

        foreach (['period', 'hair'] as $category) {
            Product::create(['slug' => "item-$category", 'category' => $category, 'art' => 'box', 'price' => 100, 'name' => $this->tr('Item'), 'description' => $this->tr('Text')]);
        }

        $this->assertSame(['hair', 'period'], collect($this->getJson('/api/products')->json('data'))->pluck('category')->all());
    }

    public function test_question_words_do_not_match_unrelated_articles(): void
    {
        $chapter = $this->chapter('life');
        $this->article($chapter, 'cramps', 'free', 'what helps');
        $this->article($chapter, 'bullying', 'free', 'friends at school');

        $this->getJson('/api/search?q='.urlencode('What should I do about bullying?'))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'bullying');
    }
}
