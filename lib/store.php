<?php
declare(strict_types=1);

// Penyimpanan sederhana: satu file JSON per koleksi, terikat flock.
// Cukup untuk self-host tunggal. Kalau nanti butuh banyak user/besar,
// ganti kelas ini ke mysqli tanpa mengubah caller.
final class Store
{
    private string $file;

    public function __construct(string $name)
    {
        $this->file = DATA_DIR . '/' . preg_replace('/[^a-z0-9_]/i', '', $name) . '.json';
        if (!is_file($this->file)) {
            $this->write([]);
        }
    }

    private function read(): array
    {
        $raw = @file_get_contents($this->file);
        if ($raw === false || $raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    private function write(array $rows): void
    {
        $tmp = $this->file . '.tmp' . getmypid();
        if (file_put_contents($tmp, json_encode($rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
            throw new RuntimeException('Gagal menulis ' . $this->file);
        }
        rename($tmp, $this->file);
    }

    /** @return array<string,array> */
    public function all(): array
    {
        $fp = fopen($this->file, 'c+');
        if (!$fp) {
            throw new RuntimeException('Tidak bisa membuka ' . $this->file);
        }
        flock($fp, LOCK_SH);
        $raw = stream_get_contents($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        $data = $raw ? json_decode($raw, true) : [];
        return is_array($data) ? $data : [];
    }

    public function find(string $id): ?array
    {
        foreach ($this->all() as $row) {
            if (($row['id'] ?? '') === $id) {
                return $row;
            }
        }
        return null;
    }

    public function add(array $row): array
    {
        $fp = fopen($this->file, 'c+');
        flock($fp, LOCK_EX);
        $rows = $this->readLocked($fp);
        if (!isset($row['id'])) {
            $row['id'] = bin2hex(random_bytes(8));
        }
        $row['created_at'] = $row['created_at'] ?? date('c');
        $rows[$row['id']] = $row;
        $this->writeLocked($fp, $rows);
        flock($fp, LOCK_UN);
        fclose($fp);
        return $row;
    }

    public function update(string $id, array $data): ?array
    {
        $fp = fopen($this->file, 'c+');
        flock($fp, LOCK_EX);
        $rows = $this->readLocked($fp);
        if (!isset($rows[$id])) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return null;
        }
        $rows[$id] = array_merge($rows[$id], $data, ['id' => $id]);
        $this->writeLocked($fp, $rows);
        flock($fp, LOCK_UN);
        fclose($fp);
        return $rows[$id];
    }

    public function delete(string $id): bool
    {
        $fp = fopen($this->file, 'c+');
        flock($fp, LOCK_EX);
        $rows = $this->readLocked($fp);
        if (!isset($rows[$id])) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }
        unset($rows[$id]);
        $this->writeLocked($fp, $rows);
        flock($fp, LOCK_UN);
        fclose($fp);
        return true;
    }

    private function readLocked($fp): array
    {
        $raw = stream_get_contents($fp);
        $data = $raw ? json_decode($raw, true) : [];
        return is_array($data) ? $data : [];
    }

    private function writeLocked($fp, array $rows): void
    {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($fp);
    }
}