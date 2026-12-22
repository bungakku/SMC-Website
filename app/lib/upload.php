<?php
declare(strict_types=1);

final class Upload
{
    private const IMG_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    private const DOC_EXT = [
        'pdf'  => '#^application/pdf$#',
        'doc'  => '#^application/(msword|vnd\.ms-office|x-ole-storage|CDFV2.*|octet-stream)$#',
        'docx' => '#^application/(vnd\.openxmlformats-officedocument\.wordprocessingml\.document|zip|octet-stream)$#',
        'xls'  => '#^application/(vnd\.ms-excel|vnd\.ms-office|x-ole-storage|CDFV2.*|octet-stream)$#',
        'xlsx' => '#^application/(vnd\.openxmlformats-officedocument\.spreadsheetml\.sheet|zip|octet-stream)$#',
        'ppt'  => '#^application/(vnd\.ms-powerpoint|vnd\.ms-office|x-ole-storage|CDFV2.*|octet-stream)$#',
        'pptx' => '#^application/(vnd\.openxmlformats-officedocument\.presentationml\.presentation|zip|octet-stream)$#',
        'csv'  => '#^(text/(plain|csv)|application/(csv|vnd\.ms-excel))$#',
        'txt'  => '#^text/plain$#',
    ];

    private static function dir(string $kind): array
    {
        $rel = 'uploads/' . $kind . '/' . date('Y') . '/' . date('m');
        $abs = ROOT . '/' . $rel;
        if (!is_dir($abs) && !mkdir($abs, 0755, true) && !is_dir($abs)) {
            throw new RuntimeException('Cannot create upload folder');
        }
        return [$rel, $abs];
    }

    private static function check(array $f, int $maxBytes): void
    {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $m = [UPLOAD_ERR_INI_SIZE => 'File is larger than the server allows.', UPLOAD_ERR_FORM_SIZE => 'File is too large.', UPLOAD_ERR_NO_FILE => 'No file selected.'];
            throw new RuntimeException($m[$f['error'] ?? 4] ?? 'Upload failed.');
        }
        if (!is_uploaded_file($f['tmp_name']) && PHP_SAPI !== 'cli') {
            throw new RuntimeException('Invalid upload.');
        }
        if ($f['size'] > $maxBytes) {
            throw new RuntimeException('File is too large (max ' . round($maxBytes / 1048576) . ' MB).');
        }
    }

    /** @return array media row (id, path, thumb, ...) */
    public static function image(array $f, string $title = ''): array
    {
        self::check($f, 12 * 1048576);
        $fi = new finfo(FILEINFO_MIME_TYPE);
        $mime = $fi->file($f['tmp_name']);
        if (!isset(self::IMG_MIME[$mime])) {
            throw new RuntimeException('Only JPG, PNG, GIF or WebP images are allowed.');
        }
        $info = @getimagesize($f['tmp_name']);
        if (!$info || $info[0] < 1 || $info[1] < 1) {
            throw new RuntimeException('Image is invalid.');
        }
        $lim = self::memoryBytes();
        $need = (int) ($info[0] * $info[1] * 4 * 3.2) + 32 * 1048576;   // decoded + 2 resized copies + overhead
        if ($info[0] * $info[1] > 40000000 || ($lim > 0 && $need > $lim)) {
            throw new RuntimeException('Image is too large to process (' . round($info[0] * $info[1] / 1000000, 1) . ' megapixels). Please resize it to under 4000 pixels wide and try again.');
        }
        $src = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
        if (!$src) {
            throw new RuntimeException('Could not read the image.');
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $ex = @exif_read_data($f['tmp_name']);
            $rot = [3 => 180, 6 => -90, 8 => 90][$ex['Orientation'] ?? 1] ?? 0;
            if ($rot) {
                $src = imagerotate($src, $rot, 0) ?: $src;
            }
        }
        $w = imagesx($src);
        $h = imagesy($src);
        [$rel, $abs] = self::dir('img');
        $base = bin2hex(random_bytes(8));
        $useWebp = function_exists('imagewebp');
        $ext = $useWebp ? 'webp' : ($mime === 'image/png' ? 'png' : 'jpg');

        $big = self::scaled($src, $w, $h, 1920);
        self::save($big, "$abs/$base.$ext", $ext);
        $bw = imagesx($big);
        $bh = imagesy($big);
        $thumb = self::scaled($src, $w, $h, 640);
        self::save($thumb, "$abs/$base-t.$ext", $ext);
        unset($src, $big, $thumb);   // GdImage objects are freed automatically

        $title = $title !== '' ? $title : pathinfo((string) $f['name'], PATHINFO_FILENAME);
        $row = [
            'kind' => 'image', 'title' => clean_text($title, 250), 'path' => "$rel/$base.$ext", 'thumb' => "$rel/$base-t.$ext",
            'mime' => $ext === 'webp' ? 'image/webp' : ($ext === 'png' ? 'image/png' : 'image/jpeg'),
            'size' => (int) filesize("$abs/$base.$ext"), 'width' => $bw, 'height' => $bh, 'created_at' => now(),
        ];
        $row['id'] = DB::insert('media', $row);
        return $row;
    }

    private static function memoryBytes(): int
    {
        $v = trim((string) ini_get('memory_limit'));
        if ($v === '' || $v === '-1') {
            return 0;
        }
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
    }

    private static function scaled(GdImage $src, int $w, int $h, int $max): GdImage
    {
        $r = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $r));
        $nh = max(1, (int) round($h * $r));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private static function save(GdImage $im, string $path, string $ext): void
    {
        $ok = match ($ext) {
            'webp' => imagewebp($im, $path, 82),
            'png'  => imagepng($im, $path, 6),
            default => (function () use ($im, $path) {
                $bg = imagecreatetruecolor(imagesx($im), imagesy($im));
                imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
                imagecopy($bg, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));
                return imagejpeg($bg, $path, 84);
            })(),
        };
        if (!$ok) {
            throw new RuntimeException('Could not save image.');
        }
        @chmod($path, 0644);
    }

    /** @return array media row for a document */
    public static function document(array $f, string $title = ''): array
    {
        self::check($f, 25 * 1048576);
        $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        if (!isset(self::DOC_EXT[$ext])) {
            throw new RuntimeException('Allowed documents: ' . implode(', ', array_keys(self::DOC_EXT)) . '.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
        if (!preg_match(self::DOC_EXT[$ext], $mime)) {
            throw new RuntimeException('File content does not match its extension.');
        }
        [$rel, $abs] = self::dir('docs');
        $name = bin2hex(random_bytes(10)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], "$abs/$name") && !(PHP_SAPI === 'cli' && copy($f['tmp_name'], "$abs/$name"))) {
            throw new RuntimeException('Could not store the file.');
        }
        @chmod("$abs/$name", 0644);
        $title = $title !== '' ? $title : pathinfo((string) $f['name'], PATHINFO_FILENAME);
        $row = ['kind' => 'doc', 'title' => clean_text($title, 250), 'path' => "$rel/$name", 'thumb' => null, 'mime' => $mime,
            'size' => (int) $f['size'], 'width' => null, 'height' => null, 'created_at' => now()];
        $row['id'] = DB::insert('media', $row);
        return $row;
    }

    public static function delete(int $id): void
    {
        $m = DB::one('SELECT * FROM media WHERE id = ?', [$id]);
        if (!$m) {
            return;
        }
        foreach (['path', 'thumb'] as $k) {
            $p = ROOT . '/' . $m[$k];
            if ($m[$k] && str_starts_with($m[$k], 'uploads/') && !str_contains($m[$k], '..') && is_file($p)) {
                @unlink($p);
            }
        }
        DB::exec('DELETE FROM media WHERE id = ?', [$id]);
    }
}
