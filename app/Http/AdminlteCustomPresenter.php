<?php

namespace App\Http;

use Nwidart\Menus\Presenters\Presenter;

/**
 * Back-office sidebar menu (the "rail"). Styles live in public/css/kk-admin.css, section "Sidebar".
 * public/js/common.js relies on #side-bar, .drop_down, .chiled and .svg: keep those hooks.
 */
class AdminlteCustomPresenter extends Presenter
{
    /**
     * {@inheritdoc}.
     */
    public function getOpenTagWrapper()
    {
        return '<nav class="kk-nav tw-flex-1 tw-overflow-y-auto" id="side-bar" aria-label="' . e(__('lang_v1.kk_sidebar_nav')) . '">' . PHP_EOL;
    }

    /**
     * {@inheritdoc}.
     */
    public function getCloseTagWrapper()
    {
        return '</nav>' . PHP_EOL;
    }

    /**
     * {@inheritdoc}.
     */
    public function getMenuWithoutDropdownWrapper($item)
    {
        $current = $item->isActive() ? ' aria-current="page"' : '';

        return '<a href="' . $item->getUrl() . '" class="kk-nav-item' . $this->getActiveState($item) . '"' . $current . ' ' . $item->getAttributes() . '>' .
            $this->formatIcon($item->icon) . '<span class="kk-nav-text">' . $item->title . '</span>' .
            '</a>' . PHP_EOL;
    }

    /**
     * {@inheritdoc}.
     */
    public function getActiveState($item, $state = ' is-active')
    {
        return $item->isActive() ? $state : null;
    }

    /**
     * Get active state on child items.
     *
     * @param $item
     * @param  string  $state
     * @return null|string
     */
    public function getActiveStateOnChild($item, $state = ' is-active')
    {
        return $item->hasActiveOnChild() ? $state : null;
    }

    /**
     * {@inheritdoc}.
     */
    public function getDividerWrapper()
    {
        return '<div class="kk-nav-divider" role="separator"></div>';
    }

    /**
     * Section label. kk-admin.css hides a label that has no items under it.
     */
    public function getHeaderWrapper($item)
    {
        return '<p class="kk-nav-label">' . $item->title . '</p>' . PHP_EOL;
    }

    /**
     * {@inheritdoc}.
     */
    public function getMenuWithDropDownWrapper($item)
    {
        $open = $item->hasActiveOnChild();

        // One chevron pointing to the inline end; CSS turns it down when the group is open.
        $dropdownToggle = '<a href="#" role="button" aria-expanded="' . ($open ? 'true' : 'false') . '" class="drop_down kk-nav-item' . $this->getActiveStateOnChild($item) . '" ' . $item->getAttributes() . '>' .
            $this->formatIcon($item->icon) . '<span class="kk-nav-text">' . $item->title . '</span>' .
            '<svg aria-hidden="true" class="kk-nav-chevron" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6l-6 6" /></svg>' .
            '</a>';

        return '<div class="kk-nav-group' . ($open ? ' is-open' : '') . '">' . $dropdownToggle . $this->getChildMenuItems($item) . '</div>' . PHP_EOL;
    }

    /**
     * Multi-level dropdowns are not used by the back-office menu.
     *
     * @param  \Nwidart\Menus\MenuItem  $item
     * @return string
     */
    public function getMultiLevelDropdownWrapper($item)
    {
        return '';
    }

    /**
     * Get child menu items.
     *
     * @param  \Nwidart\Menus\MenuItem  $item
     * @return string
     */
    public function getChildMenuItems($item)
    {
        if (count($item->getChilds()) === 0) {
            return '';
        }

        // Open/closed is the group's is-open class (common.js); kk-admin.css animates the height.
        // The inner wrapper is what the grid row clips, so it carries the padding.
        $children = '<div class="chiled kk-nav-sub"><div class="kk-nav-sub-inner">';

        foreach ($item->getChilds() as $child) {
            $active = $child->isActive();
            $children .= '<a href="' . $child->getUrl() . '" class="kk-nav-subitem' . ($active ? ' is-active' : '') . '"' . ($active ? ' aria-current="page"' : '') . ' ' . $child->getAttributes() . '>' .
                '<span class="kk-nav-text">' . $child->title . '</span>' .
                '</a>' . PHP_EOL;
        }

        return $children . '</div></div>';
    }

    /**
     * Returns the icon HTML, wrapped so every icon gets the same box. SVG icons are used as they are;
     * anything else is taken to be a Font Awesome class.
     *
     * @param string $icon
     * @return string
     */
    protected function formatIcon($icon)
    {
        if (empty($icon)) {
            return '<span class="kk-nav-icon" aria-hidden="true"></span>';
        }

        $html = strpos($icon, '<svg') !== false ? $icon : '<i class="' . e($icon) . '"></i>';

        return '<span class="kk-nav-icon" aria-hidden="true">' . $html . '</span>';
    }
}
