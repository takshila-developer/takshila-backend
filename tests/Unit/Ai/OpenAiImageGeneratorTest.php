<?php

namespace Tests\Unit\Ai;

use App\Services\Ai\ImageGeneration\OpenAiImageGenerator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAiImageGeneratorTest extends TestCase
{
    private ?string $originalKey = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalKey = $_SERVER['OPENAI_API_KEY'] ?? null;
        $_SERVER['OPENAI_API_KEY'] = 'sk-test';
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png-bytes')]]])]);
    }

    protected function tearDown(): void
    {
        if ($this->originalKey === null) {
            unset($_SERVER['OPENAI_API_KEY']);
        } else {
            $_SERVER['OPENAI_API_KEY'] = $this->originalKey;
        }

        parent::tearDown();
    }

    public function test_a_reference_image_is_edited_instead_of_ignored(): void
    {
        $result = (new OpenAiImageGenerator)->generate('Change only the centre stone', [
            'reference_image_base64' => 'UkVG',
            'reference_image_mime' => 'image/png',
            'sketch_image_base64' => 'U0tFVENI',
        ]);

        $this->assertSame('png-bytes', $result->imageBinary);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/images/edits'
            && $request['prompt'] === 'Change only the centre stone'
            && $request['images'] === [
                ['image_url' => 'data:image/png;base64,UkVG'],
                ['image_url' => 'data:image/jpeg;base64,U0tFVENI'],
            ]);
    }

    public function test_without_an_image_it_is_a_fresh_generation(): void
    {
        (new OpenAiImageGenerator)->generate('A twisted band ring', []);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/images/generations'
            && ! isset($request['images']));
    }
}
