<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Author;
use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $type = 'internal'): User
    {
        return User::create([
            'name' => ucfirst($role).' '.$type.' '.substr(uniqid(), -5),
            'email' => $role.'-'.$type.'-'.uniqid().'@example.test',
            'password' => 'password',
            'role' => $role,
            'account_type' => $type,
            'organization_name' => $type === 'external' ? 'Mitra Uji' : null,
            'is_active' => true,
        ]);
    }

    private function makeArticle(User $owner, Channel $channel): Article
    {
        $author = Author::firstOrCreate(
            ['user_id' => $owner->id],
            ['name' => $owner->name, 'slug' => 'author-'.$owner->id]
        );

        return Article::create([
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'owner_id' => $owner->id,
            'title' => 'Artikel '.$owner->name,
            'slug' => 'artikel-'.$owner->id,
            'body' => '<p>Isi artikel</p>',
            'body_text' => 'Isi artikel',
            'status' => 'draft',
        ]);
    }

    public function test_external_editor_only_sees_and_edits_own_articles(): void
    {
        $channel = Channel::create(['name' => 'Nasional', 'slug' => 'nasional']);
        $externalA = $this->makeUser('editor', 'external');
        $externalB = $this->makeUser('editor', 'external');
        $articleA = $this->makeArticle($externalA, $channel);
        $articleB = $this->makeArticle($externalB, $channel);

        $this->actingAs($externalA)
            ->get(route('admin.articles.index'))
            ->assertOk()
            ->assertSee($articleA->title)
            ->assertDontSee($articleB->title);

        $this->actingAs($externalA)->get(route('admin.articles.edit', $articleB))->assertForbidden();
        $this->actingAs($externalA)->put(route('admin.articles.update', $articleB), [])->assertForbidden();
        $this->actingAs($externalA)->delete(route('admin.articles.destroy', $articleB))->assertForbidden();
        $this->actingAs($externalA)->get(route('admin.articles.edit', $articleA))
            ->assertRedirect(route('admin.articles.index', ['edit' => $articleA->id]));
    }

    public function test_author_cannot_delete_and_gets_draft_review_publish_only(): void
    {
        $channel = Channel::create(['name' => 'Ekonomi', 'slug' => 'ekonomi']);
        $authorUser = $this->makeUser('author');
        $article = $this->makeArticle($authorUser, $channel);

        $this->assertSame(['draft', 'review', 'published'], $authorUser->allowedArticleStatuses());
        $this->actingAs($authorUser)->delete(route('admin.articles.destroy', $article))->assertForbidden();
        $this->actingAs($authorUser)->post(route('admin.articles.transition', [$article, 'archived']))->assertForbidden();
        $this->actingAs($authorUser)->post(route('admin.articles.transition', [$article, 'review']))->assertRedirect();
    }

    public function test_external_account_cannot_access_internal_modules(): void
    {
        $external = $this->makeUser('editor', 'external');

        $this->actingAs($external)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($external)->post(route('admin.channels.store'), ['name' => 'Baru'])->assertForbidden();
        $this->actingAs($external)->post(route('admin.tags.store'), ['name' => 'Tag'])->assertForbidden();
    }

    public function test_internal_editor_sees_all_articles(): void
    {
        $channel = Channel::create(['name' => 'Politik', 'slug' => 'politik']);
        $editor = $this->makeUser('editor');
        $author = $this->makeUser('author');
        $article = $this->makeArticle($author, $channel);

        $this->actingAs($editor)
            ->get(route('admin.articles.index'))
            ->assertOk()
            ->assertSee($article->title);
    }
}
