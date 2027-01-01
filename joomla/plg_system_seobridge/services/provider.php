<?php

declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Plugin\System\SeoBridge\Extension\SeoBridge;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static function (Container $container): PluginInterface {
            $config = [];

            foreach ((array) PluginHelper::getPlugin('system', 'seobridge') as $name => $value) {
                $config[(string) $name] = $value;
            }

            try {
                $autoload = dirname(__DIR__) . '/core/autoload.php';
                // Requiring a missing file ends the request; no catch would see it.
                is_file($autoload) || throw new RuntimeException('Missing file: autoload.php');
                require_once $autoload;
                // No dispatcher: neither as an argument nor through setDispatcher(), both go away in 7.0. Joomla registers the listeners itself.
                $plugin = new SeoBridge($config);
                // The admin help screens read YOOtheme's templates and articles.
                $db = $container->get(DatabaseInterface::class);
                $db instanceof DatabaseInterface || throw new UnexpectedValueException('Joomla has no database');
                $plugin->setDatabase($db);
            } catch (Throwable $e) {
                // A file is missing or cut short, after an interrupted update for example: the site goes on without the plugin.
                error_log('seobridge ' . json_encode(['event' => 'failed', 'level' => 'error', 'where' => 'boot', 'error' => $e::class, 'message' => $e->getMessage(), 'at' => basename($e->getFile()) . ':' . $e->getLine()], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
                $plugin = new class ($config) extends CMSPlugin {};
            }

            $plugin->setApplication(Factory::getApplication());

            return $plugin;
        });
    }
};
