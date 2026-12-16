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
            $table->text('description')->nullable();
            $table->boolean('coming_soon')->default(false);
            $table->json('faqs')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key_name')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group_name')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('blogs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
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
            $table->string('read_time', 50)->nullable();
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
            ->assertJsonPath('data.topics.0.description', 'Learn the fundamentals.')
            ->assertJsonPath('data.topics.0.coming_soon', true)
            ->assertJsonPath('data.topics.0.blog_count', 2)
            ->assertJsonPath('data.topics.0.latest_blog.id', $latest->id)
            ->assertJsonPath('data.topics.0.latest_blog.description', 'Blog description.')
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
            ->assertJsonPath('data.topic.description', 'Learn the fundamentals.')
            ->assertJsonPath('data.topic.coming_soon', true)
            ->assertJsonPath('data.blogs.0.slug', 'published-post')
            ->assertJsonPath('data.blogs.0.description', 'Blog description.')
            ->assertJsonMissingPath('data.blogs.0.content')
            ->assertJsonPath('data.faqs.0', [
                'number' => 1,
                'question' => 'What is learning?',
                'answer' => 'Learning is a process.',
                'blog' => null,
            ])
            ->assertJsonCount(1, 'data.blogs')
            ->assertJsonCount(2, 'data.faqs');
    }

    public function test_blog_detail_returns_description(): void
    {
        $topic = $this->topic();
        $this->blog($topic, 'published-post', '2026-02-01 10:00:00');

        $response = $this->getJson('/api/v1/blog/published-post');

        $response->assertOk()
            ->assertJsonPath('data.blog.description', 'Blog description.');
    }

    public function test_blog_index_returns_marked_answer_box_excerpt_and_read_time(): void
    {
        $topic = $this->topic();
        $this->blog(
            $topic,
            'excerpt-post',
            '2026-02-01 10:00:00',
            true,
            [
                [
                    'title' => 'Answer',
                    'blocks' => [[
                        'type' => 'highlight',
                        'variant' => 'box',
                        'label' => 'The short answer',
                        'body' => 'This is the cover excerpt.',
                        'is_excerpt' => true,
                    ]],
                ],
            ],
        );

        $response = $this->getJson('/api/v1/blog');

        $response->assertOk()
            ->assertJsonPath('data.blogs.0.excerpt', 'This is the cover excerpt.')
            ->assertJsonPath('data.blogs.0.read_time', '1 min read')
            ->assertJsonPath('data.blogs.0.published_at', '2026-02-01 10:00:00');
    }

    public function test_blog_index_returns_custom_read_time(): void
    {
        $topic = $this->topic();
        $this->blog(
            $topic,
            'custom-read-time',
            '2026-02-01 10:00:00',
            true,
            [],
            '9 min read',
        );

        $response = $this->getJson('/api/v1/blog');

        $response->assertOk()
            ->assertJsonPath('data.blogs.0.read_time', '9 min read');
    }

    public function test_blog_index_returns_total_answers_from_published_blogs(): void
    {
        $topic = $this->topic();
        $this->blog(
            $topic,
            'published-post',
            '2026-02-01 10:00:00',
            true,
            [
                [
                    'blocks' => [[
                        'type' => 'faq',
                        'items' => [
                            ['q' => 'First?', 'a' => 'First answer.'],
                            ['q' => 'Second?', 'a' => 'Second answer.'],
                        ],
                    ]],
                ],
            ],
        );
        $this->blog(
            $topic,
            'draft-post',
            null,
            false,
            [
                [
                    'blocks' => [[
                        'type' => 'faq',
                        'items' => [['q' => 'Draft?', 'a' => 'Draft answer.']],
                    ]],
                ],
            ],
        );

        $response = $this->getJson('/api/v1/blog');

        $response->assertOk()
            ->assertJsonPath('data.total_answers', 2);
    }

    public function test_blog_index_returns_global_journal_faqs(): void
    {
        Blog::setGlobalFaqs([
            ['question' => 'What is the journal?', 'answer' => 'A collection of guides.'],
        ]);

        $response = $this->getJson('/api/v1/blog');

        $response->assertOk()
            ->assertJsonPath('data.faqs.0.question', 'What is the journal?')
            ->assertJsonPath('data.faqs.0.answer', 'A collection of guides.');
    }

    private function topic(): BlogTopic
    {
        return BlogTopic::create([
            'title' => 'Learning',
            'slug' => 'learning',
            'description' => 'Learn the fundamentals.',
            'coming_soon' => true,
            'faqs' => [
                ['question' => 'What is learning?', 'answer' => 'Learning is a process.'],
                ['question' => 'Why learn?', 'answer' => 'To build knowledge.'],
            ],
        ]);
    }

    private function blog(
        BlogTopic $topic,
        string $slug,
        ?string $publishedAt,
        bool $isPublished = true,
        array $sections = [],
        ?string $readTime = null,
    ): Blog
    {
        return Blog::create([
            'topic_id' => $topic->id,
            'title' => str_replace('-', ' ', ucfirst($slug)),
            'description' => 'Blog description.',
            'slug' => $slug,
            'content' => '<p>Blog content.</p>',
            'sections' => $sections,
            'read_time' => $readTime,
            'meta_description' => 'Blog summary.',
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);
    }
}
