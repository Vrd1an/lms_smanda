<?php
/**
 * Breadcrumb Helper
 * Generates breadcrumb navigation for pages
 */

class BreadcrumbHelper
{
    private static $items = [];

    /**
     * Add breadcrumb item
     * @param string $label Display text
     * @param string|null $url Link URL (null for active/current page)
     */
    public static function add($label, $url = null)
    {
        self::$items[] = [
            'label' => $label,
            'url' => $url
        ];
    }

    /**
     * Render breadcrumb HTML
     * @return string HTML output
     */
    public static function render()
    {
        if (empty(self::$items)) {
            return '';
        }

        $html = '<nav aria-label="breadcrumb" style="margin-bottom: 0;">';
        $html .= '<ol class="breadcrumb" style="background: none; padding: 0; margin: 0; font-size: 14px;">';

        $total = count(self::$items);
        foreach (self::$items as $index => $item) {
            $isLast = ($index === $total - 1);

            $html .= '<li class="breadcrumb-item' . ($isLast ? ' active' : '') . '">';

            if ($isLast || $item['url'] === null) {
                $html .= htmlspecialchars($item['label']);
            } else {
                $html .= '<a href="' . htmlspecialchars($item['url']) . '" style="text-decoration: none; color: #4e73df;">';
                $html .= htmlspecialchars($item['label']);
                $html .= '</a>';
            }

            $html .= '</li>';
        }

        $html .= '</ol>';
        $html .= '</nav>';

        return $html;
    }

    /**
     * Reset breadcrumb items
     */
    public static function reset()
    {
        self::$items = [];
    }
}
