<?php

declare(strict_types=1);

/** The few types of Joomla's database that the unit tests name: a driver answers what a test hands it. */

namespace {
    defined('_JEXEC') || define('_JEXEC', 1);
}

namespace Joomla\Database {
    interface QueryInterface {}

    interface DatabaseInterface {}

    class DatabaseDriver implements DatabaseInterface
    {
        /** @var list<array<int, mixed>> what was asked, call by call */
        public array $asked = [];

        /** @param array<string, mixed> $answers per method */
        public function __construct(private readonly array $answers = []) {}

        public function createQuery(): QueryInterface
        {
            $this->asked[] = ['createQuery'];

            return new class implements QueryInterface {};
        }

        public function quoteName(string $name, ?string $as = null): mixed
        {
            return $this->answers['quoteName'] ?? "`{$name}`" . ($as === null ? '' : " AS `{$as}`");
        }

        public function setQuery(QueryInterface $query): static
        {
            $this->asked[] = ['setQuery', $query];

            return $this;
        }

        /** @param array<mixed> $arguments */
        public function __call(string $method, array $arguments): mixed
        {
            return $this->answers[$method] ?? null;
        }
    }
}
