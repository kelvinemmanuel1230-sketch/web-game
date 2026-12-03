<?php

declare(strict_types=1);

/**
 * Utilidades para las imágenes de las publicaciones del blog.
 */

const POST_IMAGE_MAX_BYTES = 2097152; // 2 MB
const POST_IMAGE_MAX_COUNT = 3;
const POST_IMAGE_MAX_PIXELS = 24000000; // 24 MP

function post_upload_dir(): string
{
    return dirname(__DIR__) . '/storage/uploads/posts';
}

/** @return array<string, string> MIME => extensión */
function post_image_mime_map(): array
{
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
}

function post_image_is_allowed_mime(string $mime): bool
{
    return isset(post_image_mime_map()[$mime]);
}

function post_image_storage_path(string $fileName): ?string
{
    $dir = realpath(post_upload_dir());
    if ($dir === false) {
        return null;
    }

    $full = realpath($dir . DIRECTORY_SEPARATOR . basename($fileName));
    if ($full === false || !str_starts_with($full, $dir . DIRECTORY_SEPARATOR) || !is_file($full)) {
        return null;
    }

    return $full;
}

function post_image_is_animated(string $path, string $mime): bool
{
    $data = @file_get_contents($path);
    if (!is_string($data) || $data === '') {
        return false;
    }

    return match ($mime) {
        'image/gif' => gif_is_animated($data),
        'image/webp' => webp_is_animated($data),
        'image/png' => apng_is_animated($data),
        default => false,
    };
}

function gif_is_animated(string $data): bool
{
    $length = strlen($data);
    if ($length < 14 || (substr($data, 0, 6) !== 'GIF87a' && substr($data, 0, 6) !== 'GIF89a')) {
        return false;
    }

    $pos = 13;
    $packed = ord($data[10]);
    if (($packed & 0x80) !== 0) {
        $pos += 3 * (2 << ($packed & 0x07));
    }

    $frames = 0;
    while ($pos < $length) {
        $block = ord($data[$pos]);

        if ($block === 0x3B) { // Trailer
            break;
        }

        if ($block === 0x21) { // Extensión
            $pos++;
            if ($pos >= $length) {
                break;
            }
            $pos++; // Etiqueta de la extensión

            while ($pos < $length) {
                $size = ord($data[$pos]);
                $pos++;
                if ($size === 0) {
                    break;
                }
                $pos += $size;
            }
            continue;
        }

        if ($block === 0x2C) { // Descriptor de imagen
            $frames++;
            if ($frames > 1) {
                return true;
            }

            $pos++;
            if ($pos + 9 > $length) {
                break;
            }

            $packed = ord($data[$pos + 8]);
            $pos += 9;

            if (($packed & 0x80) !== 0) {
                $pos += 3 * (2 << ($packed & 0x07));
            }

            if ($pos >= $length) {
                break;
            }
            $pos++; // Tamaño mínimo del código LZW

            while ($pos < $length) {
                $size = ord($data[$pos]);
                $pos++;
                if ($size === 0) {
                    break;
                }
                $pos += $size;
            }
            continue;
        }

        break;
    }

    return false;
}

function webp_is_animated(string $data): bool
{
    $length = strlen($data);
    if ($length < 12 || substr($data, 0, 4) !== 'RIFF' || substr($data, 8, 4) !== 'WEBP') {
        return false;
    }

    $pos = 12;
    while ($pos + 8 <= $length) {
        $id = substr($data, $pos, 4);
        $size = unpack('V', substr($data, $pos + 4, 4))[1] ?? 0;
        $pos += 8;

        if ($id === 'ANIM' || $id === 'ANMF') {
            return true;
        }

        $pos += $size + ($size % 2);
    }

    return false;
}

function apng_is_animated(string $data): bool
{
    $length = strlen($data);
    if ($length < 16 || substr($data, 0, 8) !== "\x89PNG\r\n\x1a\n") {
        return false;
    }

    $pos = 8;
    while ($pos + 12 <= $length) {
        $size = unpack('N', substr($data, $pos, 4))[1] ?? 0;
        $type = substr($data, $pos + 4, 4);

        if ($type === 'acTL') {
            return true;
        }
        if ($type === 'IDAT' || $type === 'IEND') {
            return false;
        }

        $pos += 12 + $size;
    }

    return false;
}

/** @param array<int, array<string, mixed>> $images */
function post_media_delete_files(array $images): void
{
    foreach ($images as $image) {
        $fileName = is_string($image['file_name'] ?? null) ? $image['file_name'] : '';
        if ($fileName === '') {
            continue;
        }
        $path = post_image_storage_path($fileName);
        if ($path !== null) {
            @unlink($path);
        }
    }
}

/** @param array<string, mixed> $image */
function post_image_alt(array $image, string $username): string
{
    $alt = trim((string) ($image['alt_text'] ?? ''));
    if ($alt !== '') {
        return $alt;
    }

    return 'Imagen publicada por ' . $username;
}
