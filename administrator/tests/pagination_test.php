<?php
if (PHP_SAPI !== 'cli') exit;
define('_PAGE', 'Page');
$root = dirname(__DIR__, 2);
require $root.'/include/adodb/adodb-pager.inc.php';
require $root.'/modules/menu/class.MenuPager.php';
require $root.'/modules/content/class.ContentPager.php';

final class PaginationRecords
{
    public function __construct(private int $position, private int $count) {}
    public function AtFirstPage(): bool { return $this->position === 1; }
    public function AtLastPage(): bool { return $this->position === $this->LastPageNo(); }
    public function AbsolutePage(): int { return $this->position; }
    public function LastPageNo(): int { return (int)ceil($this->count / 30); }
}

function checkPagination(string $module, string $class, int $count, ?string $mf, bool $totals): int
{
    $db = (object)['pageExecuteCountRows' => $totals];
    $last = (int)ceil($count / 30);
    for ($page = 1; $page <= $last; $page++) {
        $_REQUEST = ['modname' => $module];
        if ($mf !== null) $_REQUEST['mf'] = $mf;
        $_GET = ['1_next_page' => $page];
        $_SESSION = [];
        $pager = new $class($db, '', true);
        $pager->rs = new PaginationRecords($pager->curr_page, $count);
        $html = $pager->RenderNav();
        preg_match_all('/href="([^"]+)"/', $html, $links);
        $targets = $page > 1 ? [1, $page - 1] : [];
        if ($page < $last) {
            $targets[] = $page + 1;
            if ($totals) $targets[] = $last;
        }
        $prefix = '/setting.php?modname='.$module.($mf ? '&amp;mf='.$mf : '').'&amp;1_next_page=';
        if ($links[1] !== array_map(fn($target) => $prefix.$target, $targets)) {
            throw new RuntimeException("Unexpected $module navigation on page $page of $last: $html");
        }
        foreach ($links[1] as $index => $link) {
            parse_str(parse_url(html_entity_decode($link), PHP_URL_QUERY), $_GET);
            $next = new $class($db, '', true);
            if ($next->curr_page !== $targets[$index]) throw new RuntimeException("Wrong destination for $link");
        }
    }
    return $last;
}

$_SERVER['PHP_SELF'] = '/setting.php';
$cases = 0;
foreach (['menu' => MenuPager::class, 'content' => ContentPager::class] as $module => $class) {
    foreach ([30, 31, 61] as $count) {
        foreach ([null, '', 'index'] as $mf) {
            foreach ([true, false] as $totals) {
                $cases += checkPagination($module, $class, $count, $mf, $totals);
            }
        }
    }
}
echo "$cases pagination cases passed.\n";
