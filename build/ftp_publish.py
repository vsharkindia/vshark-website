"""Upload dist/ to the live www.vsharksolutions.com over FTPS (used by .github/workflows/publish-com.yml).

Only files whose content changed since the last upload are sent. The server keeps a record of what was uploaded
in .publish-manifest.yml (path -> sha256). .htaccess refuses *.yml, so the public cannot read it.
Never deletes anything on the server. Images/CSS/JS go first, then pages, then sitemap/.htaccess, so a new page
never links to a file that is not there yet. The server drops the connection every ~150 files: reconnect and go on.

Environment: FTP_HOST, FTP_USER, FTP_PASSWORD (GitHub secrets, entered by the owner)
             FULL=1      first run / big release: no upload record needed and no size limit. A run that was cut off
                         resumes where it stopped, because the record is saved every 25 files.
             MAX_FILES   refuse a scheduled upload bigger than this (default 150); FULL ignores it
Writes the uploaded paths to uploaded.txt for the live check.
"""
import ftplib, hashlib, io, json, os, ssl, sys, time

DIST = 'dist'
MANIFEST = '.publish-manifest.yml'          # JSON is valid YAML; *.yml is refused by .htaccess
CERT_NAME = '*.hstgr.io'                     # the Hostinger server's certificate (Let's Encrypt)
HOST, USER, PW = (os.environ.get(k, '') for k in ('FTP_HOST', 'FTP_USER', 'FTP_PASSWORD'))
FULL = os.environ.get('FULL') in ('1', 'true')
MAX_FILES = int(os.environ.get('MAX_FILES') or 150)


def fail(msg):
    print(f'::error::{msg}')
    sys.exit(1)


if not (HOST and USER and PW):
    fail('FTP_HOST, FTP_USER and FTP_PASSWORD must be set (environment "live-com" secrets).')


def connect():
    # Full certificate-chain check. The server is reached by IP address, so the host name is checked by hand
    # against the name on Hostinger's certificate instead of the IP.
    ctx = ssl.create_default_context()
    ctx.check_hostname = False
    ctx.verify_mode = ssl.CERT_REQUIRED
    f = ftplib.FTP_TLS(context=ctx, timeout=60)
    f.connect(HOST, 21)
    f.auth()
    names = [v for k, v in f.sock.getpeercert().get('subjectAltName', ()) if k == 'DNS']
    if CERT_NAME not in names:
        fail(f'Unexpected server certificate {names}: not uploading.')
    f.login(USER, PW)
    f.prot_p()
    return f


def local_files():
    out = {}
    for d, _, fs in os.walk(DIST):
        for name in fs:
            p = os.path.join(d, name)
            rel = '/'.join(os.path.relpath(p, DIST).split(os.sep))
            with open(p, 'rb') as fh:
                out[rel] = hashlib.sha256(fh.read()).hexdigest()
    return out


def order(p):
    if p in ('.htaccess', 'sitemap.xml', 'robots.txt', 'llms.txt'):
        return 2                              # last: they point at the pages
    return 1 if p.endswith('.html') else 0    # assets first, then pages


ftp = connect()


def retry(action):
    global ftp
    for attempt in range(5):
        try:
            return action()
        except (ftplib.error_temp, ftplib.error_reply, EOFError, OSError, ssl.SSLError) as e:
            if attempt == 4:
                raise
            print(f'  connection dropped ({e}); reconnecting', flush=True)
            time.sleep(3 * (attempt + 1))
            try:
                ftp.close()
            except Exception:
                pass
            ftp = connect()


def read_remote_manifest():
    buf = io.BytesIO()
    try:
        retry(lambda: ftp.retrbinary('RETR ' + MANIFEST, buf.write))
    except ftplib.error_perm:
        return None
    return json.loads(buf.getvalue().decode('utf-8'))


local = local_files()
remote = read_remote_manifest()
if remote is None and not FULL:
    fail('No upload record on the server yet: run the workflow by hand with "First run or big release" ticked.')
remote = remote or {}
todo = sorted((p for p, h in local.items() if remote.get(p) != h), key=lambda p: (order(p), p))

print(f'{len(local)} files built, {len(todo)} to upload' + (' (first run / no size limit)' if FULL else ''), flush=True)
if not todo:
    print('Nothing changed: live site already up to date.')
    open('uploaded.txt', 'w').close()
    sys.exit(0)
if len(todo) > MAX_FILES and not FULL:
    fail(f'{len(todo)} files changed, more than the {MAX_FILES} allowed for an automatic upload. '
         'Check the change, then run the workflow by hand with "First run or big release" ticked.')

made = set()


def ensure_dir(path):
    parts = path.split('/')[:-1]
    for i in range(1, len(parts) + 1):
        d = '/'.join(parts[:i])
        if d not in made:
            try:
                ftp.mkd(d)
            except ftplib.error_perm:
                pass                          # already there
            made.add(d)


def save_record():
    # What is live now (entries for files no longer built stay: nothing is deleted on the server)
    data = json.dumps(remote, indent=0, sort_keys=True).encode('utf-8')
    retry(lambda: ftp.storbinary('STOR ' + MANIFEST, io.BytesIO(data)))


start = time.time()
for n, p in enumerate(todo, 1):
    def up(p=p):
        ensure_dir(p)
        with open(os.path.join(DIST, *p.split('/')), 'rb') as fh:
            ftp.storbinary('STOR ' + p, fh)
    retry(up)
    remote[p] = local[p]
    if n % 25 == 0 or n == len(todo):
        save_record()                         # a run that is cut off resumes from here
        print(f'  uploaded {n}/{len(todo)} ({time.time() - start:.0f} s)', flush=True)
try:
    ftp.quit()
except Exception:
    pass

with open('uploaded.txt', 'w', encoding='utf-8') as fh:
    fh.write('\n'.join(todo) + '\n')
summary = os.environ.get('GITHUB_STEP_SUMMARY')
if summary:
    with open(summary, 'a', encoding='utf-8') as fh:
        fh.write(f'### Uploaded {len(todo)} files to www.vsharksolutions.com\n\n'
                 + '\n'.join(f'- `{p}`' for p in todo if p.endswith('.html')) + '\n')
print('Done.')
