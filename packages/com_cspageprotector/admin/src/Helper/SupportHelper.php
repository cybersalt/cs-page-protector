<?php

/**
 * @package    com_cspageprotector
 * @copyright  Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace Cybersalt\Component\Cspageprotector\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;

/**
 * Builds the "please contact support" sentence used anywhere the extension
 * needs to point a site admin (or a stuck visitor) at a human.
 *
 * Reads the configurable support_email / support_url / support_label options
 * so a reseller can swap the defaults without forking the code.
 *
 * @since  0.1.0
 */
final class SupportHelper
{
    public const DEFAULT_EMAIL = 'support@cybersalt.com';
    public const DEFAULT_URL   = 'https://www.cybersalt.com/services/support-request-form';
    public const REPO_URL      = 'https://github.com/cybersalt/cs-page-protector';
    public const DOCS_URL      = 'https://docs.cybersalt.com/extensions/page-protector';

    /**
     * "Please contact Cybersalt support (support@... / https://...) for assistance."
     *
     * @return  string  Plain text (escape before echoing).
     *
     * @since   0.1.0
     */
    public static function getContactSentence(): string
    {
        $parts = array_values(array_filter([self::getEmail(), self::getUrl()], 'strlen'));

        if ($parts === []) {
            return Text::sprintf('COM_CSPAGEPROTECTOR_SUPPORT_CONTACT_PLAIN', self::getLabel());
        }

        return Text::sprintf('COM_CSPAGEPROTECTOR_SUPPORT_CONTACT_WITH_DETAILS', self::getLabel(), implode(' / ', $parts));
    }

    /**
     * Configured support email.
     *
     * @return  string
     *
     * @since   0.1.0
     */
    public static function getEmail(): string
    {
        return trim((string) ComponentHelper::getParams('com_cspageprotector')->get('support_email', self::DEFAULT_EMAIL));
    }

    /**
     * Configured support URL (only http/https URLs are returned).
     *
     * @return  string
     *
     * @since   0.1.0
     */
    public static function getUrl(): string
    {
        $url = trim((string) ComponentHelper::getParams('com_cspageprotector')->get('support_url', self::DEFAULT_URL));

        return preg_match('#^https?://#i', $url) ? $url : '';
    }

    /**
     * Whether support still goes to Cybersalt (the free-support note on the
     * Support screen describes Cybersalt's own support).
     *
     * @return  boolean
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function isCybersalt(): bool
    {
        return strcasecmp(self::getEmail(), self::DEFAULT_EMAIL) === 0;
    }

    /**
     * The site details a support message carries, listed on the Support
     * screen so the sender sees exactly what goes. No IP addresses, keys or
     * other secrets.
     *
     * @return  array<string, string>  Detail key => value.
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function getSiteDetails(): array
    {
        $params  = ProtectionHelper::getParams();
        $captcha = CaptchaHelper::getConfiguredPlugin($params);
        $problem = CaptchaHelper::getProblem($captcha);
        $version = 'unknown';

        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->createQuery()
                ->select($db->quoteName('manifest_cache'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('package'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('pkg_cspageprotector'));
            $version = (string) (json_decode((string) $db->setQuery($query)->loadResult(), true)['version'] ?? 'unknown');
        } catch (\Throwable $e) {
            // The rest of the details still help.
        }

        return [
            'site'       => rtrim(Uri::root(), '/'),
            'version'    => $version,
            'joomla'     => (new Version())->getShortVersion(),
            'php'        => PHP_VERSION,
            'captcha'    => $captcha . ($problem !== CaptchaHelper::PROBLEM_NONE ? ' (' . $problem . ')' : ' (ok)'),
            'mode'       => (string) $params->get('protection_mode', ProtectionHelper::MODE_SELECTED),
            'menu_items' => (string) \count(ProtectionHelper::getMenuItemIds($params)),
            'views'      => (string) \count(ProtectionHelper::getProtectedViews($params)),
            'modules'    => (string) (\count((array) $params->get('protect_modules', [])) + \count((array) $params->get('protect_positions', []))),
        ];
    }

    /**
     * The site details as the plain-text block at the end of a support
     * message (English, for whoever answers it).
     *
     * @param   array<string, string>  $details  From getSiteDetails().
     *
     * @return  string
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function detailsText(array $details): string
    {
        $labels = [
            'site'       => 'Site',
            'version'    => 'Page Protector',
            'joomla'     => 'Joomla version',
            'php'        => 'PHP version',
            'captcha'    => 'Captcha plugin',
            'mode'       => 'Protection mode',
            'menu_items' => 'Protected menu items',
            'views'      => 'Protected views',
            'modules'    => 'Protected modules and positions',
            'sender'     => 'Submitted by',
            'reply_to'   => 'Reply to',
        ];
        $text   = "Site details\n------------\n";

        foreach ($details as $key => $value) {
            $text .= str_pad(($labels[$key] ?? $key) . ':', 34) . $value . "\n";
        }

        return $text;
    }

    /**
     * Configured support label.
     *
     * @return  string
     *
     * @since   0.1.0
     */
    public static function getLabel(): string
    {
        $label = trim((string) ComponentHelper::getParams('com_cspageprotector')->get('support_label', ''));

        return $label !== '' ? $label : Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FALLBACK_LABEL');
    }
}
