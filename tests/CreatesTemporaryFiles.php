<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

trait CreatesTemporaryFiles
{
    /** @var list<string> */
    private array $temporaryDirectories = [];

    private function temporaryFile(string $name, string $contents): string
    {
        $directory = sys_get_temp_dir() . '/nocustpay-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $this->temporaryDirectories[] = $directory;
        $path = $directory . '/' . $name;
        file_put_contents($path, $contents);

        return $path;
    }

    /**
     * @after
     */
    protected function removeTemporaryFiles(): void
    {
        foreach ($this->temporaryDirectories as $directory) {
            array_map('unlink', glob($directory . '/*') ?: []);
            rmdir($directory);
        }

        $this->temporaryDirectories = [];
    }
}
