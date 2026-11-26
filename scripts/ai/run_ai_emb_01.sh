#!/usr/bin/env sh
set -eu

repo_root=$(CDPATH= cd -- "$(dirname -- "$0")/../.." && pwd)
endpoint=${AI_EMB_ENDPOINT:-http://127.0.0.1:8000}

python3 "$repo_root/scripts/ai/verify_real_local_embedding.py" \
  --endpoint "$endpoint" \
  --output "$repo_root/research/ai/results/AI_EMB_01_RUNTIME_EVIDENCE.json"

LOCAL_EMBEDDING_ENDPOINT="$endpoint/embed" \
AI_EMB_PHP_EVIDENCE_PATH="$repo_root/research/ai/results/AI_EMB_01_PHP_EVIDENCE.json" \
php "$repo_root/src/tests/test_ai_emb_01_real_local.php"
