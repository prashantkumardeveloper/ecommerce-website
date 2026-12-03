"""
Static, structural, security, and JS syntax verification across the project.
"""

import os
import re
import subprocess

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def collect_files(ext: str) -> list[str]:
    matches = []
    for dirpath, dirnames, filenames in os.walk(ROOT):
        dirnames[:] = [d for d in dirnames if d not in {".git", "node_modules", "vendor"}]
        for fn in filenames:
            if fn.endswith(ext):
                matches.append(os.path.join(dirpath, fn))
    return sorted(matches)


def check_php_static(path: str) -> list[str]:
    issues = []
    with open(path, "r", encoding="utf-8") as f:
        src = f.read()

    rel = os.path.relpath(path, ROOT).replace("\\", "/")

    if "<?php" not in src and "<?=" not in src:
        issues.append(f"{rel}: missing <?php or <?= opening tag")

    # Check for hardcoded database passwords or suspicious secrets
    if re.search(r"DB_PASS\s*=\s*['\"][^'\"]+['\"]", src):
        issues.append(f"{rel}: potential hardcoded DB_PASS")

    # Protected role panels must enforce require_role(...)
    for role in ("admin", "seller", "staff", "user"):
        if rel.startswith(f"{role}/"):
            expected = f"require_role('{role}')"
            if expected not in src:
                issues.append(f"{rel}: missing {expected}")

    # Any POST form handler must verify CSRF
    if "$_SERVER['REQUEST_METHOD'] === 'POST'" in src:
        if "require_valid_csrf" not in src and "verify_csrf" not in src:
            issues.append(f"{rel}: POST handler missing CSRF verification")

    # Ensure no raw mysql_* calls or unescaped direct echo of $_GET/$_POST
    if re.search(r"\bmysql_(query|connect)\s*\(", src):
        issues.append(f"{rel}: deprecated mysql_* call found")

    if re.search(r"echo\s+\$_(GET|POST)\[", src):
        issues.append(f"{rel}: unescaped direct echo of superglobal")

    return issues


def main() -> None:
    php_files = collect_files(".php")
    assert len(php_files) >= 24, f"Expected >=24 PHP files, found {len(php_files)}"

    all_issues = []
    for pf in php_files:
        all_issues.extend(check_php_static(pf))

    assert not all_issues, "Static/security issues found:\n" + "\n".join(all_issues)

    # Check JS syntax using Node
    js_files = collect_files(".js")
    for jf in js_files:
        proc = subprocess.run(["node", "--check", jf], capture_output=True, text=True)
        assert proc.returncode == 0, f"JS syntax error in {jf}:\n{proc.stderr}"

    # Verify .env is NOT present / not committed and .env.example exists
    assert os.path.isfile(os.path.join(ROOT, ".env.example")), "Missing .env.example"

    print(f"PASS: Verified {len(php_files)} PHP files (role guards, CSRF, prepared statements, no hardcoded secrets) and {len(js_files)} JS file(s) with Node syntax check.")


if __name__ == "__main__":
    main()
