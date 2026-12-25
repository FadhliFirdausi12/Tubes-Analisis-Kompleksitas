<?php

namespace App\Services;


class PopulationProjection
{

    public function iterative(float $p0, float $r, int $t): float
    {
        $faktor = 1.0;                  
        for ($i = 0; $i < $t; $i++) {   
            $faktor *= 1 + $r;
        }
        return $p0 * $faktor;
    }


    public function fast(float $p0, float $r, int $t): float
    {
        return $p0 * $this->power(1 + $r, $t);
    }

        private function power(float $basis, int $t): float
    {
        if ($t === 0) {
            return 1.0;                                 
        }
        $separuh = $this->power($basis, intdiv($t, 2));  
        return $t % 2 === 0
            ? $separuh * $separuh                         
            : $separuh * $separuh * $basis;               
    }

    
    private function measure(callable $fn, int $reps): float
    {
        $start = hrtime(true);
        for ($i = 0; $i < $reps; $i++) {
            $hasil = $fn();
        }
        return (hrtime(true) - $start) / $reps / 1e6;
    }

    
    public function benchmark(float $p0, float $r, int $t, bool $iter, bool $fast, int $reps = 1000): array
    {
        
        $a = $this->iterative($p0, $r, $t);
        $b = $this->fast($p0, $r, $t);

        return [
            't'        => $t,
            'iteratif' => $iter ? $this->measure(fn () => $this->iterative($p0, $r, $t), $reps) : null,
            'rekursif' => $fast ? $this->measure(fn () => $this->fast($p0, $r, $t), $reps) : null,
            'proyeksi' => $b,

            'sama'     => abs($a - $b) <= 1e-9 * abs($b),
        ];
    }
}