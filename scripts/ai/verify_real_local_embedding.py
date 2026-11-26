#!/usr/bin/env python3
from __future__ import annotations

import argparse
import json
import math
import platform
import statistics
import sys
import time
import urllib.error
import urllib.request
from datetime import datetime, timezone
from pathlib import Path
from typing import Any


MODEL_ID = "intfloat/multilingual-e5-small"
MODEL_REVISION = "fd1525a9fd15316a2d503bf26ab031a61d056e98"
DIMENSION = 384
EXPECTED_MANIFEST_SHA256 = "f42861d50ad2ebd9923532e941e9498dd1b8b1d3510db4f6fef2219dbaa60b72"
EXPECTED_WEIGHTS_SHA256 = "1a55775f53449dac10a2bcbc312469fac40b96d53198c407081a831f81c98477"


def http_json(endpoint: str, path: str, payload: dict[str, Any] | None = None) -> tuple[int, dict[str, Any], float]:
    data = None if payload is None else json.dumps(payload).encode("utf-8")
    request = urllib.request.Request(
        endpoint.rstrip("/") + path,
        data=data,
        method="GET" if payload is None else "POST",
        headers={"Content-Type": "application/json"},
    )
    started = time.perf_counter()
    try:
        with urllib.request.urlopen(request, timeout=30) as response:
            body = response.read().decode("utf-8")
            return response.status, json.loads(body), (time.perf_counter() - started) * 1000.0
    except urllib.error.HTTPError as error:
        body = error.read().decode("utf-8")
        parsed = json.loads(body) if body else {}
        return error.code, parsed, (time.perf_counter() - started) * 1000.0


def embed_payload(text: str, input_type: str = "query", dimension: int = DIMENSION) -> dict[str, Any]:
    return {
        "text": text,
        "dimension": dimension,
        "model": MODEL_ID,
        "model_revision": MODEL_REVISION,
        "input_type": input_type,
    }


def cosine(left: list[float], right: list[float]) -> float:
    dot = sum(a * b for a, b in zip(left, right, strict=True))
    norm_left = math.sqrt(sum(value * value for value in left))
    norm_right = math.sqrt(sum(value * value for value in right))
    return dot / (norm_left * norm_right)


def percentile(values: list[float], percentile_value: float) -> float:
    ordered = sorted(values)
    index = max(0, min(len(ordered) - 1, math.ceil(percentile_value * len(ordered)) - 1))
    return ordered[index]


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--endpoint", default="http://127.0.0.1:8000")
    parser.add_argument("--output", required=True)
    args = parser.parse_args()

    tests: list[dict[str, Any]] = []
    request_latencies_ms: list[float] = []
    inference_latencies_ms: list[float] = []

    def record(test_id: str, name: str, passed: bool, detail: dict[str, Any]) -> None:
        tests.append({"id": test_id, "name": name, "passed": passed, "detail": detail})
        print(f"[{'PASS' if passed else 'FAIL'}] {test_id} {name}: {json.dumps(detail, ensure_ascii=False)}")

    try:
        health_status, health, health_latency = http_json(args.endpoint, "/health")
        request_latencies_ms.append(health_latency)
        e1 = (
            health_status == 200
            and health.get("status") == "READY"
            and health.get("provider") == "local_embedding_sidecar"
            and health.get("model") == MODEL_ID
            and health.get("model_revision") == MODEL_REVISION
            and health.get("dimension") == DIMENSION
            and health.get("evidence_class") == "REAL_LOCAL_MODEL"
            and health.get("pooling") == "mean"
            and health.get("normalized") is True
            and health.get("max_tokens") == 512
            and health.get("runtime_device") == "cpu"
            and health.get("runtime_dtype") == "float32"
            and health.get("offline_inference") is True
            and health.get("manifest_sha256") == EXPECTED_MANIFEST_SHA256
            and health.get("weights_sha256") == EXPECTED_WEIGHTS_SHA256
        )
        record("E1", "real pinned model health and provenance", e1, {
            "http_status": health_status,
            "model": health.get("model"),
            "revision": health.get("model_revision"),
            "manifest_sha256": health.get("manifest_sha256"),
            "weights_sha256": health.get("weights_sha256"),
        })

        query_text = "Tìm đề tài xử lý ngôn ngữ tự nhiên cho văn bản tiếng Việt"
        status_one, first, elapsed_one = http_json(args.endpoint, "/embed", embed_payload(query_text))
        status_two, repeated, elapsed_two = http_json(args.endpoint, "/embed", embed_payload(query_text))
        status_other, other, elapsed_other = http_json(
            args.endpoint,
            "/embed",
            embed_payload("Phân tích chuỗi cung ứng nông sản bằng hệ thống thông tin địa lý"),
        )
        request_latencies_ms.extend([elapsed_one, elapsed_two, elapsed_other])
        for response in (first, repeated, other):
            if isinstance(response.get("inference_ms"), (int, float)):
                inference_latencies_ms.append(float(response["inference_ms"]))

        vector = first.get("vector", [])
        finite = len(vector) == DIMENSION and all(isinstance(value, (int, float)) and math.isfinite(value) for value in vector)
        response_provenance = (
            first.get("manifest_sha256") == EXPECTED_MANIFEST_SHA256
            and first.get("weights_sha256") == EXPECTED_WEIGHTS_SHA256
        )
        record("E2", "finite 384-dimensional Vietnamese query embedding", status_one == 200 and finite and response_provenance, {
            "http_status": status_one,
            "dimension": len(vector),
            "all_finite": finite,
            "manifest_sha256": first.get("manifest_sha256"),
            "weights_sha256": first.get("weights_sha256"),
        })

        norm = math.sqrt(sum(float(value) * float(value) for value in vector)) if finite else float("nan")
        record("E3", "L2 normalized output", finite and abs(norm - 1.0) < 1e-5, {"l2_norm": norm})

        repeated_vector = repeated.get("vector", [])
        max_delta = max((abs(a - b) for a, b in zip(vector, repeated_vector, strict=True)), default=float("inf")) if len(repeated_vector) == len(vector) else float("inf")
        record("E4", "deterministic repeat inference", status_two == 200 and max_delta <= 1e-7, {"max_abs_delta": max_delta})

        other_vector = other.get("vector", [])
        different_cosine = cosine(vector, other_vector) if len(other_vector) == DIMENSION and finite else 1.0
        record("E5", "non-collapsed distinct Vietnamese inputs", status_other == 200 and different_cosine < 0.999, {
            "cosine_similarity": different_cosine,
        })

        passage_status, passage, passage_elapsed = http_json(
            args.endpoint,
            "/embed",
            embed_payload(query_text, input_type="passage"),
        )
        request_latencies_ms.append(passage_elapsed)
        if isinstance(passage.get("inference_ms"), (int, float)):
            inference_latencies_ms.append(float(passage["inference_ms"]))
        passage_vector = passage.get("vector", [])
        prefix_delta = max((abs(a - b) for a, b in zip(vector, passage_vector, strict=True)), default=0.0) if len(passage_vector) == DIMENSION else 0.0
        record("E6", "query and passage prefix contract", passage_status == 200 and passage.get("input_type") == "passage" and prefix_delta > 1e-7, {
            "query_input_type": first.get("input_type"),
            "passage_input_type": passage.get("input_type"),
            "max_abs_delta": prefix_delta,
        })

        empty_status, _, empty_elapsed = http_json(args.endpoint, "/embed", embed_payload("   "))
        request_latencies_ms.append(empty_elapsed)
        record("E7", "empty input rejected", empty_status == 422, {"http_status": empty_status})

        long_text = "nghiên cứu trí tuệ nhân tạo tiếng Việt " * 900
        long_status, long_response, long_elapsed = http_json(args.endpoint, "/embed", embed_payload(long_text))
        request_latencies_ms.append(long_elapsed)
        if isinstance(long_response.get("inference_ms"), (int, float)):
            inference_latencies_ms.append(float(long_response["inference_ms"]))
        record("E8", "overlength input truncates at 512 tokens", (
            long_status == 200
            and long_response.get("truncated") is True
            and long_response.get("token_count") == 512
            and int(long_response.get("original_token_count", 0)) > 512
        ), {
            "http_status": long_status,
            "token_count": long_response.get("token_count"),
            "original_token_count": long_response.get("original_token_count"),
            "truncated": long_response.get("truncated"),
        })

        wrong_dimension_status, _, wrong_dimension_elapsed = http_json(
            args.endpoint,
            "/embed",
            embed_payload(query_text, dimension=768),
        )
        request_latencies_ms.append(wrong_dimension_elapsed)
        record("E9", "dimension mismatch rejected", wrong_dimension_status == 422, {"http_status": wrong_dimension_status})

        wrong_model = embed_payload(query_text)
        wrong_model["model"] = "untrusted/model"
        wrong_model_status, _, wrong_model_elapsed = http_json(args.endpoint, "/embed", wrong_model)
        wrong_revision = embed_payload(query_text)
        wrong_revision["model_revision"] = "0" * 40
        wrong_revision_status, _, wrong_revision_elapsed = http_json(args.endpoint, "/embed", wrong_revision)
        request_latencies_ms.extend([wrong_model_elapsed, wrong_revision_elapsed])
        record("E10", "model and revision mismatches rejected", wrong_model_status == 422 and wrong_revision_status == 422, {
            "wrong_model_http_status": wrong_model_status,
            "wrong_revision_http_status": wrong_revision_status,
        })
    except Exception as error:  # Evidence must still be written on harness failure.
        record("HARNESS", "unexpected harness exception", False, {"error": f"{type(error).__name__}: {error}"})
        health = {}

    passed = sum(1 for test in tests if test["passed"])
    failed = len(tests) - passed
    evidence = {
        "schema_version": "AI-EMB-01-EVIDENCE-V1",
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "evidence_class": "MEASURED",
        "provider_execution": "REAL_LOCAL_MODEL",
        "remote_inference": False,
        "endpoint": args.endpoint,
        "model": {
            "id": MODEL_ID,
            "revision": MODEL_REVISION,
            "dimension": DIMENSION,
            "pooling": "mean",
            "normalized": True,
            "max_tokens": 512,
            "device": "cpu",
            "dtype": "float32",
            "manifest_sha256": health.get("manifest_sha256"),
            "weights_sha256": health.get("weights_sha256"),
        },
        "environment": {
            "platform": platform.platform(),
            "python": platform.python_version(),
        },
        "tests": tests,
        "summary": {"total": len(tests), "passed": passed, "failed": failed},
        "latency_ms": {
            "client_samples": len(request_latencies_ms),
            "client_min": min(request_latencies_ms) if request_latencies_ms else None,
            "client_median": statistics.median(request_latencies_ms) if request_latencies_ms else None,
            "client_p95": percentile(request_latencies_ms, 0.95) if request_latencies_ms else None,
            "client_max": max(request_latencies_ms) if request_latencies_ms else None,
            "inference_samples": len(inference_latencies_ms),
            "inference_min": min(inference_latencies_ms) if inference_latencies_ms else None,
            "inference_median": statistics.median(inference_latencies_ms) if inference_latencies_ms else None,
            "inference_p95": percentile(inference_latencies_ms, 0.95) if inference_latencies_ms else None,
            "inference_max": max(inference_latencies_ms) if inference_latencies_ms else None,
        },
    }

    output_path = Path(args.output)
    output_path.parent.mkdir(parents=True, exist_ok=True)
    output_path.write_text(json.dumps(evidence, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"AI_EMB_01_RESULTS: {passed} PASSED, {failed} FAILED")
    print(f"EVIDENCE_PATH: {output_path}")
    return 0 if failed == 0 and len(tests) == 10 else 1


if __name__ == "__main__":
    sys.exit(main())
