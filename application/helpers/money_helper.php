<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Helper nominal & rate.
 *
 * Pasang:  application/config/autoload.php  ->  $autoload['helper'][] = 'money';
 * (atau $this->load->helper('money') di controller yang memakainya; PDF/view ikut karena dirender dari controller)
 *
 * Format nominal mengikuti app-inputs.js:  IDR = 1.250.000,50   USD = 1,250,000.50  (selalu 2 desimal)
 * Rate (%) tidak dibulatkan paksa: 3, 4, 6 ... sampai 8 desimal.
 */

if (!function_exists('parse_money')) {
    /**
     * Baca nominal dari input form menjadi float.
     *  - Dengan $currency : USD = koma ribuan + titik desimal; selain USD = titik ribuan + koma desimal.
     *                       $currency 'IDR' dipakai juga untuk nilai yang selalu berformat Indonesia (mis. kurs IDR per USD).
     *  - Tanpa $currency  : format ditebak. Pemisah paling akhir yang diikuti 1-2 digit = desimal; pemisah ganda atau
     *                       3 digit di belakangnya = ribuan.
     * Menggantikan pola lama  (float) str_replace(['.', ','], '', $x)  yang membuang desimal (dan menggeser nilai bila ada desimal).
     */
    function parse_money($raw, ?string $currency = null): float
    {
        $s = preg_replace('/[^0-9.,\-]/', '', (string) $raw);
        if ($s === '' || $s === '-') {
            return 0.0;
        }
        $neg = ($s[0] === '-');
        $s   = str_replace('-', '', $s);

        if ($currency !== null && $currency !== '') {
            if (strtoupper($currency) === 'USD') {
                $s = str_replace(',', '', $s);
            } else {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            }
        } else {
            $lastDot = strrpos($s, '.');
            $lastCom = strrpos($s, ',');
            if ($lastDot !== false && $lastCom !== false) {
                // keduanya ada: yang paling akhir adalah pemisah desimal
                if ($lastDot > $lastCom) {
                    $s = str_replace(',', '', $s);
                } else {
                    $s = str_replace('.', '', $s);
                    $s = str_replace(',', '.', $s);
                }
            } elseif ($lastDot !== false || $lastCom !== false) {
                $sep   = ($lastDot !== false) ? '.' : ',';
                $count = substr_count($s, $sep);
                $after = strlen($s) - strrpos($s, $sep) - 1;
                if ($count > 1 || $after === 3) {
                    $s = str_replace($sep, '', $s);      // 1.250.000 / 1.250 -> ribuan
                } else {
                    $s = str_replace($sep, '.', $s);     // 12,50 / 12.5 -> desimal
                }
            }
        }

        $v = (float) $s;
        return $neg ? -$v : $v;
    }
}

if (!function_exists('format_money')) {
    /** Nominal -> teks 2 desimal sesuai mata uang (USD: 1,250.50 | selain USD: 1.250,50). */
    function format_money($v, ?string $currency = null): string
    {
        return (strtoupper((string) $currency) === 'USD')
            ? number_format((float) $v, 2, '.', ',')
            : number_format((float) $v, 2, ',', '.');
    }
}

if (!function_exists('format_rate')) {
    /** Rate (%) untuk TAMPILAN: minimal $min, maksimal $max desimal, tanpa pembulatan paksa. 0.143 -> "0,143"; 0.1 -> "0,10". */
    function format_rate($v, int $min = 2, int $max = 8): string
    {
        $s   = number_format((float) $v, $max, ',', '.');
        $pos = strrpos($s, ',');
        if ($pos === false) {
            return $s;
        }
        $int = substr($s, 0, $pos);
        $dec = rtrim(substr($s, $pos + 1), '0');
        if (strlen($dec) < $min) {
            $dec = str_pad($dec, $min, '0');
        }
        return $dec === '' ? $int : $int . ',' . $dec;
    }
}

if (!function_exists('rate_input')) {
    /** Rate (%) untuk NILAI <input type="number">: titik desimal, sampai 8 desimal, tanpa nol di belakang. 0.14300 -> "0.143". */
    function rate_input($v, int $max = 8): string
    {
        $s = number_format((float) $v, $max, '.', '');
        $s = rtrim(rtrim($s, '0'), '.');
        return ($s === '' || $s === '-0') ? '0' : $s;
    }
}
