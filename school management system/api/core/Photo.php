<?php
declare(strict_types=1);

/** Safe photo handling: re-encodes uploads to a small JPEG and stores them in the shared `photos` table. */
final class Photo
{
    private const MAX_BYTES = 3_000_000;
    private const MAX_SIDE  = 480;

    /** @return array{0:string,1:string}|string  [mime, bytes] or an error message */
    public static function fromDataUrl(string $dataUrl): array|string
    {
        if (!preg_match('#^data:image/(jpeg|png|webp);base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
            return 'Please upload a JPEG, PNG or WebP image.';
        }
        $bytes = base64_decode(preg_replace('/\s+/', '', $m[2]), true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return 'The image is invalid or larger than 3 MB.';
        }
        $info = @getimagesizeFromString($bytes);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return 'The file is not a valid image.';
        }
        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($bytes);
            if ($src === false) {
                return 'The image could not be read.';
            }
            $w = imagesx($src);
            $h = imagesy($src);
            $s = min(1, self::MAX_SIDE / max($w, $h));
            $nw = max(1, (int) round($w * $s));
            $nh = max(1, (int) round($h * $s));
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            ob_start();
            imagejpeg($dst, null, 85);
            $out = (string) ob_get_clean();
            return ['image/jpeg', $out];
        }
        return $info[2] === IMAGETYPE_JPEG ? ['image/jpeg', $bytes] : 'The server cannot process this image type. Please upload a JPEG.';
    }

    public static function save(string $entity, int $id, string $mime, string $bytes): void
    {
        Db::run('DELETE FROM photos WHERE entity = ? AND entity_id = ?', [$entity, $id]);
        Db::insert('photos', ['entity' => $entity, 'entity_id' => $id, 'mime' => $mime, 'data' => new Lob($bytes), 'updated_at' => Db::now()]);
    }

    /** @return array{0:string,1:string}|null */
    public static function load(string $entity, int $id): ?array
    {
        $row = Db::one('SELECT mime, data FROM photos WHERE entity = ? AND entity_id = ?', [$entity, $id]);
        if (!$row) {
            return null;
        }
        $d = $row['data'];
        if (is_resource($d)) {
            $d = stream_get_contents($d);
        }
        return [(string) $row['mime'], (string) $d];
    }
}
