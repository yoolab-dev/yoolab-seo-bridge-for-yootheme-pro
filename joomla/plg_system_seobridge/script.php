<?php

declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;

/**
 * Installer script: refuses PHP or Joomla below the floor (Joomla ignores a minimum PHP in the
 * manifest). Uninstalling keeps the SEO and Schema elements: they are part of the pages and templates.
 */
return new class implements InstallerScriptInterface {
    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    /** This file keeps to syntax older PHP can read: the plugin's own code targets PHP 8.4. */
    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        $problems = [];
        if (PHP_VERSION_ID < 80400) {
            $problems[] = 'PHP 8.4 or newer (this site runs ' . PHP_VERSION . ')';
        }
        // The latest patch of every line Joomla maintains, on the day of the release.
        $minimum = version_compare(JVERSION, '6.0', '>=') ? '6.2.2' : '5.4.12';
        if (version_compare(JVERSION, $minimum, '<')) {
            $problems[] = 'Joomla ' . $minimum . ' or newer (this site runs ' . JVERSION . ')';
        }
        if ($problems === []) {
            return true;
        }

        Factory::getApplication()->enqueueMessage(
            htmlspecialchars('Yoolab SEO Bridge for YOOtheme Pro needs ' . implode(' and ', $problems) . '. Nothing was installed.', ENT_QUOTES, 'UTF-8'),
            'error',
        );

        return false;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }
};
