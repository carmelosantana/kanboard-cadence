<?php
namespace Kanboard\Plugin\Cadence;

use Kanboard\Core\Plugin\Base;
use Kanboard\Plugin\Cadence\Api\Procedure;
use Kanboard\Plugin\Cadence\Model\McpTools;
use Kanboard\Plugin\Cadence\Model\Routines;

class Plugin extends Base
{
    public function initialize()
    {
        $this->container['cadenceRoutines'] = static fn ($c) => new Routines($c);
        if (isset($this->container['api'])) {
            $this->api->getProcedureHandler()->withObject(new Procedure($this->container));
        }
        if (!isset($this->container['hook'])) {
            return;
        }
        $this->hook->on('template:header:dropdown', ['template' => 'Cadence:cadence/link']);
        $this->dispatcher->addListener('app.bootstrap', function () {
            if (strtolower((string) $this->router->getPlugin()) === 'cadence') {
                $this->hook->on('template:layout:css', ['template' => 'plugins/Cadence/Assets/css/cadence.css']);
            }
        });
        $this->hook->on('kit:apps', fn () => [[
            'id' => 'cadence.today', 'label' => t('Cadence'), 'icon' => 'check-circle',
            'keywords' => ['routines', 'habits', 'check in'],
            'route' => ['CadenceController', 'index', 'plugin' => 'Cadence'],
            'can' => fn (array $user): bool => $this->helper->user->hasAccess('CadenceController', 'index'),
        ]]);
    }

    /** Local handlers behind mcp-tools.json, called by McpServer when it is installed. */
    public function getMcpHandlers(): array
    {
        return (new McpTools($this->container))->handlers();
    }

    public function getPluginName() { return 'Cadence'; }
    public function getPluginAuthor() { return 'Carmelo Santana'; }
    public function getPluginVersion() { return json_decode(file_get_contents(__DIR__.'/plugin.json'), true)['version']; }
    public function getCompatibleVersion() { return '>=1.2.47'; }
    public function getPluginDescription() { return t('Track private routines and weekly progress with one-tap check-ins.'); }
    public function getPluginHomepage() { return 'https://github.com/carmelosantana/kanboard-cadence'; }
    public function getPluginLicense() { return 'MIT'; }
}
