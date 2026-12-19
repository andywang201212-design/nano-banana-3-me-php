<?php

declare(strict_types=1);

namespace NanoBanana3Me;

use InvalidArgumentException;

/**
 * Offline helpers for planning work in Nano Banana 3 (https://nanobanana-3.me/).
 * No network calls are made.
 */
final class PromptHelper
{
    public const HOMEPAGE = 'https://nanobanana-3.me/';
    public const ASPECT_RATIOS = ['1:1', '4:3', '3:4', '16:9', '9:16', '3:2', '2:3'];
    public const RESOLUTIONS = ['1K' => 1024, '2K' => 2048, '4K' => 4096, '8K' => 8192];
    public const MAX_PROMPT_CHARS = 20000;
    public const MAX_UPLOAD_BYTES = 31457280; // 30 MB

    private static function clean(?string $v): string
    {
        $v = trim((string) $v);
        return rtrim(rtrim($v, '.'));
    }

    /** Build a structured text-to-image prompt. */
    public static function buildPrompt(string $subject, ?string $style = null, ?string $composition = null, ?string $lighting = null, ?string $camera = null, array $text = []): string
    {
        $subject = self::clean($subject);
        if ($subject === '') {
            throw new InvalidArgumentException('Subject must not be empty.');
        }
        $parts = [$subject];
        foreach (['Style' => $style, 'Composition' => $composition, 'Lighting' => $lighting, 'Camera' => $camera] as $label => $value) {
            if (self::clean($value) !== '') {
                $parts[] = $label . ': ' . self::clean($value);
            }
        }
        $quoted = array_values(array_filter(array_map([self::class, 'clean'], $text), static fn ($t) => $t !== ''));
        if ($quoted !== []) {
            $parts[] = 'Render this text exactly as written: ' . implode(', ', array_map(static fn ($t) => '"' . $t . '"', $quoted));
        }
        $prompt = implode(' ', array_map(static fn ($p) => preg_match('/[.!?]$/', $p) ? $p : $p . '.', $parts));
        if (mb_strlen($prompt) > self::MAX_PROMPT_CHARS) {
            throw new InvalidArgumentException('Prompt exceeds ' . self::MAX_PROMPT_CHARS . ' characters.');
        }
        return $prompt;
    }

    /** Build an edit instruction that names what must stay unchanged. */
    public static function editInstruction(string $change, array $keep = []): string
    {
        $change = self::clean($change);
        if ($change === '') {
            throw new InvalidArgumentException('Change must not be empty.');
        }
        $sentence = mb_strtoupper(mb_substr($change, 0, 1)) . mb_substr($change, 1);
        if (!preg_match('/[.!?]$/', $sentence)) {
            $sentence .= '.';
        }
        $kept = array_values(array_filter(array_map([self::class, 'clean'], $keep), static fn ($k) => $k !== ''));
        return $kept === [] ? $sentence : $sentence . ' Keep unchanged: ' . implode(', ', $kept) . '.';
    }

    /** Nominal [width, height] for an aspect ratio and resolution tier. */
    public static function dimensions(string $ratio, string $resolution = '1K'): array
    {
        if (!in_array($ratio, self::ASPECT_RATIOS, true)) {
            throw new InvalidArgumentException('Unsupported aspect ratio: ' . $ratio);
        }
        $tier = strtoupper($resolution);
        if (!isset(self::RESOLUTIONS[$tier])) {
            throw new InvalidArgumentException('Unsupported resolution: ' . $resolution);
        }
        $long = self::RESOLUTIONS[$tier];
        [$rw, $rh] = array_map('intval', explode(':', $ratio));
        $short = (int) round($long * min($rw, $rh) / max($rw, $rh));
        return $rw >= $rh ? [$long, $short] : [$short, $long];
    }

    /** Check a reference photo: JPEG, PNG or WebP and at most 30 MB. Returns the format. */
    public static function validateUpload(string $path): string
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException('File not found: ' . $path);
        }
        if (filesize($path) > self::MAX_UPLOAD_BYTES) {
            throw new InvalidArgumentException('File exceeds 30 MB.');
        }
        $head = (string) file_get_contents($path, false, null, 0, 12);
        if (strncmp($head, "\xFF\xD8\xFF", 3) === 0) {
            return 'jpeg';
        }
        if (strncmp($head, "\x89PNG\r\n\x1a\n", 8) === 0) {
            return 'png';
        }
        if (strncmp($head, 'RIFF', 4) === 0 && substr($head, 8, 4) === 'WEBP') {
            return 'webp';
        }
        throw new InvalidArgumentException('Unsupported format (use JPEG, PNG or WebP).');
    }
}
