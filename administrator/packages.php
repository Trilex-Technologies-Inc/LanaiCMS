<?php
require_once dirname(__DIR__).'/include/lanai/packages.php';

/** The release catalog is shipped with core. Never trust paths or hashes from uploaded manifests. */
final class LanaiPackages
{
    private const ROOT = __DIR__.'/..';

    public static function catalog(): array
    {
        return json_decode(file_get_contents(__DIR__.'/packages.json'),true,16,JSON_THROW_ON_ERROR);
    }

    public static function version(string $id): ?string
    {
        $entry = self::ROOT.'/'.lanai_package_entry($id);
        if (!is_file($entry)) return null;
        $manifest = dirname($entry).'/lanai.json';
        return is_file($manifest) ? (json_decode(file_get_contents($manifest),true)['version'] ?? 'legacy') : 'legacy';
    }

    private static function dependencies(array $package): void
    {
        foreach ($package['requires'] as $id=>$version) {
            if (!lanai_package_enabled($id) || version_compare(self::version($id) ?? '0',$version,'<')) {
                throw new InvalidArgumentException("Install and enable $id $version first.");
            }
        }
    }

    public static function change(string $action, string $id, ?string $archive=null): string
    {
        $lock = @fopen(self::ROOT.'/modules/.lanai-packages.lock','c');
        if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) {
            throw new InvalidArgumentException('Check write access to modules/ or wait for another installation to finish.');
        }
        try {
            $catalog = self::catalog();
            if ($action==='install') {
                if (!$archive || !class_exists('ZipArchive')) throw new InvalidArgumentException('Enable PHP ZIP and select a package.');
                $id = array_search(hash_file('sha256',$archive),array_column($catalog,'sha256','id'),true);
                if ($id===false) throw new InvalidArgumentException('Unrecognized or changed ZIP. Use the original package for this core release.');
                $package = $catalog[$id];
                self::dependencies($package);
                self::deploy($archive,$package);
                return $package['name'].' installed. '.(lanai_package_enabled($id)
                    ? 'Open its settings to complete setup.' : 'It remains disabled.');
            }
            if (!isset($catalog[$id]) || !self::version($id)) throw new InvalidArgumentException('Install the package first.');
            $flag = self::ROOT.'/modules/.lanai-'.$id.'.disabled';
            if (is_link($flag)) throw new InvalidArgumentException('Invalid status file.');
            if ($action==='enable') {
                self::dependencies($catalog[$id]);
                if (is_file($flag) && !@unlink($flag)) throw new RuntimeException('Cannot enable package.');
            } elseif ($action==='disable') {
                foreach ($catalog as $key=>$other) {
                    if (isset($other['requires'][$id]) && lanai_package_enabled($key)) {
                        throw new InvalidArgumentException('Disable '.$other['name'].' first.');
                    }
                }
                if (!@touch($flag)) throw new RuntimeException('Cannot disable package.');
                if ($id==='ebay') unset($_SESSION['lanai_ebay']);
            } else throw new InvalidArgumentException('Unknown action.');
            return $catalog[$id]['name'].' '.$action.'d. Stored data was preserved.';
        } finally {
            fclose($lock);
        }
    }

    private static function write(string $target,string $data): void
    {
        $tmp = dirname($target).'/.lanai-'.bin2hex(random_bytes(12)).'.php';
        try {
            if (@file_put_contents($tmp,$data)!==strlen($data) || !@rename($tmp,$target)) {
                throw new RuntimeException('Package write failed.');
            }
            if (function_exists('opcache_invalidate')) @opcache_invalidate($target,true);
        } finally {
            if (is_file($tmp)) @unlink($tmp);
        }
    }

    private static function deploy(string $archive,array $package): void
    {
        $zip = new ZipArchive();
        if ($zip->open($archive)!==true) throw new InvalidArgumentException('Unreadable package.');
        $pending = $prior = [];
        try {
            foreach ($package['files'] as $file) {
                $data = $zip->getFromName($file);
                if ($data===false) throw new RuntimeException('Incomplete package.');
                $dir = self::ROOT;
                foreach (explode('/',dirname($file)) as $part) {
                    $dir .= '/'.$part;
                    if (is_link($dir) || (!is_dir($dir) && !@mkdir($dir,0755))) {
                        throw new InvalidArgumentException("Check directory permissions for $file.");
                    }
                }
                $path = self::ROOT.'/'.$file;
                if (is_link($path) || (file_exists($path) && (!is_file($path) || !is_readable($path)))) {
                    throw new InvalidArgumentException("Check existing file $file.");
                }
                $old = is_file($path) ? file_get_contents($path) : null;
                if ($old===false) throw new RuntimeException('Cannot back up existing file.');
                if ($old===$data) continue;
                if (!is_writable($dir)) throw new InvalidArgumentException("Check write access to ".dirname($file).'.');
                $pending[$path]=[$data,$old];
            }
        } finally {
            $zip->close();
        }
        try {
            foreach ($pending as $path=>[$data,$old]) {
                self::write($path,$data);
                $prior[$path]=$old;
            }
        } catch (Throwable $error) {
            foreach (array_reverse($prior,true) as $path=>$old) {
                if ($old===null) @unlink($path);
                else self::write($path,$old);
            }
            throw $error;
        }
    }
}
