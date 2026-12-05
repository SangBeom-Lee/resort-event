<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Laravel 앱에서 Python OCR 분석 서비스로 이미지를 전달하는 클라이언트입니다.
 */
class AnalyzerClient
{
    /**
     * 업로드 이미지를 analyzer /analyze 엔드포인트에 전송하고 JSON 결과를 받습니다.
     *
     * @param UploadedFile $file
     * @return array
     */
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
