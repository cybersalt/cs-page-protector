<?php

/**
 * @package    com_cspageprotector
 * @copyright  Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace Cybersalt\Component\Cspageprotector\Administrator\View\Support;

\defined('_JEXEC') or die;

use Cybersalt\Component\Cspageprotector\Administrator\Controller\SupportController;
use Cybersalt\Component\Cspageprotector\Administrator\Helper\PermissionHelper;
use Cybersalt\Component\Cspageprotector\Administrator\Helper\SupportHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Support screen: a message form that goes to Options > Support, the site
 * details that go with it, and the free-support note.
 *
 * @since  __DEPLOY_VERSION__
 */
final class HtmlView extends BaseHtmlView
{
    /**
     * @var    array<string, string>
     * @since  __DEPLOY_VERSION__
     */
    public $details = [];

    /**
     * Form values kept after a refused or unsent message.
     *
     * @var    array<string, string>
     * @since  __DEPLOY_VERSION__
     */
    public $data = [];

    /**
     * Full text of a message the site couldn't send, for copying.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    public $unsent = '';

    /**
     * @param   string|null  $tpl  Template.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function display($tpl = null): void
    {
        PermissionHelper::requireView();

        $app  = Factory::getApplication();
        $user = $this->getCurrentUser();

        $this->details = SupportHelper::getSiteDetails();
        $this->data    = array_map('strval', (array) $app->getUserState(SupportController::STATE . '.data', []))
            + ['type' => 'bug', 'subject' => '', 'message' => '', 'email' => (string) $user->email];
        $this->unsent  = (string) $app->getUserState(SupportController::STATE . '.unsent', '');

        // Shown once; the form keeps its values until a message goes.
        $app->setUserState(SupportController::STATE . '.unsent', null);

        $this->addToolbar();
        $this->getDocument()->setTitle(Text::_('COM_CSPAGEPROTECTOR_TITLE_SUPPORT'));

        parent::display($tpl);
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private function addToolbar(): void
    {
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_CSPAGEPROTECTOR_TITLE_SUPPORT'), 'shield-alt');

        $toolbar->linkButton('cspp-dashboard', 'COM_CSPAGEPROTECTOR_SUBMENU_DASHBOARD')
            ->url(Route::_('index.php?option=com_cspageprotector&view=dashboard', false))
            ->icon('icon-home')
            ->buttonClass('btn btn-secondary');

        if (PermissionHelper::canAdmin() || $this->getCurrentUser()->authorise('core.options', 'com_cspageprotector')) {
            $toolbar->preferences('com_cspageprotector');
        }

        $toolbar->help('COM_CSPAGEPROTECTOR_HELP', false, SupportHelper::DOCS_URL);
    }
}
