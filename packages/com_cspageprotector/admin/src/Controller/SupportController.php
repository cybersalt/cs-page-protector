<?php

/**
 * @package    com_cspageprotector
 * @copyright  Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace Cybersalt\Component\Cspageprotector\Administrator\Controller;

\defined('_JEXEC') or die;

use Cybersalt\Component\Cspageprotector\Administrator\Helper\PermissionHelper;
use Cybersalt\Component\Cspageprotector\Administrator\Helper\SupportHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

/**
 * Support screen: sends the message form to the support email in
 * Options > Support, through the site's own mailer, with the site details
 * listed on the screen. If the site can't send mail, the message is shown
 * again so it can be copied.
 *
 * @since  __DEPLOY_VERSION__
 */
final class SupportController extends BaseController
{
    /**
     * Message types; each has a COM_CSPAGEPROTECTOR_SUPPORT_TYPE_<X> string.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    public const TYPES = ['bug', 'feature', 'question', 'idea', 'other'];

    /**
     * User state key for the form values (kept when something has to be
     * fixed) and for the text of a message the site couldn't send.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    public const STATE = 'com_cspageprotector.support';

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function submit(): void
    {
        $this->checkToken();
        PermissionHelper::requireView();

        $user  = $this->app->getIdentity();
        $input = $this->app->getInput()->post;
        $data  = [
            'type'    => strtolower(trim($input->getString('support_type', ''))),
            'subject' => trim($input->getString('support_subject', '')),
            'message' => trim((string) $input->getRaw('support_message', '')),
            'email'   => trim($input->getString('support_email', (string) $user->email)),
        ];

        $this->setRedirect(Route::_('index.php?option=com_cspageprotector&view=support', false));
        $this->app->setUserState(self::STATE . '.data', $data);
        $this->app->setUserState(self::STATE . '.unsent', null);

        $error = match (true) {
            !\in_array($data['type'], self::TYPES, true)                         => Text::_('COM_CSPAGEPROTECTOR_SUPPORT_ERROR_TYPE'),
            mb_strlen($data['subject']) < 3 || mb_strlen($data['subject']) > 200 => Text::_('COM_CSPAGEPROTECTOR_SUPPORT_ERROR_SUBJECT'),
            mb_strlen($data['message']) < 10 || mb_strlen($data['message']) > 5000 => Text::_('COM_CSPAGEPROTECTOR_SUPPORT_ERROR_MESSAGE'),
            !filter_var($data['email'], FILTER_VALIDATE_EMAIL)                   => Text::_('COM_CSPAGEPROTECTOR_SUPPORT_ERROR_EMAIL'),
            default                                                              => '',
        };

        if ($error !== '') {
            $this->setMessage($error, 'error');

            return;
        }

        $to = SupportHelper::getEmail();
        $to = filter_var($to, FILTER_VALIDATE_EMAIL) ? $to : SupportHelper::DEFAULT_EMAIL;

        // Language strings may hold entities; mail subjects are plain text.
        $typeLabel = html_entity_decode(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_TYPE_' . strtoupper($data['type'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $subject   = '[Page Protector Support] ' . $typeLabel . ': ' . $data['subject'];
        $body      = $data['message'] . "\n\n" . str_repeat('-', 60) . "\n\n"
            . SupportHelper::detailsText(SupportHelper::getSiteDetails() + [
                'sender'   => $user->name . ' <' . $user->email . '>',
                'reply_to' => $data['email'],
            ]);

        try {
            $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
            $mailer->addRecipient($to);
            $mailer->addReplyTo($data['email'], (string) $user->name);
            $mailer->setSubject($subject);
            $mailer->setBody($body);
            $mailer->isHtml(false);

            if ($mailer->Send() !== true) {
                throw new \RuntimeException('The mailer returned false.');
            }
        } catch (\Throwable $e) {
            Log::add('cs-page-protector support message not sent: ' . $e->getMessage(), Log::ERROR, 'com_cspageprotector');
            $this->app->setUserState(self::STATE . '.unsent', 'To: ' . $to . "\nSubject: " . $subject . "\n\n" . $body);
            $this->setMessage(Text::sprintf('COM_CSPAGEPROTECTOR_SUPPORT_ERROR_MAIL', $to), 'error');

            return;
        }

        $this->app->setUserState(self::STATE . '.data', null);
        $this->setMessage(Text::sprintf('COM_CSPAGEPROTECTOR_SUPPORT_SENT', $to));
    }
}
