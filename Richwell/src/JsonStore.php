<?php

declare(strict_types=1);

class JsonStore
{
    private string $dataDir;
    private string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');
        $this->dataDir  = $this->basePath . '/data';
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
    }

    public function getDataDir(): string
    {
        return $this->dataDir;
    }

    public function read(string $name, $default = null)
    {
        $path = $this->dataDir . '/' . $name;
        if (!is_file($path)) {
            return $default;
        }
        $fp = @fopen($path, 'rb');
        if ($fp === false) {
            return $default;
        }
        try {
            if (!flock($fp, LOCK_SH)) {
                return $default;
            }
            $raw  = stream_get_contents($fp);
            flock($fp, LOCK_UN);
            $data = json_decode($raw ?: '', true);
            return $data === null ? $default : $data;
        } finally {
            fclose($fp);
        }
    }

    public function write(string $name, $data): bool
    {
        $path = $this->dataDir . '/' . $name;
        $tmp  = $path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }

        $lockPath = $path . '.lock';
        $lockFp   = @fopen($lockPath, 'c+');
        if ($lockFp === false) {
            return false;
        }
        try {
            if (!flock($lockFp, LOCK_EX)) {
                return false;
            }
            if (file_put_contents($tmp, $json) === false) {
                return false;
            }
            if (!rename($tmp, $path)) {
                @unlink($tmp);
                return false;
            }
            return true;
        } finally {
            flock($lockFp, LOCK_UN);
            fclose($lockFp);
            @unlink($tmp);
        }
    }

    public function withLock(string $name, $default, callable $mutator)
    {
        $path     = $this->dataDir . '/' . $name;
        $lockPath = $path . '.lock';
        $lockFp   = @fopen($lockPath, 'c+');
        if ($lockFp === false) {
            return null;
        }
        try {
            if (!flock($lockFp, LOCK_EX)) {
                return null;
            }

            $current = $default;
            if (is_file($path)) {
                $raw     = file_get_contents($path);
                $decoded = json_decode($raw ?: '', true);
                if ($decoded !== null) {
                    $current = $decoded;
                }
            }

            $newData = $mutator($current);
            if ($newData === null) {
                return null;
            }

            $tmp  = $path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
            $json = json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if ($json === false || file_put_contents($tmp, $json) === false) {
                @unlink($tmp);
                return null;
            }
            if (!rename($tmp, $path)) {
                @unlink($tmp);
                return null;
            }
            return $newData;
        } finally {
            flock($lockFp, LOCK_UN);
            fclose($lockFp);
        }
    }
}
