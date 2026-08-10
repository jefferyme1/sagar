<?php
namespace App\Helpers;

/**
 * UploadHelper - shared safe upload utility for GDP evidence files.
 *
 * This helper centralises file validation and naming so modules do not
 * hand-roll upload rules. It intentionally stores files under /uploads
 * using generated names only; original filenames are never trusted as
 * filesystem names.
 */
class UploadHelper
{
    public const DEFAULT_EXTENSIONS = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png'];
    public const IMAGE_EXTENSIONS = ['jpg','jpeg','png','gif','webp'];
    public const DOCUMENT_EXTENSIONS = ['pdf','doc','docx','xls','xlsx','csv','txt'];

    /**
     * Validate and store an uploaded file.
     *
     * @param string $inputName The $_FILES field name.
     * @param string $folder Folder under /uploads, e.g. "documents" or "training".
     * @param array $options Optional: allowed_extensions, max_bytes, prefix, required.
     * @return array{path:?string,error:?string,original_name:?string,size:int,extension:?string,checksum:?string,mime:?string}
     */
    public static function store(string $inputName, string $folder, array $options = []): array
    {
        $required = (bool)($options['required'] ?? false);
        $maxBytes = (int)($options['max_bytes'] ?? (20 * 1024 * 1024));
        $allowed = array_map('strtolower', $options['allowed_extensions'] ?? self::DEFAULT_EXTENSIONS);
        $prefix = self::safePrefix($options['prefix'] ?? strtoupper($folder));

        if (empty($_FILES[$inputName]['name'])) {
            return [
                'path' => null,
                'error' => $required ? 'File is required.' : null,
                'original_name' => null,
                'size' => 0,
                'extension' => null,
                'checksum' => null,
                'mime' => null,
            ];
        }

        $file = $_FILES[$inputName];
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return self::resultError('Upload failed with error code ' . (int)($file['error'] ?? -1), $file);
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0) {
            return self::resultError('Uploaded file is empty.', $file);
        }
        if ($size > $maxBytes) {
            return self::resultError('Uploaded file is too large. Maximum is ' . self::humanBytes($maxBytes) . '.', $file);
        }

        $original = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!$ext || !in_array($ext, $allowed, true)) {
            return self::resultError('Unsupported file type. Allowed: ' . implode(', ', $allowed) . '.', $file);
        }

        $tmp = (string)($file['tmp_name'] ?? '');
        $magicError = self::validateMagicBytes($tmp, $ext);
        if ($magicError !== null) {
            return self::resultError($magicError, $file);
        }

        $mvcRoot = dirname(__DIR__, 2);
        $safeFolder = trim(preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $folder), '/');
        if ($safeFolder === '' || str_contains($safeFolder, '..')) {
            return self::resultError('Invalid upload folder.', $file);
        }

        // Prefer private storage outside the web-served uploads tree (directive §6).
        $basePrivate = $mvcRoot . '/storage/private';
        $dir = $basePrivate . '/' . $safeFolder;
        $relativePrefix = 'storage/private/' . $safeFolder;
        if (!is_dir($basePrivate) && !@mkdir($basePrivate, 0750, true)) {
            // Fall back to legacy uploads/ if private root cannot be created.
            $basePrivate = $mvcRoot . '/uploads';
            $dir = $basePrivate . '/' . $safeFolder;
            $relativePrefix = 'uploads/' . $safeFolder;
        }

        if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
            return self::resultError('Could not create upload folder.', $file);
        }
        if (!is_writable($dir)) {
            return self::resultError('Upload folder is not writable.', $file);
        }

        $filename = sprintf('%s_%s_%s.%s', $prefix, date('Ymd_His'), bin2hex(random_bytes(6)), $ext);
        $dest = $dir . '/' . $filename;
        if (!move_uploaded_file($tmp, $dest)) {
            return self::resultError('Could not save uploaded file.', $file);
        }

        @chmod($dest, 0640);

        $scan = \App\Services\MalwareScanService::scanFile($dest);
        if (!$scan['ok']) {
            @unlink($dest);
            return self::resultError($scan['message'] ?: 'File failed malware scan.', $file);
        }

        $checksum = hash_file('sha256', $dest) ?: null;
        $mime = null;
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($dest) ?: null;
        }
        return [
            'path' => $relativePrefix . '/' . $filename,
            'error' => null,
            'original_name' => $original,
            'size' => $size,
            'extension' => $ext,
            'checksum' => $checksum,
            'mime' => $mime,
        ];
    }

    /** Resolve a stored relative path to an absolute filesystem path (private or legacy). */
    public static function absolutePath(string $relativePath): ?string
    {
        $rel = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return null;
        }
        if (!str_starts_with($rel, 'uploads/') && !str_starts_with($rel, 'storage/private/')) {
            return null;
        }
        $full = dirname(__DIR__, 2) . '/' . $rel;
        return is_file($full) ? $full : null;
    }

    /** Commercial Pilot P1.6: retain evidence files on record delete; malware quarantine still unlinks in store(). */
    public static function deleteIfLocal(?string $relativePath): bool
    {
        return false;
    }

    public static function humanBytes(int $bytes): string
    {
        $units = ['B','KB','MB','GB'];
        $value = max(0, $bytes);
        $i = 0;
        while ($value >= 1024 && $i < count($units) - 1) { $value /= 1024; $i++; }
        return round($value, 2) . ' ' . $units[$i];
    }

    /**
     * Reject disguised executables/HTML by verifying file magic bytes match the declared extension.
     */
    private static function validateMagicBytes(string $tmpPath, string $ext): ?string
    {
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return 'Invalid upload temp file.';
        }
        $head = @file_get_contents($tmpPath, false, null, 0, 8);
        if ($head === false || $head === '') {
            return 'Could not read uploaded file.';
        }

        if ($ext === 'pdf') {
            return str_starts_with($head, '%PDF') ? null : 'File content does not match a valid PDF.';
        }

        if (in_array($ext, ['jpg', 'jpeg'], true)) {
            return str_starts_with($head, "\xFF\xD8\xFF") ? null : 'File content does not match a valid JPEG image.';
        }

        if ($ext === 'png') {
            return str_starts_with($head, "\x89PNG\r\n\x1a\n") ? null : 'File content does not match a valid PNG image.';
        }

        if ($ext === 'gif') {
            return (str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a'))
                ? null
                : 'File content does not match a valid GIF image.';
        }

        if (in_array($ext, ['doc', 'docx', 'xls', 'xlsx'], true)) {
            if (str_starts_with($head, "PK\x03\x04")) {
                return null;
            }
            if ($ext === 'xls' && str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE0")) {
                return null;
            }
            if ($ext === 'doc' && str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE0")) {
                return null;
            }
            return 'File content does not match a valid Office document.';
        }

        return null;
    }

    private static function resultError(string $message, array $file): array
    {
        $mime = null;
        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp !== '' && is_uploaded_file($tmp) && class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmp) ?: null;
        }
        return [
            'path' => null,
            'error' => $message,
            'original_name' => isset($file['name']) ? (string)$file['name'] : null,
            'size' => (int)($file['size'] ?? 0),
            'extension' => isset($file['name']) ? strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) : null,
            'checksum' => null,
            'mime' => $mime,
        ];
    }

    private static function safePrefix(string $prefix): string
    {
        $prefix = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $prefix) ?: 'UPLOAD';
        return trim($prefix, '_-') ?: 'UPLOAD';
    }
}
