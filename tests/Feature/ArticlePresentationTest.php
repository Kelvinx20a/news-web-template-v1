<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Author;
use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ArticlePresentationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Admin Uji',
            'email' => 'admin-article-'.uniqid().'@kronika.test',
            'password' => 'password',
            'role' => 'admin',
            'account_type' => 'internal',
            'is_active' => true,
        ]);
    }

    private function makeChannelAndAuthor(User $user): array
    {
        $channel = Channel::create(['name' => 'Nasional', 'slug' => 'nasional-'.uniqid(), 'is_active' => true, 'show_in_menu' => true]);
        $author = Author::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'slug' => 'admin-uji-'.$user->id,
        ]);

        return [$channel, $author];
    }

    private function makePublishedArticle(User $user): Article
    {
        [$channel, $author] = $this->makeChannelAndAuthor($user);

        return Article::create([
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'owner_id' => $user->id,
            'published_by_id' => $user->id,
            'title' => 'Artikel Presentasi',
            'slug' => 'artikel-presentasi-'.uniqid(),
            'body' => '<p>Isi artikel uji.</p>',
            'body_text' => 'Isi artikel uji.',
            'read_minutes' => 2,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
    }

    public function test_article_editor_only_accepts_images(): void
    {
        $user = $this->makeUser();
        [$channel, $author] = $this->makeChannelAndAuthor($user);

        $this->actingAs($user)->post(route('admin.articles.store'), [
            'title' => 'Artikel Foto',
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'body' => '<p>Isi</p>',
            'status' => 'draft',
            'media' => [UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4')],
        ])->assertSessionHasErrors('media.0');

        $this->actingAs($user)->post(route('admin.articles.store'), [
            'title' => 'Artikel Foto',
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'body' => '<p>Isi</p>',
            'status' => 'draft',
            'media' => [UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg')],
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertRedirect();

        $article = Article::where('title', 'Artikel Foto')->firstOrFail();
        $this->assertCount(1, $article->media);
        $this->assertSame('image', $article->media->first()->type);
        $this->assertFalse($article->media->first()->is_youtube);
    }

    public function test_public_article_hides_legacy_video_but_keeps_image_gallery(): void
    {
        $user = $this->makeUser();
        $article = $this->makePublishedArticle($user);

        $article->media()->create([
            'user_id' => $user->id,
            'type' => 'video',
            'disk' => 'youtube',
            'path' => 'dQw4w9WgXcQ',
            'original_name' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'mime' => 'video/x-youtube',
            'size_bytes' => 0,
            'is_cover' => true,
            'sort_order' => 0,
        ]);
        $article->media()->create([
            'user_id' => $user->id,
            'type' => 'image',
            'disk' => 'public',
            'path' => 'media/foto.jpg',
            'original_name' => 'foto.jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 1024,
            'caption' => 'Foto uji',
            'is_cover' => false,
            'sort_order' => 1,
        ]);

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertDontSee('youtube-nocookie.com', false)
            ->assertSee('articleGallery(', false)
            ->assertSee('lightbox', false)
            ->assertSee('Foto uji')
            ->assertSee('Salin tautan')
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:url"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('rel="canonical"', false);
    }
}
