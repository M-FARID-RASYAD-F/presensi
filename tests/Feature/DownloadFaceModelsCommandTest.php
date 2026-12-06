<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DownloadFaceModelsCommandTest extends TestCase
{
    public function test_artisan_download_models_command_downloads_files(): void
    {
        $testPath = storage_path('framework/testing/models');
        File::ensureDirectoryExists($testPath);

        $mockBody = 'dummy-model-binary-content';

        Http::fake([
            'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/*' => Http::response($mockBody, 200),
        ]);

        $this->artisan('face:download-models', [
            '--force' => true,
            '--path' => $testPath,
        ])->assertSuccessful();

        $this->assertFileExists($testPath.'/tiny_face_detector_model-weights_manifest.json');
        $this->assertFileExists($testPath.'/face_landmark_68_model-weights_manifest.json');
        $this->assertFileExists($testPath.'/face_recognition_model-weights_manifest.json');

        // Cleanup
        File::deleteDirectory($testPath);
    }
}
