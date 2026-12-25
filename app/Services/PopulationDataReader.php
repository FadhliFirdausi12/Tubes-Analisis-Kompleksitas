<?php

namespace App\Services;

use RuntimeException;


class PopulationDataReader
{
    public function all(): array
    {
        $path = resource_path('data/penduduk.csv');
        if (! is_readable($path)) {
            throw new RuntimeException("File CSV tidak ditemukan: {$path}");
        }

        $handle = fopen($path, 'r');

        $header = fgetcsv($handle, null, ',', '"', '');
        $rows = [];

        while (($line = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $nama = trim($line[0] ?? '');
            if ($nama === '') {
                break; 
            }

            $rows[] = [
                'nama'     => $nama === 'Bandung' ? 'Kota Bandung' : $nama, 
                'populasi' => (int) $line[1],     
                'laju'     => (float) $line[2],   
            ];
        }
        fclose($handle);

        usort($rows, fn ($a, $b) => ($b['nama'] === 'Kota Bandung') <=> ($a['nama'] === 'Kota Bandung'));

        return $rows;
    }

    public function find(string $nama): ?array
    {
        foreach ($this->all() as $row) {
            if ($row['nama'] === $nama) {
                return $row;
            }
        }
        return null;
    }
}