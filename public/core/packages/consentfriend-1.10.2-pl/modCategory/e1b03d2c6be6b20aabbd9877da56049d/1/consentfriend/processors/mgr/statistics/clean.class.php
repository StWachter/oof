<?php
/**
 * Clean statistics
 *
 * @package consentfriend
 * @subpackage processors
 */

use TreehillStudio\ConsentFriend\Processors\Processor;

/**
 * Class ConsentfriendCleanStatisticsProcessor
 */
class ConsentfriendCleanStatisticsProcessor extends Processor
{
    public $permission = 'consentfriend_manage';

    public function process()
    {
        $currentServices = $this->getCurrentServices();

        /** @var ConsentfriendLogs[] $logs */
        $logs = $this->modx->getIterator('ConsentfriendLogs', ['services:!=' => '']);
        foreach ($logs as $log) {
            $services = json_decode($log->get('services'), true) ?? [];
            $enabledServices = [];
            foreach ($currentServices as $currentService) {
                if (($services[$currentService['name']] ?? '') || $currentService['required']) {
                    $enabledServices[$currentService['name']] = true;
                }
            }
            if ($log->get('services') !== json_encode($enabledServices)) {
                $log->set('services', json_encode($enabledServices));
                $log->save();
            }
        }

        return $this->success();
    }

    /**
     * Get the active services of all contexts. ConsentFriend::getServices can't be used here,
     * because it only returns the services of the current (manager) context.
     *
     * A log entry does not contain the context, so a required service is only added to the
     * log entries, if it is not restricted to certain contexts.
     *
     * @return array
     */
    private function getCurrentServices(): array
    {
        $c = $this->modx->newQuery('ConsentfriendServices');
        $c->where(['ConsentfriendServices.active' => true]);
        $c->where(['Purpose.active' => true]);
        $c->distinct();
        $c->leftJoin('ConsentfriendServicePurposes', 'ServicePurposes');
        $c->leftJoin('ConsentfriendPurposes', 'Purpose', [
            'ServicePurposes.purpose_id = Purpose.id'
        ]);
        $c->sortby('ConsentfriendServices.sortindex');

        $result = [];
        /** @var ConsentfriendServices[] $services */
        $services = $this->modx->getIterator('ConsentfriendServices', $c);
        foreach ($services as $service) {
            $restricted = $this->consentfriend->getOption('useContexts') &&
                $this->modx->getCount('ConsentfriendServiceContexts', ['service_id' => $service->get('id')]);
            $result[] = [
                'name' => $service->get('name'),
                'required' => $service->get('required') === true && !$restricted
            ];
        }
        return $result;
    }
}

return 'ConsentfriendCleanStatisticsProcessor';
