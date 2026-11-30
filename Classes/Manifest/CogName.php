<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Manifest;

/**
 * COG names are single path segments ([a-z0-9-]) unique within a namespace,
 * while TYPO3 slugs are paths. Flattening can make two slugs collide
 * ("/a/b-c" and "/a-b/c"). The page with the lowest uid keeps the name, the
 * others get their uid appended, so a name does not move to another page
 * when a third page joins the collision.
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
     * @param array<int, string> $names by page uid
     * @return array<int, string> by page uid, in the same order
     */
    public static function unique(array $names): array
    {
        $taken = array_fill_keys($names, true);
        $owner = [];
        foreach ($names as $uid => $name) {
            $owner[$name] = min($owner[$name] ?? $uid, $uid);
        }

        $result = [];
        foreach ($names as $uid => $name) {
            if ($owner[$name] === $uid) {
                $result[$uid] = $name;
                continue;
            }
            $unique = $name . '-' . $uid;
            while (isset($taken[$unique])) {
                $unique .= '-' . $uid;
            }
            $taken[$unique] = true;
            $result[$uid] = $unique;
        }

        return $result;
    }
}
