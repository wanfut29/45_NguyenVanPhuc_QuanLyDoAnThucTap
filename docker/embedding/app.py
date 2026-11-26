from __future__ import annotations

import hashlib
import json
import math
import os
import threading
import time
from contextlib import asynccontextmanager
from pathlib import Path
from typing import Literal

import torch
import torch.nn.functional as functional
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, ConfigDict, Field
from transformers import AutoModel, AutoTokenizer


PROVIDER_ID = "local_embedding_sidecar"
EVIDENCE_CLASS = "REAL_LOCAL_MODEL"
MODEL_ID = os.environ["MODEL_ID"]
MODEL_REVISION = os.environ["MODEL_REVISION"]
MODEL_DIR = Path(os.environ.get("MODEL_DIR", "/models/multilingual-e5-small"))
NATIVE_DIMENSION = int(os.environ.get("MODEL_DIMENSION", "384"))
MAX_TOKENS = int(os.environ.get("MODEL_MAX_TOKENS", "512"))
POOLING = "mean"
NORMALIZED = True
DEVICE = "cpu"
DTYPE = "float32"
EXPECTED_MANIFEST_SHA256 = "f42861d50ad2ebd9923532e941e9498dd1b8b1d3510db4f6fef2219dbaa60b72"
EXPECTED_WEIGHTS_SHA256 = "1a55775f53449dac10a2bcbc312469fac40b96d53198c407081a831f81c98477"
NORMALIZATION_TOLERANCE = 1e-5

tokenizer = None
model = None
model_manifest: dict = {}
inference_lock = threading.Lock()


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def validate_model_manifest(manifest: dict) -> None:
    claimed_manifest_sha = manifest.get("manifest_sha256")
    payload = {key: value for key, value in manifest.items() if key != "manifest_sha256"}
    canonical = json.dumps(payload, ensure_ascii=False, sort_keys=True).encode("utf-8")
    computed_manifest_sha = hashlib.sha256(canonical).hexdigest()
    if claimed_manifest_sha != EXPECTED_MANIFEST_SHA256 or computed_manifest_sha != EXPECTED_MANIFEST_SHA256:
        raise RuntimeError("Bundled model manifest checksum mismatch.")

    files = manifest.get("files")
    if not isinstance(files, dict) or not files:
        raise RuntimeError("Bundled model manifest has no file inventory.")

    for name, expected in files.items():
        relative_path = Path(name)
        if relative_path.is_absolute() or ".." in relative_path.parts or not isinstance(expected, dict):
            raise RuntimeError(f"Invalid model manifest entry: {name}")
        path = MODEL_DIR / relative_path
        if not path.is_file():
            raise RuntimeError(f"Bundled model file is missing: {name}")
        if expected.get("bytes") != path.stat().st_size or expected.get("sha256") != sha256_file(path):
            raise RuntimeError(f"Bundled model file integrity mismatch: {name}")

    weights = files.get("model.safetensors", {})
    if weights.get("sha256") != EXPECTED_WEIGHTS_SHA256:
        raise RuntimeError("Bundled model weights checksum mismatch.")


class EmbedRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    text: str = Field(min_length=1, max_length=100_000)
    dimension: int
    model: str
    model_revision: str
    input_type: Literal["query", "passage"]


def prepare_text(text: str, input_type: str) -> str:
    clean_text = text.strip()
    if not clean_text:
        raise HTTPException(status_code=422, detail="Input text cannot be empty.")

    for prefix in ("query: ", "passage: "):
        if clean_text.startswith(prefix):
            if not clean_text.startswith(f"{input_type}: "):
                raise HTTPException(status_code=422, detail="Input prefix conflicts with input_type.")
            return clean_text

    return f"{input_type}: {clean_text}"


def mean_pool(last_hidden_state: torch.Tensor, attention_mask: torch.Tensor) -> torch.Tensor:
    expanded_mask = attention_mask.unsqueeze(-1).expand(last_hidden_state.size()).float()
    numerator = torch.sum(last_hidden_state * expanded_mask, dim=1)
    denominator = torch.clamp(expanded_mask.sum(dim=1), min=1e-9)
    return numerator / denominator


@asynccontextmanager
async def lifespan(_: FastAPI):
    global tokenizer, model, model_manifest

    manifest_path = MODEL_DIR / "smart_thesis_model_manifest.json"
    model_manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    if model_manifest.get("model_id") != MODEL_ID:
        raise RuntimeError("Bundled model identifier does not match configured model.")
    if model_manifest.get("resolved_revision") != MODEL_REVISION:
        raise RuntimeError("Bundled model revision does not match configured revision.")
    validate_model_manifest(model_manifest)

    torch.set_num_threads(max(1, int(os.environ.get("TORCH_NUM_THREADS", "2"))))
    torch.manual_seed(0)
    torch.use_deterministic_algorithms(True)

    tokenizer = AutoTokenizer.from_pretrained(MODEL_DIR, local_files_only=True)
    model = AutoModel.from_pretrained(
        MODEL_DIR,
        local_files_only=True,
        use_safetensors=True,
        torch_dtype=torch.float32,
    )
    model.to(DEVICE)
    model.float()
    model.eval()

    hidden_size = int(getattr(model.config, "hidden_size", 0))
    if hidden_size != NATIVE_DIMENSION:
        raise RuntimeError(
            f"Model hidden size mismatch: configured {NATIVE_DIMENSION}, loaded {hidden_size}."
        )

    yield

    model = None
    tokenizer = None


app = FastAPI(
    title="Smart-Thesis Local Embedding Sidecar",
    version="1.0.0",
    lifespan=lifespan,
    docs_url=None,
    redoc_url=None,
)


@app.get("/health")
def health() -> dict:
    ready = tokenizer is not None and model is not None
    if not ready:
        raise HTTPException(status_code=503, detail="Model is not ready.")

    return {
        "status": "READY",
        "provider": PROVIDER_ID,
        "model": MODEL_ID,
        "model_revision": MODEL_REVISION,
        "dimension": NATIVE_DIMENSION,
        "evidence_class": EVIDENCE_CLASS,
        "pooling": POOLING,
        "normalized": NORMALIZED,
        "max_tokens": MAX_TOKENS,
        "runtime_device": DEVICE,
        "runtime_dtype": DTYPE,
        "offline_inference": True,
        "manifest_sha256": model_manifest.get("manifest_sha256"),
        "weights_sha256": model_manifest.get("files", {})
        .get("model.safetensors", {})
        .get("sha256"),
    }


@app.post("/embed")
def embed(request: EmbedRequest) -> dict:
    if tokenizer is None or model is None:
        raise HTTPException(status_code=503, detail="Model is not ready.")
    if request.model != MODEL_ID:
        raise HTTPException(status_code=422, detail="Requested model does not match loaded model.")
    if request.model_revision != MODEL_REVISION:
        raise HTTPException(status_code=422, detail="Requested revision does not match loaded revision.")
    if request.dimension != NATIVE_DIMENSION:
        raise HTTPException(status_code=422, detail="Requested dimension does not match model dimension.")

    prepared_text = prepare_text(request.text, request.input_type)
    original_token_count = len(tokenizer.encode(prepared_text, add_special_tokens=True))
    encoded = tokenizer(
        prepared_text,
        padding=True,
        truncation=True,
        max_length=MAX_TOKENS,
        return_tensors="pt",
    )
    encoded = {key: value.to(DEVICE) for key, value in encoded.items()}

    started = time.perf_counter()
    with inference_lock, torch.inference_mode():
        output = model(**encoded)
        embedding = mean_pool(output.last_hidden_state, encoded["attention_mask"])
        embedding = functional.normalize(embedding, p=2, dim=1)
    inference_ms = (time.perf_counter() - started) * 1000.0

    vector = embedding[0].detach().cpu().float().tolist()
    if len(vector) != NATIVE_DIMENSION or not all(math.isfinite(value) for value in vector):
        raise HTTPException(status_code=500, detail="Model returned an invalid vector.")
    norm = math.sqrt(sum(value * value for value in vector))
    if norm <= NORMALIZATION_TOLERANCE or abs(norm - 1.0) > NORMALIZATION_TOLERANCE:
        raise HTTPException(status_code=500, detail="Model returned a non-unit vector.")

    return {
        "provider": PROVIDER_ID,
        "model": MODEL_ID,
        "model_revision": MODEL_REVISION,
        "dimension": NATIVE_DIMENSION,
        "evidence_class": EVIDENCE_CLASS,
        "fallback_mode": "NONE",
        "pooling": POOLING,
        "normalized": NORMALIZED,
        "max_tokens": MAX_TOKENS,
        "runtime_device": DEVICE,
        "runtime_dtype": DTYPE,
        "offline_inference": True,
        "input_type": request.input_type,
        "token_count": int(encoded["attention_mask"].sum().item()),
        "original_token_count": original_token_count,
        "truncated": original_token_count > MAX_TOKENS,
        "inference_ms": round(inference_ms, 3),
        "manifest_sha256": model_manifest.get("manifest_sha256"),
        "weights_sha256": model_manifest.get("files", {})
        .get("model.safetensors", {})
        .get("sha256"),
        "vector": vector,
    }
