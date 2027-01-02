<?php

declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;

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
            $problems[] = $this->text('PLG_SYSTEM_SEOBRIDGE_INSTALL_VERSION', '%1$s or newer (this site runs %2$s)', 'PHP 8.4', PHP_VERSION);
        }
        // The latest patch of every line Joomla maintains, on the day of the release.
        $minimum = version_compare(JVERSION, '6.0', '>=') ? '6.2.2' : '5.4.12';
        if (version_compare(JVERSION, $minimum, '<')) {
            $problems[] = $this->text('PLG_SYSTEM_SEOBRIDGE_INSTALL_VERSION', '%1$s or newer (this site runs %2$s)', 'Joomla ' . $minimum, JVERSION);
        }
        if ($problems === []) {
            return true;
        }

        $needs = isset($problems[1]) ? $this->text('PLG_SYSTEM_SEOBRIDGE_INSTALL_AND', '%1$s and %2$s', $problems[0], $problems[1]) : $problems[0];
        Factory::getApplication()->enqueueMessage(
            htmlspecialchars($this->text('PLG_SYSTEM_SEOBRIDGE_INSTALL_NEEDS', 'Yoolab SEO Bridge for YOOtheme Pro needs %s. Nothing was installed.', $needs), ENT_QUOTES, 'UTF-8'),
            'error',
        );

        return false;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }

    /** Joomla loads the package's .sys.ini before this script runs. Without the text, the English one: a key tells nobody anything. */
    private function text(string $key, string $english, string ...$values): string
    {
        $text = class_exists(Text::class) ? Text::_($key) : $key;

        return sprintf(strpos($text, $key) === false ? $text : $english, ...$values);
    }
};
