<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Ad;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Author;
use App\Models\BreakingNews;
use App\Models\BreakingNewsTranslation;
use App\Models\Channel;
use App\Models\Notification;
use App\Models\Tag;
use App\Models\UndoBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KronikaModulesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $type = 'internal'): User
    {
        return User::create([
            'name' => ucfirst($role).' Uji',
            'email' => uniqid().'@example.test',
            'password' => 'password',
            'role' => $role,
            'account_type' => $type,
            'is_active' => true,
        ]);
    }

    private function channel(): Channel
    {
        return Channel::create(['name' => 'Politik', 'slug' => 'politik', 'is_active' => true]);
    }

    private function author(User $user): Author
    {
        return Author::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'slug' => 'author-'.$user->id,
        ]);
    }

    private function publishedArticle(Channel $channel, Author $author, string $title): Article
    {
        return Article::create([
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'owner_id' => $author->user_id,
            'title' => $title,
            'slug' => 'artikel-'.uniqid(),
            'body' => '<p>Isi '.$title.'</p>',
            'body_text' => 'Isi '.$title,
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
    }

    /** GIF nyata tanpa GD agar getimagesize() dapat membaca ukuran aslinya. */
    private function gifBytes(int $width, int $height): string
    {
        return 'GIF89a'.pack('v', $width).pack('v', $height).chr(0xF7).chr(0).chr(0)
            .str_repeat(chr(0), 6).str_repeat(chr(255), 12).str_repeat(chr(0), 12).chr(0x3B);
    }

    public function test_ads_module_is_internal_only_and_click_is_counted(): void
    {
        Storage::fake('public');

        $admin = $this->user('admin');
        $author = $this->user('author');
        $external = $this->user('editor', 'external');

        $this->actingAs($admin)->get(route('admin.ads.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.ads.create'))->assertRedirect(route('admin.ads.index', ['create' => 1]));
        $this->actingAs($author)->get(route('admin.ads.index'))->assertForbidden();
        $this->actingAs($external)->get(route('admin.ads.index'))->assertForbidden();
        $this->actingAs($external)->post(route('admin.ads.store'), [])->assertForbidden();

        $response = $this->actingAs($admin)->post(route('admin.ads.store'), [
            'name' => 'Iklan Uji',
            'slot' => 'banner',
            'image' => UploadedFile::fake()->createWithContent('iklan.gif', $this->gifBytes(600, 200)),
            'target_url' => 'https://example.com/kampanye',
            'is_active' => 1,
        ])->assertRedirect()->assertSessionHas('toast.type', 'created');

        $ad = Ad::firstOrFail();
        $this->assertSame('banner', $ad->slot);
        $this->assertSame(600, (int) $ad->width);
        $this->assertSame(200, (int) $ad->height);
        $this->assertSame(0, $ad->clicks);
        Storage::disk('public')->assertExists($ad->image_path);
        $response->assertSessionHas('toast.message', 'Iklan "'.$ad->name.'" siap tayang di slot '.$ad->slot.'.');
        $this->assertDatabaseHas('activity_logs', ['action' => 'ad_created', 'subject_id' => $ad->id]);
        $this->assertTrue(Notification::where('type', 'ad_created')->exists());

        $this->get(route('ad.click', $ad))->assertRedirect('https://example.com/kampanye');
        $this->assertSame(1, $ad->fresh()->clicks);

        $this->actingAs($admin)->post(route('admin.ads.store'), [
            'name' => 'Iklan Salah',
            'slot' => 'banner',
            'target_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['image', 'target_url']);

        $this->actingAs($admin)->post(route('admin.ads.store'), [
            'name' => 'Format Salah',
            'slot' => 'banner',
            'image' => UploadedFile::fake()->create('iklan.pdf', 10, 'application/pdf'),
            'target_url' => 'https://example.com/format',
        ])->assertSessionHasErrors('image');

        // PNG diterima karena paling sering dipakai untuk kreatif iklan.
        $this->actingAs($admin)->post(route('admin.ads.store'), [
            'name' => 'Iklan PNG',
            'slot' => 'leaderboard',
            'image' => UploadedFile::fake()->create('iklan.png', 10, 'image/png'),
            'target_url' => 'https://example.com/png',
            'is_active' => 1,
        ])->assertRedirect()->assertSessionHas('toast.type', 'created');

        $this->assertDatabaseHas('ads', ['name' => 'Iklan PNG', 'slot' => 'leaderboard']);
    }

    public function test_public_ad_slots_only_expose_management_link_to_admins(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('ads/beranda.jpg', 'gambar');

        $admin = $this->user('admin');
        $ad = Ad::create([
            'name' => 'Iklan Beranda',
            'slot' => 'banner',
            'image_path' => 'ads/beranda.jpg',
            'target_url' => 'https://example.test/beranda',
            'width' => 728,
            'height' => 90,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('PARIWARA')
            ->assertSee('SPACE IKLAN')
            ->assertSee(route('ad.click', $ad), false)
            ->assertDontSee(route('admin.ads.index'), false);

        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertSee('SPACE IKLAN')
            ->assertSee(route('admin.ads.index', ['slot' => 'banner']), false)
            ->assertDontSee(route('ad.click', $ad), false);
    }

    public function test_ads_have_separate_forms_and_list_can_be_filtered(): void
    {
        Storage::fake('public');
        $admin = $this->user('admin');

        $first = Ad::create([
            'name' => 'Iklan Leaderboard',
            'slot' => 'leaderboard',
            'image_path' => 'ads/satu.jpg',
            'target_url' => 'https://example.test/satu',
            'width' => 970,
            'height' => 90,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $second = Ad::create([
            'name' => 'Iklan Banner',
            'slot' => 'banner',
            'image_path' => 'ads/dua.jpg',
            'target_url' => 'https://example.test/dua',
            'width' => 728,
            'height' => 90,
            'is_active' => false,
            'sort_order' => 2,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('admin.ads.create'))
            ->assertRedirect(route('admin.ads.index', ['create' => 1]));
        $this->actingAs($admin)->get(route('admin.ads.edit', $first))
            ->assertRedirect(route('admin.ads.index', ['edit' => $first->id]));

        $this->actingAs($admin)->get(route('admin.ads.index'))
            ->assertOk()
            ->assertViewHas('ads', fn ($ads) => $ads->total() === 2)
            ->assertSee('Iklan Leaderboard')
            ->assertSee('Iklan Banner');

        $this->actingAs($admin)->get(route('admin.ads.index', ['q' => 'Banner']))
            ->assertViewHas('ads', fn ($ads) => $ads->total() === 1)
            ->assertSee('Iklan Banner')
            ->assertDontSee('Iklan Leaderboard');

        $this->actingAs($admin)->get(route('admin.ads.index', ['slot' => 'leaderboard']))
            ->assertViewHas('ads', fn ($ads) => $ads->total() === 1)
            ->assertSee('Iklan Leaderboard');

        $this->actingAs($admin)->get(route('admin.ads.index', ['status' => 'inactive']))
            ->assertViewHas('ads', fn ($ads) => $ads->total() === 1)
            ->assertSee('Iklan Banner')
            ->assertDontSee('Iklan Leaderboard');

        $this->actingAs($admin)->put(route('admin.ads.update', $first), [
            'name' => 'Iklan Leaderboard Edit',
            'slot' => 'leaderboard',
            'target_url' => 'https://example.test/ubah',
            'width' => 970,
            'height' => 90,
            'is_active' => 1,
        ])->assertRedirect()->assertSessionHas('toast.type', 'updated');
        $this->assertSame('Iklan Leaderboard Edit', $first->fresh()->name);
        $this->assertDatabaseHas('activity_logs', ['action' => 'ad_updated', 'subject_id' => $first->id]);
    }

    public function test_ad_toggle_logs_notifies_and_toasts(): void
    {
        $admin = $this->user('admin');
        $ad = Ad::create([
            'name' => 'Iklan Status',
            'slot' => 'banner',
            'image_path' => 'ads/status.jpg',
            'target_url' => 'https://example.test/status',
            'width' => 728,
            'height' => 90,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('admin.ads.toggle', $ad))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'updated')
            ->assertSessionHas('toast.message', 'Status iklan "'.$ad->name.'": Nonaktif.');

        $this->assertFalse($ad->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'ad_status', 'subject_id' => $ad->id]);
        $this->assertTrue(Notification::where('type', 'ad_status')->exists());
    }

    public function test_ads_bulk_clear_and_single_delete_create_undo_batches_without_removing_images(): void
    {
        Storage::fake('public');
        $admin = $this->user('admin');
        $paths = [];

        $ads = collect(['Satu', 'Dua', 'Tiga'])->map(function (string $label) use ($admin, &$paths) {
            $path = 'ads/'.strtolower($label).'.jpg';
            $paths[] = $path;

            return Ad::create([
                'name' => 'Iklan '.$label,
                'slot' => 'banner',
                'image_path' => $path,
                'target_url' => 'https://example.test/'.strtolower($label),
                'width' => 728,
                'height' => 90,
                'is_active' => true,
                'created_by' => $admin->id,
            ]);
        });
        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'gambar');
        }

        $response = $this->actingAs($admin)->delete(route('admin.ads.destroy', $ads[0]))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'deleted')
            ->assertSessionHas('toast.undo_label', 'Pulihkan 1 iklan');

        $single = UndoBatch::where('module', 'ad')->firstOrFail();
        $this->assertSame([$ads[0]->id], $single->ids);
        $response->assertSessionHas('toast.undo_action', route('admin.undo.restore', $single->token));
        $this->assertNotNull(Ad::withTrashed()->find($ads[0]->id)->deleted_at);
        Storage::disk('public')->assertExists($paths[0]);

        $this->post(route('admin.undo.restore', $single->token))->assertRedirect()
            ->assertSessionHas('toast.type', 'restored');
        $this->assertSame(3, Ad::count());

        $this->post(route('admin.ads.bulkDestroy'), ['ids' => [$ads[0]->id, $ads[1]->id]])
            ->assertRedirect()
            ->assertSessionHas('toast.undo_label', 'Pulihkan 2 iklan');
        $bulk = UndoBatch::where('module', 'ad')->latest('id')->firstOrFail();
        $this->assertSame([$ads[0]->id, $ads[1]->id], $bulk->ids);
        $this->assertDatabaseHas('activity_logs', ['action' => 'ad_bulk_deleted']);

        $this->post(route('admin.undo.restore', $bulk->token))->assertRedirect();
        $this->assertSame(3, Ad::count());

        $this->delete(route('admin.ads.clear'))
            ->assertRedirect()
            ->assertSessionHas('toast.undo_label', 'Pulihkan 3 iklan');
        $this->assertSame(0, Ad::count());
        $clear = UndoBatch::where('module', 'ad')->latest('id')->firstOrFail();
        $this->assertSame($ads->pluck('id')->all(), $clear->ids);
        foreach ($paths as $path) {
            Storage::disk('public')->assertExists($path);
        }

        $this->post(route('admin.undo.restore', $clear->token))->assertRedirect();
        $this->assertSame(3, Ad::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'undo_restored']);
    }

    public function test_locale_switch_uses_ready_translation_and_falls_back_to_indonesian(): void
    {
        $channel = $this->channel();
        $user = $this->user('author');
        $author = $this->author($user);
        $article = $this->publishedArticle($channel, $author, 'Judul Bahasa Indonesia');

        ArticleTranslation::create([
            'article_id' => $article->id,
            'locale' => 'en',
            'title' => 'English Headline',
            'excerpt' => 'English excerpt',
            'body' => '<p>English body</p>',
            'is_ready' => true,
        ]);
        ArticleTranslation::create([
            'article_id' => $article->id,
            'locale' => 'zh',
            'title' => '中文标题未发布',
            'is_ready' => false,
        ]);

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('Judul Bahasa Indonesia')
            ->assertDontSee('English Headline');

        $this->get(route('locale.switch', 'en'))->assertRedirect();
        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('English Headline')
            ->assertDontSee('Judul Bahasa Indonesia');

        $this->get(route('locale.switch', 'zh'))->assertRedirect();
        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('Judul Bahasa Indonesia');
    }

    public function test_article_title_and_metadata_use_ready_translation(): void
    {
        $channel = $this->channel();
        $author = $this->author($this->user('author'));
        $article = $this->publishedArticle($channel, $author, 'Judul Asli Indonesia');
        $article->update([
            'deck' => 'Deck asli Indonesia',
            'excerpt' => 'Ringkasan asli Indonesia',
        ]);

        ArticleTranslation::create([
            'article_id' => $article->id,
            'locale' => 'en',
            'title' => 'English Article Title',
            'deck' => 'English deck',
            'excerpt' => 'English ringkasan',
            'body' => '<p>English body content</p>',
            'is_ready' => true,
        ]);

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('Judul Asli Indonesia')
            ->assertDontSee('Deck asli Indonesia')
            ->assertDontSee('Ringkasan asli Indonesia');

        $this->get(route('locale.switch', 'en'))->assertRedirect();

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('<h1>English Article Title</h1>', false)
            ->assertSee('English body content', false)
            ->assertSee('<title>English Article Title</title>', false)
            ->assertSee('property="og:title" content="English Article Title"', false)
            ->assertSee('name="twitter:title" content="English Article Title"', false)
            ->assertDontSee('Judul Asli Indonesia')
            ->assertDontSee('English deck')
            ->assertDontSee('English ringkasan');
    }

    public function test_legacy_deck_and_excerpt_are_kept_but_not_displayed(): void
    {
        $channel = $this->channel();
        $author = $this->author($this->user('author'));
        $article = $this->publishedArticle($channel, $author, 'Artikel Tanpa Subjudul');
        $placeholder = 'Laporan editorial KRONIKA yang mendalam dan berimbang.';
        $article->update(['deck' => $placeholder, 'excerpt' => 'Ringkasan lama']);

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('Artikel Tanpa Subjudul')
            ->assertDontSee($placeholder)
            ->assertDontSee('Ringkasan lama');

        $this->assertSame($placeholder, $article->fresh()->deck);
        $this->assertSame('Ringkasan lama', $article->fresh()->excerpt);
    }

    public function test_article_cards_use_channel_label_and_body_summary(): void
    {
        $channel = Channel::create(['name' => 'Nasional', 'slug' => 'nasional', 'is_active' => true]);
        $author = $this->author($this->user('author'));
        $article = $this->publishedArticle($channel, $author, 'Judul Kartu Uji');
        $article->update([
            'deck' => 'Deck lama',
            'excerpt' => 'Ringkasan lama',
            'body' => '<p>Isi lengkap kartu yang dipotong untuk tampilan.</p>',
            'body_text' => 'Isi lengkap kartu yang dipotong untuk tampilan.',
            'is_editors_pick' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('NASIONAL')
            ->assertSee('Isi lengkap kartu yang dipotong untuk tampilan.', false)
            ->assertDontSee('Deck lama')
            ->assertDontSee('Ringkasan lama');

        $this->assertArrayNotHasKey('kicker', $article->getAttributes());
        $this->assertArrayNotHasKey('kicker', $article->getFillable());

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('<p class="kicker">Nasional</p>', false);
    }

    public function test_home_live_tv_embed_renders_when_configured(): void
    {
        config(['kronika.live_tv_embed' => 'https://www.youtube.com/embed/live-kronika']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Siaran Langsung KRONIKA TV')
            ->assertSee('https://www.youtube.com/embed/live-kronika', false);
    }

    public function test_editor_picks_filter_and_home_link(): void
    {
        $channel = $this->channel();
        $author = $this->author($this->user('author'));
        $pick = $this->publishedArticle($channel, $author, 'Laporan Kurasi Editor');
        $pick->update(['is_editors_pick' => true]);
        $this->publishedArticle($channel, $author, 'Laporan Reguler Redaksi');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('search', ['pilihan' => 'editor']), false)
            ->assertSee('Laporan Kurasi Editor');

        $this->get(route('search', ['pilihan' => 'editor']))
            ->assertOk()
            ->assertSee('Pilihan Editor')
            ->assertSee('Laporan Kurasi Editor')
            ->assertDontSee('Laporan Reguler Redaksi');

        $this->get(route('search'))
            ->assertOk()
            ->assertSee('Laporan Kurasi Editor')
            ->assertSee('Laporan Reguler Redaksi');
    }

    public function test_search_tag_and_berita_archive_work(): void
    {
        $channel = $this->channel();
        $user = $this->user('author');
        $author = $this->author($user);
        $article = $this->publishedArticle($channel, $author, 'Laporan Khusus Kronika');
        $tag = Tag::create(['name' => 'Investigasi', 'slug' => 'investigasi']);
        $article->tags()->attach($tag);

        $this->get(route('search', ['q' => 'Khusus']))->assertOk()->assertSee('Laporan Khusus Kronika');
        $this->get(route('tag.show', $tag->slug))->assertOk()->assertSee('Laporan Khusus Kronika');
        $this->get(route('channel.show', 'berita'))->assertOk()->assertSee('Laporan Khusus Kronika');
    }

    public function test_database_channel_and_tag_labels_follow_locale_with_fallback(): void
    {
        $channel = Channel::create([
            'name' => 'Ekonomi & Bisnis',
            'slug' => 'ekonomi-bisnis',
            'is_active' => true,
            'show_in_menu' => true,
        ]);
        $author = $this->author($this->user('author'));
        $article = $this->publishedArticle($channel, $author, 'Artikel Ekonomi Uji');
        $inflasi = Tag::create(['name' => 'Inflasi', 'slug' => 'inflasi']);
        $baru = Tag::create(['name' => 'Topik Baru', 'slug' => 'topik-baru']);
        $article->tags()->attach([$inflasi->id, $baru->id]);

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('Ekonomi & Bisnis')
            ->assertSee('#Inflasi');

        $this->get(route('locale.switch', 'en'))->assertRedirect();

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('Business & Economy')
            ->assertDontSee('Ekonomi & Bisnis')
            ->assertSee('#Inflation')
            ->assertDontSee('#Inflasi')
            ->assertSee('#Topik Baru');

        $this->get(route('channel.show', $channel->slug))
            ->assertOk()
            ->assertSee('Business & Economy');

        $this->get(route('tag.show', $inflasi->slug))
            ->assertOk()
            ->assertSee('#Inflation');
    }

    public function test_admin_article_form_persists_flags_and_translations(): void
    {
        $admin = $this->user('admin');
        $channel = $this->channel();
        $author = $this->author($admin);

        $this->actingAs($admin)->post(route('admin.articles.store'), [
            'title' => 'Artikel Terjemahan',
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'body' => '<p>Isi utama</p>',
            'status' => 'draft',
            'is_featured' => 1,
            'translations' => [
                'en' => [
                    'title' => 'Translated Article',
                    'deck' => 'English deck',
                    'body' => '<p>Translated body</p>',
                    'is_ready' => 1,
                ],
            ],
        ])->assertRedirect();

        $article = Article::where('title', 'Artikel Terjemahan')->firstOrFail();
        $this->assertTrue($article->is_featured);

        $translation = $article->translations()->where('locale', 'en')->firstOrFail();
        $this->assertSame('Translated Article', $translation->title);
        $this->assertTrue($translation->is_ready);
    }

    public function test_article_bulk_delete_clear_and_undo_restore_everything(): void
    {
        $admin = $this->user('admin');
        $channel = $this->channel();
        $author = $this->author($admin);
        $first = $this->publishedArticle($channel, $author, 'Artikel Bulk Satu');
        $second = $this->publishedArticle($channel, $author, 'Artikel Bulk Dua');
        $third = $this->publishedArticle($channel, $author, 'Artikel Bulk Tiga');

        $this->actingAs($admin)->post(route('admin.articles.bulkDestroy'), [
            'ids' => [$first->id, $second->id],
        ])->assertRedirect()
            ->assertSessionHas('toast.type', 'deleted')
            ->assertSessionHas('toast.undo_label', 'Pulihkan 2 artikel');

        $this->assertNotNull(Article::withTrashed()->find($first->id)->deleted_at);
        $this->assertNotNull(Article::withTrashed()->find($second->id)->deleted_at);
        $this->assertNull(Article::withTrashed()->find($third->id)->deleted_at);
        $this->assertDatabaseHas('undo_batches', ['module' => 'article', 'count' => 2, 'user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'article_bulk_deleted']);

        $token = UndoBatch::where('module', 'article')->firstOrFail()->token;
        $this->post(route('admin.undo.restore', $token))->assertRedirect()
            ->assertSessionHas('toast.type', 'restored');
        $this->assertSame(3, Article::count());

        $this->delete(route('admin.articles.clear'))->assertRedirect()
            ->assertSessionHas('toast.undo_label', 'Pulihkan 3 artikel');
        $this->assertSame(0, Article::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'article_bulk_deleted', 'description' => 'Seluruh 3 artikel dipindahkan ke sampah.']);

        $clearToken = UndoBatch::where('module', 'article')->latest('id')->firstOrFail()->token;
        $this->post(route('admin.undo.restore', $clearToken))->assertRedirect()
            ->assertSessionHas('toast.type', 'restored');
        $this->assertSame(3, Article::count());
    }

    public function test_article_single_delete_uses_batch_undo(): void
    {
        $admin = $this->user('admin');
        $channel = $this->channel();
        $article = $this->publishedArticle($channel, $this->author($admin), 'Artikel Satuan');

        $response = $this->actingAs($admin)->delete(route('admin.articles.destroy', $article))
            ->assertRedirect()
            ->assertSessionHas('toast.undo_label', 'Pulihkan artikel');

        $batch = UndoBatch::where('module', 'article')->firstOrFail();
        $this->assertSame([$article->id], $batch->ids);
        $response->assertSessionHas('toast.undo_action', route('admin.undo.restore', $batch->token));

        $this->post(route('admin.undo.restore', $batch->token))->assertRedirect();
        $this->assertSame(1, Article::count());
    }

    public function test_breaking_news_bulk_delete_clear_and_undo_restore_order(): void
    {
        $admin = $this->user('admin');
        $first = BreakingNews::create(['title' => 'Bulk Satu', 'url' => 'https://example.test/satu', 'sort_order' => 1]);
        $second = BreakingNews::create(['title' => 'Bulk Dua', 'url' => 'https://example.test/dua', 'sort_order' => 2]);
        $third = BreakingNews::create(['title' => 'Bulk Tiga', 'url' => 'https://example.test/tiga', 'sort_order' => 3]);

        $this->actingAs($admin)->post(route('admin.breaking-news.bulkDestroy'), [
            'ids' => [$first->id, $third->id],
        ])->assertRedirect()
            ->assertSessionHas('toast.type', 'deleted')
            ->assertSessionHas('toast.undo_label', 'Pulihkan 2 Breaking News');

        $this->assertNotNull(BreakingNews::withTrashed()->find($first->id)->deleted_at);
        $this->assertSame(1, BreakingNews::count());
        $this->assertSame(1, (int) $second->fresh()->sort_order);
        $this->assertDatabaseHas('activity_logs', ['action' => 'breaking_news_bulk_deleted']);

        $batch = UndoBatch::where('module', 'breaking_news')->firstOrFail();
        $this->assertSame([$first->id, $third->id], $batch->ids);
        $this->assertSame(1, (int) $batch->snapshot['orders'][$first->id]);
        $this->assertSame(3, (int) $batch->snapshot['orders'][$third->id]);

        $this->post(route('admin.undo.restore', $batch->token))->assertRedirect()
            ->assertSessionHas('toast.type', 'restored');
        $this->assertSame(3, BreakingNews::count());
        $this->assertSame(
            [$first->id, $second->id, $third->id],
            BreakingNews::ordered()->pluck('id')->all()
        );

        $this->delete(route('admin.breaking-news.destroy', $second))->assertRedirect()
            ->assertSessionHas('toast.undo_label', 'Pulihkan Breaking News');
        $singleToken = UndoBatch::where('module', 'breaking_news')->latest('id')->firstOrFail()->token;
        $this->post(route('admin.undo.restore', $singleToken))->assertRedirect();
        $this->assertSame(3, BreakingNews::count());

        $this->delete(route('admin.breaking-news.clear'))->assertRedirect()
            ->assertSessionHas('toast.undo_label', 'Pulihkan 3 Breaking News');
        $this->assertSame(0, BreakingNews::count());
        $clearToken = UndoBatch::where('module', 'breaking_news')->latest('id')->firstOrFail()->token;
        $this->post(route('admin.undo.restore', $clearToken))->assertRedirect();
        $this->assertSame(3, BreakingNews::count());
    }

    public function test_breaking_news_menu_permissions_and_custom_ordered_items(): void
    {
        $admin = $this->user('admin');
        $internalAuthor = $this->user('author');
        $internalEditor = $this->user('editor');
        $externalAuthor = $this->user('author', 'external');
        $externalEditor = $this->user('editor', 'external');

        $this->assertTrue($admin->canManageBreakingNews());
        $this->assertTrue($internalAuthor->canManageBreakingNews());
        $this->assertTrue($internalEditor->canManageBreakingNews());
        $this->assertFalse($externalAuthor->canManageBreakingNews());
        $this->assertFalse($externalEditor->canManageBreakingNews());

        $this->actingAs($admin)->get(route('admin.breaking-news.index'))
            ->assertOk()
            ->assertSee('Breaking News')
            ->assertSee('Tambah Breaking News')
            ->assertSee('Judul')
            ->assertSee('URL')
            ->assertSee('breakingNewsManager', false)
            ->assertDontSee('name="article_id"', false)
            ->assertDontSee('name="time"', false);
        $this->actingAs($admin)->get(route('admin.articles.create'))
            ->assertRedirect(route('admin.articles.index', ['create' => 1]));
        $this->actingAs($internalAuthor)->get(route('admin.breaking-news.index'))->assertOk();
        $this->actingAs($internalEditor)->get(route('admin.breaking-news.index'))->assertOk();
        $this->actingAs($externalAuthor)->get(route('admin.breaking-news.index'))->assertForbidden();
        $this->actingAs($externalEditor)->get(route('admin.breaking-news.index'))->assertForbidden();

        $this->actingAs($externalAuthor)
            ->post(route('admin.breaking-news.store'), [
                'title' => 'Breaking Eksternal',
                'url' => 'https://example.test/eksternal',
            ])
            ->assertForbidden();
        $this->assertSame(0, BreakingNews::count());

        $this->actingAs($internalAuthor)
            ->post(route('admin.breaking-news.store'), [
                'title' => 'Breaking Pertama',
                'url' => 'https://example.test/satu',
            ])
            ->assertRedirect();
        $this->actingAs($internalEditor)
            ->post(route('admin.breaking-news.store'), [
                'title' => 'Breaking Kedua',
                'url' => 'https://example.test/dua',
            ])
            ->assertRedirect();

        $first = BreakingNews::where('title', 'Breaking Pertama')->firstOrFail();
        $second = BreakingNews::where('title', 'Breaking Kedua')->firstOrFail();
        $this->assertSame(1, (int) $first->sort_order);
        $this->assertSame(2, (int) $second->sort_order);
        $this->assertSame(2, BreakingNews::count());

        $this->actingAs($admin)->post(route('admin.breaking-news.store'), [
            'title' => 'Breaking Urutan Tiga',
            'url' => 'https://example.test/tiga',
            'sort_order' => 1,
        ])->assertRedirect();
        $third = BreakingNews::where('title', 'Breaking Urutan Tiga')->firstOrFail();
        $this->assertSame(1, (int) $third->sort_order);
        $this->assertSame(2, (int) $first->fresh()->sort_order);
        $this->assertSame(3, (int) $second->fresh()->sort_order);

        $this->actingAs($admin)->post(route('admin.breaking-news.store'), [
            'title' => 'Url Tidak Aman',
            'url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('url');
        $this->assertSame(3, BreakingNews::count());

        $this->actingAs($admin)
            ->post(route('admin.breaking-news.move', $first), ['direction' => 'up'])
            ->assertRedirect();
        $this->assertSame(1, (int) $first->fresh()->sort_order);
        $this->assertSame(2, (int) $third->fresh()->sort_order);
        $this->assertSame(
            [$first->id, $third->id, $second->id],
            BreakingNews::ordered()->pluck('id')->all()
        );

        $this->actingAs($admin)->put(route('admin.breaking-news.update', $first), [
            'title' => 'Breaking Judul Diperbarui',
            'url' => 'https://example.test/diperbarui',
            'sort_order' => 2,
        ])->assertRedirect();
        $this->assertSame('Breaking Judul Diperbarui', $first->fresh()->title);
        $this->assertSame('https://example.test/diperbarui', $first->fresh()->url);
        $this->assertSame(2, (int) $first->fresh()->sort_order);
        $this->assertSame(1, (int) $third->fresh()->sort_order);

        $this->actingAs($admin)->delete(route('admin.breaking-news.destroy', $second))->assertRedirect();
        $this->assertNull(BreakingNews::find($second->id));
        $this->assertSame(1, (int) $third->fresh()->sort_order);
        $this->assertSame(2, (int) $first->fresh()->sort_order);

        $this->actingAs($admin)->delete(route('admin.breaking-news.clear'))->assertRedirect();
        $this->assertSame(0, BreakingNews::count());
    }

    public function test_breaking_news_admin_has_working_filter_sort_and_delete_confirmation(): void
    {
        $admin = $this->user('admin');
        BreakingNews::create(['title' => 'Breaking Pertama', 'url' => 'https://example.test/satu', 'sort_order' => 1]);
        BreakingNews::create(['title' => 'Breaking Kedua', 'url' => 'https://example.test/dua', 'sort_order' => 2]);
        BreakingNews::create(['title' => 'Breaking Tiga', 'url' => 'https://example.test/tiga', 'sort_order' => 3]);

        $this->actingAs($admin)->get(route('admin.breaking-news.index'))
            ->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee('name="sort"', false)
            ->assertSee('Terapkan')
            ->assertSee('Kosongkan Semua')
            ->assertSee('admin-btn-soft-red', false)
            ->assertSee('askDelete(', false)
            ->assertSee('askClear()', false)
            ->assertDontSee('onclick="return confirm', false);

        $this->actingAs($admin)->get(route('admin.breaking-news.index', ['q' => 'Kedua']))
            ->assertOk()
            ->assertSee('Breaking Kedua')
            ->assertDontSee('Breaking Pertama');
        $this->actingAs($admin)->get(route('admin.breaking-news.index', ['q' => 'example.test/tiga']))
            ->assertOk()
            ->assertSee('Breaking Tiga')
            ->assertDontSee('Breaking Pertama');
        $this->actingAs($admin)->get(route('admin.breaking-news.index', ['sort' => 'title']))
            ->assertOk()
            ->assertSeeInOrder(['Breaking Kedua', 'Breaking Pertama', 'Breaking Tiga']);
        $this->actingAs($admin)->get(route('admin.breaking-news.index', ['sort' => 'newest']))
            ->assertOk()
            ->assertSeeInOrder(['Breaking Tiga', 'Breaking Kedua', 'Breaking Pertama']);
    }

    public function test_breaking_news_actions_create_toast_and_notification(): void
    {
        $admin = $this->user('admin');

        $response = $this->actingAs($admin)->post(route('admin.breaking-news.store'), [
            'title' => 'Breaking Notifikasi',
            'url' => 'https://example.test/notifikasi',
        ]);
        $response->assertRedirect()->assertSessionHas('toast.type', 'created')->assertSessionHas('toast.area', 'Beranda');
        $item = BreakingNews::where('title', 'Breaking Notifikasi')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'breaking_news_set',
            'subject_type' => 'breaking_news',
            'subject_id' => $item->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'type' => 'breaking_news_set',
            'title' => 'Breaking News ditambahkan',
            'activity_log_id' => ActivityLog::where('action', 'breaking_news_set')->firstOrFail()->id,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.breaking-news.update', $item), [
            'title' => 'Breaking Notifikasi Diubah',
            'url' => 'https://example.test/diubah',
            'sort_order' => 1,
        ]);
        $response->assertRedirect()->assertSessionHas('toast.type', 'updated');
        $this->assertDatabaseHas('notifications', ['type' => 'breaking_news_updated']);

        BreakingNews::create(['title' => 'Breaking Pendamping', 'url' => 'https://example.test/pendamping', 'sort_order' => 2]);
        $response = $this->actingAs($admin)->post(route('admin.breaking-news.move', $item), ['direction' => 'down']);
        $response->assertRedirect()->assertSessionHas('toast.type', 'updated');

        $response = $this->actingAs($admin)->delete(route('admin.breaking-news.destroy', $item));
        $response->assertRedirect()->assertSessionHas('toast.type', 'deleted');
        $this->assertDatabaseHas('notifications', ['type' => 'breaking_news_deleted']);

        $response = $this->actingAs($admin)->delete(route('admin.breaking-news.clear'));
        $response->assertRedirect()->assertSessionHas('toast.type', 'deleted');
        $this->assertDatabaseHas('notifications', ['type' => 'breaking_news_cleared']);
        $this->assertSame(5, Notification::whereIn('type', [
            'breaking_news_set', 'breaking_news_updated', 'breaking_news_reordered',
            'breaking_news_deleted', 'breaking_news_cleared',
        ])->count());
    }

    public function test_breaking_news_homepage_uses_custom_items_and_locale_label(): void
    {
        BreakingNews::create([
            'title' => 'Judul Breaking Indonesia',
            'url' => 'https://example.test/breaking',
            'sort_order' => 1,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('BREAKING NEWS')
            ->assertSee('Judul Breaking Indonesia')
            ->assertSee('example.test', false)
            ->assertSee('class="breaking"', false);

        $this->get(route('locale.switch', 'en'))->assertRedirect();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('BREAKING NEWS')
            ->assertSee('Judul Breaking Indonesia')
            ->assertSee('example.test', false);

        $this->get(route('locale.switch', 'zh'))->assertRedirect();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('突发新闻')
            ->assertSee('Judul Breaking Indonesia')
            ->assertSee('example.test', false);
    }

    public function test_breaking_news_title_translation_is_used_only_when_ready(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('admin.breaking-news.store'), [
            'title' => 'Breaking Judul Indonesia',
            'url' => 'https://example.test/terjemahan',
            'translations' => [
                'en' => ['title' => 'Breaking English Title', 'is_ready' => 1],
                'zh' => ['title' => '中文标题未发布', 'is_ready' => 0],
            ],
        ])->assertRedirect();

        $item = BreakingNews::where('title', 'Breaking Judul Indonesia')->firstOrFail();
        $this->assertDatabaseHas('breaking_news_translations', [
            'breaking_news_id' => $item->id,
            'locale' => 'en',
            'title' => 'Breaking English Title',
            'is_ready' => 1,
        ]);
        $this->assertDatabaseHas('breaking_news_translations', [
            'breaking_news_id' => $item->id,
            'locale' => 'zh',
            'is_ready' => 0,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Breaking Judul Indonesia')
            ->assertDontSee('Breaking English Title', false);

        $this->get(route('locale.switch', 'en'))->assertRedirect();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Breaking English Title', false)
            ->assertDontSee('Breaking Judul Indonesia');

        $this->get(route('locale.switch', 'zh'))->assertRedirect();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Breaking Judul Indonesia');
    }

    public function test_breaking_news_homepage_follows_selected_order(): void
    {
        $first = BreakingNews::create([
            'title' => 'Breaking Urutan Satu',
            'url' => 'https://example.test/satu',
            'sort_order' => 2,
        ]);
        $second = BreakingNews::create([
            'title' => 'Breaking Urutan Dua',
            'url' => 'https://example.test/dua',
            'sort_order' => 1,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="breaking"', false)
            ->assertSeeInOrder(['Breaking Urutan Dua', 'Breaking Urutan Satu']);

        $this->assertSame(
            [$second->id, $first->id],
            BreakingNews::ordered()->pluck('id')->all()
        );
    }

    public function test_draft_breaking_article_is_not_used_as_breaking_news_source(): void
    {
        $channel = $this->channel();
        $author = $this->author($this->user('author'));
        Article::create([
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'owner_id' => $author->user_id,
            'title' => 'Breaking Draf',
            'slug' => 'breaking-draf',
            'body' => '<p>Draf</p>',
            'body_text' => 'Draf',
            'status' => 'draft',
            'is_breaking' => true,
        ]);
        BreakingNews::create([
            'title' => 'Breaking Custom',
            'url' => 'https://example.test/custom',
            'sort_order' => 1,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Breaking Custom')
            ->assertDontSee('Breaking Draf');
    }
}
