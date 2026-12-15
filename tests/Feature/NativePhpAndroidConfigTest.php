<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NativePhpAndroidConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_nativephp_android_configuration_and_notebooklm_assets_are_present(): void
    {
        $this->assertSame('/learn', config('nativephp.start_url'));
        $this->assertSame('datalingo', config('nativephp.deeplink_scheme'));
        $this->assertSame('#5E4AE3', config('nativephp.android.theme.color_primary'));
        $this->assertSame(['ar', 'en'], config('nativephp.supported_locales'));

        $this->assertFileExists(public_path('icon.png'));
        $this->assertFileExists(public_path('splash.png'));
        $this->assertFileExists(public_path('splash-dark.png'));
        $this->assertFileExists(base_path('ANDROID_NATIVEPHP.md'));
        $this->assertDirectoryExists(base_path('nativephp/android'));

        $iconSize = getimagesize(public_path('icon.png'));
        $splashSize = getimagesize(public_path('splash.png'));
        $this->assertSame([1024, 1024], [$iconSize[0], $iconSize[1]]);
        $this->assertSame([1080, 1920], [$splashSize[0], $splashSize[1]]);

        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('DataLingo', $manifest['short_name']);
        $this->assertSame('#5E4AE3', $manifest['theme_color']);
    }

    public function test_glossary_and_lesson_player_include_webview_speech_fallback_and_nonblocking_fonts(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create();
        $term = Term::factory()->for($module)->create(['english_term' => 'Schema definition']);
        $lesson = Lesson::factory()->for($module)->create(['is_published' => true]);
        Question::factory()->for($lesson)->for($term)->create(['order_index' => 1]);

        $this->actingAs($user);

        $this->get(route('glossary'))
            ->assertOk()
            ->assertSee('speech-notice')
            ->assertSee('notifySpeechUnavailable')
            ->assertSee('media="print"', escape: false);

        $this->get(route('lesson.play', $lesson))
            ->assertOk()
            ->assertSee('speech-notice')
            ->assertSee('pickEnglishVoice')
            ->assertSee('media="print"', escape: false);
    }
}
