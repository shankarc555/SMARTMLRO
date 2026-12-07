<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

final class Icon extends Component
{
    /** @var array<string, string> */
    private const ICONS = [
        'dashboard' => 'layout-dashboard',
        'users' => 'users',
        'shield' => 'shield-check',
        'file' => 'file-text',
        'network' => 'network',
        'chart' => 'chart-no-axes-column-increasing',
        'clipboard' => 'clipboard-list',
        'search' => 'search',
        'briefcase' => 'briefcase-business',
        'book' => 'book-open-text',
        'settings' => 'settings-2',
        'plug' => 'plug-zap',
        'layers' => 'layers-3',
        'key' => 'key-round',
        'building' => 'building-2',
        'menu' => 'menu',
        'chevron' => 'chevron-down',
        'logout' => 'log-out',
        'calendar' => 'calendar-days',
        'upload' => 'upload',
        'download' => 'download',
        'success' => 'circle-check',
        'warning' => 'triangle-alert',
        'error' => 'circle-x',
        'filter' => 'filter',
        'sort' => 'arrow-up-down',
        'add' => 'plus',
        'clock' => 'clock-3',
        'person' => 'user-round',
        'lock' => 'lock-keyhole',
        'help' => 'circle-help',
        'view' => 'eye',
        'edit' => 'pencil',
        'save' => 'save',
        'approve' => 'check',
        'continue' => 'arrow-right',
        'delete' => 'trash-2',
    ];

    /** @var array<string, string> */
    private static array $markupCache = [];

    public string $markup;

    public function __construct(public string $name, public int $size = 18, public float $stroke = 1.8)
    {
        $icon = self::ICONS[$name] ?? self::ICONS['help'];

        if (!array_key_exists($icon, self::$markupCache)) {
            $svg = file_get_contents(resource_path('svg/lucide/' . $icon . '.svg'));
            $inner = is_string($svg)
                ? preg_replace(['/^\s*<svg\b[^>]*>/s', '/<\/svg>\s*$/s'], '', $svg)
                : '';
            self::$markupCache[$icon] = is_string($inner) ? $inner : '';
        }

        $this->markup = self::$markupCache[$icon];
    }

    public function render(): View
    {
        return view('components.icon');
    }
}
