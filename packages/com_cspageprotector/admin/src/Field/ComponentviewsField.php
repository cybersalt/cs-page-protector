<?php

/**
 * @package    com_cspageprotector
 * @copyright  Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace Cybersalt\Component\Cspageprotector\Administrator\Field;

\defined('_JEXEC') or die;

use Cybersalt\Component\Cspageprotector\Administrator\Helper\ProtectionHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\GroupedlistField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

/**
 * Picker for front-end component views (component:view), grouped by
 * component, for "Also protect these views". Views are read from each
 * enabled component's folders: src/View/* (Joomla 4+), views/* (older
 * components) and tmpl/*. Views that can't be protected (login, payment
 * returns, com_ajax...) are left out. A saved value that is no longer
 * found stays listed, so saving Options never drops it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class ComponentviewsField extends GroupedlistField
{
    /**
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    protected $type = 'Componentviews';

    /**
     * @return  array<string, object[]>
     *
     * @since   __DEPLOY_VERSION__
     */
    protected function getGroups()
    {
        $groups = parent::getGroups();
        $listed = [];

        try {
            $db      = Factory::getContainer()->get(DatabaseInterface::class);
            $query   = $db->createQuery()
                ->select($db->quoteName('element'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
                ->where($db->quoteName('enabled') . ' = 1')
                ->order($db->quoteName('element') . ' ASC');
            $options = $db->setQuery($query)->loadColumn() ?: [];
            $lang    = Factory::getApplication()->getLanguage();

            foreach ($options as $option) {
                $option = ProtectionHelper::asciiLower((string) $option);
                $base   = JPATH_SITE . '/components/' . $option;

                if (!preg_match('/^com_[a-z0-9_]+$/', $option) || !is_dir($base)) {
                    continue;
                }

                $views = [];

                foreach (['src/View', 'views', 'tmpl'] as $folder) {
                    foreach (glob($base . '/' . $folder . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
                        $views[] = $option . ':' . ProtectionHelper::normaliseName(basename($dir));
                    }
                }

                // Drops what Options would refuse (reserved and never-checked views).
                $views = ProtectionHelper::parseViewList(implode("\n", $views))['valid'];

                if ($views === []) {
                    continue;
                }

                sort($views);
                $lang->load($option . '.sys', JPATH_ADMINISTRATOR) || $lang->load($option . '.sys', JPATH_ADMINISTRATOR . '/components/' . $option);
                $group = $lang->hasKey(strtoupper($option)) ? Text::_(strtoupper($option)) . ' (' . $option . ')' : $option;

                foreach ($views as $value) {
                    $groups[$group][] = HTMLHelper::_('select.option', $value, substr($value, strpos($value, ':') + 1));
                    $listed[$value]   = true;
                }
            }
        } catch (\Throwable $e) {
            // Leave the picker empty rather than break the Options page.
        }

        foreach ((array) $this->value as $saved) {
            if (\is_string($saved) && $saved !== '' && !isset($listed[$saved])) {
                $groups[Text::_('COM_CSPAGEPROTECTOR_VIEWS_NOT_FOUND')][] = HTMLHelper::_('select.option', $saved, $saved);
            }
        }

        return $groups;
    }
}
