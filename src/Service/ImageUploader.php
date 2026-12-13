<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Game\GameException;

/**
 * Speichert hochgeladene Bilder sicher: Der Inhalt wird mit GD dekodiert und
 * neu als PNG kodiert. So landet nie die Originaldatei (mit evtl. eingebettetem
 * Code) auf dem Server, und Dateiname sowie -typ bestimmt allein der Server.
 */
final class ImageUploader
{
    public const int MAX_UPLOAD_BYTES = 512 * 1024;
    public const int SIZE = 48;

    /** @param bool $requireHttpUpload false nur in Tests, in denen Dateien nicht per HTTP hochgeladen werden */
    public function __construct(
        private readonly string $publicDirectory,
        private readonly bool $requireHttpUpload = true,
    ) {}

    /** @param array{name: string, tmp_name: string, size: int, error: int}|null $file */
    public function store(?array $file, string $folder, int $id): string
    {
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            throw new GameException('Bitte wähle ein Bild aus.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK || ($this->requireHttpUpload && !is_uploaded_file($file['tmp_name']))) {
            throw new GameException('Das Hochladen ist fehlgeschlagen.');
        }
        if ($file['size'] > self::MAX_UPLOAD_BYTES) {
            throw new GameException('Das Bild darf höchstens 512 KB groß sein.');
        }

        $info = @getimagesize($file['tmp_name']);
        if ($info === false || !in_array($info[2], [IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new GameException('Erlaubte Dateitypen: JPG, GIF, PNG.');
        }
        if ($info[0] > 4000 || $info[1] > 4000) {
            throw new GameException('Das Bild ist zu groß (maximal 4000 × 4000 Pixel).');
        }

        $content = (string) file_get_contents($file['tmp_name']);
        $source = @imagecreatefromstring($content);
        if ($source === false) {
            throw new GameException('Das Bild konnte nicht gelesen werden.');
        }

        $target = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, (int) imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, 0, 0, self::SIZE, self::SIZE, imagesx($source), imagesy($source));

        $directory = $this->publicDirectory . '/uploads/' . $folder;
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Upload-Verzeichnis konnte nicht angelegt werden.');
        }
        imagepng($target, $directory . '/' . $id . '.png');

        return 'png';
    }

    public function delete(string $folder, int $id): void
    {
        $path = $this->publicDirectory . '/uploads/' . $folder . '/' . $id . '.png';
        if (is_file($path)) {
            unlink($path);
        }
    }
}
