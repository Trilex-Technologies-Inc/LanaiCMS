<?php
// Database-free runtime checks for code paths PHP's syntax checker cannot exercise.
if (PHP_SAPI !== 'cli') exit;
chdir(dirname(__DIR__));
error_reporting(E_ALL);
set_error_handler(static function ($level, $message, $file, $line) {
    if (!(error_reporting() & $level)) return false;
    throw new ErrorException($message, 0, $level, $file, $line);
});
require 'include/lanai/php_compat.php';
require 'include/phptimer/class.phpTimer.php';
require 'include/smarty/SmartyBC.class.php';
require 'include/feedcreater/feedcreator.class.php';
require 'include/jpgraph2/jpgraph.php';
require 'include/jpgraph2/jpgraph_line.php';
require 'include/jpgraph2/jpgraph_bar.php';

$dir = sys_get_temp_dir().'/lanai-php83-'.bin2hex(random_bytes(8));
mkdir($dir, 0700);
try {
    $timer = new phpTimer();
    $timer->start('test');
    $smarty = new SmartyBC();
    $smarty->setCompileDir($dir);
    $smarty->assign('items', ['one', 'two']);
    $html = $smarty->fetch('string:{foreach $items as $item}{$item|escape}{/foreach}');
    if ($html !== 'onetwo') throw new RuntimeException('Smarty loop failed');
    $timer->stop('test');
    if (!is_numeric($timer->get_current('test'))) throw new RuntimeException('Timer failed');

    $feed = new UniversalFeedCreator();
    $feed->title = 'Example';
    $feed->description = 'Example description';
    $feed->link = $feed->syndicationURL = 'https://example.org/';
    $item = new FeedItem();
    $item->title = 'Test article';
    $item->link = 'https://example.org/module.php?modname=content&cid=1';
    $item->description = str_repeat('Sample text. ', 60);
    $item->date = date('r');
    $feed->addItem($item);
    foreach (['RSS0.91','RSS1.0','RSS2.0','ATOM','OPML'] as $format) {
        $feed->useCached($format, $dir.'/missing.xml');
        if (simplexml_load_string($feed->createFeed($format)) === false) {
            throw new RuntimeException("Invalid $format XML");
        }
    }

    foreach (['LinePlot','BarPlot'] as $type) {
        $graph = new Graph(300, 200);
        $graph->SetScale('textlin');
        $graph->Add(new $type([1,2,3]));
        $file = $dir.'/'.$type.'.png';
        $graph->Stroke($file);
        if (array_slice(getimagesize($file), 0, 2) !== [300,200]) throw new RuntimeException("Invalid $type image");
    }
} finally {
    foreach (glob($dir.'/*') as $file) unlink($file);
    rmdir($dir);
}
echo "Timer, Smarty, feeds and GD graphs passed on PHP ".PHP_VERSION.".\n";
