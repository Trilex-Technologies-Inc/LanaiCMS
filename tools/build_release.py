"""Run from a clean source checkout using python3 tools/build_release.py OUTPUT."""
import hashlib
import json
from pathlib import Path
import subprocess
import sys
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

root = Path(__file__).resolve().parents[1]
out = Path(sys.argv[1]).resolve()
if root in out.parents or out == root:
    raise SystemExit('Choose an output directory outside the website.')
out.mkdir(parents=True,exist_ok=True)
catalog = {}
payloads = {}
def encode(value):
    return (json.dumps(value,indent=2,ensure_ascii=False)+'\n').encode()

def archive(name, files):
    path = out/(name+'.zip')
    with ZipFile(path,'w') as z:
        for key,data in sorted(files.items()):
            info = ZipInfo(key,(2026,1,1,0,0,0))
            info.external_attr = 0o100644 << 16
            z.writestr(info,data,compress_type=ZIP_DEFLATED)
    return hashlib.sha256(path.read_bytes()).hexdigest()

# A checkout of the public repository contains only core and the release catalog.
sources = [root/'modules'/name for name in ('seo','shop','service')]
full_release = any(path.exists() for path in sources)
if full_release and not all(path.is_dir() for path in sources):
    raise SystemExit('Use a clean core checkout or restore all optional package sources.')

def package(key,name,version,directory,entry,assets,setup,settings,requires):
    if not full_release: return
    manifest = dict(id=key,name=name,version=version,core='3.4b',requires=requires,setup=setup,settings=settings)
    marker = directory+'/lanai.json'
    (root/marker).write_bytes(encode(manifest))
    files = [str(p.relative_to(root)) for p in (root/directory).rglob('*.php')
             if 'tests' not in p.relative_to(root).parts and not (key=='shop' and 'extensions' in p.relative_to(root).parts)]
    files = sorted(set(files+assets)-{directory+'/'+entry})+[marker,directory+'/'+entry]
    data = {f:(root/f).read_bytes() for f in files}
    assert not any((root/f).is_symlink() for f in files)
    assert not any(set(data)&set(other) for other in payloads.values())
    payloads[key] = data
    filename = name.replace(' ','-')+'-'+version
    catalog[key] = dict(manifest,files=files,sha256=archive(filename,data))

package('seo','Lanai SEO Manager','1.0.0','modules/seo','module.php',
        ['assets/js/seo-assistant.js','assets/js/vitals.js','assets/vendor/web-vitals/LICENSE','assets/vendor/web-vitals/web-vitals.iife.js'],
        'Open SEO Manager to configure metadata and optional Search Console access. Save settings to upgrade older SEO storage.',
        'setting.php?modname=seo',{})
package('shop','Lanai Shop','8.6.0','modules/shop','module.php',
        ['modules/shop/navigation.tpl','assets/shop-admin.css','assets/shop-storefront.css','assets/js/shop-navigation.js','assets/js/shop-payments.js','assets/js/shop-storefront.js','assets/js/shop-catalog.js','assets/js/shop-web-stock.js',
         'assets/js/shop-menu.js','assets/js/shop-shipping.js','assets/shop-cart.css','assets/shop-menu.css','assets/shop-invoice.css'],
        'Open Shop to create or upgrade catalog tables. Click Upgrade Shop for verified reviews, refunds and cost snapshots. Check the email under Orders and run reconcile.php every five minutes.',
        'setting.php?modname=shop&view=dashboard',{})
package('ebay','Lanai Shop eBay Connector','2.4.0','modules/shop/extensions/ebay','connector.php',
        ['ebay-deletion.php','modules/shop/extensions/ebay/navigation.tpl','assets/js/shop-ebay.js','images/shop/index.php'],
        'Requires Shop 8.6.0. Open Shop → eBay notifications to generate the Production endpoint and verify delivery.',
        'setting.php?modname=shop&view=ebay',{'shop':'8.6.0'})
package('service','Lanai Service Manager','1.0.0','modules/service','module.php',['assets/service.css'],
        'Open Service Manager and click Install. Review the notification address before enabling public inquiries.',
        'setting.php?modname=service',{})
if full_release:
    (root/'administrator/packages.json').write_bytes(encode(catalog))
discovery = {'include/lanai/metadata.php','include/lanai/routes.php','include/lanai/discovery.php','administrator/discovered.php','modules/module/setting/index.php',
    'modules/module/setting/packages.php','setconfig.inc.php','setting.php','include/lanai/packages.php'}
extras = discovery | set('''administrator/packages.json administrator/packages.php modules/module/setting/packages.php
include/lanai/metadata.php include/lanai/public.php include/lanai/routes.php include/lanai/dispatch.php include/lanai/packages.php
install/upgrade_34.php install/upgrade_notice.php modules/setting/setting/upgrade.php'''.split())
tracked = set(subprocess.check_output(['git','ls-files','-z'],cwd=root).decode().split('\0'))-{''}
optional = set().union(*payloads.values())
core = {'config.inc.php':b''}
for f in sorted(tracked|extras):
    p = root/f
    if not p.is_file() or p.is_symlink() or f in optional: continue
    if f == '.gitignore': continue
    if f.startswith(('tools/','modules/service/','modules/shop/','modules/seo/','images/shop/','assets/vendor/web-vitals/','.github/')): continue
    if 'tests' in Path(f).parts or p.suffix.lower() in ('.db','.log','.zip','.bak','.ini'): continue
    if f in ['config.inc.php','info.php','install.txt']: continue
    if f.startswith('datacenter/'): continue
    core[f] = p.read_bytes()
for directory in ['.','cache','log','backup','package','media','media/file','media/image','uimage','rssimages','gallery','banner']:
    core[str(Path('datacenter')/directory/'index.php')] = b'<?php http_response_code(404); exit;\n'
assert not core['config.inc.php'] and not set(core)&optional
for f,data in list(core.items())+[(f,d) for files in payloads.values() for f,d in files.items()]:
    if any(token in data.lower() for token in (b'trilex.ca',b'matin47@',b'/home/trilex',b'gocspx-',b'-----begin private key')):
        raise ValueError('Review private data in '+f)
core_digest = archive('LanaiCMS-3.4b',core)
if not full_release:
    (out/'SHA256SUMS').write_text(core_digest+'  LanaiCMS-3.4b.zip\n')
    print('Built core using the existing package catalog.')
    sys.exit(0)
legacy_routes = {'modules/seo/routes.php': (root/'tools/legacy_seo_routes.php').read_bytes()}
archive('LanaiCMS-3.4b-SEO-Route-Fix',legacy_routes)
archive('LanaiCMS-3.4b-Module-Discovery',{**{key:core[key] for key in discovery},**legacy_routes})
# Overlay only for existing installations with 3.4b and the old bundled Shop 4.2.
overlay = extras | set('''administrator/templates/layout.tpl feed.php include/header.inc.php include/lanai/class.navigator.php
module.php modules/content/setting/conedit.php modules/content/setting/editor_form.php modules/module/setting/index.php
modules/search/content.view.php seo-robots.php seo-sitemap.php setconfig.inc.php setting.php modules/member/memlogout.php'''.split())
upgrade = {f:core[f] for f in overlay if not f.startswith('install/')}
for data in payloads.values(): upgrade.update(data)
archive('Existing-3.4b-Shop-4.2-to-modular',upgrade)
# File-copy upgrades can encounter installations without the modular runtime.
runtime = 'include/lanai/packages.php'
archive('Lanai-Service-Manager-1.0.0-Setup',{**payloads['service'],**{f:core[f] for f in
        [runtime,'administrator/packages.json','administrator/templates/layout.tpl']}})
archive('Lanai-Shared-Inventory-2.4-Update',{**payloads['shop'],**payloads['ebay'],'administrator/packages.json':core['administrator/packages.json']})
archive('Lanai-Shop-5-runtime-fix',{runtime:core[runtime]})
archive('Lanai-Shop-8.4-to-8.6.0',{**payloads['shop'],runtime:core[runtime],
        'administrator/packages.json':core['administrator/packages.json']})
archive('Lanai-Shop-6-to-8.6.0',{**payloads['shop'],**payloads['ebay'],runtime:core[runtime],
        'administrator/packages.json':core['administrator/packages.json']})
print('Core files',len(core),'Package files',{k:len(v) for k,v in payloads.items()})
checksums = []
for name in ['LanaiCMS-3.4b']+[p['name'].replace(' ','-')+'-'+p['version'] for p in catalog.values()]:
    path = out/(name+'.zip')
    checksums.append(hashlib.sha256(path.read_bytes()).hexdigest()+'  '+path.name)
(out/'SHA256SUMS').write_text('\n'.join(checksums)+'\n')
