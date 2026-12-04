<?php
/**
 * Shared formatting, URL, validation, and cart calculation helpers.
 */

require_once __DIR__ . '/../config/site.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function app_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';

    if ($docRoot !== '' && str_starts_with(strtolower($projectRoot), strtolower($docRoot))) {
        $rel = substr($projectRoot, strlen($docRoot));
        $base = rtrim($rel, '/');
    } else {
        $base = '';
    }

    return $base;
}

function base_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $prefix = app_base_path();
    return $clean === '' ? ($prefix === '' ? '/' : $prefix . '/') : $prefix . '/' . $clean;
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
        ? $path
        : base_url($path);
    header('Location: ' . $target);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function format_price(float|string $amount): string
{
    return '$' . number_format((float) $amount, 2);
}

function effective_price(array $product): float
{
    if (!empty($product['discount_price']) && (float) $product['discount_price'] > 0 && (float) $product['discount_price'] < (float) $product['price']) {
        return (float) $product['discount_price'];
    }
    return (float) $product['price'];
}

function discount_percent(array $product): int
{
    $price = (float) ($product['price'] ?? 0);
    $discount = (float) ($product['discount_price'] ?? 0);
    if ($price <= 0 || $discount <= 0 || $discount >= $price) {
        return 0;
    }
    return (int) round((($price - $discount) / $price) * 100);
}

function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'item-' . time();
}

function calculate_cart_totals(array $items): array
{
    $subtotal = 0.0;
    $count = 0;
    foreach ($items as $item) {
        $unit = effective_price($item);
        $qty = max(0, (int) ($item['quantity'] ?? 0));
        $subtotal += $unit * $qty;
        $count += $qty;
    }

    $subtotal = round($subtotal, 2);
    $tax = round($subtotal * 0.10, 2);
    $shipping = ($subtotal === 0.0 || $subtotal >= 75.00) ? 0.00 : 5.99;
    $total = round($subtotal + $tax + $shipping, 2);

    return [
        'item_count' => $count,
        'subtotal'   => $subtotal,
        'tax'        => $tax,
        'shipping'   => $shipping,
        'total'      => $total,
    ];
}

function render_stars(float|string $rating): string
{
    $val = max(0.0, min(5.0, (float) $rating));
    $full = (int) floor($val);
    $half = ($val - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    return str_repeat('★', $full) . ($half ? '☆' : '') . str_repeat('☆', $empty);
}

function status_badge_class(string $status): string
{
    return match (strtolower($status)) {
        'active', 'paid', 'delivered', 'confirmed' => 'badge-success',
        'processing', 'packed', 'shipped', 'pending' => 'badge-warning',
        'inactive', 'suspended', 'blocked', 'cancelled', 'refunded' => 'badge-danger',
        default => 'badge-neutral',
    };
}
