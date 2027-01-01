<?php

declare(strict_types=1);

namespace IntruderAlert\App;

use IntruderAlert\Version;
use IntruderAlert\Helper\File;
use IntruderAlert\Helper\Json;

class Frontend extends AbstractApp
{
    /**
     * Get report JSON
     */
    public function getJsonReport(): string
    {
        $path = $this->config->getDataFilePath();

        $settings = [
            'features' => [
                'charts' => $this->config->getChartsStatus(),
                'updates' => $this->config->getDashUpdatesStatus(),
                'daemonLog' => $this->config->getDashDaemonLogStatus()
            ],
            'defaults' => [
                'chart' => $this->config->getDashDefaultChart(),
                'pageSize' => $this->config->getDashPageSize()
            ],
            'timezone' => $this->config->getTimezone(),
            'version' => Version::get()
        ];

        if (File::exists($path) === false) {
            $settings['features']['daemonLog'] = false;

            return Json::encode([
                'error' => true,
                'message' => 'No data. Is the backend script setup?',
                'settings' => $settings,
                'log' => []
            ]);
        }

        $data = Json::decode(File::read($path));
        $data['settings'] = $settings;

        if ($this->config->getDashDaemonLogStatus() === false) {
            $data['log'] = [];
        }

        $hash = $_POST['hash'] ?? '';
        if ($hash !== '') {
            if ($hash !== $data['dataset']['hash']) {
                $data['hasUpdates'] = true;
            } else {
                return Json::encode([]);
            }
        }

        return Json::encode($data);
    }
}
