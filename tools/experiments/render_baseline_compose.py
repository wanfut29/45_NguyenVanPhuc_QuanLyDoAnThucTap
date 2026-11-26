#!/usr/bin/env python3
"""Render the actual baseline Compose model for PHP policy tests (no services started)."""
import argparse, hashlib, json, os, subprocess
from pathlib import Path

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path(__file__).resolve().parents[2])
    parser.add_argument('--output', type=Path, required=True)
    parser.add_argument('--extra-overlay', type=Path)
    args = parser.parse_args()
    root = args.root.resolve()
    files = ['docker-compose.yml', 'docker-compose.baseline.yml']
    if args.extra_overlay:
        files.append(str(args.extra_overlay.resolve().relative_to(root)))
    env = dict(os.environ)
    env.update(DB_DATABASE='baseline_integrate_h1', DB_USERNAME='baseline_test',
               DB_PASSWORD='baseline_test_only', MYSQL_ROOT_PASSWORD='baseline_test_only',
               LOCAL_EMBEDDING_ENDPOINT='http://embedding:8000/embed')
    command = ['docker', 'compose', '--env-file', '/dev/null', '--project-name',
               'baseline-inherited-h1', '--profile', 'ai']
    for file in files:
        command += ['-f', file]
    command += ['config', '--format', 'json']
    result = subprocess.run(command, cwd=root, env=env, capture_output=True, check=True)
    raw = result.stdout.decode()
    json.loads(raw)  # Reject malformed CLI output; never synthesize a model.
    inputs = [{'path': file, 'sha256': hashlib.sha256((root/file).read_bytes()).hexdigest()} for file in files]
    evidence = {'command': command, 'inputs': inputs, 'model_json': raw,
                'model_sha256': hashlib.sha256(result.stdout).hexdigest(),
                'compose_version': subprocess.check_output(['docker','compose','version']).decode().strip()}
    args.output.write_text(json.dumps(evidence, indent=2)+'\n')
    args.output.with_suffix('.model.json').write_text(raw)
    print(evidence['model_sha256'])

if __name__ == '__main__':
    main()
