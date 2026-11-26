#!/usr/bin/env python3
"""Transport official MySQL CLI over local Docker, with exact pinned identity."""
import sys
sys.dont_write_bytecode = True
from runtime import DB, HOST, PORT, mysql
args=sys.argv[1:]
if ('--database='+DB not in args or '--host='+HOST not in args or '--port='+str(PORT) not in args):
    raise SystemExit(79)
kept=[a for a in args if not a.startswith(('--defaults-file=','--host=','--port=')) and a not in ['--no-login-paths','--protocol=TCP']]
try:sys.stdout.buffer.write(mysql(kept))
except Exception:raise SystemExit(80)
