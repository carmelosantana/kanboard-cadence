<?php
namespace Kanboard\Plugin\Cadence\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Core\Controller\AccessForbiddenException;

class CadenceController extends BaseController
{
    public function index(): void
    {
        if ($this->userSession->getId() < 1) {
            throw new AccessForbiddenException();
        }
        $today = $this->cadenceRoutines->today();
        $rows = $this->cadenceRoutines->all($today);
        $this->response->html($this->helper->layout->app('Cadence:cadence/index', [
            'title' => t('Cadence'), 'today' => $today, 'zone' => $this->timezoneModel->getCurrentTimezone(),
            'active' => array_filter($rows, fn ($r) => !$r['archived']),
            'archived' => array_filter($rows, fn ($r) => $r['archived']),
        ]));
    }

    public function update(): void
    {
        if (!$this->request->isPost() || $this->userSession->getId() < 1) {
            throw new AccessForbiddenException();
        }
        $this->checkCSRFForm();
        $field = function (string $key): string {
            $value = $this->request->getRawValue($key);
            return is_string($value) ? $value : '';
        };
        $id = (int) filter_var($field('id'), FILTER_VALIDATE_INT);
        $target = (int) filter_var($field('target'), FILTER_VALIDATE_INT);
        $action = $field('intent');
        $r = $this->cadenceRoutines;
        $ok = match ($action) {
            'create' => $r->save(0, $field('name'), $target),
            'edit' => $id > 0 && $r->save($id, $field('name'), $target),
            'archive', 'restore' => $r->archive($id, $action === 'archive'),
            'check', 'undo' => $r->mark($id, $field('day'), $action === 'check'),
            default => false,
        };
        if (!$ok) {
            $this->flash->failure(in_array($action, ['check', 'undo'], true)
                ? t('Today has refreshed. Check the date and try again.')
                : t('Unable to save this routine. Check the name and weekly target.'));
        }
        $anchor = $ok && $id > 0 && $action !== 'create' ? 'cadence-'.$id : '';
        $this->response->redirect($this->helper->url->to('CadenceController', 'index', ['plugin' => 'Cadence'], $anchor));
    }
}
