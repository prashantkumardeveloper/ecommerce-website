<?php
/**
 * Centralized public site, developer branding, and support contact configuration.
 * These are public business contact details (not secrets).
 */

require_once __DIR__ . '/database.php';

function site_config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $phoneTel = env_value('SUPPORT_PHONE_TEL', '+918102985206');
        $whatsappNumber = env_value('WHATSAPP_NUMBER', '918102985206');

        $config = [
            'project_name'      => env_value('APP_NAME', 'ShopSphere'),
            'project_tagline'   => 'ShopSphere – Multi-Role E-Commerce Platform',
            'developer_name'    => env_value('DEVELOPER_NAME', 'Prashant Kumar'),
            'support_email'     => env_value('SUPPORT_EMAIL', 'developer.prashant.kumar@gmail.com'),
            'support_phone'     => env_value('SUPPORT_PHONE', '+91 8102985206'),
            'support_phone_tel' => $phoneTel,
            'whatsapp_number'   => $whatsappNumber,
            'whatsapp_url'      => 'https://wa.me/' . preg_replace('/\D+/', '', (string) $whatsappNumber),
            'github_profile'    => env_value('GITHUB_PROFILE', 'https://github.com/prashantkumardeveloper'),
            'github_repo'       => env_value('GITHUB_REPO', 'https://github.com/prashantkumardeveloper/ecommerce-website'),
        ];
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? $default;
}
