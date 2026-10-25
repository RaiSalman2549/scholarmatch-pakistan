<?php
declare(strict_types=1);
final class UploadService {
    public static function validate(string $path, string $originalName, int $size): string {
        if ($size<1 || $size>2*1024*1024) throw new InvalidArgumentException('Logo must be smaller than 2 MB.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
        $types=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
        if (!isset($types[$mime]) || !in_array(strtolower(pathinfo($originalName,PATHINFO_EXTENSION)), ['png','jpg','jpeg','webp'],true)) throw new InvalidArgumentException('Upload a PNG, JPEG or WebP image.');
        $info=@getimagesize($path);
        if (!$info || $info[0]>4000 || $info[1]>4000) throw new InvalidArgumentException('Image dimensions must be at most 4000 × 4000.');
        return $types[$mime];
    }
    public static function store(array $file): ?string {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
        if ($file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('The upload failed. Try a smaller image.');
        $ext=self::validate($file['tmp_name'],$file['name'],(int)$file['size']);
        $name=bin2hex(random_bytes(20)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'],ROOT . '/public/uploads/' . $name)) throw new RuntimeException('Unable to store uploaded image.');
        return 'uploads/' . $name;
    }
}
