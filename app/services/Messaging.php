<?php
/**
 * Messaging: templates, audiences, outbox and in-app notifications.
 * The outbox is the hand-off point to an SMS/WhatsApp gateway (see config 'sms').
 * With driver 'log' nothing leaves the server — messages are visible in Communication → Outbox.
 */
final class Messaging
{
    public static function tpl(string $key, array $vars): string
    {
        $body = (string) val('SELECT body FROM templates WHERE tkey=?', [$key]);
        if ($body === '') $body = '{school}: ' . ($vars['message'] ?? '');
        $vars += ['school' => school('school_short', 'School')];
        return preg_replace_callback('/\{(\w+)\}/', fn($m) => (string) ($vars[$m[1]] ?? $m[0]), $body);
    }

    /** Guardians in an audience: all | class:<id> | level:<id> | pupil:<id> | debtors | staff */
    public static function recipients(string $audience, ?string $ref = null): array
    {
        switch ($audience) {
            case 'staff':
                return rows("SELECT CONCAT(title,' ',first_name,' ',last_name) AS name, phone, email FROM staff WHERE status<>'Left' AND phone IS NOT NULL");
            case 'class':
                return rows("SELECT DISTINCT CONCAT(g.title,' ',g.first_name,' ',g.last_name) AS name, g.phone, g.email FROM guardians g JOIN pupil_guardians pg ON pg.guardian_id=g.id AND pg.is_primary=1 JOIN pupils p ON p.id=pg.pupil_id WHERE p.status='Active' AND p.class_id=?", [(int) $ref]);
            case 'level':
                return rows("SELECT DISTINCT CONCAT(g.title,' ',g.first_name,' ',g.last_name) AS name, g.phone, g.email FROM guardians g JOIN pupil_guardians pg ON pg.guardian_id=g.id AND pg.is_primary=1 JOIN pupils p ON p.id=pg.pupil_id JOIN classes c ON c.id=p.class_id WHERE p.status='Active' AND c.level_id=?", [(int) $ref]);
            case 'pupil':
                $g = primary_guardian((int) $ref);
                return $g ? [['name' => $g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name'], 'phone' => $g['phone'], 'email' => $g['email']]] : [];
            case 'debtors':
                $out = [];
                foreach (rows("SELECT id FROM pupils WHERE status='Active'") as $p) {
                    if (Finance::balance((int) $p['id']) > 0) $out = array_merge($out, self::recipients('pupil', (string) $p['id']));
                }
                return array_values(array_column($out, null, 'phone'));
            default:
                return rows("SELECT DISTINCT CONCAT(g.title,' ',g.first_name,' ',g.last_name) AS name, g.phone, g.email FROM guardians g JOIN pupil_guardians pg ON pg.guardian_id=g.id AND pg.is_primary=1 JOIN pupils p ON p.id=pg.pupil_id WHERE p.status='Active'");
        }
    }

    /** Compose a broadcast. Large SMS/WhatsApp sends need approval (separation of duties). */
    public static function send(array $v): int
    {
        must('com.send');
        $u = current_user();
        if (trim($v['body'] ?? '') === '') throw new DomainError('Write the message first.');
        if (($v['channel'] ?? 'SMS') === 'SMS' && mb_strlen($v['body']) > 459) throw new DomainError('SMS is limited to 3 parts (459 characters).');
        $rec = self::recipients($v['audience'], $v['audience_ref'] ?? null);
        if (!$rec) throw new DomainError('No recipients match this audience.');
        $threshold = (int) school('mass_approval_threshold', 20);
        $needsApproval = count($rec) > $threshold && !can('com.approve');
        $id = insert('messages', [
            'channel' => $v['channel'], 'audience' => $v['audience'], 'audience_ref' => $v['audience_ref'] ?? null, 'subject' => $v['subject'] ?? null,
            'body' => $v['body'], 'category' => $v['category'] ?? 'General', 'recipients' => count($rec),
            'status' => $needsApproval ? 'Awaiting Approval' : 'Sent', 'auto' => !empty($v['auto']) ? 1 : 0, 'created_by' => $u['id'] ?? null,
        ]);
        if ($needsApproval) {
            self::notifyRole('head', 'A message to ' . count($rec) . ' recipients is waiting for your approval.', 'app/communication');
        } else {
            self::dispatch($id);
        }
        audit('create', 'messages', $id, null, ['channel' => $v['channel'], 'audience' => $v['audience'], 'recipients' => count($rec), 'status' => $needsApproval ? 'Awaiting Approval' : 'Sent']);
        return $id;
    }

    public static function approve(int $id, bool $ok): void
    {
        must('com.approve');
        $m = row('SELECT * FROM messages WHERE id=?', [$id]);
        if (!$m || $m['status'] !== 'Awaiting Approval') throw new DomainError('This message is not awaiting approval.');
        if ((int) $m['created_by'] === (int) current_user()['id']) throw new DomainError('You cannot approve a message you wrote.');
        update('messages', ['status' => $ok ? 'Sent' : 'Rejected', 'approved_by' => current_user()['id']], 'id=?', [$id]);
        if ($ok) self::dispatch($id);
        audit($ok ? 'approve' : 'reject', 'messages', $id);
    }

    private static function dispatch(int $id): void
    {
        $m = row('SELECT * FROM messages WHERE id=?', [$id]);
        foreach (self::recipients($m['audience'], $m['audience_ref']) as $r) {
            $to = $m['channel'] === 'Email' ? $r['email'] : $r['phone'];
            if (!$to) continue;
            self::queue($m['channel'], $to, $r['name'], $m['body'], $id);
        }
    }

    /** Queue a single message (idempotent when a dedupe key is given). */
    public static function queue(string $channel, ?string $to, ?string $name, string $body, ?int $messageId = null, ?string $dedupe = null): void
    {
        if (!$to) return;
        // SMS: keep to the GSM-7 alphabet — "₵" or a non-breaking space would force UCS-2 (70 chars/part, ~2× cost)
        if ($channel === 'SMS') $body = str_replace(["GH₵\u{00A0}", 'GH₵ ', 'GH₵', "\u{00A0}", '’', '‘', '“', '”', '—', '–', ' · ', '·', '…', '₵'], ['GHS ', 'GHS ', 'GHS ', ' ', "'", "'", '"', '"', '-', '-', ' - ', '-', '...', 'GHS'], $body);
        try {
            $oid = insert('outbox', ['message_id' => $messageId, 'channel' => $channel, 'recipient' => $to, 'name' => $name, 'body' => $body, 'dedupe_key' => $dedupe]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return; throw $e;
        }
        SmsGateway::deliver($oid);
    }

    /** One SMS to a pupil's primary guardian (attendance alerts, receipts, decisions). */
    public static function toGuardian(int $pupilId, string $tplKey, array $vars, ?string $dedupe = null): void
    {
        $g = primary_guardian($pupilId);
        if (!$g || !phone_ok($g['phone'])) return;
        self::queue('SMS', $g['phone'], $g['title'] . ' ' . $g['last_name'], self::tpl($tplKey, $vars), null, $dedupe);
    }

    public static function notifyRole(string $role, string $text, ?string $link = null): void
    {
        insert('notifications', ['role' => $role, 'text' => $text, 'link' => $link]);
    }
    public static function notifyUser(int $userId, string $text, ?string $link = null): void
    {
        insert('notifications', ['user_id' => $userId, 'text' => $text, 'link' => $link]);
    }
    public static function forUser(array $u, int $limit = 30): array
    {
        return rows('SELECT * FROM notifications WHERE user_id=? OR role=? ORDER BY created_at DESC, id DESC LIMIT ' . $limit, [$u['id'], $u['role']]);
    }
    public static function unread(array $u): int
    {
        return (int) val('SELECT COUNT(*) FROM notifications WHERE is_read=0 AND (user_id=? OR role=?)', [$u['id'], $u['role']]);
    }
}

/** SMS gateway adapter. 'log' keeps messages in the outbox (marked Sent) without contacting any provider. */
final class SmsGateway
{
    public static function deliver(int $outboxId): void
    {
        $driver = cfg('sms.driver', 'log');
        if ($driver === 'log') { q("UPDATE outbox SET status='Sent', sent_at=NOW() WHERE id=?", [$outboxId]); return; }
        $o = row('SELECT * FROM outbox WHERE id=?', [$outboxId]);
        if (!$o || $o['channel'] !== 'SMS') return;
        $to = '233' . substr(norm_phone($o['recipient']), 1);
        $ok = false;
        try {
            if ($driver === 'arkesel') {
                $ok = self::post('https://sms.arkesel.com/api/v2/sms/send', ['sender' => cfg('sms.sender_id'), 'message' => $o['body'], 'recipients' => [$to]], ['api-key: ' . cfg('sms.api_key')]);
            } elseif ($driver === 'hubtel') {
                $qs = http_build_query(['clientid' => cfg('sms.client_id'), 'clientsecret' => cfg('sms.client_secret'), 'from' => cfg('sms.sender_id'), 'to' => $to, 'content' => $o['body']]);
                $ok = self::post('https://smsc.hubtel.com/v1/messages/send?' . $qs, null, []);
            }
        } catch (Throwable $e) { error_log('SMS: ' . $e->getMessage()); }
        q('UPDATE outbox SET status=?, sent_at=IF(?, NOW(), NULL) WHERE id=?', [$ok ? 'Sent' : 'Failed', $ok ? 1 : 0, $outboxId]);
    }

    private static function post(string $url, ?array $json, array $headers): bool
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers)]);
        if ($json !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json)); }
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code >= 200 && $code < 300;
    }
}

function set_setting(string $k, $v): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, is_array($v) ? json_encode($v) : (string) $v]);
}
