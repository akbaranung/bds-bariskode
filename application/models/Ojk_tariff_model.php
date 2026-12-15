<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Tarif OJK gempa bumi (SEOJK 6/SEOJK.05/2017 Lampiran III).
 *
 * - Harta benda : tarif per mil (permil) menurut ZONA (dari kab/kota) x KELAS KONSTRUKSI -> disimpan dalam PERSEN (permil / 10).
 * - Kendaraan bermotor : RENTANG tarif (persen) menurut WILAYAH 1-3 x jenis pertanggungan (Comprehensive / TLO).
 *
 * Dua tempat penerapan:
 *   (a) jenis asuransi Gempa Bumi (tariff_scheme = 'earthquake') -> rate ITEM harus sama dengan tarif OJK
 *   (b) perluasan bertanda tariff_type = 'earthquake' pada polis harta benda -> rate PERLUASAN harus sama dengan tarif OJK
 *       dan pada polis kendaraan bermotor -> rate PERLUASAN harus berada di dalam rentang OJK.
 *
 * Aturan lokasi majemuk (interpretasi atas "Rate Zona Mayoritas by Sum Insured"):
 *   - semua item di kab/kota yang sama : tiap item memakai tarif kelas konstruksinya sendiri;
 *   - beda kab/kota                    : dipakai tarif zona mayoritas menurut nilai pertanggungan (lalu kelas mayoritas di zona itu).
 */
class Ojk_tariff_model extends CI_Model
{
    /** Label pada dokumen untuk jenis Fire / PAR dan sejenisnya (skema tarif 'fire'). Ubah ejaan hanya di sini. */
    public const FIRE_COVER_LABEL = 'FLEXASS';

    /** Toleransi perbandingan rate (persen). */
    public const TOLERANCE = 0.000001;

    public const EQ_CLASS_LABELS = [
        'COM_STEEL_LE9' => 'Commercial: Steel/Wood/RC s.d. 9 lantai',
        'COM_STEEL_GT9' => 'Commercial: Steel/Wood/RC > 9 lantai',
        'COM_OTHERS'    => 'Commercial: Others',
        'DW_STEEL'      => 'Dwelling: Steel/Wood/RC',
        'DW_OTHERS'     => 'Dwelling: Others',
    ];

    private const ROMAN = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V'];

    /* Ketentuan deductible & minimum hari BI (SEOJK 6/2017 Lampiran III, bagian Gempa Bumi).
	 * Pita = nilai pertanggungan dalam JUTA USD. Diletakkan sebagai konstanta agar mudah disunting bila OJK merevisi. */
    private const EQ_CATEGORY_LABELS = [
        'A' => 'Single Location, Single Occupation',
        'B' => 'Single Location, Multi Occupation',
        'C' => 'Multi Location, Single Occupation',
        'D' => 'Multi Location, Multi Occupation',
    ];
    private const BAND_LABELS = [
        '0-100'    => 'sampai USD 100 juta',
        '100-300'  => 'di atas USD 100 juta s/d USD 300 juta',
        '300-1000' => 'di atas USD 300 juta s/d USD 1.000 juta',
        '>1000'    => 'di atas USD 1.000 juta',
    ];
    /** Minimum hari BI per pita: [commercial, industrial]. Di atas USD 300 juta berlaku sama. */
    private const BI_MIN_DAYS = [
        '0-100'    => [14, 21],
        '100-300'  => [21, 30],
        '300-1000' => [30, 45],
        '>1000'    => [30, 45],
    ];

	/* ------------------------------------------------------------------ master wilayah */

    /** Semua wilayah untuk dropdown berantai provinsi -> kab/kota di form. */
    public function getRegionsForForm(): array
    {
        return $this->db->select('id, province, regency, eq_zone, motor_region')
            ->order_by('province')->order_by('regency')
            ->get('master_regions')->result_array();
    }

    public function getRegionsByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return [];
        }
        $out = [];
        foreach ($this->db->where_in('id', $ids)->get('master_regions')->result_array() as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

	/* ------------------------------------------------------------------ kelas & tarif */

    /**
     * Kode kelas konstruksi gempa bumi dari data item.
     * Dwelling = kode okupasi 2976. Commercial dengan rangka Steel/Wood/RC dibagi menurut jumlah lantai (s.d. 9 / > 9).
     * Null bila data belum lengkap.
     */
    public function eqClassCode(array $item): ?string
    {
        $structure = $item['eq_structure'] ?? null;
        if (!in_array($structure, ['steel_wood_rc', 'others'], true)) {
            return null;
        }

        if ((string) ($item['occupancy_code'] ?? '') === '2976') {
            return $structure === 'steel_wood_rc' ? 'DW_STEEL' : 'DW_OTHERS';
        }

        if ($structure === 'steel_wood_rc') {
            $floors = (int) ($item['eq_floors'] ?? 0);
            if ($floors < 1) {
                return null;
            }
            return $floors <= 9 ? 'COM_STEEL_LE9' : 'COM_STEEL_GT9';
        }

        return 'COM_OTHERS';
    }

    /** Tarif gempa bumi harta benda dalam PERSEN (permil / 10); null bila tidak ada. */
    public function eqTariffPercent(string $classCode, int $zone, ?string $date = null): ?float
    {
        $date = $date ?: date('Y-m-d');
        $row = $this->db->where('class_code', $classCode)
            ->where('zone', $zone)
            ->where('valid_from <=', $date)
            ->group_start()->where('valid_to IS NULL', null, false)->or_where('valid_to >=', $date)->group_end()
            ->order_by('valid_from', 'DESC')->limit(1)
            ->get('ojk_eq_tariffs')->row_array();

        return $row ? round(((float) $row['rate_permil']) / 10, 8) : null;
    }

    /** Rentang tarif gempa bumi kendaraan bermotor (persen): ['min' => x, 'max' => y] atau null. */
    public function motorRange(int $region, string $coverType, ?string $date = null): ?array
    {
        $date = $date ?: date('Y-m-d');
        $row = $this->db->where('region', $region)
            ->where('cover_type', $coverType)
            ->where('valid_from <=', $date)
            ->group_start()->where('valid_to IS NULL', null, false)->or_where('valid_to >=', $date)->group_end()
            ->order_by('valid_from', 'DESC')->limit(1)
            ->get('ojk_motor_eq_tariffs')->row_array();

        return $row ? ['min' => (float) $row['min_percent'], 'max' => (float) $row['max_percent']] : null;
    }

	/* ------------------------------------------------------------------ tarif yang diharapkan */

    /**
     * Hitung tarif OJK yang berlaku untuk sebuah placing.
     *
     * @param array $placing    baris placing (butuh tariff_scheme, motor_cover_type)
     * @param array $items      item placing (butuh id, region_id, occupancy_code, eq_structure, eq_floors, sum_insured)
     * @param array $extensions perluasan (butuh tariff_type)
     * @return array [
     *   'active' => bool,                          // ada tarif OJK gempa bumi yang berlaku?
     *   'scheme' => string,
     *   'items'  => [itemId => ['percent' => float, 'label' => string]],   // hanya skema earthquake
     *   'eq_ext' => ['min' => float, 'max' => float, 'label' => string]|null,   // untuk perluasan bertarif gempa bumi
     *   'errors' => string[]                       // data belum lengkap -> tarif tidak bisa dihitung (memblokir)
     * ]
     */
    public function expectedForPlacing(array $placing, array $items, array $extensions): array
    {
        $scheme = $placing['tariff_scheme'] ?? 'none';
        $out    = ['active' => false, 'scheme' => $scheme, 'items' => [], 'eq_ext' => null, 'errors' => []];

        $hasEqExt = false;
        foreach ($extensions as $e) {
            if (($e['tariff_type'] ?? null) === 'earthquake') {
                $hasEqExt = true;
                break;
            }
        }

        $motorEq    = ($scheme === 'motor' && $hasEqExt);
        $propertyEq = ($scheme === 'earthquake') || ($hasEqExt && $scheme !== 'motor');
        if (!$motorEq && !$propertyEq) {
            return $out;
        }
        $out['active'] = true;

        $regions = $this->getRegionsByIds(array_column($items, 'region_id'));

        if ($motorEq) {
            $this->expectedMotor($placing, $items, $regions, $out);
        } else {
            $this->expectedProperty($scheme, $items, $regions, $out);
        }

        return $out;
    }

    private function expectedProperty(string $scheme, array $items, array $regions, array &$out): void
    {
        $lines = [];
        foreach (array_values($items) as $idx => $it) {
            $n      = $idx + 1;
            $region = $regions[(int) ($it['region_id'] ?? 0)] ?? null;
            $class  = $this->eqClassCode($it);

            if (!$region) {
                $out['errors'][] = "Item #{$n}: provinsi / kab-kota belum diisi (dibutuhkan untuk zona gempa bumi OJK).";
                continue;
            }
            if (!$class) {
                $out['errors'][] = "Item #{$n}: jenis konstruksi / jumlah lantai belum lengkap (dibutuhkan untuk tarif gempa bumi OJK).";
                continue;
            }

            $zone = (int) $region['eq_zone'];
            $pct  = $this->eqTariffPercent($class, $zone);
            if ($pct === null) {
                $out['errors'][] = "Item #{$n}: tarif OJK untuk " . self::EQ_CLASS_LABELS[$class] . " zona " . (self::ROMAN[$zone] ?? $zone) . " tidak ditemukan di master tarif.";
                continue;
            }

            $lines[] = [
                'id'        => $it['id'] ?? $idx,
                'region_id' => (int) $region['id'],
                'zone'      => $zone,
                'class'     => $class,
                'percent'   => $pct,
                'tsi'       => (float) ($it['sum_insured'] ?? 0),
            ];
        }

        if (!empty($out['errors']) || empty($lines)) {
            if (empty($lines) && empty($out['errors'])) {
                $out['errors'][] = 'Tidak ada item untuk dihitung tarif gempa bumi OJK-nya.';
            }
            return;
        }

        $majority   = $this->majorityLine($lines);
        $sameRegion = count(array_unique(array_column($lines, 'region_id'))) === 1;

        // Rate ITEM (jenis asuransi Gempa Bumi)
        foreach ($lines as $l) {
            $exp = $sameRegion ? $l : $majority;
            $out['items'][$l['id']] = [
                'percent' => $exp['percent'],
                'label'   => $this->lineLabel($exp, !$sameRegion),
            ];
        }

        // Rate PERLUASAN gempa bumi (satu rate untuk seluruh placing): memakai kelas mayoritas
        $out['eq_ext'] = [
            'min'   => $majority['percent'],
            'max'   => $majority['percent'],
            'label' => $this->lineLabel($majority, count($lines) > 1),
        ];
    }

    private function expectedMotor(array $placing, array $items, array $regions, array &$out): void
    {
        $cover = $placing['motor_cover_type'] ?? '';
        if (!in_array($cover, ['comprehensive', 'tlo'], true)) {
            $out['errors'][] = 'Jenis pertanggungan kendaraan (Comprehensive / Total Loss Only) belum dipilih.';
            return;
        }

        $byRegion = [];
        foreach (array_values($items) as $idx => $it) {
            $region = $regions[(int) ($it['region_id'] ?? 0)] ?? null;
            if (!$region) {
                $out['errors'][] = 'Item #' . ($idx + 1) . ': provinsi / kab-kota belum diisi (dibutuhkan untuk wilayah tarif kendaraan).';
                continue;
            }
            $w = (int) $region['motor_region'];
            $byRegion[$w] = ($byRegion[$w] ?? 0) + (float) ($it['sum_insured'] ?? 0);
        }
        if (!empty($out['errors']) || empty($byRegion)) {
            return;
        }

        // wilayah mayoritas menurut nilai pertanggungan (seri -> nomor wilayah lebih kecil)
        uksort($byRegion, function ($a, $b) use ($byRegion) {
            return ($byRegion[$b] <=> $byRegion[$a]) ?: ($a <=> $b);
        });
        $wilayah = (int) array_key_first($byRegion);

        $range = $this->motorRange($wilayah, $cover);
        if (!$range) {
            $out['errors'][] = "Tarif OJK kendaraan bermotor wilayah {$wilayah} ({$cover}) tidak ditemukan di master tarif.";
            return;
        }

        $out['eq_ext'] = [
            'min'   => $range['min'],
            'max'   => $range['max'],
            'label' => 'Wilayah ' . $wilayah . ' ' . ($cover === 'tlo' ? 'Total Loss Only' : 'Comprehensive')
                . ': ' . $this->pct($range['min']) . ' s/d ' . $this->pct($range['max']) . (count($byRegion) > 1 ? ' (wilayah mayoritas)' : ''),
        ];
    }

    /** Zona mayoritas menurut TSI (seri -> zona lebih tinggi), lalu kelas mayoritas di zona itu (seri -> tarif lebih tinggi). */
    private function majorityLine(array $lines): array
    {
        $byZone = [];
        foreach ($lines as $l) {
            $byZone[$l['zone']] = ($byZone[$l['zone']] ?? 0) + $l['tsi'];
        }
        uksort($byZone, function ($a, $b) use ($byZone) {
            return ($byZone[$b] <=> $byZone[$a]) ?: ($b <=> $a);
        });
        $zone = (int) array_key_first($byZone);

        $byClass = [];
        $sample  = [];
        foreach ($lines as $l) {
            if ($l['zone'] !== $zone) {
                continue;
            }
            $byClass[$l['class']] = ($byClass[$l['class']] ?? 0) + $l['tsi'];
            $sample[$l['class']]  = $l;
        }
        uksort($byClass, function ($a, $b) use ($byClass, $sample) {
            return ($byClass[$b] <=> $byClass[$a]) ?: ($sample[$b]['percent'] <=> $sample[$a]['percent']);
        });

        return $sample[array_key_first($byClass)];
    }

    private function lineLabel(array $l, bool $majority): string
    {
        return ($majority ? 'Zona mayoritas ' : 'Zona ') . (self::ROMAN[$l['zone']] ?? $l['zone'])
            . ', ' . self::EQ_CLASS_LABELS[$l['class']]
            . ' (' . rtrim(rtrim(number_format($l['percent'] * 10, 4, ',', ''), '0'), ',') . ' per mil = ' . $this->pct($l['percent']) . ')';
    }

    private function pct(float $v): string
    {
        $formatted = number_format(abs($v), 9, '.', '');
        $parts     = explode('.', $formatted);
        $dec       = rtrim($parts[1] ?? '', '0');
        if (strlen($dec) < 2) {
            $dec = str_pad($dec, 2, '0');
        }
        $intStr = ($v < 0 ? '-' : '') . number_format((int) $parts[0], 0, '', '.');
        return ($dec !== '' ? ($intStr . ',' . $dec) : $intStr) . '%';
    }

	/* ------------------------------------------------------------------ validasi */

    /**
     * Bandingkan rate yang diinput dengan tarif OJK.
     *
     * @param array $itemRates [itemId => rate persen]
     * @param array $extRates  list of ['name' => string, 'rate' => float, 'tariff_type' => ?string]
     * @return string[] daftar pelanggaran (kosong = lolos)
     */
    public function validateRates(array $expected, array $itemRates, array $extRates): array
    {
        if (empty($expected['active'])) {
            return [];
        }
        if (!empty($expected['errors'])) {
            return $expected['errors'];
        }

        $v = [];

        if ($expected['scheme'] === 'earthquake') {
            foreach ($expected['items'] as $id => $exp) {
                $rate = $itemRates[$id] ?? null;
                if ($rate === null || abs((float) $rate - $exp['percent']) > self::TOLERANCE) {
                    $v[] = 'Rate item harus ' . $this->pct($exp['percent']) . ' sesuai tarif OJK (' . $exp['label'] . ').';
                }
            }
        }

        if ($expected['eq_ext']) {
            $eq = $expected['eq_ext'];
            foreach ($extRates as $er) {
                if (($er['tariff_type'] ?? null) !== 'earthquake') {
                    continue;
                }
                $r = (float) $er['rate'];
                if ($r < $eq['min'] - self::TOLERANCE || $r > $eq['max'] + self::TOLERANCE) {
                    $target = abs($eq['max'] - $eq['min']) < self::TOLERANCE
                        ? 'harus ' . $this->pct($eq['min'])
                        : 'harus berada di ' . $this->pct($eq['min']) . ' s/d ' . $this->pct($eq['max']);
                    $v[] = 'Rate perluasan [' . ($er['name'] ?? 'Gempa Bumi') . '] ' . $target . ' sesuai tarif OJK (' . $eq['label'] . ').';
                }
            }
        }

        return $v;
    }

	/* ------------------------------------------------------------------ deductible & minimum hari BI */

    /**
     * Ketentuan gempa bumi yang dicetak di dokumen: DEDUCTIBLE dan MINIMUM HARI BI.
     * Hanya berlaku untuk harta benda (jenis asuransi Gempa Bumi, atau ada perluasan bertarif gempa bumi).
     *
     * Deductible: kategori A-D dari jumlah lokasi (alamat + wilayah berbeda) dan jumlah okupasi, serta pita nilai pertanggungan.
     * Minimum hari BI: hanya bila ada perluasan BI; kelas okupasi Commercial / Industrial menurut kode okupasi
     *   (industrial 200-287 & 2911-2915; commercial 2901-2909 & 2921-2969). Campuran -> dipakai Industrial (terketat).
     *
     * @param array $extensions placing_extensions ATAU quotation_extensions (flag master dilengkapi otomatis)
     * @return array [
     *   'applicable' => bool, 'currency' => string, 'tsi' => float, 'usd_rate' => ?float, 'tsi_usd_million' => ?float,
     *   'band' => ?string, 'band_label' => ?string,
     *   'deductible' => ['category' => 'A'..'D', 'category_label' => string, 'text' => string]|null,
     *   'bi' => ['class' => 'commercial'|'industrial', 'class_label' => string, 'min_days' => int, 'text' => string]|null,
     *   'notes' => string[]    // catatan internal (kurs belum diisi, dll.), tidak untuk dicetak ke pihak luar
     * ]
     */
    public function earthquakeTerms(array $placing, array $items, array $extensions): array
    {
        $extensions = $this->enrichExtensions($extensions);
        $scheme     = $placing['tariff_scheme'] ?? 'none';

        $hasEqExt = false;
        $hasBi    = false;
        foreach ($extensions as $e) {
            if (($e['tariff_type'] ?? null) === 'earthquake') {
                $hasEqExt = true;
            }
            if (!empty($e['is_accumulated']) || !empty($e['indemnity_id'])) {
                $hasBi = true;
            }
        }

        $out = [
            'applicable' => false,
            'currency' => strtoupper((string) ($placing['currency'] ?? 'IDR')),
            'tsi' => 0.0,
            'usd_rate' => null,
            'tsi_usd_million' => null,
            'band' => null,
            'band_label' => null,
            'deductible' => null,
            'bi' => null,
            'notes' => [],
        ];
        if (!($scheme === 'earthquake' || ($hasEqExt && $scheme !== 'motor'))) {
            return $out;
        }
        $out['applicable'] = true;

        $tsi  = 0.0;
        $locs = [];
        $occs = [];
        foreach ($items as $it) {
            $tsi += (float) ($it['sum_insured'] ?? 0);
            $norm = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($it['risk_location'] ?? ''))));
            $locs[$norm . '|' . (int) ($it['region_id'] ?? 0)] = true;
            $oc = trim((string) ($it['occupancy_code'] ?? ''));
            if ($oc !== '') {
                $occs[$oc] = true;
            }
        }
        $out['tsi'] = $tsi;

        $rate = ($out['currency'] === 'USD') ? 1.0 : (float) ($placing['usd_rate'] ?? 0);
        if ($rate <= 0) {
            $out['notes'][] = 'Kurs acuan USD belum diisi, sehingga pita nilai pertanggungan (deductible dan minimum hari BI) belum dapat ditentukan. Isi lewat Edit Placing.';
            return $out;
        }
        $out['usd_rate'] = $rate;

        $usdM = $tsi / $rate / 1000000;
        $out['tsi_usd_million'] = round($usdM, 2);
        $band = $usdM <= 100 ? '0-100' : ($usdM <= 300 ? '100-300' : ($usdM <= 1000 ? '300-1000' : '>1000'));
        $out['band']       = $band;
        $out['band_label'] = self::BAND_LABELS[$band];

        // ---- Deductible
        $multiLoc = count($locs) > 1;
        $multiOcc = count($occs) > 1;
        $cat      = !$multiLoc ? ($multiOcc ? 'B' : 'A') : ($multiOcc ? 'D' : 'C');
        $basis    = in_array($cat, ['C', 'D'], true) ? 'TSI per premises' : ($cat === 'B' ? 'SI any one risk' : 'TSI');
        $single   = in_array($cat, ['A', 'B'], true);

        if ($band === '>1000') {
            $text = 'Market (sesuai kesepakatan)';
        } elseif ($band === '300-1000') {
            $text = $single ? 'Minimum USD 3 juta' : '2,5% x TSI per premises';
        } elseif ($band === '100-300') {
            $text = $single ? '2,5% x ' . $basis . ', maksimum USD 3 juta' : '2,5% x TSI per premises';
        } else {
            $text = '2,5% x ' . $basis;
        }
        $out['deductible'] = ['category' => $cat, 'category_label' => self::EQ_CATEGORY_LABELS[$cat], 'text' => $text];

        // ---- Minimum hari BI (hanya bila ada perluasan BI)
        if ($hasBi) {
            $cls = null;
            foreach ($items as $it) {
                $c = $this->biOccupancyClass($it['occupancy_code'] ?? '');
                if ($c === 'industrial') {
                    $cls = 'industrial';
                    break;
                }
                if ($c === 'commercial') {
                    $cls = 'commercial';
                }
            }
            if ($cls) {
                $days = self::BI_MIN_DAYS[$band][$cls === 'industrial' ? 1 : 0];
                $out['bi'] = ['class' => $cls, 'class_label' => ucfirst($cls), 'min_days' => $days, 'text' => 'Minimum ' . $days . ' hari'];
            } else {
                $out['notes'][] = 'Minimum hari BI belum dapat ditentukan: kode okupasi item bukan kategori Commercial / Industrial menurut OJK.';
            }
        }

        return $out;
    }

    /** Kelas okupasi untuk tabel minimum hari BI; null bila bukan Commercial / Industrial. */
    private function biOccupancyClass($code): ?string
    {
        if (!preg_match('/^\s*(\d+)/', (string) $code, $m)) {
            return null;
        }
        $n = (int) $m[1];
        if (($n >= 200 && $n <= 287) || ($n >= 2911 && $n <= 2915)) {
            return 'industrial';
        }
        if (($n >= 2901 && $n <= 2909) || ($n >= 2921 && $n <= 2969)) {
            return 'commercial';
        }
        return null;
    }

    /** Lengkapi flag master (tariff_type, is_accumulated) pada baris perluasan yang belum membawanya (mis. quotation_extensions). */
    private function enrichExtensions(array $extensions): array
    {
        $ids = [];
        foreach ($extensions as $e) {
            if ((!array_key_exists('tariff_type', $e) || !array_key_exists('is_accumulated', $e)) && !empty($e['master_extension_id'])) {
                $ids[] = (int) $e['master_extension_id'];
            }
        }
        if (empty($ids)) {
            return $extensions;
        }

        $masters = [];
        foreach ($this->db->where_in('id', array_values(array_unique($ids)))->get('master_extensions')->result_array() as $m) {
            $masters[(int) $m['id']] = $m;
        }
        foreach ($extensions as &$e) {
            $m = $masters[(int) ($e['master_extension_id'] ?? 0)] ?? null;
            if ($m) {
                if (!array_key_exists('tariff_type', $e)) {
                    $e['tariff_type'] = $m['tariff_type'] ?? null;
                }
                if (!array_key_exists('is_accumulated', $e)) {
                    $e['is_accumulated'] = (int) $m['is_accumulated'];
                }
            }
        }
        unset($e);

        return $extensions;
    }

	/* ------------------------------------------------------------------ label jenis Fire / PAR */

    /** Label untuk skema tarif placing ('fire' -> FLEXASS), selain itu null. */
    public function fireCoverLabel(?string $tariffScheme): ?string
    {
        return $tariffScheme === 'fire' ? self::FIRE_COVER_LABEL : null;
    }

    public function fireCoverLabelByPlacingId(int $placingId): ?string
    {
        if ($placingId <= 0) {
            return null;
        }
        $row = $this->db->select('tariff_scheme')->get_where('placing_slips', ['id' => $placingId])->row_array();
        return $this->fireCoverLabel($row['tariff_scheme'] ?? null);
    }

    public function fireCoverLabelByQuotationId(int $quotationId): ?string
    {
        if ($quotationId <= 0) {
            return null;
        }
        $row = $this->db->select('p.tariff_scheme')
            ->from('quotations q')
            ->join('placing_slips p', 'p.id = q.placing_slip_id', 'left')
            ->where('q.id', $quotationId)
            ->get()->row_array();
        return $this->fireCoverLabel($row['tariff_scheme'] ?? null);
    }
}
