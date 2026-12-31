<?php

declare(strict_types=1);

use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Joomla\Plugin\System\SeoBridge\Admin\Db;

require_once dirname(__DIR__) . '/Support/joomla.php';
require_once dirname(__DIR__, 2) . '/joomla/plg_system_seobridge/src/Admin/Db.php';

// Joomla's signatures leave open what its database returns. Each test hands Db an answer Joomla may give and looks at
// what the plugin gets: the value in the type it relies on, or an exception HelpScreens catches.

it('starts a query the way the Joomla line offers it', function () {
    $driver = new DatabaseDriver();
    expect((new Db($driver))->query())->toBeInstanceOf(QueryInterface::class)
        ->and($driver->asked)->toBe([['createQuery']]);

    // Only the interface: Joomla 5.4 declares no createQuery() there.
    $interface = new class implements DatabaseInterface {
        public bool $new = false;

        public function getQuery(bool $new = false): QueryInterface
        {
            $this->new = $new;

            return new class implements QueryInterface {};
        }
    };
    expect((new Db($interface))->query())->toBeInstanceOf(QueryInterface::class)
        ->and($interface->new)->toBeTrue();
});

it('quotes one name as one string', function () {
    $joomla = new DatabaseDriver();
    $db = new Db($joomla);

    expect($db->name('id'))->toBe('`id`')
        ->and($db->name('#__tags', 'n'))->toBe('`#__tags` AS `n`')
        ->and($db->names(['id', 'title']))->toBe(['`id`', '`title`']);
    expect(fn() => (new Db(new DatabaseDriver(['quoteName' => ['`id`']])))->name('id'))
        ->toThrow(UnexpectedValueException::class, 'quoteName() gave no string for id');
});

it('reads rows as a list of arrays, and nothing as no rows', function () {
    $joomla = new DatabaseDriver(['loadAssocList' => [5 => ['id' => 1], 'x' => 'not a row', 9 => ['id' => 2]]]);
    $query = $joomla->createQuery();
    $joomla->asked = [];

    expect((new Db($joomla))->rows($query))->toBe([['id' => 1], ['id' => 2]])
        ->and($joomla->asked)->toBe([['setQuery', $query]])
        ->and((new Db(new DatabaseDriver()))->rows($query))->toBe([]);
});

it('reads the first row, or none', function () {
    $query = (new DatabaseDriver())->createQuery();

    expect((new Db(new DatabaseDriver(['loadAssoc' => ['id' => 1]])))->row($query))->toBe(['id' => 1])
        ->and((new Db(new DatabaseDriver()))->row($query))->toBeNull()
        ->and((new Db(new DatabaseDriver(['loadAssoc' => 'failed'])))->row($query))->toBeNull();
});

it('hands over one column and one value as Joomla gives them', function () {
    $query = (new DatabaseDriver())->createQuery();
    $db = new Db(new DatabaseDriver(['loadColumn' => ['3', '7'], 'loadResult' => '42']));

    expect($db->column($query))->toBe(['3', '7'])->and($db->value($query))->toBe('42')
        ->and((new Db(new DatabaseDriver()))->value($query))->toBeNull();
});
