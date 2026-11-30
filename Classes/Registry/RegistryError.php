<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Registry;

/**
 * The registry could not be reached or refused the request. The message
 * never contains the API token.
 */
final class RegistryError extends \RuntimeException {}
