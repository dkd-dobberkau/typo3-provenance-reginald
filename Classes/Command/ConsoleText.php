<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Command;

use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * Text from the registry, made safe for a terminal: control characters are
 * removed, so escape sequences cannot rewrite the screen, set links or write
 * to the clipboard, and console formatter tags are escaped, so they print
 * literally.
 */
final class ConsoleText
{
    /**
     * For plain output: controls removed, formatter tags escaped.
     */
    public static function safe(string $text): string
    {
        return OutputFormatter::escape(self::withoutControls($text));
    }

    /**
     * For SymfonyStyle blocks such as error(), which escape tags themselves.
     */
    public static function withoutControls(string $text): string
    {
        // \p{Cc}: C0, DEL and C1 controls; byte-wise fallback for invalid UTF-8
        return preg_replace('/\p{Cc}/u', '', $text) ?? preg_replace('/[\x00-\x1F\x7F]/', '', $text) ?? '';
    }
}
