<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Command;

/**
 * The registry token is read from the environment only, so it is never
 * stored in the database, in site settings or in version control.
 */
final class ApiToken
{
    public const VARIABLE = 'REGINALD_API_TOKEN';

    public static function fromEnvironment(): string
    {
        return trim((string)getenv(self::VARIABLE));
    }
}
