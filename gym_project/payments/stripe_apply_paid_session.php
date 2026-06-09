<?php
/**
 * Applies a paid Checkout Session to transactions + members (idempotent on payment_intent).
 * Used by the Stripe webhook and by member/payment_return.php after redirect.
 */
declare(strict_types=1);

/**
 * @param array<string,mixed> $session Checkout Session object from Stripe
 *
 * @return 'ok'|'duplicate'|'invalid'
 */
function stripe_apply_paid_checkout_session(PDO $pdo, array $session): string
{
    $paymentIntent = $session['payment_intent'] ?? '';
    $paymentIntentId = is_array($paymentIntent)
        ? (string)($paymentIntent['id'] ?? '')
        : (string)$paymentIntent;

    if ($paymentIntentId === '') {
        error_log('stripe_apply: missing payment_intent');

        return 'invalid';
    }

    $metadata = $session['metadata'] ?? [];
    if (!is_array($metadata)) {
        $metadata = [];
    }

    $memberId = (int)($metadata['member_id'] ?? 0);
    $vendorId = (int)($metadata['vendor_id'] ?? 0);
    $planId = (int)($metadata['membership_plan_id'] ?? 0);

    if ($memberId <= 0 || $vendorId <= 0 || $planId <= 0) {
        error_log('stripe_apply: incomplete metadata');

        return 'invalid';
    }

    $amountTotalCents = (int)($session['amount_total'] ?? 0);
    if ($amountTotalCents <= 0) {
        error_log('stripe_apply: invalid amount_total');

        return 'invalid';
    }

    $totalAmountPaid = round($amountTotalCents / 100, 2);
    $adminCommission = round($totalAmountPaid * 0.30, 2);
    $vendorEarnings = round($totalAmountPaid * 0.70, 2);
    $paymentStatus = 'succeeded';

    $memStmt = $pdo->prepare(
        'SELECT m.id, m.gym_id, m.membership_start, m.membership_end, m.amount_paid
         FROM members m
         INNER JOIN gyms g ON g.id = m.gym_id
         WHERE m.id = ? AND g.vendor_id = ?
         LIMIT 1'
    );
    $memStmt->execute([$memberId, $vendorId]);
    $memRow = $memStmt->fetch();
    if (!$memRow) {
        error_log('stripe_apply: member vendor mismatch');

        return 'invalid';
    }

    $gymId = (int)$memRow['gym_id'];
    $planStmt = $pdo->prepare(
        'SELECT id, duration_months FROM membership_plans WHERE id = ? AND gym_id = ? LIMIT 1'
    );
    $planStmt->execute([$planId, $gymId]);
    $planRow = $planStmt->fetch();
    if (!$planRow) {
        error_log('stripe_apply: plan mismatch');

        return 'invalid';
    }
    $durationMonths = max(1, (int)$planRow['duration_months']);

    $sql = 'INSERT INTO transactions (
        member_id,
        vendor_id,
        membership_plan_id,
        total_amount_paid,
        admin_commission,
        vendor_earnings,
        stripe_payment_intent_id,
        payment_status
    ) VALUES (
        :member_id,
        :vendor_id,
        :membership_plan_id,
        :total_amount_paid,
        :admin_commission,
        :vendor_earnings,
        :stripe_payment_intent_id,
        :payment_status
    )';

    $stmt = $pdo->prepare($sql);

    try {
        $pdo->beginTransaction();
        $stmt->execute([
            ':member_id' => $memberId,
            ':vendor_id' => $vendorId,
            ':membership_plan_id' => $planId,
            ':total_amount_paid' => $totalAmountPaid,
            ':admin_commission' => $adminCommission,
            ':vendor_earnings' => $vendorEarnings,
            ':stripe_payment_intent_id' => $paymentIntentId,
            ':payment_status' => $paymentStatus,
        ]);

        stripe_apply_checkout_to_member(
            $pdo,
            $memberId,
            $gymId,
            $planId,
            $durationMonths,
            $totalAmountPaid,
            $memRow
        );

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $sqlState = (string)($e->errorInfo[0] ?? '');
        $mysqlErr = (int)($e->errorInfo[1] ?? 0);
        if ($sqlState === '23000' || $mysqlErr === 1062 || str_contains($e->getMessage(), 'Duplicate')) {
            return 'duplicate';
        }
        throw $e;
    }

    return 'ok';
}

/**
 * @param array<string,mixed> $memRow members row fragment before update
 */
function stripe_apply_checkout_to_member(
    PDO $pdo,
    int $memberId,
    int $gymId,
    int $planId,
    int $durationMonths,
    float $totalAmountPaid,
    array $memRow
): void {
    $today = date('Y-m-d');
    $me = (string)($memRow['membership_end'] ?? '');
    $ms = (string)($memRow['membership_start'] ?? '');
    if ($me === '' || $me === '0000-00-00' || $me < $today) {
        $newStart = $today;
        $newEnd = date('Y-m-d', strtotime($today . ' +' . $durationMonths . ' months'));
    } else {
        $newStart = ($ms !== '' && $ms !== '0000-00-00') ? $ms : $today;
        $newEnd = date('Y-m-d', strtotime($me . ' +' . $durationMonths . ' months'));
    }

    $newPaid = round((float)($memRow['amount_paid'] ?? 0) + $totalAmountPaid, 2);

    $upd = $pdo->prepare(
        'UPDATE members SET
            amount_paid = ?,
            membership_plan_id = ?,
            membership_start = ?,
            membership_end = ?,
            status = \'active\'
         WHERE id = ? AND gym_id = ?'
    );
    $upd->execute([$newPaid, $planId, $newStart, $newEnd, $memberId, $gymId]);
}
