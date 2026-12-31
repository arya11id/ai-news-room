#!/usr/bin/env python3
"""Run interactively over SSH, once the dedicated tunnel and Access policy exist."""
import base64
import getpass
import http.client
import json
import os
from pathlib import Path
import re
import stat
import subprocess
import sys
import tempfile
import time
import uuid
import warnings

BASE = Path.home() / ".local/share/ai-newsroom"
TOKEN = BASE / "tunnel.token"
UNIT = "newsroom-tunnel.service"
MAX_SIZE = 8192


def valid_token(value):
    """Check cloudflared's base64 JSON envelope locally, without logging its contents."""
    if not value or len(value) > MAX_SIZE:
        return False
    try:
        fields = json.loads(base64.b64decode(value, validate=True).decode("utf-8"))
        if not isinstance(fields, dict) or not all(
            isinstance(fields.get(k), str) and fields[k] for k in ("a", "s", "t")
        ):
            return False
        return (
            bool(uuid.UUID(fields["t"]).int)
            and bool(base64.b64decode(fields["s"], validate=True))
            and isinstance(fields.get("e", ""), str)
        )
    except (ValueError, RecursionError):
        return False


def prompt_token():
    print("Salin dari Overview → Tunnel token → Copy. Gunakan token baru jika pernah ditempel di shell.")
    print("Input tersembunyi. Ctrl+C untuk batal.")
    while True:
        line = getpass.getpass("Tempel token tunnel VPS, lalu tekan Enter: ").strip()
        if not line:
            print("Input kosong. Di Windows Terminal gunakan Ctrl+Shift+V sekali.")
            continue
        # Older dashboards only offer a single install line. Never execute pasted text.
        value = re.sub(r"^(?:sudo +)?cloudflared(?:\.exe)? +service +install +", "", line)
        if valid_token(value):
            return value
        print("Format belum cocok. Salin ulang token tunnel lengkap. ID dan PIN tidak berlaku.")


def token_state():
    try:
        info = TOKEN.lstat()
    except FileNotFoundError:
        return None
    if (not stat.S_ISREG(info.st_mode) or info.st_uid != os.geteuid()
            or info.st_mode & 0o077 or info.st_nlink != 1 or info.st_size > MAX_SIZE + 2):
        sys.exit("Periksa jenis, pemilik, ukuran dan izin berkas konektor. Tidak ditimpa.")
    return info.st_dev, info.st_ino, info.st_ctime_ns


def save_token(value, previous):
    with tempfile.NamedTemporaryFile(dir=BASE, delete=False) as temp:
        path = Path(temp.name)
        try:
            temp.write(value.encode("ascii"))
            temp.flush()
            os.fsync(temp.fileno())
            if token_state() != previous:
                sys.exit("Berkas berubah selama pengisian. Tidak ditimpa.")
            if previous is None:
                os.link(path, TOKEN)
            else:
                os.replace(path, TOKEN)
        finally:
            path.unlink(missing_ok=True)


def main():
    if not sys.stdin.isatty() or os.geteuid() == 0:
        sys.exit("Jalankan dari terminal SSH interaktif sebagai pemilik layanan.")
    if BASE.is_symlink() or BASE.stat().st_uid != os.geteuid() or BASE.stat().st_mode & 0o077:
        sys.exit("Periksa pemilik dan izin direktori privat.")
    os.umask(0o077)
    warnings.simplefilter("error", getpass.GetPassWarning)
    previous = token_state()
    if previous is not None:
        if valid_token(TOKEN.read_bytes().strip()):
            sys.exit("Format berkas konektor sudah sesuai. Tidak ditimpa. Periksa status tunnel.")
        print("Format berkas lama tidak valid. Hanya input yang lolos pemeriksaan akan menggantikannya.")
    print("Gunakan tunnel newsroom-dev-vps khusus dengan kebijakan Access terbatas.")
    print("Aktifkan Protect with Access pada route sebelum menyimpan hostname.")
    save_token(prompt_token(), previous)
    subprocess.run(["systemctl", "--user", "enable", "--now", UNIT], check=True)
    for _ in range(25):
        client = http.client.HTTPConnection("127.0.0.1", 20281, timeout=2)
        try:
            client.request("GET", "/ready")
            if client.getresponse().status == 200:
                print("Konektor tersambung. Periksa Access dan route di Cloudflare.")
                return
        except (OSError, http.client.HTTPException):
            pass
        finally:
            client.close()
        time.sleep(1)
    sys.exit("Konektor belum siap. Periksa status tunnel dan koneksi keluar. Jangan bagikan token.")


if __name__ == "__main__":
    try:
        main()
    except (EOFError, KeyboardInterrupt, getpass.GetPassWarning):
        sys.exit("Dibatalkan. Gunakan terminal SSH interaktif.")
    except (OSError, subprocess.CalledProcessError):
        sys.exit("Periksa izin berkas dan status layanan konektor. Jangan bagikan kredensial.")
