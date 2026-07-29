<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Branding
 *
 * Single, centralized source of truth for the OmniStock brand identity.
 * Every view/PDF/email that needs the app name, logo, or a brand color
 * should read it from here (or from resources/omnistock/theme.css,
 * generated from the same palette) instead of hardcoding it, so a
 * future re-brand only ever touches this one file.
 *
 * Note: the existing `Config\OSPOS` class name is left untouched (renaming
 * it would break every controller/view that references it) - this class
 * is purely additive and covers presentation-layer branding only.
 */
class Branding extends BaseConfig
{
    public string $appName = 'OmniStock';
    public string $appTagline = 'Smart Inventory & Point of Sale';

    public string $logo = 'images/logo.png';
    public string $logoSmall = 'images/omnistock/logo-192.png';
    public string $favicon = 'images/favicon.ico';

    /**
     * Brand color palette, extracted directly from the official
     * OmniStock logo (dark navy + blue). Exposed both here (for PHP/PDF
     * generation) and as CSS custom properties in
     * public/resources/omnistock/theme.css (for the UI) so both stay
     * in sync from one definition.
     *
     * @var array<string, string>
     */
    public array $colors = [
        'primary'        => '#1D71DB',
        'primary_dark'   => '#15529F',
        'secondary'      => '#1C2D43',
        'accent'         => '#4C97F0',
        'background'     => '#F5F7FA',
        'surface'        => '#FFFFFF',
        'border'         => '#E2E8F0',
        'hover'          => '#175BB0',
        'text_primary'   => '#1C2D43',
        'text_secondary' => '#64748B',
        'success'        => '#16A34A',
        'warning'        => '#F59E0B',
        'danger'         => '#DC2626',
        'info'           => '#0EA5E9',
    ];
}
