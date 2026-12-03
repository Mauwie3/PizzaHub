<?php
// Photos that admins upload. Every file is checked before it is saved.
const PHOTO_FOLDER = 'images/uploads';
const PHOTO_MAX_BYTES = 5 * 1024 * 1024;
const PHOTO_MAX_PIXELS = 16000000;

function uploadedPhotos(): array {
    $photos = [];
    foreach (glob(__DIR__ . '/../' . PHOTO_FOLDER . '/*') ?: [] as $path) {
        $file = basename($path);
        if (!preg_match('/^([a-z0-9_]+)_[0-9a-f]{8}\.(jpg|png|webp)$/D', $file, $match)) continue;
        $photos[PHOTO_FOLDER . '/' . $file] = ucwords(str_replace('_', ' ', $match[1])) . ' (uploaded)';
    }
    return $photos;
}

function photoWasSent(): bool {
    return isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

// When a form is bigger than the server allows, PHP throws the whole form away.
function formWasTooLarge(): bool {
    return !$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

// Saves the photo and returns its path. Returns null and fills $error when the photo is not accepted.
function savePhoto(string $pizzaName, string &$error): ?string {
    $tooLarge = 'The photo is too large. Use one that is 5 MB or smaller.';
    $wrongType = 'Use a JPG, PNG, or WebP photo.';
    $failed = 'The photo could not be uploaded. Please try again.';
    $file = $_FILES['photo'];
    if (!is_int($file['error'])) { $error = 'Choose one photo.'; return null; }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) { $error = $tooLarge; return null; }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) { $error = $failed; return null; }
    if ($file['size'] > PHOTO_MAX_BYTES) { $error = $tooLarge; return null; }

    // Look at what is inside the file. Its name and its claimed type are not trusted.
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) { $error = $wrongType; return null; }
    [$width, $height] = $info;
    if ($width < 300 || $height < 200) { $error = 'The photo is too small. Use one that is at least 300 by 200 pixels.'; return null; }
    if ($width * $height > PHOTO_MAX_PIXELS) { $error = 'The photo has too many pixels. Use a smaller version.'; return null; }

    $folder = __DIR__ . '/../' . PHOTO_FOLDER;
    if (!is_dir($folder) && !@mkdir($folder, 0755, true) && !is_dir($folder)) { $error = $failed; return null; }
    $slug = trim(substr(trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($pizzaName)), '_'), 0, 40), '_') ?: 'pizza';
    $name = $slug . '_' . bin2hex(random_bytes(4));
    $saved = shrinkPhoto($file['tmp_name'], $info[2], $width, $height, $folder . '/' . $name);
    if ($saved === false) { $error = $wrongType; return null; }
    if ($saved === null) {
        $saved = $name . '.' . $types[$info[2]];
        if (!@move_uploaded_file($file['tmp_name'], $folder . '/' . $saved)) { $error = $failed; return null; }
    }
    @chmod($folder . '/' . $saved, 0644);
    return PHOTO_FOLDER . '/' . $saved;
}

// Redraws the photo at a web-friendly size. Returns the file name, false for a broken photo,
// or null when this server has no image tools (the checked photo is then saved as it is).
function shrinkPhoto(string $source, int $type, int $width, int $height, string $target): string|false|null {
    $readers = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!function_exists($readers[$type]) || !function_exists('imagejpeg')) return null;
    $photo = @$readers[$type]($source);
    if (!$photo) return false;
    $newWidth = min(1200, $width);
    $newHeight = max(1, (int)round($height * $newWidth / $width));
    $canvas = imagecreatetruecolor($newWidth, $newHeight);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 0x29, 0x29, 0x29));
    imagecopyresampled($canvas, $photo, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    $file = $target . '.jpg';
    return @imagejpeg($canvas, $file, 82) ? basename($file) : false;
}

// Used only when the pizza itself could not be saved after its photo was.
function removePhoto(?string $path): void {
    if ($path !== null && array_key_exists($path, uploadedPhotos())) @unlink(__DIR__ . '/../' . $path);
}
