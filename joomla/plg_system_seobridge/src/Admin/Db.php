<?php

declare(strict_types=1);

namespace Joomla\Plugin\System\SeoBridge\Admin;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use UnexpectedValueException;

/**
 * Joomla's database, as far as its own signatures leave things open: quoteName() declares "array|string"
 * whatever it is given, and what a query loads is "mixed". Each is checked here, once. A check that fails
 * throws, and HelpScreens leaves the help out.
 */
final class Db
{
    public function __construct(private readonly DatabaseInterface $joomla) {}

    /**
     * Joomla 5.4's DatabaseInterface has no createQuery(), only its drivers have it; Joomla 6 declares it. getQuery(true)
     * exists on both and logs a deprecation. For the release that drops Joomla 5: $this->joomla->createQuery().
     */
    public function query(): QueryInterface
    {
        return $this->joomla instanceof DatabaseDriver ? $this->joomla->createQuery() : $this->joomla->getQuery(true);
    }

    /** One name gives one string. */
    public function name(string $name, ?string $as = null): string
    {
        $quoted = $this->joomla->quoteName($name, $as);

        return is_string($quoted) ? $quoted : throw new UnexpectedValueException('quoteName() gave no string for ' . $name);
    }

    /**
     * A list of names gives a list.
     *
     * @param list<string> $names
     *
     * @return list<string>
     */
    public function names(array $names): array
    {
        return array_map(fn(string $name): string => $this->name($name), $names);
    }

    /**
     * The rows of a query; none when Joomla hands over anything else.
     *
     * @return list<array<mixed>>
     */
    public function rows(QueryInterface $query): array
    {
        $rows = $this->joomla->setQuery($query)->loadAssocList();

        return is_array($rows) ? array_values(array_filter($rows, is_array(...))) : [];
    }

    /**
     * The first row; null when there is none.
     *
     * @return ?array<mixed>
     */
    public function row(QueryInterface $query): ?array
    {
        $row = $this->joomla->setQuery($query)->loadAssoc();

        return is_array($row) ? $row : null;
    }

    /** The first column of every row, as Joomla gives it. */
    public function column(QueryInterface $query): mixed
    {
        return $this->joomla->setQuery($query)->loadColumn();
    }

    /** The first column of the first row; null when there is none. */
    public function value(QueryInterface $query): mixed
    {
        return $this->joomla->setQuery($query)->loadResult();
    }
}
