<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Manifest;

/**
 * COG names are single path segments ([a-z0-9-]) unique within a namespace,
 * while TYPO3 slugs are paths. Flattening can make two slugs collide
 * ("/a/b-c" and "/a-b/c"), so names are made unique afterwards.
 */
final class CogName
{
    public static function fromSlug(string $slug): string
    {
        $name = preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($slug)) ?? '';
        $name = trim($name, '-');

        return $name === '' ? 'home' : $name;
    }

    /**
     * Repeats get "-2", "-3", …, skipping any suffix another name already uses.
     *
     * @param list<string> $names
     * @return list<string> in the same order
     */
    public static function unique(array $names): array
    {
        $taken = array_fill_keys($names, true);
        $seen = [];
        $result = [];
        foreach ($names as $name) {
            if (!isset($seen[$name])) {
                $seen[$name] = true;
                $result[] = $name;
                continue;
            }
            $counter = 2;
            while (isset($taken[$name . '-' . $counter])) {
                $counter++;
            }
            $unique = $name . '-' . $counter;
            $taken[$unique] = true;
            $seen[$unique] = true;
            $result[] = $unique;
        }

        return $result;
    }
}
