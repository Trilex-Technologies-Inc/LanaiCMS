<?php
/** Inspect folder metadata only. Never include a candidate while listing modules. */
final class LanaiDiscovery
{
    private const CORE=['apitoken','backup','block','carousel','config','contact','content','ctype','explorer',
        'info','jpop','language','media','member','menu','module','poll','privacy','role','search','setting',
        'sitemap','statistics','theme'];
    private const ID='/^[a-zA-Z][a-zA-Z0-9_]{0,49}$/D';
    private const VERSION='/^\d+(?:\.\d+){0,3}(?:-[A-Za-z0-9.-]+)?$/D';
    private string $root;
    private string $table;

    public function __construct(private object $db,string $prefix)
    {
        if (!preg_match('/^[a-zA-Z0-9_]*$/D',$prefix)) throw new RuntimeException('Invalid table prefix.');
        $this->root=dirname(__DIR__,2).'/modules/';
        $this->table=$prefix.'module';
    }

    private function state(string $id): string
    {
        return (string)$this->db->GetOne("SELECT modActive FROM {$this->table} WHERE modName=? ORDER BY modId LIMIT 1",[$id]);
    }

    private function file(string $path): bool
    {
        return !is_link($path) && is_file($path) && is_readable($path) && realpath($path)===$path;
    }

    private function metadata(string $id): array
    {
        if (!preg_match(self::ID,$id)) throw new InvalidArgumentException('Invalid folder name.');
        $dir=$this->root.$id;
        if (is_link($dir) || !is_dir($dir)) throw new InvalidArgumentException('Use a regular module folder.');
        $path=$dir.'/lanai.json';
        if (!file_exists($path) && !is_link($path)) return [];
        if (!$this->file($path) || filesize($path)>65536) throw new InvalidArgumentException('Check lanai.json size and permissions.');
        $m=json_decode((string)file_get_contents($path),true,12);
        if (($m['id'] ?? '')!==$id || !is_string($m['name'] ?? null) || !trim($m['name']) ||
            mb_strlen($m['name'])>100 || !is_string($m['version'] ?? null) || !preg_match(self::VERSION,$m['version']) ||
            !is_array($m['requires'] ?? []) || !is_string($m['setup'] ?? '')) {
            throw new InvalidArgumentException('Check lanai.json. The ID must match the folder, with a name and version.');
        }
        if (isset($m['core']) && $m['core']!=='3.4b') throw new InvalidArgumentException('This module targets another LanaiCMS release.');
        return $m;
    }

    private function inspect(string $id,array $trail=[]): array
    {
        if (isset($trail[$id])) throw new InvalidArgumentException('Circular module dependency.');
        $trail[$id]=true;
        $meta=$this->metadata($id);
        $dir=$this->root.$id;
        if (!$this->file($dir.'/module.php')) throw new InvalidArgumentException('Missing or unreadable module.php.');
        $settings=$this->file($dir.'/setting/index.php');
        $installer=$this->file($dir.'/setting/install.php');
        $public=$this->file($dir.'/index.php');
        if (!$settings && !$installer && !$public) throw new InvalidArgumentException('Add index.php, setting/index.php or setting/install.php.');
        foreach ($meta['requires'] ?? [] as $key=>$minimum) {
            if (!is_string($key) || !preg_match(self::ID,$key) || !is_string($minimum) || !preg_match(self::VERSION,$minimum)) {
                throw new InvalidArgumentException('Invalid dependency in lanai.json.');
            }
            $version='0';
            if (isset(lanai_package_ids()[$key])) {
                $manifest=dirname(dirname($this->root).'/'.lanai_package_entry($key)).'/lanai.json';
                if (lanai_package_enabled($key) && $this->file($manifest)) {
                    $version=json_decode(file_get_contents($manifest),true)['version'] ?? '0';
                }
            } elseif ($this->state($key)==='y') {
                $version=$this->inspect($key,$trail)['version'] ?: '0';
            }
            if (!is_string($version) || $version==='0' || version_compare($version,$minimum,'<')) {
                throw new InvalidArgumentException("Install and enable $key $minimum or later first.");
            }
        }
        $name=trim($meta['name'] ?? ucwords(str_replace('_',' ',$id)));
        $version=$meta['version'] ?? '';
        $setup=$meta['setup'] ?? '';
        return compact('id','name','version','setup','public','settings','installer');
    }

    public function scan(): array
    {
        $result=[];
        foreach (scandir($this->root) ?: [] as $id) {
            $dir=$this->root.$id;
            if (!is_dir($dir) || $id[0]==='.' || in_array($id,self::CORE,true) || $id==='ebay') continue;
            if (!is_link($dir) && !file_exists($dir.'/module.php') && !file_exists($dir.'/lanai.json') &&
                !file_exists($dir.'/setting/install.php')) continue;
            try {
                $item=$this->inspect($id);
                $item['state']=$this->state($id);
                $item['package']=isset(lanai_package_ids()[$id]);
                if ($item['package'] && !lanai_package_enabled($id)) {
                    throw new InvalidArgumentException('Disabled in Manage packages. Enable it there first.');
                }
                $result[$id]=$item;
            } catch (InvalidArgumentException $ex) {
                $result[$id]=['id'=>$id,'error'=>$ex->getMessage()];
            }
        }
        return $result;
    }

    public function registered(string $id): bool
    {
        return preg_match(self::ID,$id) && is_dir($this->root.$id) && !in_array($id,self::CORE,true)
            && $this->allowed($id);
    }

    public function allowed(string $id,bool $admin=false,string $action=''): bool
    {
        if ($id==='' || in_array($id,self::CORE,true)) return true;
        if (!preg_match(self::ID,$id) || $id==='ebay') return false;
        if (isset(lanai_package_ids()[$id])) return lanai_package_enabled($id);
        if (is_link($this->root.$id)) return false;
        $state=$this->state($id);
        if ($state==='n') return false;
        $grant=$_SESSION['lanai_folder_setup'][$id] ?? [];
        $setup=$admin && $action==='install' && ($grant['until'] ?? 0)>time() &&
            ($grant['uid'] ?? null)===($_SESSION['uid'] ?? 0);
        if ($state!=='y' && !$setup) return false;
        if ($state==='y' && !file_exists($this->root.$id.'/lanai.json')) return true;
        try {
            $info=$this->inspect($id);
            return $state==='y' || $info['installer'];
        } catch (InvalidArgumentException $ex) {
            return false;
        }
    }

    public function install(string $id): string
    {
        if (!preg_match(self::ID,$id) || in_array($id,self::CORE,true) || isset(lanai_package_ids()[$id])) {
            throw new InvalidArgumentException('Select an available folder.');
        }
        $lock='lanai_folder_'.sha1($this->table);
        if ((int)$this->db->GetOne('SELECT GET_LOCK(?,5)',[$lock])!==1) throw new InvalidArgumentException('Please retry after the other installation finishes.');
        try {
            $info=$this->inspect($id);
            if ($this->state($id)!=='') throw new InvalidArgumentException('This module is already registered.');
            if ($info['installer']) {
                $_SESSION['lanai_folder_setup'][$id]=['uid'=>$_SESSION['uid'],'until'=>time()+1800];
                return "setting.php?modname=$id&mf=install";
            }
            $title=mb_substr(trim(strip_tags($info['name'])),0,50);
            if (trim($title)==='') throw new InvalidArgumentException('Supply a readable module name.');
            if (!$this->db->Execute("INSERT INTO {$this->table} (modTitle,modName,modActive,modOrder,modSetting)
                VALUES (?,?,'y',3,?)",[$title,$id,$info['settings']?'y':'n'])) throw new RuntimeException('Registration failed.');
            return $info['settings']?"setting.php?modname=$id":'setting.php?modname=module';
        } finally {
            $this->db->GetOne('SELECT RELEASE_LOCK(?)',[$lock]);
        }
    }
}
