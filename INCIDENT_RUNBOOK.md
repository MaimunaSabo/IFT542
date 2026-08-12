# CampusEnroll incident response runbook

## 1. Preparation
- Owners: app maintainer + course tutor.
- Assets: this PHP app, MySQL `campus_enroll`, Apache/PHP host.
- Contacts: local admin only; no production customer data in this isolated build.
- Ready items: DB backups, this repo, `security_logs` + `login_attempts`, least-privilege DB user.
- Do not keep default passwords, debug output, or reusable secrets in the tree.

## 2. Identification
- Watch `security_logs` for `login_failed`, `login_locked`, `login_rate_limited`,
  `authz_denied`, `validation_rejected`, `csrf_rejected`, `ssrf_blocked`.
- Correlate by time + IP + actor email (no passwords, tokens or bios in logs).
- Signs: lockouts, enrolment of unknown course IDs, preview of non-allowlisted hosts.

## 3. Containment
- Disable the affected account: `UPDATE users SET locked_until = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE email = ?`
- Rotate `APP_KEY` and the DB password; recycle PHP sessions (`session_regenerate` / destroy store).
- If SSRF or file write is suspected, take the host off the network and keep disk for review.
- Do not probe live third-party systems.

## 4. Eradication
- Confirm all queries use bound parameters (no string-built SQL).
- Confirm password column contains only Argon2id/bcrypt hashes.
- Confirm CSRF on every state-changing form and CSP/headers still active.
- Remove any unauthorised admin row or unexpected enrolment.
- Patch dependencies (`composer`, PHP, MySQL) and re-run `php tests/test_security.php`.

## 5. Recovery
- Restore from a known-good backup if integrity is uncertain.
- Unlock accounts only after password reset with a new hash.
- Monitor logs for one full teaching day before declaring service normal.
- Re-enable admin MFA before privileged use.

## 6. Lessons learned
- Record timeline, root cause, and what the logs did/did not show.
- File a short note: control that failed, test that would have caught it, owner, due date.
- Lawful conduct: only this isolated classroom app; no unauthorised access,
  no payloads against external databases, no personal data beyond demo accounts.
- Report findings through the course process, not public exploit write-ups.