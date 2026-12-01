<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de imágenes clave (Key Images) incrustables en el informe médico PDF.
 */
class ReportKeyImageModel extends Model
{
    public const MAX_PER_STUDY = 3;
    public const BASE_SUBDIR   = 'uploads/key_images';

    protected $table         = 'report_key_images';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'study_instance_uid',
        'uploaded_by_user_id',
        'stored_path',
        'caption',
        'sort_order',
        'mime_type',
        'file_size',
        'created_at',
    ];

    /**
     * Devuelve las imágenes clave de un estudio ordenadas por sort_order ASC, id ASC.
     *
     * @return list<array<string, mixed>>
     */
    public function forStudy(string $studyUid): array
    {
        return $this->where('study_instance_uid', $studyUid)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    public function countForStudy(string $studyUid): int
    {
        return (int) $this->where('study_instance_uid', $studyUid)->countAllResults();
    }

    public function nextSortOrder(string $studyUid): int
    {
        $row = $this->selectMax('sort_order')
            ->where('study_instance_uid', $studyUid)
            ->first();

        return ((int) ($row['sort_order'] ?? 0)) + 1;
    }

    public static function baseDir(): string
    {
        return rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::BASE_SUBDIR;
    }

    /**
     * Resuelve de forma segura la ruta absoluta de una imagen clave dentro de uploads/key_images/.
     */
    public static function resolveAbsolutePath(string $storedPath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', trim($storedPath)), '/');
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            return null;
        }

        $baseDir = self::baseDir();
        $full    = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $real    = realpath($full);
        $realBase = realpath($baseDir);

        if ($real === false || $realBase === false) {
            return null;
        }

        if (! str_starts_with($real, $realBase . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return is_file($real) ? $real : null;
    }

    /**
     * Elimina una imagen clave (registro en BD + archivo en disco + carpeta del estudio si queda vacía).
     *
     * @param array<string, mixed> $row
     */
    public function deleteImageAndFile(array $row): bool
    {
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0) {
            return false;
        }

        $absPath = self::resolveAbsolutePath((string) ($row['stored_path'] ?? ''));
        $this->delete($id);

        if ($absPath !== null && is_file($absPath)) {
            @unlink($absPath);
            self::pruneEmptyParentDirs(dirname($absPath));
        }

        return true;
    }

    /**
     * Elimina todas las imágenes clave asociadas a un estudio (BD + archivos en disco).
     */
    public function deleteAllForStudy(string $studyUid): void
    {
        $rows = $this->forStudy($studyUid);
        foreach ($rows as $row) {
            $this->deleteImageAndFile($row);
        }
    }

    /**
     * Limpia directorios vacíos (carpeta del estudio, mes, año) sin borrar nunca la raíz key_images/.
     */
    private static function pruneEmptyParentDirs(string $dir): void
    {
        $realBase = realpath(self::baseDir());
        if ($realBase === false) {
            return;
        }

        $current = realpath($dir);
        for ($depth = 0; $depth < 3; $depth++) {
            if ($current === false || $current === $realBase || ! str_starts_with($current, $realBase . DIRECTORY_SEPARATOR)) {
                break;
            }
            $entries = @scandir($current);
            if ($entries === false || count($entries) > 2) {
                break;
            }
            $parent = dirname($current);
            if (! @rmdir($current)) {
                break;
            }
            $current = realpath($parent);
        }
    }
}
