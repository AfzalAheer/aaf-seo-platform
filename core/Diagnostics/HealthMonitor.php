<?php

/**
 * core/Diagnostics/HealthMonitor.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Diagnostics;
/**
 * HealthMonitor class implementation.
 */
final class HealthMonitor {
    /**
     * Execute the report operation.
     *
     * @return mixed
     */
    public function report(): array{return ['php'=>PHP_VERSION,'php_supported'=>version_compare(PHP_VERSION,'8.2.0','>='),'pdo_mysql'=>in_array('mysql',\PDO::getAvailableDrivers(),true),'extensions'=>['gd'=>extension_loaded('gd'),'openssl'=>extension_loaded('openssl'),'curl'=>extension_loaded('curl'),'zip'=>extension_loaded('zip'),'apcu'=>extension_loaded('apcu')],'writable'=>is_writable(dirname(__DIR__,2).'/storage')];}
}
