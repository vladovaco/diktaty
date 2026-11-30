<?php

namespace App\Services;

/** Prevod textu na reč cez ElevenLabs. */
final class Tts
{
    private const API = 'https://api.elevenlabs.io';
    private const BUSY_RETRIES = 3;

    /**
     * @return string MP3 dáta
     * @throws TtsException
     */
    public static function synthesize(string $text, string $elevenVoiceId, string $model): string
    {
        if (config('elevenlabs.driver') === 'fake') {
            return self::fakeAudio();
        }
        $body = ['text' => $text, 'model_id' => $model];
        // Modely Multilingual vyberajú jazyk z textu; ostatným ho treba povedať, inak krátku časť prečítajú cudzím prízvukom.
        if (!str_starts_with($model, 'eleven_multilingual')) {
            $body['language_code'] = 'sk';
        }
        $path = '/v1/text-to-speech/' . rawurlencode($elevenVoiceId) . '?output_format=' . rawurlencode((string) config('elevenlabs.output_format'));

        for ($attempt = 0; ; $attempt++) {
            [$status, $response] = self::request('POST', $path, $body);
            if ($status === 200) {
                return $response;
            }
            if ($status === 429 && $attempt < self::BUSY_RETRIES) {
                usleep(700000 * (2 ** $attempt));
                continue;
            }
            if (($status === 400 || $status === 422) && isset($body['language_code'])) {
                unset($body['language_code']);   // model, ktorý jazykový kód neprijíma
                continue;
            }
            throw self::error($status, $response);
        }
    }

    /** Hlasy v účte ElevenLabs; slovenské ako prvé. */
    public static function listVoices(): array
    {
        if (config('elevenlabs.driver') === 'fake') {
            return [
                ['id' => 'fake_peter', 'name' => 'Peter (ukážkový)', 'slovak' => true],
                ['id' => 'fake_zita', 'name' => 'Zita (ukážková)', 'slovak' => true],
            ];
        }
        $voices = [];
        $token = '';
        for ($page = 0; $page < 5; $page++) {
            $query = 'page_size=100&include_total_count=false' . ($token !== '' ? '&next_page_token=' . rawurlencode($token) : '');
            [$status, $response] = self::request('GET', '/v2/voices?' . $query);
            if ($status !== 200) {
                throw self::error($status, $response);
            }
            $data = json_decode($response, true) ?: [];
            foreach ($data['voices'] ?? [] as $voice) {
                $slovak = ($voice['labels']['language'] ?? '') === 'sk';
                foreach ($voice['verified_languages'] ?? [] as $language) {
                    $slovak = $slovak || ($language['language'] ?? '') === 'sk';
                }
                $voices[] = ['id' => $voice['voice_id'], 'name' => $voice['name'], 'slovak' => $slovak];
            }
            if (empty($data['has_more']) || empty($data['next_page_token'])) {
                break;
            }
            $token = $data['next_page_token'];
        }
        usort($voices, fn ($a, $b) => [$b['slovak'], $a['name']] <=> [$a['slovak'], $b['name']]);
        return $voices;
    }

    /** Modely, ktoré vedia po slovensky. */
    public static function listModels(): array
    {
        $fallback = [
            ['id' => 'eleven_multilingual_v2', 'name' => 'Eleven Multilingual v2'],
            ['id' => 'eleven_flash_v2_5', 'name' => 'Eleven Flash v2.5'],
        ];
        if (config('elevenlabs.driver') === 'fake') {
            return $fallback;
        }
        [$status, $response] = self::request('GET', '/v1/models');
        $models = [];
        foreach ($status === 200 ? (json_decode($response, true) ?: []) : [] as $model) {
            $languages = array_column($model['languages'] ?? [], 'language_id');
            if (!empty($model['can_do_text_to_speech']) && in_array('sk', $languages, true)) {
                $models[] = ['id' => $model['model_id'], 'name' => $model['name']];
            }
        }
        return $models ?: $fallback;
    }

    /** @return array{0: int, 1: string} stavový kód a telo odpovede */
    private static function request(string $method, string $path, ?array $body = null): array
    {
        $curl = curl_init(self::API . $path);
        $headers = ['xi-api-key: ' . config('elevenlabs.api_key')];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($response === false) {
            throw new TtsException('Nepodarilo sa spojiť so službou hlasu.', 0, curl_error($curl));
        }
        return [$status, (string) $response];
    }

    private static function error(int $status, string $response): TtsException
    {
        $detail = json_decode($response, true)['detail'] ?? null;
        $code = is_array($detail) ? (string) ($detail['status'] ?? $detail['code'] ?? '') : '';
        $text = is_array($detail) ? (string) ($detail['message'] ?? '') : (string) $detail;

        $message = match (true) {
            str_contains($code, 'quota') => 'V službe hlasu sa minuli kredity.',
            $status === 401 || $status === 403 => 'Služba hlasu nie je správne nastavená.',
            $status === 402 => 'Tento hlas alebo model nie je v pláne ElevenLabs dostupný.',
            $status === 404 || str_contains($code, 'voice_not_found') => 'Hlas sa v účte ElevenLabs nenašiel.',
            $status === 429 => 'Služba hlasu je práve vyťažená. Skús to o chvíľu.',
            default => "Hlas sa nepodarilo pripraviť (chyba {$status}).",
        };
        return new TtsException($message, $status, $text);
    }

    /** Krátke pípnutie namiesto reči – na vývoj a testy (elevenlabs.driver = 'fake'). */
    private static function fakeAudio(): string
    {
        return (string) file_get_contents(\App\Core\App::$root . '/database/fake-clip.mp3');
    }
}
