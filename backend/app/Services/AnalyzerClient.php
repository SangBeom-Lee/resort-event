<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AnalyzerClient
{
    public function analyze(UploadedFile $file): array
    {
        $baseUrl = (string) config('services.analyzer.url', 'http://analyzer:8000');
        $url = rtrim($baseUrl, '/').'/analyze';

        $response = Http::timeout(60)
            ->attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName())
            ->post($url);

        if (! $response->successful()) {
            throw new RuntimeException($response->json('detail') ?? '이미지 분석에 실패했습니다.');
        }

        return $response->json();
    }
}
