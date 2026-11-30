<?php

namespace App\Services;

use App\Core\App;

/** Nahrávky: ktoré texty diktát potrebuje, ich výroba, uloženie a podávanie prehliadaču. */
final class Audio
{
    /**
     * Všetky texty, ktoré treba k diktátu nahrať: každá veta celá a jej časti (ak ich má viac).
     * Kľúč je označenie nahrávky v adrese: "s3" = štvrtá veta, "s3c1" = jej druhá časť.
     * @return array<string, string>
     */
    public static function clipTexts(array $dictation): array
    {
        $clips = [];
        foreach ($dictation['sentences'] as $si => $sentence) {
            $clips["s{$si}"] = $sentence['text'];
            if (count($sentence['chunks']) > 1) {
                foreach ($sentence['chunks'] as $ci => $chunk) {
                    $clips["s{$si}c{$ci}"] = $chunk;
                }
            }
        }
        return $clips;
    }

    public static function hash(string $text): string
    {
        return hash('sha256', $text);
    }

    private static function relativePath(int $voiceId, string $hash): string
    {
        return "{$voiceId}/" . substr($hash, 0, 2) . "/{$hash}.mp3";
    }

    private static function absolutePath(string $relative): string
    {
        return App::$root . '/storage/audio/' . $relative;
    }

    /** Cesta k hotovej nahrávke, alebo null. */
    public static function existing(int $voiceId, string $text): ?string
    {
        $path = db()->value('SELECT path FROM audio_clips WHERE voice_id = ? AND text_hash = ?', [$voiceId, self::hash($text)]);
        return $path && is_file(self::absolutePath($path)) ? self::absolutePath($path) : null;
    }

    /**
     * Vráti cestu k nahrávke; ak ešte neexistuje, vyrobí ju. Súbežné požiadavky na ten istý text
     * čakajú na jednu výrobu (zámok v databáze), aby sa neplatilo dvakrát.
     * @throws TtsException
     */
    public static function ensure(array $voice, string $text, string $purpose, ?int $userId = null, ?int $dictationId = null): string
    {
        if ($path = self::existing((int) $voice['id'], $text)) {
            return $path;
        }
        $hash = self::hash($text);
        $lock = "clip:{$voice['id']}:" . substr($hash, 0, 40);
        if (!db()->value('SELECT GET_LOCK(?, 45)', [$lock])) {
            throw new TtsException('Hlas sa práve pripravuje. Skús to o chvíľu.');
        }
        try {
            if ($path = self::existing((int) $voice['id'], $text)) {
                return $path;
            }
            $audio = Tts::synthesize($text, $voice['eleven_voice_id'], $voice['model']);
            $relative = self::relativePath((int) $voice['id'], $hash);
            $absolute = self::absolutePath($relative);
            if (!is_dir(dirname($absolute))) {
                mkdir(dirname($absolute), 0775, true);
            }
            file_put_contents($absolute, $audio, LOCK_EX);
            db()->run(
                'INSERT INTO audio_clips (voice_id, text_hash, chars, bytes, path, created_at) VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE bytes = VALUES(bytes), path = VALUES(path)',
                [(int) $voice['id'], $hash, mb_strlen($text), strlen($audio), $relative, now()],
            );
            Usage::recordTts($purpose, $userId, $dictationId, mb_strlen($text), $voice['model']);
            return $absolute;
        } finally {
            db()->run('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    /** Prepočíta, koľko nahrávok diktátu je pre daný hlas hotových, a uloží stav. */
    public static function refreshStatus(array $dictation, int $voiceId, string $error = ''): array
    {
        $clips = self::clipTexts($dictation);
        $done = 0;
        foreach ($clips as $text) {
            if (self::existing($voiceId, $text)) {
                $done++;
            }
        }
        $status = $done === count($clips) ? 'ready' : ($error !== '' ? 'error' : 'pending');
        db()->run(
            'INSERT INTO dictation_audio (dictation_id, voice_id, status, clips_total, clips_done, error, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), clips_total = VALUES(clips_total),
               clips_done = VALUES(clips_done), error = VALUES(error), updated_at = VALUES(updated_at)',
            [(int) $dictation['id'], $voiceId, $status, count($clips), $done, mb_substr($error, 0, 255), now()],
        );
        return ['status' => $status, 'done' => $done, 'total' => count($clips)];
    }

    /** Počet znakov, ktoré treba ešte nahrať, aby bol diktát daným hlasom kompletný. */
    public static function missingChars(array $dictation, int $voiceId): int
    {
        $chars = 0;
        foreach (self::clipTexts($dictation) as $text) {
            if (!self::existing($voiceId, $text)) {
                $chars += mb_strlen($text);
            }
        }
        return $chars;
    }

    /** Pošle MP3 súbor vrátane podpory čiastočných požiadaviek (Range), ktoré vyžaduje Safari. */
    public static function serve(string $file): never
    {
        $size = filesize($file);
        $start = 0;
        $end = $size - 1;
        header('Content-Type: audio/mpeg');
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, max-age=2592000, immutable');
        header_remove('Pragma');

        if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $range)) {
            if ($range[1] === '' && $range[2] !== '') {
                $start = max(0, $size - (int) $range[2]);
            } else {
                $start = (int) $range[1];
                $end = $range[2] !== '' ? min((int) $range[2], $size - 1) : $end;
            }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header("Content-Range: bytes */{$size}");
                exit;
            }
            http_response_code(206);
            header("Content-Range: bytes {$start}-{$end}/{$size}");
        }
        header('Content-Length: ' . ($end - $start + 1));
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            $handle = fopen($file, 'rb');
            fseek($handle, $start);
            echo fread($handle, $end - $start + 1);
            fclose($handle);
        }
        exit;
    }
}
