<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CmsSectionController;
use App\Models\CmsSection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CmsHeroMediaUpdateTest extends TestCase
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

        Schema::create('cms_sections', function (Blueprint $table) {
            $table->id();
            $table->string('page');
            $table->string('section_key');
            $table->json('data');
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_a_single_hero_media_value_is_stored_for_both_hero_sections(): void
    {
        foreach (['hero', CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER] as $sectionKey) {
            $section = CmsSection::create([
                'page' => CmsSection::PAGE_NEW_HOME,
                'section_key' => $sectionKey,
                'data' => ['heroImage' => 'old-image.jpg', 'heroVideo' => 'old-video.mp4'],
                'is_active' => true,
            ]);

            app(CmsSectionController::class)->update(
                Request::create('/', 'PUT', [
                    'data' => [
                        'hero_media' => 'https://cdn.example.test/new-video.webm',
                        'heading' => 'Example heading',
                    ],
                    'is_active' => '1',
                ]),
                $section,
            );

            $section->refresh();
            self::assertSame('https://cdn.example.test/new-video.webm', $section->data['hero_media']);
            self::assertArrayNotHasKey('heroImage', $section->data);
            self::assertArrayNotHasKey('heroVideo', $section->data);

            app(CmsSectionController::class)->update(
                Request::create('/', 'PUT', [
                    'data' => [
                        'hero_media' => 'https://cdn.example.test/new-image.jpg',
                        'heading' => 'Example heading',
                    ],
                    'is_active' => '1',
                ]),
                $section,
            );

            $section->refresh();
            self::assertSame('https://cdn.example.test/new-image.jpg', $section->data['hero_media']);
            self::assertArrayNotHasKey('heroImage', $section->data);
            self::assertArrayNotHasKey('heroVideo', $section->data);
        }
    }

    public function test_cms_api_normalizes_existing_hero_media_fields(): void
    {
        CmsSection::create([
            'page' => 'hero-media-test',
            'section_key' => 'hero',
            'data' => ['heroImage' => 'https://cdn.example.test/legacy-image.jpg', 'heroVideo' => ''],
            'is_active' => true,
        ]);
        CmsSection::create([
            'page' => 'hero-media-test',
            'section_key' => CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER,
            'data' => ['heroImage' => '', 'heroVideo' => 'https://cdn.example.test/legacy-video.mp4'],
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/cms/hero-media-test')
            ->assertOk()
            ->assertJsonPath('sections.hero.hero_media', 'https://cdn.example.test/legacy-image.jpg')
            ->assertJsonPath('sections.hero.is_video', false)
            ->assertJsonPath('sections.'.CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER.'.hero_media', 'https://cdn.example.test/legacy-video.mp4')
            ->assertJsonPath('sections.'.CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER.'.is_video', true)
            ->assertJsonMissingPath('sections.hero.heroImage')
            ->assertJsonMissingPath('sections.hero.heroVideo')
            ->assertJsonMissingPath('sections.'.CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER.'.heroImage')
            ->assertJsonMissingPath('sections.'.CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER.'.heroVideo');
    }
}
