<?php
require_once __DIR__.'/routes.php';
class LanaiMetadata
{
    public static function decode(?string $json): array
    {
        $data = json_decode($json ?? '', true);
        return is_array($data) ? $data : [];
    }

    // Shared by the CLI upgrade and explicit administrator saves. Add the marker column last.
    public static function upgrade($db, string $prefix): void
    {
        if (!$db->Execute(LanaiRoutes::schema($prefix))) throw new RuntimeException('Cannot create routes.');
        foreach ([['content','conSeo'], ['meta','mtaSeoHistory'], ['meta','mtaSeo']] as [$suffix,$column]) {
            $table = $prefix.$suffix;
            $columns = $db->MetaColumns($table);
            if (!$columns) throw new RuntimeException('Cannot read schema');
            if (!isset(array_change_key_case($columns)[strtolower($column)])
                && !$db->Execute("ALTER TABLE $table ADD COLUMN $column TEXT NULL")) {
                throw new RuntimeException('Cannot update schema');
            }
        }
    }

    public static function url(array $cfg, int $id = 0): string
    {
        $base = rtrim($cfg['url'], '/').'/';
        return $base.self::path($cfg, $id);
    }

    public static function path(array $cfg, int $id): string
    {
        if (!$id) return '';
        if (isset($cfg['slugs'][$id])) return 'page/'.$cfg['slugs'][$id];
        return ($cfg['seo'] ?? '') === 'yes' ? 'content/'.$id : 'module.php?modname=content&cid='.$id;
    }

    public static function metadata(array $cfg, array $site, string $fallback, bool $home, ?array $page): array
    {
        $result = [
            'title'=>$cfg['title'], 'description'=>($site['description'] ?? '') ?: $fallback,
            'canonical'=>'', 'index'=>$site['index'] ?? true
        ];
        $seo = $home ? $site : [];
        if ($home) {
            $result['title'] = ($site['title'] ?? '') ?: $cfg['title'];
            $result['canonical'] = ($site['canonical'] ?? '') ?: self::url($cfg);
        } elseif ($page !== null) {
            if (($page['conActive'] ?? '') !== 'y') {
                $result['index'] = false;
                return $result;
            }
            $seo = self::decode($page['conSeo'] ?? null);
            $result['index'] = $result['index'] && ($seo['index'] ?? true);
            $result['title'] = ($seo['title'] ?? '') ?: $page['conTitle'].' | '.$cfg['title'];
            $result['canonical'] = ($seo['canonical'] ?? '') ?: self::url($cfg, (int)$page['conId']);
            $body = $page['conBody1'].' '.$page['conBody2'];
            $body = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $body);
            $text = html_entity_decode(strip_tags(str_replace('<', ' <', $body)), ENT_QUOTES, 'UTF-8');
            $excerpt = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
            $result['description'] = ($seo['description'] ?? '') ?: (mb_substr($excerpt, 0, 160, 'UTF-8') ?: $result['description']);
        }
        if ($result['canonical'] !== '') {
            $image = !empty($seo['image']) ? $seo : $site;
            $result['social'] = [
                'title'=>($seo['socialTitle'] ?? '') ?: $result['title'],
                'description'=>($seo['socialDescription'] ?? '') ?: $result['description'],
                'image'=>$image['image'] ?? '', 'image:alt'=>$image['imageAlt'] ?? ''
            ];
            $result['schemaType'] = $home ? 'WebSite' : (!empty($seo['article']) ? 'Article' : 'WebPage');
        }
        return $result;
    }

    public static function sharingTags(array $cfg, array $meta, string $locale): string
    {
        if (!isset($meta['social'])) return '';
        $social = $meta['social'];
        $article = $meta['schemaType'] === 'Article';
        $graph = [
            '@context'=>'https://schema.org', '@type'=>$meta['schemaType'],
            'url'=>$meta['canonical'], 'inLanguage'=>$locale,
            'name'=>$meta['schemaType'] === 'WebSite' ? $cfg['title'] : $meta['title']
        ];
        if ($article) $graph['headline'] = $meta['title'];
        if ($meta['description'] !== '') $graph['description'] = $meta['description'];
        if ($social['image'] !== '') $graph['image'] = $social['image'];
        else unset($social['image:alt']);

        $og = ['type'=>$article ? 'article' : 'website', 'site_name'=>$cfg['title'], 'url'=>$meta['canonical']] + $social;
        $twitter = ['card'=>$social['image'] === '' ? 'summary' : 'summary_large_image'] + $social;
        $html = '';
        foreach (['og'=>$og, 'twitter'=>$twitter] as $prefix=>$tags) {
            $attribute = $prefix === 'og' ? 'property' : 'name';
            foreach ($tags as $key=>$value) {
                if ($value === '') continue;
                $html .= sprintf('<meta %s="%s:%s" content="%s">', $attribute, $prefix, $key,
                    htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))."\n";
            }
        }
        return $html.'<script type="application/ld+json">'
            .json_encode($graph, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)
            ."</script>\n";
    }

    public static function locations($db, array $cfg, array $site, bool $upgraded): Generator
    {
        if (!($site['index'] ?? true) || !($site['sitemap'] ?? true)) return;
        $home = self::url($cfg);
        if (empty($site['canonical']) || $site['canonical'] === $home) yield $home;
        $columns = $upgraded ? 'conId, conSeo' : 'conId';
        $rows = $db->Execute("SELECT $columns FROM ".$cfg['tablepre']."content WHERE conActive='y' ORDER BY conId");
        if (!$rows) throw new RuntimeException('Cannot read pages');
        while (!$rows->EOF) {
            $page = $rows->fields;
            $seo = self::decode($page['conSeo'] ?? null);
            $url = self::url($cfg, (int)$page['conId']);
            if (($seo['index'] ?? true) && ($seo['sitemap'] ?? true)
                && (empty($seo['canonical']) || $seo['canonical'] === $url)) yield $url;
            $rows->MoveNext();
        }
    }

    public static function xml(iterable $locations): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($locations as $url) {
            $xml .= '<url><loc>'.htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8')."</loc></url>\n";
        }
        return $xml."</urlset>\n";
    }

    public static function robots(array $cfg, array $site, string $existing): string
    {
        $text = rtrim($existing)."\n\n";
        if (!empty($site['disallow'])) {
            $text .= "User-agent: *\n";
            foreach ($site['disallow'] as $path) $text .= "Disallow: $path\n";
        }
        if (($site['index'] ?? true) && ($site['sitemap'] ?? true)) {
            $text .= 'Sitemap: '.self::url($cfg)."seo-sitemap.php\n";
        }
        return $text;
    }
}
