<?php
/**
 * @file ArticleNumberHandler.php
 *
 * Article Number Plugin for OJS: the plugin's own page.
 *   articleNumber/next?publicationId=N     the next number for an article (editors, assistants, managers)
 *   articleNumber/preview?numbering...     examples for the settings window (managers)
 * Both only read; nothing is saved here.
 *
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace APP\plugins\generic\articleNumber;

use APP\facades\Repo;
use APP\handler\Handler;
use PKP\plugins\PluginRegistry;
use PKP\security\authorization\ContextAccessPolicy;
use PKP\security\Role;
use PKP\submission\PKPSubmission;

class ArticleNumberHandler extends Handler
{
    public function __construct()
    {
        parent::__construct();
        $this->addRoleAssignment(array(Role::ROLE_ID_SITE_ADMIN, Role::ROLE_ID_MANAGER, Role::ROLE_ID_SUB_EDITOR, Role::ROLE_ID_ASSISTANT), array('next'));
        $this->addRoleAssignment(array(Role::ROLE_ID_SITE_ADMIN, Role::ROLE_ID_MANAGER), array('preview'));
    }

    public function authorize($request, &$args, $roleAssignments)
    {
        $this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
        return parent::authorize($request, $args, $roleAssignments);
    }

    private function _plugin()
    {
        return PluginRegistry::getPlugin('generic', 'articlenumberplugin');
    }

    private function _send($data)
    {
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode($data);
        exit;
    }

    private function _fail($code)
    {
        $this->_send(array('message' => __('plugins.generic.articleNumber.assign.error.' . $code)));
    }

    /** The next number for an article. */
    public function next($args, $request)
    {
        $plugin = $this->_plugin();
        $context = $request->getContext();
        if (!$plugin || !$context || !$plugin->isFeatureEnabled($context->getId())) {
            $this->_fail('disabled');
        }
        $publication = Repo::publication()->get((int) $request->getUserVar('publicationId'));
        $submission = $publication ? Repo::submission()->get((int) $publication->getData('submissionId')) : null;
        if (!$submission || (int) $submission->getData('contextId') !== (int) $context->getId()) {
            $this->_fail('notFound');
        }
        if ((int) $publication->getData('status') === PKPSubmission::STATUS_PUBLISHED) {
            $this->_fail('published');
        }
        if (trim((string) $publication->getData('workNumber')) !== '') {
            $this->_fail('hasNumber');
        }
        $config = $plugin->getNumberingConfig($context->getId());
        if ($config['method'] === 'manual') {
            $this->_fail('manual');
        }
        $result = $plugin->getService()->generate($context->getId(), $publication, $config);
        if (empty($result['number'])) {
            $this->_fail(isset($result['error']) ? $result['error'] : 'manual');
        }
        $this->_send(array(
            'number' => $result['number'],
            'note' => trim(__('plugins.generic.articleNumber.assign.done') . ' ' . ((isset($result['notice']) && $result['notice'] === 'randomFiveDigits')
                ? __('plugins.generic.articleNumber.assign.note.randomFiveDigits') : '')),
        ));
    }

    /** Examples for every way, from the settings as they are in the window (not yet saved). */
    public function preview($args, $request)
    {
        $plugin = $this->_plugin();
        $context = $request->getContext();
        if (!$plugin || !$context) {
            $this->_send(array('examples' => array()));
        }
        $config = ArticleNumberNumbering::fromInput($request->getUserVars());
        $this->_send(array('examples' => $plugin->getService()->examples($context->getId(), $config)));
    }
}
