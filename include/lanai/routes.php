<?php
final class LanaiRoutes
{
    public static function schema(string $prefix): string
    {
        // A nullable unique key permits many aliases but only one primary slug per page.
        return "CREATE TABLE IF NOT EXISTS {$prefix}seo_routes (
            slug VARCHAR(120) PRIMARY KEY, conId INTEGER NOT NULL, primaryId INTEGER NULL UNIQUE
        )";
    }

    public static function slug($input): string
    {
        if (!is_string($input)) throw new InvalidArgumentException('Invalid slug.');
        $slug = strtolower(trim($input));
        if (strlen($slug) > 120 || ($slug !== '' && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug))) {
            throw new InvalidArgumentException('Use up to 120 letters a–z and digits separated by single hyphens.');
        }
        return $slug;
    }

    public static function current($db, string $prefix): array
    {
        $rows = $db->Execute("SELECT primaryId,slug FROM {$prefix}seo_routes WHERE primaryId IS NOT NULL");
        if (!$rows) throw new RuntimeException('Cannot read page URLs.');
        $map = [];
        while (!$rows->EOF) {
            $map[(int)$rows->fields['primaryId']] = $rows->fields['slug'];
            $rows->MoveNext();
        }
        return $map;
    }

    // Called in the content save transaction. Former primary slugs remain aliases.
    public static function assign($db, string $prefix, int $id, string $slug, bool $alias = false): void
    {
        $slug = self::slug($slug);
        $table = $prefix.'seo_routes';
        $key = $db->qstr($slug);
        $existing = $db->Execute("SELECT conId,primaryId FROM $table WHERE slug=$key");
        if (!$existing) throw new RuntimeException('Cannot check slug.');
        if (!$existing->EOF && ($alias || (int)$existing->fields['conId'] !== $id)) {
            throw new InvalidArgumentException('This slug is already used by a page or redirect.');
        }
        if ($alias && $slug === '') throw new InvalidArgumentException('Enter the old slug.');
        if (!$alias && !$db->Execute("UPDATE $table SET primaryId=NULL WHERE primaryId=$id")) {
            throw new RuntimeException('Cannot update old URL.');
        }
        if ($slug === '') return;
        $primary = $alias ? 'NULL' : $id;
        $sql = $existing->EOF
            ? "INSERT INTO $table (slug,conId,primaryId) VALUES ($key,$id,$primary)"
            : "UPDATE $table SET primaryId=$id WHERE slug=$key AND conId=$id";
        if (!$db->Execute($sql)) throw new RuntimeException('Cannot store URL.');
    }

    public static function resolve($db, array $cfg, string $slug): int
    {
        if ($slug === '' || self::slug($slug) !== $slug) return 0;
        $prefix = $cfg['tablepre'];
        $row = $db->Execute("SELECT r.conId FROM {$prefix}seo_routes r
            JOIN {$prefix}content c ON c.conId=r.conId WHERE c.conActive='y' AND r.slug=".$db->qstr($slug));
        return (int)($row->fields['conId'] ?? 0);
    }

    public static function redirect(array $cfg, int $id, ?string $slug, array $query): ?string
    {
        $primary = $cfg['slugs'][$id] ?? null;
        if (!$id || $slug === $primary) return null;
        unset($query['cid'], $query['mf'], $query['modname']);
        $url = LanaiMetadata::url($cfg, $id);
        if ($query) $url .= (str_contains($url, '?') ? '&' : '?').http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        return $url;
    }
}
