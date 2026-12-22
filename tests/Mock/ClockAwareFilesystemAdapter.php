<?php

declare(strict_types=1);

namespace App\Tests\Mock;

use Psr\Clock\ClockInterface;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

/**
 * FilesystemAdapter à horloge injectable, réservé aux tests.
 *
 * Le FilesystemAdapter de Symfony n'accepte pas d'horloge — seul l'ArrayAdapter
 * en propose une — et calcule ses dates d'expiration avec time() (FilesystemTrait).
 * Ce doublant reprend doFetch(), doSave(), doHave() et prune() en remplaçant
 * time() par l'horloge injectée, et reproduit le calcul de chemin privé de
 * FilesystemCommonTrait::getFile() (xxh128 de la classe appelante et de la clé,
 * deux premiers caractères en sous-répertoires, sous-répertoire « @ » pour un
 * namespace vide) afin de rester cohérent avec les méthodes héritées
 * doDelete()/doClear() et avec le format de fichier de production : première
 * ligne expiresAt (0 = jamais), deuxième ligne la clé urlencodée, puis la valeur
 * sérialisée. Les valeurs sont sérialisées directement, comme le fait
 * DefaultMarshaller lorsque l'extension igbinary est absente.
 */
final class ClockAwareFilesystemAdapter extends FilesystemAdapter
{
    private readonly string $dir;

    public function __construct(private readonly ClockInterface $clock, string $directory)
    {
        // Même résolution que FilesystemCommonTrait::init() : chemin résolu puis
        // sous-répertoire « @ » pour un namespace vide.
        $this->dir = (realpath($directory) ?: $directory).\DIRECTORY_SEPARATOR.'@'.\DIRECTORY_SEPARATOR;

        parent::__construct('', 0, $directory);
    }

    /**
     * @param array<array-key, string> $ids
     *
     * @return array<string, mixed>
     */
    protected function doFetch(array $ids): array
    {
        $values = [];
        $now = $this->now();

        foreach ($ids as $id) {
            $file = $this->path($id);
            if (!is_file($file)) {
                continue;
            }

            $handle = @fopen($file, 'r');
            if (!\is_resource($handle)) {
                continue;
            }

            $expiresAt = (int) fgets($handle);
            if ($expiresAt && $now >= $expiresAt) {
                fclose($handle);
                @unlink($file);

                continue;
            }

            $key = rawurldecode(rtrim((string) fgets($handle)));
            $value = stream_get_contents($handle);
            fclose($handle);

            if ($key === $id && \is_string($value)) {
                $values[$id] = unserialize($value);
            }
        }

        return $values;
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return list<array-key>
     */
    protected function doSave(array $values, int $lifetime): array
    {
        $expiresAt = $lifetime ? $this->now() + $lifetime : 0;
        $failed = [];

        foreach ($values as $id => $value) {
            $data = $expiresAt."\n".rawurlencode((string) $id)."\n".serialize($value);

            if (!@file_put_contents($this->path($id, true), $data)) {
                $failed[] = $id;
            }
        }

        return $failed;
    }

    protected function doHave(string $id): bool
    {
        return [] !== $this->doFetch([$id]);
    }

    public function prune(): bool
    {
        $now = $this->now();
        $pruned = true;

        foreach ($this->scan() as $file) {
            $handle = @fopen($file, 'r');
            if (!\is_resource($handle)) {
                continue;
            }

            $expiresAt = (int) fgets($handle);
            fclose($handle);

            if ($expiresAt && $now >= $expiresAt) {
                $pruned = (@unlink($file) || !file_exists($file)) && $pruned;
            }
        }

        return $pruned;
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }

    /**
     * @return iterable<string>
     */
    private function scan(): iterable
    {
        if (!is_dir($this->dir)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile()) {
                yield $file->getPathname();
            }
        }
    }

    /**
     * Reproduit FilesystemCommonTrait::getFile(), privé dans symfony/cache 8.1.
     */
    private function path(string $id, bool $mkdir = false): string
    {
        $hash = str_replace('/', '-', base64_encode(hash('xxh128', self::class.$id, true)));
        $dir = $this->dir.strtoupper($hash[0].\DIRECTORY_SEPARATOR.$hash[1].\DIRECTORY_SEPARATOR);

        if ($mkdir && !is_dir($dir)) {
            @mkdir($dir, 0o777, true);
        }

        return $dir.substr($hash, 2, 20);
    }
}
