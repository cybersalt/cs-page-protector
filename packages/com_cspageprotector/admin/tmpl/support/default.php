<?php

/**
 * @package    com_cspageprotector
 * @copyright  Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license    GNU General Public License version 2 or later
 *
 * @var \Cybersalt\Component\Cspageprotector\Administrator\View\Support\HtmlView $this
 */

\defined('_JEXEC') or die;

use Cybersalt\Component\Cspageprotector\Administrator\Controller\SupportController;
use Cybersalt\Component\Cspageprotector\Administrator\Helper\SupportHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_cspageprotector');
$wa->useStyle('com_cspageprotector.admin')->useScript('com_cspageprotector.admin');
$wa->useScript('form.validate');

$supportEmail = SupportHelper::getEmail();
$supportUrl   = SupportHelper::getUrl();
?>
<div class="cspp-support row">
    <div class="col-lg-8">

        <?php if ($this->unsent !== '') : ?>
            <div class="alert alert-warning">
                <h2 class="alert-heading h5"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_UNSENT_HEADING')); ?></h2>
                <p><?php echo $this->escape(Text::sprintf('COM_CSPAGEPROTECTOR_SUPPORT_UNSENT_BODY', $supportEmail)); ?></p>
                <label class="visually-hidden" for="cspp-support-unsent"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_UNSENT_HEADING')); ?></label>
                <textarea id="cspp-support-unsent" class="form-control font-monospace small" rows="12" readonly><?php echo $this->escape($this->unsent); ?></textarea>
            </div>
        <?php endif; ?>

        <?php // The free-support note describes Cybersalt's own support. ?>
        <?php if (SupportHelper::isCybersalt()) : ?>
            <div class="alert alert-info">
                <h2 class="alert-heading h5">
                    <span class="icon-lightbulb" aria-hidden="true"></span>
                    <?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_COMMUNITY_HEADING')); ?>
                </h2>
                <p class="mb-0"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_COMMUNITY_BODY')); ?></p>
            </div>
        <?php endif; ?>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h4"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FORM_HEADING')); ?></h2>
                <p><?php echo $this->escape(Text::sprintf('COM_CSPAGEPROTECTOR_SUPPORT_FORM_INTRO', $supportEmail)); ?></p>

                <form action="<?php echo Route::_('index.php?option=com_cspageprotector&task=support.submit'); ?>" method="post" class="form-validate">
                    <div class="mb-3">
                        <label for="support_type" class="form-label"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FIELD_TYPE')); ?></label>
                        <select id="support_type" name="support_type" class="form-select" required>
                            <?php foreach (SupportController::TYPES as $type) : ?>
                                <option value="<?php echo $type; ?>"<?php echo $this->data['type'] === $type ? ' selected' : ''; ?>>
                                    <?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_TYPE_' . strtoupper($type))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="support_subject" class="form-label"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FIELD_SUBJECT')); ?></label>
                        <input type="text" id="support_subject" name="support_subject" class="form-control" required minlength="3" maxlength="200" value="<?php echo $this->escape($this->data['subject']); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="support_message" class="form-label"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FIELD_MESSAGE')); ?></label>
                        <textarea id="support_message" name="support_message" class="form-control" rows="8" required minlength="10" maxlength="5000" aria-describedby="support_message_hint"><?php echo $this->escape($this->data['message']); ?></textarea>
                        <div id="support_message_hint" class="form-text"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FIELD_MESSAGE_HINT')); ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="support_email" class="form-label"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FIELD_EMAIL')); ?></label>
                        <input type="email" id="support_email" name="support_email" class="form-control" required value="<?php echo $this->escape($this->data['email']); ?>" aria-describedby="support_email_hint">
                        <div id="support_email_hint" class="form-text"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FIELD_EMAIL_HINT')); ?></div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <span class="icon-envelope" aria-hidden="true"></span>
                        <?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_SEND')); ?>
                    </button>
                    <?php echo HTMLHelper::_('form.token'); ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_DETAILS_HEADING')); ?></h2>
                <p class="small text-body-secondary"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_DETAILS_INTRO')); ?></p>
                <dl class="small mb-0">
                    <?php foreach ($this->details as $key => $value) : ?>
                        <dt><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_DETAIL_' . strtoupper($key))); ?></dt>
                        <dd class="text-break"><code><?php echo $this->escape($value); ?></code></dd>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_HEADING')); ?></h2>
                <ul class="list-unstyled mb-0">
                    <?php if ($supportUrl !== '') : ?>
                        <li><a href="<?php echo $this->escape($supportUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_FORM')); ?></a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo $this->escape(SupportHelper::DOCS_URL); ?>" target="_blank" rel="noopener noreferrer"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_DOCS')); ?></a></li>
                    <li><a href="<?php echo $this->escape(SupportHelper::DOCS_URL . '/changelog'); ?>" target="_blank" rel="noopener noreferrer"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_CHANGELOG')); ?></a></li>
                    <li><a href="<?php echo $this->escape(SupportHelper::REPO_URL . '/issues'); ?>" target="_blank" rel="noopener noreferrer"><?php echo $this->escape(Text::_('COM_CSPAGEPROTECTOR_SUPPORT_ISSUES')); ?></a></li>
                </ul>
            </div>
        </div>
    </div>
</div>
