#!/usr/bin/env python3
"""
Uji asap (smoke test): login sebagai tiap role, telusuri semua tautan GET yang terlihat,
dan pastikan tidak ada halaman yang menampilkan error PHP/SQL.

Pemakaian (server PHP + database sudah berjalan):
    python3 tests/crawl_test.py http://localhost:8080/
Argumen ke-2 (opsional): password akun bila sudah pernah diganti (e2e_test.py memakai 'Sehati#2026' dan 'rahasia1').
Password akun seed: sehati123 (akun yang masih memakai password bawaan akan diarahkan ke halaman ganti password).
"""
import re, sys, urllib.request, urllib.parse, http.cookiejar

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8080/').rstrip('/') + '/'
NEWPW = 'Sehati#2026'
PW_AWAL = sys.argv[2] if len(sys.argv) > 2 else None   # mis. password baru setelah e2e_test.py
USERS = [('admin','sehati123'),('dokter.andi','sehati123'),('dokter.sinta','sehati123'),('perawat.rina','sehati123'),('apoteker.ani','sehati123'),('pemilik','sehati123')]
ERR = re.compile(r'(Fatal error|Warning:|Notice:|Deprecated:|Parse error|SQLSTATE|Uncaught|Stack trace|Undefined (index|array key|variable))', re.I)

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

def client():
    cj = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj), NoRedirect)

def get(op, url, data=None):
    req = urllib.request.Request(url, data=urllib.parse.urlencode(data).encode() if data else None)
    try:
        r = op.open(req, timeout=30); return r.status, r.read().decode('utf-8','replace'), r.headers
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8','replace'), e.headers

def login(op, u, p):
    s, body, h = get(op, BASE + 'auth/login.php')
    tok = re.search(r'name="csrf_token" value="([^"]+)"', body)
    s, body, h = get(op, BASE + 'auth/proses_login.php', {'username': u, 'password': p, 'csrf_token': tok.group(1) if tok else ''})
    return s, h.get('Location')

problems = 0; total = 0
for user, pw in USERS:
    op = client()
    st, loc = login(op, user, PW_AWAL or pw)
    print(f'== {user}: login {st} -> {loc}')
    if loc and 'profile.php' in loc and 'wajib' in loc:   # password bawaan -> wajib diganti
        s0, body0, _ = get(op, BASE + 'profile.php?wajib=1')
        tok0 = re.search(r'name="csrf_token" value="([^"]+)"', body0)
        s1, b1, h1 = get(op, BASE + 'profile.php?wajib=1', {'csrf_token': tok0.group(1), 'password_lama': pw, 'password_baru': NEWPW, 'password_konfirmasi': NEWPW})
        print('   ganti password ->', s1, h1.get('Location'))
        loc = h1.get('Location') or loc
    if st not in (301, 302) :
        print('   GAGAL LOGIN'); problems += 1; continue
    seen = set(); queue = [loc if loc.startswith('http') else BASE + loc.lstrip('/')]
    while queue and len(seen) < 120:
        url = queue.pop(0).split('#')[0]
        if url in seen or not url.startswith(BASE) or '/assets/' in url: continue
        if re.search(r'logout|toggle_status|hapus|keluar\.php|panggil|mulai\.php|ubah_status|proses_resep|export|download|\.csv', url): continue
        seen.add(url)
        s, body, h = get(op, url); total += 1
        if s in (301, 302):
            l = h.get('Location') or ''
            if l and l.startswith(BASE) and l not in seen: queue.append(l)
            if 'ganti_password' in l or 'profile' in l: continue
            continue
        bad = ERR.search(body)
        if s >= 400 or bad:
            problems += 1
            m = bad.group(0) if bad else ''
            snippet = ''
            if bad:
                i = bad.start(); snippet = re.sub(r'<[^>]+>', ' ', body[max(0,i-60):i+260]).strip()
            print(f'   !! {s} {url.replace(BASE,"")} {m} {snippet[:300]}')
        for href in re.findall(r'href="([^"]+)"', body):
            if href.startswith(('#','mailto:','javascript:')) : continue
            full = urllib.parse.urljoin(url, href)
            if full.startswith(BASE) and full.split('#')[0] not in seen: queue.append(full)
    print(f'   {len(seen)} halaman diperiksa')
print(f'\nTOTAL {total} halaman, masalah: {problems}')
sys.exit(1 if problems else 0)
