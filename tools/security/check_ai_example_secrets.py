#!/usr/bin/env python3
"""Offline AI credential-example guard; prints locations, never values.

Checks selected committed example files, not runtime secrets or all Git history.
A passing check is not a universal secret-scan or credential-validity claim.
"""
import argparse
import re
import sys
from pathlib import Path

SAFE_VALUES = {"", "your_key_here", "your_api_key_here", "example", "test-key",
               "dummy-token", "example-only-not-real", "test-only-placeholder"}
SAFE_KEY_PLACEHOLDER = re.compile(r"your_(?:(?:gemini|google|openai|anthropic)_)?(?:api_)?key(?:_here)?", re.I)
AI_CREDENTIAL = re.compile(
    r"^(?:GEMINI|GOOGLE|OPENAI|ANTHROPIC|AI)_"
    r"(?:API_KEY|TOKEN|ACCESS_TOKEN|SECRET_KEY|CLIENT_SECRET|REFRESH_TOKEN)$")
ASSIGNMENT = re.compile(r"^[ \t]*(?:export[ \t]+)?([A-Z][A-Z0-9_]*)[ \t]*=[ \t]*(.*)$")


def findings(text):
    result = []
    for number, line in enumerate(text.splitlines(), 1):
        match = ASSIGNMENT.fullmatch(line)
        if not match or not AI_CREDENTIAL.fullmatch(match.group(1)):
            continue
        # Match the current project loader: remove comments, then paired quotes.
        value = match.group(2).split("#", 1)[0].strip()
        if len(value) >= 2 and value[0] == value[-1] and value[0] in ("'", '"'):
            value = value[1:-1]
        if value not in SAFE_VALUES and not SAFE_KEY_PLACEHOLDER.fullmatch(value):
            result.append({"line": number, "variable": match.group(1),
                           "classification": "POTENTIAL_SECRET"})
    return result


def self_test():
    cases = [
        ("empty followed by endpoint", "GEMINI_API_KEY=\nGEMINI_BASE_URL=http://example.invalid\n", 0),
        ("empty followed by model", "GEMINI_API_KEY=\nGEMINI_MODEL=example-model\n", 0),
        ("CRLF", "GEMINI_API_KEY=\r\nAI_PROVIDER=mock\r\n", 0),
        ("empty quotes", 'GEMINI_API_KEY=""\n', 0),
        ("empty single quotes", "GEMINI_API_KEY=''\n", 0),
        ("inline comment", "GEMINI_API_KEY= # safe empty example\n", 0),
        ("documented placeholder", "GEMINI_API_KEY=your_key_here\n", 0),
        ("existing provider placeholder", "GEMINI_API_KEY=your_gemini_api_key\n", 0),
        ("test literal", "OPENAI_API_KEY=test-key\n", 0),
        ("dummy literal", "ANTHROPIC_API_KEY=dummy-token\n", 0),
        ("example literal", "AI_API_KEY=example-only-not-real\n", 0),
        ("OAuth empty", "GOOGLE_CLIENT_SECRET=\nGOOGLE_REFRESH_TOKEN=\n", 0),
        ("export placeholder", "export GEMINI_API_KEY=your_api_key_here\n", 0),
        ("noncredential variable", "GEMINI_MODEL=example-model\n", 0),
        ("unknown literal", "GOOGLE_API_KEY=unapproved-config-value\n", 1),
        ("quoted unknown literal", 'GEMINI_API_KEY="unapproved-config-value"\n', 1),
        ("duplicate cannot hide failure", "GEMINI_API_KEY=unapproved-config-value\nGEMINI_API_KEY=\n", 1),
        ("unsafe line after empty", "GEMINI_API_KEY=\nOPENAI_API_KEY=unapproved-config-value\n", 1),
        ("spaces", "  AI_API_KEY = unapproved-config-value\n", 1),
    ]
    failed = 0
    for name, text, expected in cases:
        ok = len(findings(text)) == expected
        failed += not ok
        print(("PASS" if ok else "FAIL") + " " + name)
    print(f"GUARD_SELF_TEST passed={len(cases)-failed} total={len(cases)} failed={failed}")
    return int(failed > 0)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--root", type=Path, default=Path(__file__).resolve().parents[2])
    parser.add_argument("--self-test", action="store_true")
    args = parser.parse_args()
    if args.self_test:
        return self_test()
    root = args.root.resolve()
    failures = 0
    for relative in (".env.example", ".env.test.example"):
        path = root / relative
        if not path.is_file():
            print(f"FAIL {relative}: missing expected example")
            failures += 1
            continue
        try:
            issues = findings(path.read_text(encoding="utf-8"))
        except (OSError, UnicodeError):
            print(f"FAIL {relative}: example is unreadable")
            failures += 1
            continue
        for issue in issues:
            print(f"FAIL {relative}:{issue['line']} {issue['variable']} POTENTIAL_SECRET")
        failures += len(issues)
    print(f"AI_EXAMPLE_SECRET_GUARD findings={failures}")
    return int(failures > 0)


if __name__ == "__main__":
    sys.exit(main())
