#!/usr/bin/env python3
"""Buat zip tiap paket, tulis updates.json, lalu (opsional) terbitkan GitHub Release.

Pemakaian (dari akar repo):
    python3 tools/release.py            # zip ke dist/ + perbarui updates.json
    python3 tools/release.py --publish  # juga commit, push, dan buat GitHub Release berisi zip

Situs WordPress yang memasang paket Uvasara membaca updates.json di cabang main
dan menawarkan pembaruan bila versinya lebih baru.
"""
import datetime, hashlib, html, json, os, re, subprocess, sys, zipfile

REPO = 'arimpranata/uvasara'
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PACKAGES = [
    # slug, type, main file (header Version), readme
    ('uvasara', 'theme', 'uvasara/style.css', 'uvasara/readme.txt'),
    ('undangan-digital-bali', 'plugin', 'undangan-digital-bali/undangan-digital-bali.php', 'undangan-digital-bali/readme.txt'),
    ('uvasara-kamera-tamu', 'plugin', 'uvasara-kamera-tamu/uvasara-kamera-tamu.php', 'uvasara-kamera-tamu/readme.txt'),
    ('uvasara-rencana-biaya', 'plugin', 'uvasara-rencana-biaya/uvasara-rencana-biaya.php', 'uvasara-rencana-biaya/readme.txt'),
    ('uvasara-studio-tema', 'plugin', 'uvasara-studio-tema/uvasara-studio-tema.php', 'uvasara-studio-tema/readme.txt'),
]
SKIP = re.compile(r'(^|/)(\.DS_Store|node_modules|\.git)(/|$)|(^|/)_[^/]*\.php$')


def header(path, key):
    with open(os.path.join(ROOT, path), encoding='utf-8') as f:
        head = f.read(8192)
    m = re.search(r'^[ \t/*#@]*' + re.escape(key) + r':\s*(.+)$', head, re.M)
    return m.group(1).strip() if m else ''


def changelog(readme, version):
    try:
        text = open(os.path.join(ROOT, readme), encoding='utf-8').read()
    except OSError:
        return ''
    m = re.search(r'^= ' + re.escape(version) + r' =\s*\n(.*?)(?=^= |\Z)', text, re.M | re.S)
    if not m:
        return ''
    items = [l[1:].strip() for l in m.group(1).splitlines() if l.strip().startswith('*')]
    return '<h4>' + html.escape(version) + '</h4><ul>' + ''.join('<li>' + html.escape(i) + '</li>' for i in items) + '</ul>'


def build_zip(slug, out):
    path = os.path.join(out, slug + '.zip')
    with zipfile.ZipFile(path, 'w', zipfile.ZIP_DEFLATED) as z:
        for base, dirs, files in os.walk(os.path.join(ROOT, slug)):
            dirs[:] = sorted(d for d in dirs if not SKIP.search(d))
            for name in sorted(files):
                full = os.path.join(base, name)
                rel = os.path.relpath(full, ROOT).replace(os.sep, '/')
                if not SKIP.search(rel):
                    z.write(full, rel)
    return path


def main():
    publish = '--publish' in sys.argv
    today = datetime.date.today().isoformat()
    tag = 'v' + today.replace('-', '.')
    existing = subprocess.run(['gh', 'release', 'list', '-R', REPO, '-L', '100', '--json', 'tagName', '-q', '.[].tagName'], capture_output=True, text=True).stdout.split() if publish else []
    n = 2
    while tag in existing:
        tag = 'v' + today.replace('-', '.') + '-' + str(n)
        n += 1
    out = os.path.join(ROOT, 'dist')
    os.makedirs(out, exist_ok=True)
    manifest = {'repository': REPO, 'release': tag, 'packages': {}}
    assets = []
    for slug, kind, main_file, readme in PACKAGES:
        version = header(main_file, 'Version')
        name = header(main_file, 'Theme Name' if kind == 'theme' else 'Plugin Name')
        zpath = build_zip(slug, out)
        assets.append(zpath)
        sha = hashlib.sha256(open(zpath, 'rb').read()).hexdigest()
        manifest['packages'][slug] = {
            'name': name,
            'type': kind,
            'version': version,
            'download_url': 'https://github.com/%s/releases/download/%s/%s.zip' % (REPO, tag, slug),
            'sha256': sha,
            'homepage': 'https://github.com/' + REPO,
            'requires': header(main_file, 'Requires at least'),
            'requires_php': header(main_file, 'Requires PHP'),
            'tested': header(main_file, 'Tested up to'),
            'released': today,
            'changelog': changelog(readme, version),
        }
        print('%-24s %-8s %s' % (slug, version, sha[:12]))
    with open(os.path.join(ROOT, 'updates.json'), 'w', encoding='utf-8') as f:
        json.dump(manifest, f, ensure_ascii=False, indent=2)
        f.write('\n')
    if not publish:
        print('updates.json diperbarui (tag rencana: %s). Jalankan dengan --publish untuk menerbitkan.' % tag)
        return
    notes = '\n'.join('- **%s** %s' % (p['name'], p['version']) for p in manifest['packages'].values())
    subprocess.run(['git', 'add', '-A'], cwd=ROOT, check=True)
    subprocess.run(['git', 'commit', '-m', 'Rilis %s' % tag], cwd=ROOT, check=False)
    subprocess.run(['git', 'push', 'origin', 'HEAD:main'], cwd=ROOT, check=True)
    sha = subprocess.run(['git', 'rev-parse', 'HEAD'], cwd=ROOT, capture_output=True, text=True, check=True).stdout.strip()
    subprocess.run(['gh', 'release', 'create', tag, '-R', REPO, '--target', sha, '--title', 'Uvasara ' + tag, '--notes', notes] + assets, check=True)
    print('Rilis %s diterbitkan.' % tag)


if __name__ == '__main__':
    main()
