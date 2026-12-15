<?php
// Run with php tests/InstallationTest.php from modules/Oidc in an Omeka S installation.
use Laminas\ModuleManager\ModuleManager;
use Laminas\ServiceManager\ServiceManager;
use Oidc\Module;
use Omeka\Module\Exception\ModuleCannotInstallException;

if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__, 3) . '/bootstrap.php';

// Simulate a source checkout without touching the installed module or database.
$root = sys_get_temp_dir() . '/oidc-test-' . bin2hex(random_bytes(8));
mkdir($root, 0700);
try {
    mkdir($root . '/config');
    copy(dirname(__DIR__) . '/Module.php', $root . '/Module.php');
    copy(dirname(__DIR__) . '/config/module.config.php', $root . '/config/module.config.php');
    require $root . '/Module.php';

    $services = new ServiceManager();
    $manager = new ModuleManager([]);
    $module = new Module();
    try {
        $module->install($services);
        throw new RuntimeException('Installation must stop if the autoloader is missing.');
    } catch (ModuleCannotInstallException $e) {
        if (!str_contains($e->getMessage(), 'composer install --no-dev')) {
            throw new RuntimeException('The administrator needs instructions to restore dependencies.');
        }
    }

    // An already active module must still bootstrap if a deployment removed vendor/.
    $module->init($manager);
    $config = $module->getConfig();
    if (isset($config['router']['routes']['oidc']) || isset($config['service_manager']['factories']['Oidc\Client'])) {
        throw new RuntimeException('OIDC sign-in must be disabled until dependencies are available.');
    }
    if (!isset($config['block_layouts']['invokables']['oidcLoginLink'])) {
        throw new RuntimeException('Existing login blocks must remain registered.');
    }

    mkdir($root . '/vendor');
    file_put_contents($root . '/vendor/autoload.php', '<?php define("OIDC_TEST_LOADED", true);');
    $module->install($services);
    $module->init($manager);
    if (!defined('OIDC_TEST_LOADED') || !isset($module->getConfig()['router']['routes']['oidc'])) {
        throw new RuntimeException('Restoring the autoloader must enable OIDC sign-in.');
    }
} finally {
    if (is_file($root . '/vendor/autoload.php')) {
        unlink($root . '/vendor/autoload.php');
        rmdir($root . '/vendor');
    }
    unlink($root . '/config/module.config.php');
    rmdir($root . '/config');
    unlink($root . '/Module.php');
    rmdir($root);
}

echo "Installation tests passed.\n";
