<?php

/**
 * @package    com_cspageprotector
 * @copyright  Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace Cybersalt\Component\Cspageprotector\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\Registry\Registry;

/**
 * Options > Styling: the quick colour and size options and the Custom CSS
 * box, for the challenge page and the module placeholder. Every option is
 * empty by default, and only the options that are set are printed, so the
 * template stays in charge until the site owner changes something.
 *
 * @since  __DEPLOY_VERSION__
 */
final class StyleHelper
{
    /**
     * CSS custom properties read by challenge.css and module.css (each has a
     * fallback there), keyed by option name.
     *
     * @var    array<string, array{0: string, 1: string, 2: string}>  [scope, property, type]
     * @since  __DEPLOY_VERSION__
     */
    private const VARIABLES = [
        'challenge_card_bg'       => ['.cspp-challenge', '--cspp-card-bg', 'color'],
        'challenge_text_color'    => ['.cspp-challenge', '--cspp-card-color', 'color'],
        'challenge_border_color'  => ['.cspp-challenge', '--cspp-card-border', 'color'],
        'challenge_border_radius' => ['.cspp-challenge', '--cspp-card-radius', 'px'],
        'challenge_max_width'     => ['.cspp-challenge', '--cspp-card-max-width', 'px'],
        'module_bg'               => ['.cspp-module-locked', '--cspp-module-bg', 'color'],
        'module_text_color'       => ['.cspp-module-locked', '--cspp-module-color', 'color'],
        'module_border_color'     => ['.cspp-module-locked', '--cspp-module-border', 'color'],
    ];

    /**
     * Whether the styles were already added on this page (the challenge page
     * and module placeholders can share one).
     *
     * @var    boolean
     * @since  __DEPLOY_VERSION__
     */
    private static $added = false;

    /**
     * Add the Styling options and Custom CSS to the page, once, after the
     * given stylesheet asset so they win over it.
     *
     * @param   WebAssetManager  $wa         The page's asset manager.
     * @param   Registry         $params     Component params.
     * @param   string           $dependsOn  Style asset that must load first.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function apply(WebAssetManager $wa, Registry $params, string $dependsOn): void
    {
        if (self::$added) {
            return;
        }

        $css = self::css($params);

        if ($css !== '') {
            $wa->addInlineStyle($css, ['name' => 'com_cspageprotector.styling'], [], [$dependsOn]);
        }

        self::$added = true;
    }

    /**
     * The CSS for the options that are set, plus the Custom CSS box.
     *
     * @param   Registry  $params  Component params.
     *
     * @return  string  Safe to print inside a style element.
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function css(Registry $params): string
    {
        $declarations = [];

        foreach (self::VARIABLES as $option => [$scope, $property, $type]) {
            $value = $type === 'color' ? self::color($params, $option) : self::pixels($params, $option);

            if ($value !== null) {
                $declarations[$scope][] = $property . ':' . $value;
            }
        }

        // A background or border on the placeholder needs room around the text.
        if (self::color($params, 'module_bg') !== null || self::color($params, 'module_border_color') !== null) {
            $declarations['.cspp-module-locked'][] = '--cspp-module-padding:.75rem 1rem';
            $declarations['.cspp-module-locked'][] = '--cspp-module-radius:.5rem';
        }

        if (self::color($params, 'module_border_color') !== null) {
            $declarations['.cspp-module-locked'][] = '--cspp-module-border-width:1px';
        }

        // Set only when chosen, so the template's own heading colour stays.
        if (($heading = self::color($params, 'challenge_heading_color')) !== null) {
            $declarations['.cspp-challenge .cspp-challenge-heading'][] = 'color:' . $heading;
        }

        foreach (
            [
                // Three classes deep, so they beat the template's .btn rules
                // (hover included) whichever stylesheet loads last.
                '.cspp-challenge-card .cspp-challenge-form .cspp-challenge-submit'          => ['challenge_button_bg', 'challenge_button_color'],
                '.cspp-module-locked .cspp-module-locked-form .cspp-module-locked-button' => ['module_button_bg', 'module_button_color'],
            ] as $selector => [$bgOption, $colorOption]
        ) {
            $bg    = self::color($params, $bgOption);
            $color = self::color($params, $colorOption);

            if ($bg !== null) {
                $declarations[$selector][] = 'background-color:' . $bg;
                $declarations[$selector][] = 'border-color:' . $bg;
            }

            if ($color !== null) {
                $declarations[$selector][] = 'color:' . $color;
            }

            // Darken a little to show the hover.
            if ($bg !== null) {
                $declarations[$selector . ':hover'][] = 'filter:brightness(.92)';
            }
        }

        $css = '';

        foreach ($declarations as $selector => $lines) {
            $css .= $selector . '{' . implode(';', $lines) . '}';
        }

        $custom = trim((string) $params->get('custom_css', ''));

        if ($custom !== '') {
            $css .= "\n" . $custom;
        }

        // Every way out of a style element starts with "<". Leave ">" alone:
        // it's the child combinator (Joomla Brain, Styling Options).
        return str_replace('<', '\00003c ', $css);
    }

    /**
     * A colour option as #rgb / #rrggbb / #rrggbbaa, or null when empty or
     * not a colour.
     *
     * @param   Registry  $params  Component params.
     * @param   string    $option  Option name.
     *
     * @return  string|null
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function color(Registry $params, string $option): ?string
    {
        $value = trim((string) $params->get($option, ''));

        return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value) ? $value : null;
    }

    /**
     * A whole number of pixels (0-2000), or null when empty or not a number.
     *
     * @param   Registry  $params  Component params.
     * @param   string    $option  Option name.
     *
     * @return  string|null
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function pixels(Registry $params, string $option): ?string
    {
        $value = trim((string) $params->get($option, ''));

        return $value !== '' && ctype_digit($value) && (int) $value <= 2000 ? (int) $value . 'px' : null;
    }
}
