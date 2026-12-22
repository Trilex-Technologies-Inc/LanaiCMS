<?php
/** Runtime discovery also supports sites upgraded by copying files. */
function lanai_package_ids(): array
{
    return ['seo'=>'seo','shop'=>'shop','ebay'=>'ebay','service'=>'service'];
}

function lanai_package_entry(string $id): string
{
    return match ($id) {
        'service'=>'modules/service/module.php',
        'seo'=>'modules/seo/module.php',
        'shop'=>'modules/shop/module.php',
        'ebay'=>'modules/shop/extensions/ebay/connector.php',
        default=>throw new InvalidArgumentException('Unknown package.')
    };
}

function lanai_package_enabled(string $id): bool
{
    if (!isset(lanai_package_ids()[$id])) {
        global $lanaiFolders;
        return $id!=='' && isset($lanaiFolders) && $lanaiFolders->registered($id);
    }
    $root = dirname(__DIR__,2);
    return is_file($root.'/'.lanai_package_entry($id))
        && !is_file($root.'/modules/.lanai-'.$id.'.disabled')
        && ($id !== 'ebay' || lanai_package_enabled('shop'));
}
