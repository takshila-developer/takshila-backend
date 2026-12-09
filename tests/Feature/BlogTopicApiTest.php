<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\BlogTopic;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BlogTopicApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('blog_topics', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('cover_image')->nullable();
            $table->json('faqs')->nullable();
            $table->timestamps();
        });

        Schema::create('blogs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->nullable();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('content');
            $table->string('author_name')->nullable();
            $table->text('author_about')->nullable();
            $table->string('author_image')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url')->nullable();
            $table->json('sections')->nullable();
            $table->json('left_cta_section')->nullable();
            $table->json('sources')->nullable();
            $table->text('citation_text')->nullable();
            $table->string('thumbnail')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_blog_index_includes_topics_with_the_latest_published_blog(): void
    {
        $topic = $this->topic();
        $this->blog($topic, 'older-post', '2026-01-01 10:00:00');
        $latest = $this->blog($topic, 'latest-post', '2026-02-01 10:00:00');
        $this->blog($topic, 'draft-post', null, false);

        $response = $this->getJson('/api/v1/blog');

        $response->assertOk()
            ->assertJsonPath('data.topics.0.slug', 'learning')
            ->assertJsonPath('data.topics.0.latest_blog.id', $latest->id)
            ->assertJsonPath('data.blogs.0.slug', 'latest-post');
    }

    public function test_topic_endpoint_returns_published_blog_summaries_and_numbered_faqs(): void
    {
        $topic = $this->topic();
        $this->blog($topic, 'published-post', '2026-02-01 10:00:00');
        $this->blog($topic, 'draft-post', null, false);

        $response = $this->getJson('/api/v1/blog/topics/learning');

        $response->assertOk()
            ->assertJsonPath('data.topic.title', 'Learning')
            ->assertJsonPath('data.blogs.0.slug', 'published-post')
            ->assertJsonMissingPath('data.blogs.0.content')
            ->assertJsonPath('data.faqs.0', [
                'number' => 1,
                'question' => 'What is learning?',
                'answer' => 'Learning is a process.',
            ])
            ->assertJsonCount(1, 'data.blogs')
            ->assertJsonCount(2, 'data.faqs');
    }

    private function topic(): BlogTopic
    {
        return BlogTopic::create([
            'title' => 'Learning',
            'slug' => 'learning',
            'faqs' => [
                ['question' => 'What is learning?', 'answer' => 'Learning is a process.'],
                ['question' => 'Why learn?', 'answer' => 'To build knowledge.'],
            ],
        ]);
    }

    private function blog(BlogTopic $topic, string $slug, ?string $publishedAt, bool $isPublished = true): Blog
    {
        return Blog::create([
            'topic_id' => $topic->id,
            'title' => str_replace('-', ' ', ucfirst($slug)),
            'slug' => $slug,
            'content' => '<p>Blog content.</p>',
            'meta_description' => 'Blog summary.',
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);
    }
}
