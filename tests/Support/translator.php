<?php

declare(strict_types=1);

/** YOOtheme's translator, as far as Translations asks it. Written by hand, no YOOtheme code. */

namespace YOOtheme;

if (!interface_exists(Translator::class)) {
    interface Translator
    {
        /** @param array<string, string> $parameters */
        public function trans(string $id, array $parameters = [], ?string $locale = null): string;

        public function getLocale(): string;

        public function addResource(mixed $resource, ?string $locale = null): self;
    }
}
