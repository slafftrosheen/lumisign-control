"""Install the public LumiSign Control site module from a reviewed main commit.
Use a trusted local copy of this script on the RFWS host. No GitHub secrets required.
"""
import argparse
import fcntl
import grp
import json
import os
from pathlib import Path
import re
import shutil
import subprocess as sp
import tempfile
import zipfile

BASE = Path('/var/www/rfws')
LIVE = BASE / 'current'
RELEASES = BASE / 'releases'
STATE = BASE / 'lumisign'
SITE_REF = 'release/rf27-lumisign'
SITE_SHA = 'c788e6aaf871bad499baf5893de481a35072232a'
TYPE_FILES = ('assets/css/fonts.css', 'assets/fonts/OFL-Sofia-Sans.txt',
              'assets/fonts/sofia-sans-cyrillic-wght-normal.woff2',
              'assets/fonts/sofia-sans-condensed-cyrillic-wght-normal.woff2')
LOGO = b'/assets/brand/rf-logo-original-512.png'
# Only approved photographs. Unnumbered concept files stay excluded.
PHOTO_IDS = {'5s': (1, 2, 4, 3, 5), '7s': (2, 1), '7b': (1, 2), '8p': (1, 2), 'anl': (1,),
             '2-neon-ng': tuple(range(1, 22)), '9': tuple(range(1, 20)),
             'flex': tuple(range(1, 9)), 'circus': tuple(range(1, 10)),
             'a10-20-30': (1, 2, 3)}
PROFILE_SLUGS = {'flex': 'profile-flexible-led-neon', 'circus': 'retro-circus'}
NEON_SIZES = {8: 1440, 9: 1440, 13: 903, 14: 1440, 15: 1440}
PROFILE_9_SIZES = {6: 1263, 9: 1165, 11: 1240, 13: 960}
FLEX_SIZES = {2: 1280, 3: 960, 4: 960, 5: 1280, 6: 960}
PHOTO_FILES = tuple(f'uploads/rf27-p-{key}-{n}-{size}.webp'
                    for key, ids in PHOTO_IDS.items() for n in ids
                    for size in (400, 800, {'5s': 1600, '7s': 1448, '7b': 1448,
                                            '8p': 1600 if n == 1 else 1590, 'anl': 1086,
                                            '2-neon-ng': NEON_SIZES.get(n, 1600),
                                            '9': PROFILE_9_SIZES.get(n, 1280),
                                            'flex': FLEX_SIZES.get(n, 1600),
                                            'circus': 1500 if n == 6 else 1600,
                                            'a10-20-30': 1600}[key]))
DETAIL_FILES = ('uploads/rf27-neon-detail-400.webp', 'uploads/rf27-neon-detail-614.webp')
PRODUCT = 'slafftrosheen/lumisign-control'
FILES = ('index.php', 'app/core.php', 'admin/schema.php', 'admin/lib.php',
         'app/views.php', 'data/settings.json', 'data/pages/home.json',
         'data/pages/product-profiles.json', 'data/pages/led-glass-neon.json', 'data/media.json', 'data/ui.json',
         'data/redirects.json')
PRODUCT_PAGES = ('data/pages/lumisign-control.json', 'data/pages/signage-research.json')

def require(condition, message):
    if not condition:
        raise RuntimeError(message)

def git(root, *args):
    return sp.check_output(['git', '-C', root, *args], text=True, timeout=180).strip()

def fetch(repo, ref, sha, paths):
    require(re.fullmatch('[0-9a-f]{40}', sha), 'Expected a full commit ID')
    remote = 'https://github.com/' + repo + '.git'
    root = STATE / repo.split('/')[1]
    if not root.exists():
        root.mkdir(mode=0o700)
        git(root, 'init', '-q')
        git(root, 'remote', 'add', 'origin', remote)
        git(root, 'config', 'remote.origin.promisor', 'true')
        git(root, 'config', 'remote.origin.partialclonefilter', 'blob:none')
    require(git(root, 'remote', 'get-url', 'origin') == remote, 'Unexpected origin')
    git(root, 'fetch', '--quiet', '--depth=1', '--filter=blob:none', 'origin', 'refs/heads/'+ref)
    require(git(root, 'rev-parse', 'FETCH_HEAD') == sha, 'Remote changed. Review the current revision')
    # Materialise only the selected site sources, never firmware or user data.
    git(root, 'restore', '--source='+sha, '--staged', '--worktree', '--', *paths)
    for line in git(root, 'ls-tree', '-r', sha, '--', *paths).splitlines():
        require(line.startswith(('100644 blob ', '100755 blob ')), 'Unexpected object in release')
    print(repo, sha, flush=True)
    return root

def write_static(target, rel, src):
    dst = target/'public'/rel
    require(dst.resolve().is_relative_to(target.resolve()) and not src.is_symlink(), str(rel))
    dst.parent.mkdir(parents=True, exist_ok=True)
    dst.write_bytes(src.read_bytes())
    dst.chmod(0o644)

def stage(old, folder, rev, install):
    source = fetch(PRODUCT, 'main', rev, ['website/site','website/page.php'])/'website'
    data = source/'site'
    updates = {f:(data/f).read_bytes() for f in PRODUCT_PAGES}
    module = (source/'page.php').read_text('utf8')
    require(module.startswith('<?php\nconst LG_PWM_OK') and 'function page_lumisign_control()' in module, 'Incomplete template')
    if install:
        site = fetch('slafftrosheen/RFWS', SITE_REF, SITE_SHA,
                     ['site/'+f for f in FILES + TYPE_FILES + PHOTO_FILES + DETAIL_FILES]+['site/data/profiles','site/assets/css/site.css',
                      'site/assets/css/site.min.css','site/assets/css/admin-mobile.css'])/'site'
        updates.update({f:(site/f).read_bytes() for f in FILES})
        updates.update({str(f.relative_to(site)):f.read_bytes() for f in (site/'data/profiles').glob('*.json')})
    # Omit withdrawn catalogue images from the new public directory only.
    def exclude(path, names):
        if install and Path(path) == old/'public/uploads':
            return [n for n in names if re.fullmatch(r'rf27-p-[a-z0-9-]+\.webp', n)]
        return []
    shutil.copytree(old, folder, symlinks=True, ignore=exclude)
    with zipfile.ZipFile(old/'rfws-app.zip') as before, zipfile.ZipFile(folder/'rfws-app.zip','w',zipfile.ZIP_DEFLATED) as after:
        views = (updates.get('app/views.php') or before.read('app/views.php')).decode()
        require(views.count('const LG_PWM_OK') == 1, 'RFWS integration required')
        views = views[:views.index('const LG_PWM_OK')] + module[len('<?php\n'):]
        updates['app/views.php'] = views.replace('lsstudio2',rev[:12]).encode()
        for item in before.infolist():
            if item.filename not in updates and item.filename!='data/pages/lumigrid.json':
                after.writestr(item,before.read(item))
        for key,value in updates.items():
            if key.endswith('.json'):
                json.loads(value)
            if key.endswith('.php'):
                sp.run(['php','-l'],input=value,check=True,stdout=sp.DEVNULL)
            after.writestr(key,value)
    for f in ('rfws-app.zip','entry.php'):
        require((folder/f).resolve().parent==folder,'Invalid release file')
        os.chown(folder/f,0,grp.getgrnam('rfws').gr_gid)
        (folder/f).chmod(0o640)
    if install:
        for rel in ('assets/css/site.css','assets/css/site.min.css','assets/css/admin-mobile.css') + TYPE_FILES:
            if rel.endswith('.woff2'):
                require((site/rel).read_bytes()[:4] == b'wOF2', 'Invalid font')
            write_static(folder, rel, site/rel)
        for rel in PHOTO_FILES + DETAIL_FILES:
            with (site/rel).open('rb') as photo:
                require(photo.read(12)[8:] == b'WEBP', 'Invalid profile photo')
            write_static(folder, rel, site/rel)
        actual = {f.name for f in (folder/'public/uploads').glob('rf27-p-*.webp')}
        require(actual == {Path(f).name for f in PHOTO_FILES}, 'Unexpected profile imagery')
    for f in (data/'assets').rglob('*'):
        if not f.is_file():
            continue
        rel = f.relative_to(data)
        require(rel.parts[1] in ('lumisign-control','lottie','css','js') and f.suffix in ('.glb','.webp','.css','.js','.json'),str(rel))
        write_static(folder,rel,f)
    (folder/'lumisign.commit').write_text(rev+'\n')
    (folder/'lumisign.previous').write_text(old.name+'\n')
    print('Staged',folder,flush=True)

def verify(folder):
    tests = [('/',b'Sign Product Range'),('/signage-research/',b'id="led-glass-neon"'),
             ('/product-profiles/',b'profile-7b'),('/profile-4/',b'an-frame'),
             ('/profile-5/',b'GemTrim'),('/profile-8/',b'profile-section'),
             ('/profile-7b/',b'RAL 7016'),
             ('/search.json',b'lumisign-control'),('/admin/',b'password'),('/contact/',b'id="quote"')]
    tests.append(('/ru/product-profiles/', b'sofia-sans-condensed-cyrillic-wght-normal.woff2'))
    tests += [('/', b'CNC press brake 100 ton / 3100 mm'),
              ('/', b'Robotic SMT/SMD Component Placement Machine'),
              ('/ru/', b'class="lang-flag"')]
    for key, ids in PHOTO_IDS.items():
        slug = PROFILE_SLUGS.get(key, 'profile-' + key)
        for n in ids:
            tests.append((f'/{slug}/', f'rf27-p-{key}-{n}-'.encode()))
    for lang in ('','lv/','nl/','sv/','de/','ru/'):
        for page in ('', 'product-profiles/', 'profile-9/', 'search.json'):
            tests.append(('/'+lang+page, b'rf27-p-9-1-'))
        for page in ('', 'product-profiles/', 'profile-flexible-led-neon/', 'search.json'):
            tests.append(('/'+lang+page, b'rf27-p-flex-1-'))
        tests.append(('/'+lang+'contact/', b'value="profile-flexible-led-neon"'))
        for page in ('', 'product-profiles/', 'retro-circus/', 'search.json'):
            tests.append(('/'+lang+page, b'rf27-p-circus-1-'))
        tests.append(('/'+lang+'retro-circus/', b'data-yt="m3vnFaYIJ6Y"'))
        for page in ('', 'product-profiles/', 'profile-a10-20-30/', 'search.json'):
            tests.append(('/'+lang+page, b'rf27-p-a10-20-30-1-'))
        tests.append(('/'+lang+'profile-a10-20-30/', '3000–9000 K, RGB, RGBW'.encode()))
        tests.append(('/'+lang+'lumisign-control/',b'data-pane="remote"'))
        tests.append(('/'+lang+'led-glass-neon/', b'rf27-neon-detail-614.webp'))
        for page in ('product-profiles/', 'led-glass-neon/', 'profile-2-neon-ng/'):
            tests.append(('/'+lang+page, b'Profile LED Glass Neon'))
    tests.append(('/led-glass-neon/', b'Cube Laboratory'))
    tests.append(('/profile-9/', b'without the need for expensive moulds'))
    tests.append(('/profile-a10-20-30/', b'Solid Acrylic Illuminated Letters'))
    tests.append(('/profile-a10-20-30/', b'<dt>LED components</dt><dd>LED modules or LED strip'))
    tests.append(('/profile-a10-20-30/', b'<dt>Warranty</dt><dd>Body 10 years, LEDs 2 years, power supply 3 or 5 years.'))
    tests.append(('/', b'aria-current="page">Home</a>'))
    allowed = {Path(f).name.encode() for f in PHOTO_FILES}
    for path,match in tests:
        env = dict(SCRIPT_FILENAME=str(folder/'entry.php'),REQUEST_METHOD='GET',SCRIPT_NAME='/entry.php',
                   SERVER_NAME='reclamefabriek.eu',HTTP_HOST='reclamefabriek.eu',SERVER_PORT='443',
                   SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',HTTPS='on',REMOTE_ADDR='127.0.0.1',
                   REQUEST_URI=path,DOCUMENT_ROOT=str(folder/'public'),QUERY_STRING='')
        res=sp.check_output(['/usr/bin/cgi-fcgi','-bind','-connect','/run/php/rfws.sock'],
                            env=env,stdin=sp.DEVNULL,timeout=30)
        hdr,_,body=res.partition(b'\r\n\r\n')
        require(set(re.findall(rb'rf27-p-[a-z0-9-]+\.webp', body)) <= allowed, path)
        require(match in body and not re.search(b'Status: [45]',hdr) and not re.search(b'lumigrid|cube[ -]led[ -]digi|concept render',body,re.I),path)
    print(len(tests),'PHP-FPM checks passed', flush=True)

def switch(folder):
    require(folder.resolve().parent==RELEASES and folder.is_dir(), 'Bad target')
    link = BASE/('.next-'+str(os.getpid()))
    link.symlink_to(folder)
    os.replace(link,LIVE)
    sp.run(['systemctl','reload','php8.3-fpm'],check=True)

def smoke():
    for path,match in [('/lumisign-control/',b'data-pane="effects"'),('/product-profiles/',b'profile-5s'),
                       (LOGO.decode(),b'\x89PNG'),('/assets/lumisign-control/R10.glb',b'glTF'),
                       ('/assets/css/admin-mobile.css',b'.ltabs'),
                       ('/led-glass-neon/', b'Cube Laboratory'), ('/'+DETAIL_FILES[-1], b'RIFF'),
                       ('/uploads/rf27-p-2-neon-ng-1-800.webp', b'RIFF'),
                       ('/profile-9/', b'rf27-p-9-19-1280.webp'),
                       ('/profile-9/', b'Ideal for one-off production and small production runs.'),
                       ('/profile-flexible-led-neon/', b'Profile Flexible LED Neon'),
                       ('/uploads/rf27-p-flex-1-800.webp', b'RIFF'),
                       ('/retro-circus/', b'data-yt="m3vnFaYIJ6Y"'),
                       ('/uploads/rf27-p-circus-1-800.webp', b'RIFF'),
                       ('/profile-a10-20-30/', b'<dt>Warranty</dt><dd>Body 10 years'),
                       ('/profile-a10-20-30/', '3000–9000 K, RGB, RGBW'.encode()),
                       ('/uploads/rf27-p-a10-20-30-1-800.webp', b'RIFF'),
                       ('/uploads/rf27-p-9-1-800.webp', b'RIFF'),
                       ('/'+PHOTO_FILES[0],b'RIFF'), ('/ru/',b'class="lang-flag"'),
                       ('/'+TYPE_FILES[2],b'wOF2'),('/'+TYPE_FILES[3],b'wOF2')]:
        response=sp.check_output(['curl','-fsS','--max-time','15','--resolve','reclamefabriek.eu:443:127.0.0.1','https://reclamefabriek.eu'+path])
        require(match in response,path)

def main():
    parser=argparse.ArgumentParser()
    parser.add_argument('action',choices=['install','publish','rollback'])
    parser.add_argument('revision')
    a=parser.parse_args()
    require(re.fullmatch('[0-9a-f]{40}', a.revision),'Expected full SHA')
    STATE.mkdir(mode=0o700,exist_ok=True)
    with (STATE/'deploy.lock').open('a') as lock:
        fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        old=LIVE.resolve()
        require(old.parent==RELEASES and LIVE.is_symlink(),'Unexpected active path')
        if a.action=='rollback':
            require((old/'lumisign.commit').read_text().strip()==a.revision,'Active revision mismatch')
            switch(RELEASES/(old/'lumisign.previous').read_text().strip())
            return
        if a.action=='install':
            require((old/'lumisign.commit').read_text().strip() ==
                    'b6859641f979540c17539945db6a2f9885a7c5a1', 'Base release has changed')
        folder=RELEASES/('lumisign-'+a.revision[:12]+'-'+os.urandom(3).hex())
        stage(old,folder,a.revision,a.action=='install')
        verify(folder)
        require(LIVE.resolve()==old,'Active release changed during verification')
        try:
            switch(folder)
            smoke()
        except BaseException:
            if LIVE.resolve()==folder:
                switch(old)
            raise
        print('Published',folder)

if __name__=='__main__':
    main()

