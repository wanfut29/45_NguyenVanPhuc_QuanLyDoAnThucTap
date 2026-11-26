"""Fail-closed allowlist for the DATA_ACCOUNT_TESTPACK disposable MySQL runtime."""
from collections.abc import Callable, Mapping
import re

TESTPACK_DATABASE = "st_cert_smart_thesis_testpack_01"
SANDBOX_DATABASES = frozenset({
    TESTPACK_DATABASE, TESTPACK_DATABASE + "_integration", TESTPACK_DATABASE + "_replay",
    "domain_capability_fixture", "ai_up_sec01_fixture", "st_aux_restore_test",
})
FORBIDDEN_DATABASES = frozenset({"smart_thesis", "mysql", "information_schema", "performance_schema", "sys"})
RUNTIME_IDENTITY = {"mysql": "st-testpack-mysql01", "php": "st-testpack-php01", "network": "st-testpack01-internal"}

def validate_runtime_config(config: Mapping[str, object]) -> None:
    if not isinstance(config, Mapping) or config.get("db") != TESTPACK_DATABASE:
        raise RuntimeError("TESTPACK_DATABASE_IDENTITY_MISMATCH")
    engine_id = config.get("engine_id")
    if not isinstance(engine_id, str) or not re.fullmatch(r"[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}", engine_id):
        raise RuntimeError("TESTPACK_ENGINE_ID_MISSING_OR_INVALID")
    for key, expected in RUNTIME_IDENTITY.items():
        if config.get(key) != expected:
            raise RuntimeError("TESTPACK_RUNTIME_IDENTITY_MISMATCH")
    for alias in ("database", "db_name", "mysql_database", "fallback_database"):
        if alias in config and config[alias] != TESTPACK_DATABASE:
            raise RuntimeError("TESTPACK_DATABASE_CONFIG_AMBIGUOUS")

def validate_database_target(config: Mapping[str, object], database: str) -> None:
    validate_runtime_config(config)
    if not isinstance(database, str) or database in FORBIDDEN_DATABASES:
        raise RuntimeError("TEST_DATABASE_DENIED")
    if database not in SANDBOX_DATABASES:
        raise RuntimeError("TEST_DATABASE_NOT_ALLOWLISTED")

def authorize_inventory_database(config: Mapping[str, object], requested_database: str, sandbox_guard: Callable[[str], object] | None) -> str:
    validate_runtime_config(config)
    if requested_database != TESTPACK_DATABASE:
        raise RuntimeError("INVENTORY_DATABASE_NOT_CANONICAL_SANDBOX")
    if not callable(sandbox_guard):
        raise RuntimeError("SANDBOX_VERIFIER_REQUIRED")
    sandbox_guard(TESTPACK_DATABASE)
    return TESTPACK_DATABASE
