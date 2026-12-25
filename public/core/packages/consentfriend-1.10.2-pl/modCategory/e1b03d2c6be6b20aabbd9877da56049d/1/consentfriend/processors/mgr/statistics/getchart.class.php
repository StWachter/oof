<?php
/**
 * Get Chart
 *
 * @package consentfriend
 * @subpackage processors
 */

use TreehillStudio\ConsentFriend\Processors\ObjectGetListProcessor;

class ConsentFriendStatisticsGetChartProcessor extends ObjectGetListProcessor
{
    public $classKey = 'ConsentfriendLogs';
    public $defaultSortField = 'count';
    public $defaultSortDirection = 'DESC';
    public $objectType = 'consentfriend.logs';
    public $palette = [
        'rgb(203,216,66)',
        'rgb(158,150,89)',
        'rgb(0,198,87)',
        'rgb(120,120,67)',
        'rgb(119,205,64)',
        'rgb(16,99,76)',
        'rgb(173,194,63)',
        'rgb(0,184,170)',
        'rgb(139,142,0)',
        'rgb(0,143,112)',
        'rgb(106,158,0)',
        'rgb(137,198,155)',
        'rgb(14,109,0)',
        'rgb(190,189,97)',
        'rgb(55,209,121)',
        'rgb(62,91,0)',
        'rgb(107,205,108)',
        'rgb(103,137,90)',
        'rgb(0,152,48)',
        'rgb(145,198,131)',
        'rgb(0,173,91)'
    ];

    /*** @var array $translatedServices */
    private $translatedServices = [];

    public function process()
    {
        $c = $this->modx->newQuery($this->classKey);
        $c->select($this->modx->getSelectColumns($this->classKey, $this->classKey, '', ['services']));
        $c->select([
            'count' => 'COUNT(' . $this->modx->getSelectColumns($this->classKey, $this->classKey, '', ['id']) . ')',
        ]);
        if ($this->getProperty('type') === 'enabled') {
            // An empty array is stored, if no service is enabled
            $c->where(['services:NOT IN' => ['', '[]']]);
        }
        if ($this->getProperty('start_date') !== 'false') {
            $c->where([[
                'first_visit:>=' => strtotime($this->getProperty('start_date')),
                'OR:last_visit:>=' => strtotime($this->getProperty('start_date')),
            ]]);
        }
        $c->sortby('count', 'DESC');
        $c->groupby($this->classKey . '.services');

        /** @var modProcessorResponse $response */
        $response = $this->modx->runProcessor('mgr/services/getlist', ['limit' => 0], [
            'processors_path' => $this->consentfriend->getOption('processorsPath')
        ]);
        if ($response) {
            $services = json_decode($response->getResponse(), true);
            if ($services && !empty($services['results'])) {
                foreach ($services['results'] as $service) {
                    // Use the custom title, the translated title or the name of the service
                    $title = ($service['title'] ?? '') ?: ($service['title_translated'] ?? '');
                    if ($title) {
                        $this->translatedServices[$service['name']] = $title;
                    }
                }
            }
        }

        if ($c->prepare() && $c->stmt->execute()) {
            // Different values can have the same label, i.e. the two values for inactive services
            $counts = [];
            while ($data = $c->stmt->fetch(PDO::FETCH_OBJ)) {
                $services = json_decode($data->services, true);
                $allowedServices = [];
                if ($services) {
                    foreach ($services as $service => $allowed) {
                        if (!in_array($service, ['consentFriend', 'session'])) {
                            if ($allowed) {
                                $allowedServices[] = $this->translatedServices[$service] ?? $service;
                            }
                        }
                    }
                    sort($allowedServices);
                    $allowedServices = ($allowedServices) ? implode(', ', $allowedServices) : $this->modx->lexicon('consentfriend.logged_active');
                } else {
                    $allowedServices = $this->modx->lexicon('consentfriend.logged_inactive');
                }
                $counts[$allowedServices] = ($counts[$allowedServices] ?? 0) + (int)$data->count;
            }
            arsort($counts);

            // The limit is applied after the same labels are added up
            $total = count($counts);
            $limit = (int)$this->getProperty('limit', 10);
            $counts = array_slice($counts, (int)$this->getProperty('offset', 0), $limit ?: null, true);

            $list = [];
            $i = 0;
            foreach ($counts as $label => $count) {
                $list[] = [
                    'label' => (string)$label,
                    'value' => $count,
                    // The palette is repeated, if there are more rows than colors
                    'color' => $this->palette[$i % count($this->palette)]
                ];
                $i++;
            }
            return $this->outputArray($list, $total);
        }
        return $this->failure('Could not retrieve data');
    }

    /**
     * {@inheritDoc}
     * @param array $array An array of data objects.
     * @param mixed $count The total number of objects. Not used here.
     * @return string The JSON output.
     */
    public function outputArray(array $array, $count = false)
    {
        $values = [];
        $labels = [];
        $colors = [];
        foreach ($array as $item) {
            $values[] = $item['value'];
            $labels[] = $item['label'];
            $colors[] = $item['color'];
        }

        $output = json_encode([
            'success' => true,
            'data' => [
                'datasets' => [
                    (object)[
                        'data' => $values,
                        'backgroundColor' => $colors,
                        'label' => $this->modx->lexicon('consentfriend.widget.services')
                    ]
                ],
                'labels' => $labels
            ]
        ]);
        if ($output === false) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'Processor failed creating output array due to JSON error ' . json_last_error());
            return json_encode([
                'success' => false
            ]);
        }
        return $output;
    }
}

return 'ConsentFriendStatisticsGetChartProcessor';
