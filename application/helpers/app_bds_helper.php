<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * app_helper.php
 *
 * Shared helper functions used across all views.
 * Load via: $this->load->helper('app');
 * Or add 'app' to $autoload['helper'] in autoload.php.
 */

// ============================================================
// CURRENCY
// ============================================================

/**
 * Format a number as Indonesian Rupiah.
 *
 * Usage:
 *   <?= format_rupiah(1500000) ?>         → Rp 1.500.000
 *   <?= format_rupiah(1500000.50, 2) ?>   → Rp 1.500.000,50
 *   <?= format_rupiah(null) ?>            → Rp —
 *
 * @param float|int|null $amount
 * @param int            $decimals   Number of decimal places (default 0)
 * @param bool           $showPrefix Whether to prepend "Rp " (default true)
 * @return string
 */
if (!function_exists('format_rupiah')) {
    function format_rupiah(float|int|null $amount, int $decimals = 0, bool $showPrefix = true): string
    {
        if ($amount === null) {
            return $showPrefix ? 'Rp —' : '—';
        }

        $formatted = number_format($amount, $decimals, ',', '.');
        return $showPrefix ? "Rp {$formatted}" : $formatted;
    }
}

/**
 * Shorthand: format large amounts with abbreviation.
 * Rp 1.500.000 → Rp 1,5 Jt  |  Rp 2.000.000.000 → Rp 2 M
 *
 * @param float|int|null $amount
 * @return string
 */
if (!function_exists('format_rupiah_short')) {
    function format_rupiah_short(float|int|null $amount): string
    {
        if ($amount === null) return 'Rp —';
        if ($amount >= 1_000_000_000) {
            return 'Rp ' . rtrim(rtrim(number_format($amount / 1_000_000_000, 2, ',', '.'), '0'), ',') . ' M';
        }
        if ($amount >= 1_000_000) {
            return 'Rp ' . rtrim(rtrim(number_format($amount / 1_000_000, 2, ',', '.'), '0'), ',') . ' Jt';
        }
        return format_rupiah($amount);
    }
}

// ============================================================
// STATUS BADGES
// ============================================================

/**
 * Render a Tabler badge for policy/invoice status.
 *
 * @param string $status  Machine-readable status string
 * @return string         HTML badge span
 */
if (!function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $map = [
            // Policy workflow
            'draft'      => ['label' => 'Draft',      'color' => 'secondary'],
            'placing'    => ['label' => 'Placing',     'color' => 'blue'],
            'quotation'  => ['label' => 'Quotation',   'color' => 'yellow'],
            'invoiced'   => ['label' => 'Invoiced',    'color' => 'orange'],
            'active'     => ['label' => 'Aktif',       'color' => 'green'],
            'expired'    => ['label' => 'Expired',     'color' => 'gray'],
            'cancelled'  => ['label' => 'Dibatalkan',  'color' => 'red'],
            // Invoice
            'unpaid'     => ['label' => 'Belum Bayar', 'color' => 'yellow'],
            'paid'       => ['label' => 'Lunas',       'color' => 'green'],
            'overdue'    => ['label' => 'Jatuh Tempo', 'color' => 'red'],
            'partial'    => ['label' => 'Sebagian',    'color' => 'cyan'],
            // User
            'active_user'   => ['label' => 'Aktif',    'color' => 'green'],
            'inactive_user' => ['label' => 'Nonaktif', 'color' => 'secondary'],
        ];

        $cfg = $map[$status] ?? ['label' => ucfirst($status), 'color' => 'secondary'];
        return "<span class=\"badge bg-{$cfg['color']}-lt text-{$cfg['color']}\">{$cfg['label']}</span>";
    }
}

// ============================================================
// DATE & TIME
// ============================================================

/**
 * Format a MySQL datetime string to Indonesian format.
 *
 * Usage:
 *   <?= format_date('2025-07-15') ?>          → 15 Juli 2025
 *   <?= format_date('2025-07-15 14:30:00', true) ?>  → 15 Juli 2025, 14:30
 *
 * @param string|null $datetime
 * @param bool        $withTime
 * @return string
 */
if (!function_exists('format_date')) {
    function format_date(?string $datetime, bool $withTime = false): string
    {
        if (empty($datetime) || $datetime === '0000-00-00' || $datetime === '0000-00-00 00:00:00') {
            return '—';
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $ts    = strtotime($datetime);
        $day   = (int) date('j', $ts);
        $month = $months[(int) date('n', $ts)];
        $year  = date('Y', $ts);
        $base  = "{$day} {$month} {$year}";

        if ($withTime) {
            $base .= ', ' . date('H:i', $ts);
        }

        return $base;
    }
}

/**
 * Returns a human-readable "time ago" string.
 * e.g. "3 menit lalu", "2 jam lalu", "kemarin"
 *
 * @param string|null $datetime
 * @return string
 */
if (!function_exists('time_ago')) {
    function time_ago(?string $datetime): string
    {
        if (empty($datetime)) return '—';

        $diff = time() - strtotime($datetime);

        if ($diff < 60)         return 'Baru saja';
        if ($diff < 3600)       return (int)($diff / 60) . ' menit lalu';
        if ($diff < 86400)      return (int)($diff / 3600) . ' jam lalu';
        if ($diff < 172800)     return 'Kemarin';
        if ($diff < 2592000)    return (int)($diff / 86400) . ' hari lalu';
        if ($diff < 31536000)   return (int)($diff / 2592000) . ' bulan lalu';

        return (int)($diff / 31536000) . ' tahun lalu';
    }
}

// ============================================================
// STRING / DISPLAY
// ============================================================

/**
 * Truncate a string with ellipsis.
 *
 * @param string|null $text
 * @param int         $length
 * @param string      $suffix
 * @return string
 */
if (!function_exists('truncate_text')) {
    function truncate_text(?string $text, int $length = 50, string $suffix = '…'): string
    {
        if (empty($text)) return '—';
        if (mb_strlen($text) <= $length) return $text;
        return mb_substr($text, 0, $length) . $suffix;
    }
}

/**
 * Render user initials avatar (for tables, lists).
 *
 * @param string $name
 * @param string $colorClass  Tabler bg color class (default: bg-blue-lt)
 * @param string $size        Avatar size class: '' | 'avatar-sm' | 'avatar-md' | 'avatar-lg'
 * @return string
 */
if (!function_exists('user_avatar_initials')) {
    function user_avatar_initials(string $name, string $colorClass = 'bg-blue-lt text-blue', string $size = ''): string
    {
        $parts    = explode(' ', trim($name));
        $initials = strtoupper(substr($parts[0], 0, 1));
        if (isset($parts[1])) {
            $initials .= strtoupper(substr($parts[1], 0, 1));
        }
        $sizeClass = $size ? " {$size}" : '';
        return "<span class=\"avatar{$sizeClass} {$colorClass}\">{$initials}</span>";
    }
}

// ============================================================
// FORMS
// ============================================================

/**
 * Render a hidden CSRF field. Shorthand for views.
 *
 * @return string
 */
if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        $CI = &get_instance();
        $name  = $CI->security->get_csrf_token_name();
        $token = $CI->security->get_csrf_hash();
        return "<input type=\"hidden\" name=\"{$name}\" value=\"{$token}\">";
    }
}

/**
 * Return old form input value (for repopulating forms after validation failure).
 * Falls back to $default if no old input exists.
 *
 * @param string $field
 * @param mixed  $default
 * @return string  HTML-escaped value
 */
if (!function_exists('old_input')) {
    function old_input(string $field, mixed $default = ''): string
    {
        $CI    = &get_instance();
        $value = $CI->input->post($field) ?? $default;
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// ============================================================
// PAGINATION
// ============================================================

/**
 * Build a standard Tabler-styled pagination config for CI3.
 * Pass the returned array to $this->pagination->initialize().
 *
 * Usage:
 *   $this->load->library('pagination');
 *   $this->pagination->initialize(pagination_config(site_url('client'), $total, $perPage));
 *
 * @param string $baseUrl
 * @param int    $totalRows
 * @param int    $perPage
 * @param int    $currentPage  Current page number (1-indexed)
 * @return array
 */
if (!function_exists('_pagination')) {
    /**
     * Helper global untuk membuat pagination bergaya Tabler/Bootstrap 4+
     * * @param string $baseUrl URL target pagination, e.g. 'user/index'
     * @param int $totalRows Total keseluruhan data hasil query
     * @param int $perPage Jumlah data per halaman
     * @param int $uriSegment Urutan segmen URI untuk offset (biasanya 3)
     * @return string HTML render pagination
     */
    function _pagination(string $baseUrl, int $totalRows, int $perPage, int $uriSegment = 3): string
    {
        $CI = &get_instance();
        $CI->load->library('pagination');

        $config['base_url']             = site_url($baseUrl);
        $config['total_rows']           = $totalRows;
        $config['per_page']             = $perPage;
        $config['uri_segment']          = $uriSegment;
        $config['reuse_query_string']   = TRUE; // Menjaga keyword pencarian (?search=...) tidak hilang saat klik page

        // Desain Komponen Pembungkus HTML HTML (Tabler / Bootstrap 4+)
        $config['full_tag_open']        = '<ul class="pagination m-0 ms-auto">';
        $config['full_tag_close']       = '</ul>';
        $config['first_link']           = 'First';
        $config['first_tag_open']       = '<li class="page-item">';
        $config['first_tag_close']      = '</li>';
        $config['last_link']            = 'Last';
        $config['last_tag_open']        = '<li class="page-item">';
        $config['last_tag_close']       = '</li>';
        $config['next_link']            = 'Next &raquo;';
        $config['next_tag_open']        = '<li class="page-item">';
        $config['next_tag_close']       = '</li>';
        $config['prev_link']            = '&laquo; Prev';
        $config['prev_tag_open']        = '<li class="page-item">';
        $config['prev_tag_close']       = '</li>';
        $config['cur_tag_open']         = '<li class="page-item active"><span class="page-link">';
        $config['cur_tag_close']        = '</span></li>';
        $config['num_tag_open']         = '<li class="page-item">';
        $config['num_tag_close']        = '</li>';
        $config['attributes']           = array('class' => 'page-link');

        $CI->pagination->initialize($config);
        return $CI->pagination->create_links();
    }
}

// ============================================================
// MISC
// ============================================================

/**
 * Returns true if the current user has the given permission.
 * Convenience wrapper so views can call: if (can('invoice', 'mark_paid'))
 *
 * @param string $module
 * @param string $action
 * @return bool
 */
if (!function_exists('can')) {
    function can(string $module, string $action): bool
    {
        $CI          = &get_instance();
        // NEVER call $CI->can() — it's protected on BaseController.
        // Always read directly from session permissions.
        $role        = $CI->session->userdata('role_name') ?? '';
        if ($role === 'superadmin') return true;

        $permissions = $CI->session->userdata('permissions') ?? [];
        return in_array("{$module}.{$action}", $permissions, true);
    }
}

/**
 * Format rate percentage for HTML <input type="number" step="any"> without trailing zeros.
 * Example: 0.075000 -> "0.075", 0.123456 -> "0.123456", 0 -> "0"
 */
if (!function_exists('format_rate_input')) {
    function format_rate_input($rate, int $maxDecimals = 9): string
    {
        if ($rate === null || $rate === '') {
            return '';
        }
        $formatted = number_format((float) $rate, $maxDecimals, '.', '');
        $trimmed   = rtrim(rtrim($formatted, '0'), '.');
        return ($trimmed === '' || $trimmed === '-0') ? '0' : $trimmed;
    }
}

/**
 * Format rate percentage for display with dynamic decimals (trims trailing zeros down to $minDecimals).
 * Example: 0.075 -> "0,075", 0.15 -> "0,15", 0.123456 -> "0,123456", 2 -> "2,00"
 */
if (!function_exists('format_rate_display')) {
    function format_rate_display($rate, int $minDecimals = 2, int $maxDecimals = 9, string $decSep = ',', string $thouSep = '.'): string
    {
        if ($rate === null || $rate === '') {
            return $minDecimals > 0 ? ('0' . $decSep . str_repeat('0', $minDecimals)) : '0';
        }
        $num       = (float) $rate;
        $isNeg     = $num < 0;
        $formatted = number_format(abs($num), $maxDecimals, '.', '');
        $parts     = explode('.', $formatted);
        $intPart   = (int) $parts[0];
        $decPart   = isset($parts[1]) ? rtrim($parts[1], '0') : '';

        if (strlen($decPart) < $minDecimals) {
            $decPart = str_pad($decPart, $minDecimals, '0');
        }

        $intFormatted = ($isNeg ? '-' : '') . number_format($intPart, 0, '', $thouSep);
        return $decPart !== '' ? ($intFormatted . $decSep . $decPart) : $intFormatted;
    }
}
