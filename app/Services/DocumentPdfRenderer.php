<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class DocumentPdfRenderer
{
    public function render(array $record): string
    {
        $record['dean_position'] = $this->deanPositionForPdf($record);
        $workingDirectory = storage_path('framework/pdf/'.Str::uuid());
        File::ensureDirectoryExists($workingDirectory);

        $htmlPath = $workingDirectory.DIRECTORY_SEPARATOR.'document.html';
        $pdfPath = $workingDirectory.DIRECTORY_SEPARATOR.'document.pdf';
        $profilePath = $workingDirectory.DIRECTORY_SEPARATOR.'browser-profile';

        try {
            $formTypeCode = (string) ($record['form_type_code'] ?? 'CC-ITED-06');
            if ($formTypeCode === 'CC-CN-02') {
                $view = 'portal.network-account-document-pdf';
            } elseif ($formTypeCode === 'CC-CN-03') {
                $view = 'portal.network-group-mail-document-pdf';
            } elseif ($formTypeCode === 'CC-CN-04') {
                $view = 'portal.network-group-mail-change-document-pdf';
            } elseif (in_array($formTypeCode, ['CC-CN-05', 'CC-CN-06'], true)) {
                $view = 'portal.network-device-ip-document-pdf';
            } elseif (str_starts_with($formTypeCode, 'CC-CN-')) {
                $view = 'portal.network-document-pdf';
            } else {
                $view = match ($formTypeCode) {
                    'CC-ITED-01' => 'portal.website-document-pdf',
                    'CC-ITED-02' => 'portal.website-contact-change-document-pdf',
                    'CC-ITED-04' => 'portal.website-storage-document-pdf',
                    'CC-ITED-05' => 'portal.emeeting-document-pdf',
                    default => 'portal.document-pdf',
                };
            }
            File::put($htmlPath, view($view, compact('record'))->render());

            $command = [
                $this->browserPath(),
                '--headless=new',
                '--disable-gpu',
                '--disable-extensions',
                '--disable-background-networking',
                '--disable-default-apps',
                '--hide-scrollbars',
                '--allow-file-access-from-files',
                '--no-pdf-header-footer',
                '--print-to-pdf-no-header',
                '--run-all-compositor-stages-before-draw',
                '--user-data-dir='.$profilePath,
                '--print-to-pdf='.$pdfPath,
                $this->fileUrl($htmlPath),
            ];

            if (config('document-pdf.no_sandbox', false)) {
                array_splice($command, 1, 0, [
                    '--no-sandbox',
                    '--disable-dev-shm-usage',
                ]);
            }

            $process = new Process($command, null, [
                'HOME' => $workingDirectory,
                'XDG_CONFIG_HOME' => $workingDirectory.DIRECTORY_SEPARATOR.'xdg-config',
                'XDG_CACHE_HOME' => $workingDirectory.DIRECTORY_SEPARATOR.'xdg-cache',
            ]);
            $process->setTimeout((float) config('document-pdf.timeout', 60));
            $process->mustRun();

            abort_unless(File::isFile($pdfPath), 500, 'ไม่สามารถสร้างเอกสาร PDF ได้');
            $contents = File::get($pdfPath);
            abort_unless(str_starts_with($contents, '%PDF-'), 500, 'ไฟล์ PDF ที่สร้างไม่สมบูรณ์');

            return $contents;
        } finally {
            $this->deleteWorkingDirectory($workingDirectory);
        }
    }

    private function deanPositionForPdf(array $record): ?string
    {
        $position = trim((string) ($record['dean_position'] ?? ''));
        if ($position === '') {
            return null;
        }

        return ! empty($record['dean_is_acting']) && ! str_starts_with($position, 'รักษาการแทน')
            ? 'รักษาการแทน'.$position
            : $position;
    }

    private function deleteWorkingDirectory(string $workingDirectory): void
    {
        for ($attempt = 0; $attempt < 5 && File::isDirectory($workingDirectory); $attempt++) {
            File::deleteDirectory($workingDirectory);

            if (File::isDirectory($workingDirectory)) {
                usleep(100_000);
            }
        }
    }

    private function browserPath(): string
    {
        $configuredPath = config('document-pdf.browser_path');
        $candidates = array_filter([
            is_string($configuredPath) ? trim($configuredPath) : null,
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/google-chrome-stable',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
        ]);

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException('ไม่พบ Chrome หรือ Edge สำหรับสร้างเอกสาร PDF');
    }

    private function fileUrl(string $path): string
    {
        return 'file:///'.str_replace(['\\', ' '], ['/', '%20'], $path);
    }
}
