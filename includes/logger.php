<?php
declare(strict_types=1);

function audit_log(string $event, string $actor, string $details = ''): void
{
    $safeActor = mb_substr(preg_replace('/[^\p{L}\p{N}@._+\-]/u', '', $actor) ?? '', 0, 254);
    $safeDetails = mb_substr($details, 0, 400);

    try {
        $stmt = db()->prepare(
            'INSERT INTO security_logs (event_type, actor, details, ip_address)
             VALUES (:event_type, :actor, :details, :ip)'
        );
        $stmt->execute([
            ':event_type' => mb_substr($event, 0, 50),
            ':actor'      => $safeActor !== '' ? $safeActor : 'unknown',
            ':details'    => $safeDetails,
            ':ip'         => client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('audit_log failed');
    }
}