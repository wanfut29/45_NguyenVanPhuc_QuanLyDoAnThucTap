import importlib.util
import json
import sys
import tempfile
import types
import unittest
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from inventory_safety import TESTPACK_DATABASE, authorize_inventory_database, validate_database_target

def config(**overrides):
    value = {"db": TESTPACK_DATABASE, "engine_id": "fb995e20-f222-4f15-84da-a6cd6c30080a",
             "mysql": "st-testpack-mysql01", "php": "st-testpack-php01", "network": "st-testpack01-internal"}
    value.update(overrides)
    return value

class InventorySafetyTests(unittest.TestCase):
    def test_exact_sandbox_requires_guard_confirmation(self):
        called = []
        self.assertEqual(TESTPACK_DATABASE, authorize_inventory_database(config(), TESTPACK_DATABASE, lambda db: called.append(db)))
        self.assertEqual([TESTPACK_DATABASE], called)

    def test_operational_database_configuration_is_rejected(self):
        with self.assertRaisesRegex(RuntimeError, "IDENTITY_MISMATCH"):
            validate_database_target(config(db="smart_thesis"), "smart_thesis")

    def test_operational_request_is_rejected_before_guard(self):
        called = []
        with self.assertRaisesRegex(RuntimeError, "NOT_CANONICAL_SANDBOX"):
            authorize_inventory_database(config(), "smart_thesis", lambda db: called.append(db))
        self.assertEqual([], called)

    def test_missing_database_config_fails_closed(self):
        value = config()
        del value["db"]
        with self.assertRaises(RuntimeError):
            authorize_inventory_database(value, TESTPACK_DATABASE, lambda _: None)

    def test_conflicting_database_alias_fails_closed(self):
        with self.assertRaisesRegex(RuntimeError, "AMBIGUOUS"):
            validate_database_target(config(database="smart_thesis"), TESTPACK_DATABASE)

    def test_fixture_alias_is_not_inventory_target(self):
        with self.assertRaisesRegex(RuntimeError, "NOT_CANONICAL_SANDBOX"):
            authorize_inventory_database(config(), TESTPACK_DATABASE + "_integration", lambda _: None)

    def test_sandbox_guard_failure_propagates(self):
        def reject(_):
            raise RuntimeError("ISOLATED_NETWORK_REQUIRED")
        with self.assertRaisesRegex(RuntimeError, "ISOLATED_NETWORK_REQUIRED"):
            authorize_inventory_database(config(), TESTPACK_DATABASE, reject)

    def test_unverified_runtime_identity_fails_closed(self):
        with self.assertRaisesRegex(RuntimeError, "RUNTIME_IDENTITY_MISMATCH"):
            validate_database_target(config(network="bridge"), TESTPACK_DATABASE)

    def test_inventory_has_no_direct_database_or_docker_path(self):
        source = (HERE / "inventory.py").read_text()
        self.assertNotIn("subprocess", source)
        self.assertNotIn("op_sql", source)
        self.assertNotIn("smart_thesis.", source)
        self.assertIn("authorize_inventory_database(CONFIG, DB, guard)", source)
        self.assertIn("mysql(", source)

    def run_inventory_with_fakes(self, database):
        calls = {"guard": [], "mysql": []}
        with tempfile.TemporaryDirectory(prefix="inventory-guard-") as directory:
            root = Path(directory)
            evidence = root / "evidence"
            artifacts = root / "artifacts"
            (root / "src/modules").mkdir(parents=True)
            evidence.mkdir()
            (evidence / "schema-metadata.json").write_text(json.dumps({
                "tables": [{"TABLE_NAME": "users"}],
                "columns": [{"TABLE_NAME": "users", "COLUMN_NAME": "id", "DATA_TYPE": "int",
                             "COLUMN_TYPE": "int", "IS_NULLABLE": "NO", "COLUMN_DEFAULT": None}],
                "indexes": [{"TABLE_NAME": "users", "COLUMN_NAME": "id", "INDEX_NAME": "PRIMARY"}],
                "fks": []
            }))
            (evidence / "runtime-counts.json").write_text(json.dumps({"users": 1}))
            (evidence / "runtime-fks.tsv").write_text("")
            (evidence / "runtime-columns.tsv").write_text("users\tid\n")

            def guard(target):
                calls["guard"].append(target)

            def mysql(sql, target):
                calls["mysql"].append((sql, target))
                return "SANDBOX-0001\tstudent\tactive\t1\tPASSWORD"

            runtime = types.ModuleType("runtime")
            runtime.ROOT = root
            runtime.EVID = evidence
            runtime.ART = artifacts
            runtime.DB = database
            runtime.CONFIG = config(db=database)
            runtime.guard = guard
            runtime.mysql = mysql

            old_runtime = sys.modules.get("runtime")
            sys.modules["runtime"] = runtime
            try:
                path = HERE / "inventory.py"
                spec = importlib.util.spec_from_file_location("inventory_under_test", path)
                module = importlib.util.module_from_spec(spec)
                spec.loader.exec_module(module)
                module.main()
            finally:
                if old_runtime is None:
                    sys.modules.pop("runtime", None)
                else:
                    sys.modules["runtime"] = old_runtime
            outputs_exist = ((artifacts / "accounts/sandbox_account_inventory.csv").is_file(),
                             (evidence / "inventory-summary.json").is_file())
            return calls, outputs_exist

    def test_inventory_execution_uses_only_guarded_sandbox_connection(self):
        calls, outputs_exist = self.run_inventory_with_fakes(TESTPACK_DATABASE)
        self.assertEqual([TESTPACK_DATABASE], calls["guard"])
        self.assertTrue(calls["mysql"])
        self.assertTrue(all(target == TESTPACK_DATABASE for _, target in calls["mysql"]))
        self.assertEqual((True, True), outputs_exist)

    def test_inventory_rejects_operational_database_before_io_or_query(self):
        with self.assertRaisesRegex(RuntimeError, "IDENTITY_MISMATCH"):
            self.run_inventory_with_fakes("smart_thesis")

    def test_setup_verifies_engine_before_creation(self):
        source = (HERE / "setup.py").read_text()
        self.assertLess(source.index("verify_docker_engine()"), source.index("docker','network','create"))
        self.assertLess(source.index("verify_docker_engine()"), source.index("docker','run"))

if __name__ == "__main__":
    unittest.main(verbosity=2)
