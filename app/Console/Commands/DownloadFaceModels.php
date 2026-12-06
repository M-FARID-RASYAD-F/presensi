<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class DownloadFaceModels extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'face:download-models {--force : Timpa file model jika sudah ada} {--path= : Direktori tujuan penyimpanan file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengunduh bobot model face-api.js resmi ke public/models/';

    /**
     * URL dasar repositori resmi bobot face-api.js.
     */
    protected const BASE_URL = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/';

    /**
     * Daftar file bobot model yang dibutuhkan sistem.
     *
     * @var list<string>
     */
    protected const MODEL_FILES = [
        // Tiny Face Detector
        'tiny_face_detector_model-weights_manifest.json',
        'tiny_face_detector_model-shard1',

        // Face Landmark 68 Net
        'face_landmark_68_model-weights_manifest.json',
        'face_landmark_68_model-shard1',

        // Face Recognition Net
        'face_recognition_model-weights_manifest.json',
        'face_recognition_model-shard1',
        'face_recognition_model-shard2',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $targetDirectory = (string) ($this->option('path') ?: public_path('models'));
        $force = (bool) $this->option('force');

        $this->components->info("Memeriksa direktori tujuan: {$targetDirectory}");

        if (! File::exists($targetDirectory)) {
            File::makeDirectory($targetDirectory, 0755, true);
            $this->components->twoColumnDetail('Direktori dibuat', $targetDirectory);
        }

        $totalFiles = count(self::MODEL_FILES);
        $downloaded = 0;
        $skipped = 0;

        foreach (self::MODEL_FILES as $file) {
            $destinationPath = $targetDirectory.DIRECTORY_SEPARATOR.$file;
            $fileUrl = self::BASE_URL.$file;

            if (File::exists($destinationPath) && ! $force) {
                $this->components->twoColumnDetail($file, '<fg=yellow;options=bold>SUDAH ADA (Dilewati)</>');
                $skipped++;

                continue;
            }

            $fileSuccess = false;
            $this->components->task("Mengunduh {$file}", function () use ($fileUrl, $destinationPath, &$fileSuccess) {
                $response = Http::withoutVerifying()
                    ->timeout(120)
                    ->retry(3, 200)
                    ->get($fileUrl);

                if (! $response->successful()) {
                    return false;
                }

                File::put($destinationPath, $response->body());
                $fileSuccess = true;

                return true;
            });

            if ($fileSuccess) {
                $downloaded++;
            } else {
                $this->components->error("Gagal mengunduh {$file} dari {$fileUrl}");

                return self::FAILURE;
            }
        }

        $this->components->info("Selesai! Berhasil diunduh: {$downloaded}, Dilewati: {$skipped}, Total: {$totalFiles}");

        return self::SUCCESS;
    }
}
