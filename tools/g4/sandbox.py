"""Linux x86_64 synthetic Canvas runner. Refuse execution without both filters."""
import ctypes as c
import os
import platform
import resource
import sys
import socket
from pathlib import Path

root = Path(__file__).resolve().parent
modules = (root / '../../../g4-runtime/js/node_modules').resolve()
node = Path('/usr/local/bin/node').resolve()
lib = c.CDLL(None, use_errno=True)
sec = c.CDLL('libseccomp.so.2')
if platform.machine() != 'x86_64' or lib.syscall(444, 0, 0, 1) < 3:
    sys.exit(2)


def check(rc):
    if rc < 0:
        raise OSError(c.get_errno(), 'sandbox refused')


check(lib.prctl(38, 1, 0, 0, 0))
# Landlock ABI 3 handles filesystem rights up to and including TRUNCATE.
rules = lib.syscall(444, c.byref(c.c_uint64((1 << 15)-1)), 8, 0)
check(rules)
for path in [node, Path('/lib64/ld-linux-x86-64.so.2'), root/'local.cjs', root/'editorial.json', modules,
             '/usr/lib', '/usr/share/fonts', '/etc/fonts', '/var/cache/fontconfig',
             '/etc/ssl/openssl.cnf','/etc/ld.so.cache','/usr/share/fontconfig','/dev/urandom']:
    p = Path(path)
    if not p.exists():
        continue
    fd = os.open(p, os.O_PATH)
    rights = 12 if p.is_dir() else (5 if p == node or p.name.startswith('ld-linux') else 4)
    rule = (c.c_uint64 * 2)(rights, fd)
    check(lib.syscall(445, rules, 1, c.byref(rule), 0))
    os.close(fd)
check(lib.syscall(446, rules, 0))
os.close(rules)
sec.seccomp_init.restype = c.c_void_p
ctx = c.c_void_p(sec.seccomp_init(0x7fff0000))
if not ctx:
    sys.exit(3)
for name in 'socket connect bind listen accept accept4 ptrace process_vm_readv process_vm_writev io_uring_setup mount unshare setns kill'.split():
    nr = sec.seccomp_syscall_resolve_name(name.encode())
    check(nr)
    check(sec.seccomp_rule_add(ctx, 0x50001, nr, 0))
check(sec.seccomp_load(ctx))
resource.setrlimit(resource.RLIMIT_CPU, (6, 7))
resource.setrlimit(resource.RLIMIT_CORE, (0, 0))
if sys.argv[1:] == ['check']:
    import socket
    for action in [lambda: socket.socket(), lambda: open('/etc/passwd'), lambda: open('/dev/null','w')]:
        try:
            action()
        except PermissionError:
            continue
        sys.exit(4)
    print('sandbox OK')
    sys.exit()
action = sys.argv[1] if len(sys.argv)==2 else 'fixture'
if action not in ('fixture','cover','editorial'):
    sys.exit(5)
os.execve(node, [str(node),'--permission','--allow-addons','--allow-fs-read='+str(modules),
                 '--allow-fs-read='+str(root/'local.cjs'),'--allow-fs-read='+str(root/'editorial.json'),
                 str(root/'local.cjs'),action], {'HOME':'/nonexistent','LANG':'C.UTF-8'})
