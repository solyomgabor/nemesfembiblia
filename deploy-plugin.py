#!/usr/bin/env python3
"""Upload wp-content/plugins/nemesfem-biblia to cPanel via FTP."""
from __future__ import annotations

import os
import subprocess
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
ENV_PATH = ROOT / ".env"
LOCAL_PLUGIN = ROOT / "wp-content" / "plugins" / "nemesfem-biblia"


def load_env(path: Path) -> dict[str, str]:
    data: dict[str, str] = {}
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, val = line.split("=", 1)
        val = val.strip()
        if (val.startswith("'") and val.endswith("'")) or (val.startswith('"') and val.endswith('"')):
            val = val[1:-1]
        data[key.strip()] = val
    return data


def lftp_quote(s: str) -> str:
    return '"' + s.replace("\\", "\\\\").replace('"', '\\"') + '"'


def main() -> int:
    if not ENV_PATH.exists():
        print("Hiányzik a .env (FTP adatok).", file=sys.stderr)
        return 1
    if not LOCAL_PLUGIN.is_dir():
        print(f"Nincs helyi plugin: {LOCAL_PLUGIN}", file=sys.stderr)
        return 1

    env = load_env(ENV_PATH)
    host = env.get("FTP_HOST", "")
    user = env.get("FTP_USER", "")
    password = env.get("FTP_PASS", "")
    port = env.get("FTP_PORT", "21")
    remote = env.get("FTP_REMOTE", "/public_html/wp-content/plugins/nemesfem-biblia")

    if not all([host, user, password]):
        print("A .env-ben hiányzik FTP_HOST / FTP_USER / FTP_PASS.", file=sys.stderr)
        return 1

    script = f"""set cmd:fail-exit yes
set net:max-retries 3
set net:timeout 30
set ftp:passive-mode true
set ssl:verify-certificate no
set ftp:ssl-allow no
open -p {port} {host}
user {lftp_quote(user)} {lftp_quote(password)}
lcd {lftp_quote(str(LOCAL_PLUGIN))}
mkdir -p {lftp_quote(remote)}
cd {lftp_quote(remote)}
mirror -R --delete --verbose --exclude-glob .DS_Store --exclude-glob .git/ .
bye
"""

    with tempfile.NamedTemporaryFile("w", encoding="utf-8", suffix=".lftp", delete=False) as tmp:
        tmp.write(script)
        tmp_path = tmp.name
    os.chmod(tmp_path, 0o600)

    try:
        print(f"Feltöltés: {LOCAL_PLUGIN} → {user}@{host}:{remote}")
        proc = subprocess.run(["lftp", "-f", tmp_path], check=False)
        if proc.returncode != 0:
            print("A feltöltés sikertelen.", file=sys.stderr)
            return proc.returncode
        print("Kész.")
        return 0
    finally:
        os.unlink(tmp_path)


if __name__ == "__main__":
    raise SystemExit(main())
