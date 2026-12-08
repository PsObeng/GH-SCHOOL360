<?php
/**
 * Demo notifications for the finance desk, built from the finance records already in the database.
 * The seed writes closings, expenses and verifications straight into their tables, so the alerts the
 * services would have raised at the time never existed; this raises them with the dates they would have had.
 * Safe to run more than once — an alert that is already there is not added again.
 *   Included by seed.php, or run on its own:  php database/seed_notifications.php
 */
if (!function_exists('db')) {
    if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
    require dirname(__DIR__) . '/app/bootstrap.php';
    $standalone = true;
}

(function (): void {
    $bur = (int) val("SELECT id FROM users WHERE username='bursar'");
    if (!$bur) return;
    $acc = row("SELECT id, name FROM users WHERE username='accountant'");
    $accName = $acc['name'] ?? 'the accountant';
    $burName = (string) val('SELECT name FROM users WHERE id=?', [$bur]);
    $recent = date('Y-m-d H:i:s', strtotime('-2 days'));  // older alerts arrive already read
    $added = 0;
    $add = function (?int $uid, ?string $role, string $text, ?string $link, string $when) use ($recent, &$added): void {
        if (val('SELECT 1 FROM notifications WHERE text=? AND user_id <=> ? AND role <=> ?', [$text, $uid, $role])) return;
        insert('notifications', ['user_id' => $uid, 'role' => $role, 'text' => mb_substr($text, 0, 255), 'link' => $link, 'is_read' => $when < $recent ? 1 : 0, 'created_at' => $when]);
        $added++;
    };

    // till closings: the accountant is told when one is submitted, the cashier when it is approved
    foreach (rows('SELECT * FROM closings WHERE cashier_id=? ORDER BY cdate', [$bur]) as $c) {
        $add(null, 'accountant', 'Cashier closing for ' . fdate($c['cdate']) . ' submitted by ' . $burName . '.', 'app/finance?tab=closing', $c['cdate'] . ' 17:05:00');
        if ($c['status'] === 'Approved')
            $add($bur, null, 'Your till closing for ' . fdate($c['cdate']) . ' was approved by ' . $accName . ((int) $c['variance_p'] !== 0 ? ' (variance ' . ghs($c['variance_p']) . ').' : '.'), 'app/finance?tab=closing', $c['approved_at'] ?: $c['cdate'] . ' 17:30:00');
    }
    // expense vouchers the bursar raised
    foreach (rows('SELECT * FROM expenses WHERE recorded_by=? ORDER BY edate', [$bur]) as $x) {
        if ($x['status'] === 'Pending')
            $add(null, 'accountant', 'Expense voucher of ' . ghs($x['amount_p']) . ' (' . $x['category'] . ') from ' . $burName . ' is awaiting approval.', 'app/finance?tab=expenses', $x['edate'] . ' 10:15:00');
        else
            $add($bur, null, 'Expense voucher ' . ($x['reference'] ? $x['reference'] . ' ' : '') . '(' . ghs($x['amount_p']) . ', ' . $x['description'] . ') was ' . strtolower($x['status']) . ' by ' . $accName . '.', 'app/finance?tab=expenses', $x['edate'] . ' 16:20:00');
    }
    // MoMo / bank receipts: the latest ones verified, and the latest still waiting
    foreach (rows("SELECT * FROM payments WHERE recorded_by=? AND status='Manually Verified' AND verified_at IS NOT NULL ORDER BY verified_at DESC, id DESC LIMIT 6", [$bur]) as $p)
        $add($bur, null, 'Receipt ' . $p['receipt_no'] . ' (' . ghs($p['amount_p']) . ') was verified by ' . $accName . '.', 'app/finance?tab=payments', $p['verified_at']);
    foreach (rows("SELECT py.*, pu.first_name, pu.last_name FROM payments py JOIN pupils pu ON pu.id=py.pupil_id WHERE py.recorded_by=? AND py.status='Pending' AND py.channel='Office' ORDER BY py.created_at DESC, py.id DESC LIMIT 6", [$bur]) as $p)
        $add(null, 'accountant', 'Receipt ' . $p['receipt_no'] . ' (' . ghs($p['amount_p']) . ' by ' . $p['method'] . ') for ' . $p['first_name'] . ' ' . $p['last_name'] . ' is awaiting verification.', 'app/finance?tab=payments', $p['created_at']);
    // scholarship requests waiting for the head
    foreach (rows("SELECT * FROM scholarships WHERE status='Pending'") as $s)
        $add(null, 'head', 'Scholarship/discount request awaiting approval.', 'app/finance?tab=scholarships', $s['created_at']);
    // stores running low (the bursar keeps the inventory)
    foreach (rows('SELECT * FROM stock_items ORDER BY name') as $it) {
        $st = Inventory::status($it);
        if ($st !== 'In Stock') $add(null, 'bursar', $it['name'] . ' is ' . strtolower($st) . ' (' . Inventory::qty((int) $it['id']) . ' ' . $it['unit'] . ').', 'app/inventory', date('Y-m-d 08:00:00'));
    }
    if (!empty($GLOBALS['standalone'])) echo $added . " notification(s) added.\n";
})();
