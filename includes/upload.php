<?php
/**
 * Safe image uploads into /uploads/<folder>/ with random file names.
 */

const UPLOAD_MAX_BYTES = 3 * 1024 * 1024;
const UPLOAD_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

/**
 * Store an uploaded image. Returns [path|null, error|null].
 * path is project-relative, e.g. "uploads/products/ab12...png".
 * Returns [null, null] when no file was chosen.
 */
function store_image_upload(?array $file, string $folder): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'The image could not be uploaded (error code ' . (int) $file['error'] . ').'];
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        return [null, 'Images must be 3 MB or smaller.'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return [null, 'Invalid upload.'];
    }

    $info = @getimagesize($file['tmp_name']);
    $mime = class_exists('finfo')
        ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])
        : ($info['mime'] ?? '');
    if (!isset(UPLOAD_TYPES[$mime]) || $info === false) {
        return [null, 'Please upload a JPG, PNG, WEBP or GIF image.'];
    }

    $folder = preg_replace('/[^a-z0-9_-]/i', '', $folder);
    $dir = ROOT_PATH . '/uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return [null, 'Upload folder is not writable.'];
    }

    $name = bin2hex(random_bytes(16)) . '.' . UPLOAD_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Could not save the uploaded image.'];
    }
    return ['uploads/' . $folder . '/' . $name, null];
}

/** Delete a previously uploaded file (never touches bundled theme images). */
function delete_upload(?string $path): void
{
    $path = (string) $path;
    if (strpos($path, 'uploads/') !== 0 || strpos($path, '..') !== false) {
        return;
    }
    $full = ROOT_PATH . '/' . $path;
    if (is_file($full)) {
        @unlink($full);
    }
}
