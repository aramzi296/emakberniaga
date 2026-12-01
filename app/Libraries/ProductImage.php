<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Services;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ProductImage
{
    private const DIRECTORY = 'uploads/products/';
    private const FORMATS = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];

    public function save(?UploadedFile $file): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $file->isValid() || $file->getSize() > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Foto harus berhasil diunggah dan berukuran maksimal 5 MB.');
        }
        $source = $file->getTempName();
        $image = @getimagesize($source);
        if ($image === false || ! isset(self::FORMATS[$image[2]]) || $file->getMimeType() !== self::FORMATS[$image[2]]) {
            throw new InvalidArgumentException('Gunakan foto JPEG, PNG, atau WebP.');
        }
        if ($image[0] * $image[1] > 12_000_000) {
            throw new InvalidArgumentException('Resolusi foto maksimal 12 megapiksel.');
        }

        $path = self::DIRECTORY . bin2hex(random_bytes(16)) . '.webp';
        $folder = FCPATH . self::DIRECTORY;
        if (! is_dir($folder) && ! @mkdir($folder, 0755, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder foto produk belum bisa ditulis.');
        }

        try {
            $processor = Services::image('gd', null, false)->withFile($source);
            if ($image[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $processor->reorient(true);
            }
            if (max($image[0], $image[1]) > 800) {
                $processor->resize(800, 800, true);
            }
            if (! $processor->convert(IMAGETYPE_WEBP)->save(FCPATH . $path, 75)
                || ! is_file(FCPATH . $path) || filesize(FCPATH . $path) === 0) {
                throw new RuntimeException('Foto WebP belum tersimpan.');
            }
        } catch (Throwable $error) {
            $this->remove($path);
            log_message('error', 'Gagal mengolah foto produk: {error}', ['error' => $error->getMessage()]);
            throw new InvalidArgumentException('Foto belum bisa diproses. Coba gunakan foto lain.', 0, $error);
        }

        return $path;
    }

    public function remove(?string $path): void
    {
        if ($path !== null && preg_match('#\Auploads/products/[a-f0-9]{32}\.webp\z#', $path)
            && is_file(FCPATH . $path) && ! @unlink(FCPATH . $path)) {
            log_message('error', 'Gagal menghapus foto produk yang sudah diganti.');
        }
    }
}
