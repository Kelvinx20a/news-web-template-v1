<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('channels', fn(Blueprint $t) => [$t->id(),$t->string('name'),$t->string('slug')->unique(),$t->text('description')->nullable(),$t->unsignedSmallInteger('sort_order')->default(0),$t->boolean('show_in_menu')->default(true),$t->boolean('is_active')->default(true),$t->timestamps()]);
  Schema::create('authors', fn(Blueprint $t) => [$t->id(),$t->string('name'),$t->string('slug')->unique(),$t->string('job_title')->nullable(),$t->text('bio')->nullable(),$t->timestamps()]);
  Schema::create('tags', fn(Blueprint $t) => [$t->id(),$t->string('name'),$t->string('slug')->unique(),$t->timestamps()]);
  Schema::create('articles', function(Blueprint $t){$t->id();$t->foreignId('channel_id')->constrained();$t->foreignId('author_id')->constrained();$t->string('title',160);$t->string('slug',190)->unique();$t->string('kicker',60)->nullable();$t->string('deck',300)->nullable();$t->text('excerpt')->nullable();$t->longText('body');$t->longText('body_text');$t->unsignedSmallInteger('read_minutes')->default(1);$t->string('image_url')->nullable();$t->enum('status',['draft','review','published','archived'])->default('published');$t->timestamp('published_at')->nullable();$t->boolean('is_featured')->default(false);$t->boolean('is_breaking')->default(false);$t->boolean('is_editors_pick')->default(false);$t->boolean('is_opinion')->default(false);$t->boolean('show_in_lensa')->default(false);$t->unsignedInteger('views_total')->default(0);$t->timestamps();$t->index(['status','published_at']);});
  Schema::create('article_tag', fn(Blueprint $t) => [$t->foreignId('article_id')->constrained()->cascadeOnDelete(),$t->foreignId('tag_id')->constrained()->cascadeOnDelete(),$t->primary(['article_id','tag_id'])]);
 }
 public function down(): void { Schema::dropIfExists('article_tag');Schema::dropIfExists('articles');Schema::dropIfExists('tags');Schema::dropIfExists('authors');Schema::dropIfExists('channels'); }
};
