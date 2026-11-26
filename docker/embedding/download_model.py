from __future__ import annotations

import hashlib
import json
import os
from pathlib import Path

from huggingface_hub import HfApi, snapshot_download


MODEL_ID = os.environ["MODEL_ID"]
MODEL_REVISION = os.environ["MODEL_REVISION"]
MODEL_DIR = Path(os.environ.get("MODEL_DIR", "/models/multilingual-e5-small"))


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


resolved_revision = HfApi().model_info(MODEL_ID, revision=MODEL_REVISION).sha
if resolved_revision != MODEL_REVISION:
    raise RuntimeError(
        f"Pinned model revision mismatch: expected {MODEL_REVISION}, resolved {resolved_revision}"
    )

MODEL_DIR.mkdir(parents=True, exist_ok=True)
snapshot_download(
    repo_id=MODEL_ID,
    revision=MODEL_REVISION,
    local_dir=MODEL_DIR,
    allow_patterns=[
        "config.json",
        "model.safetensors",
        "sentencepiece.bpe.model",
        "special_tokens_map.json",
        "tokenizer.json",
        "tokenizer_config.json",
    ],
)

required_files = [
    "config.json",
    "model.safetensors",
    "sentencepiece.bpe.model",
    "special_tokens_map.json",
    "tokenizer.json",
    "tokenizer_config.json",
]
missing = [name for name in required_files if not (MODEL_DIR / name).is_file()]
if missing:
    raise RuntimeError(f"Pinned model snapshot is incomplete: {missing}")

files = {
    name: {
        "bytes": (MODEL_DIR / name).stat().st_size,
        "sha256": sha256_file(MODEL_DIR / name),
    }
    for name in required_files
}
manifest = {
    "model_id": MODEL_ID,
    "model_revision": MODEL_REVISION,
    "resolved_revision": resolved_revision,
    "files": files,
}
manifest_bytes = json.dumps(manifest, ensure_ascii=False, sort_keys=True).encode("utf-8")
manifest["manifest_sha256"] = hashlib.sha256(manifest_bytes).hexdigest()
(MODEL_DIR / "smart_thesis_model_manifest.json").write_text(
    json.dumps(manifest, ensure_ascii=False, indent=2, sort_keys=True) + "\n",
    encoding="utf-8",
)

print(json.dumps({
    "model_id": MODEL_ID,
    "model_revision": MODEL_REVISION,
    "manifest_sha256": manifest["manifest_sha256"],
}))
