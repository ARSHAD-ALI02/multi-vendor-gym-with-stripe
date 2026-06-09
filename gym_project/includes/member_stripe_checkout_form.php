<?php
declare(strict_types=1);

/**
 * Stripe checkout card — caller must set $planChoices, $currentPlanId, and $row (member row).
 *
 * @var list<array<string,mixed>> $planChoices
 * @var int $currentPlanId
 * @var array<string,mixed> $row
 */
if (!isset($row) || !isset($planChoices) || !isset($currentPlanId)) {
    return;
}
?>
<div class="card shadow-sm mt-4">
    <div class="card-body">
        <h2 class="h6 mb-3">Pay with Stripe (test mode)</h2>
        <p class="text-muted small mb-3">You are redirected to Stripe’s secure checkout. Card details are not entered on this site.</p>
        <?php if ($planChoices === []): ?>
            <p class="text-muted mb-0">No active membership plans are available for your gym yet. Ask your gym to add a plan.</p>
        <?php else: ?>
            <form id="stripeMembershipCheckout" class="d-grid gap-2">
                <label class="form-label mb-0" for="membership_plan_id">Choose plan</label>
                <select name="membership_plan_id" id="membership_plan_id" class="form-select" required>
                    <?php
                    foreach ($planChoices as $p) {
                        $pid = (int)$p['id'];
                        $sel = $pid === $currentPlanId ? ' selected' : '';
                        $label = htmlspecialchars((string)$p['name'], ENT_QUOTES, 'UTF-8')
                            . ' — $' . htmlspecialchars(number_format((float)$p['price'], 2), ENT_QUOTES, 'UTF-8');
                        echo '<option value="' . $pid . '"' . $sel . '>' . $label . '</option>';
                    }
                    ?>
                </select>
                <button type="submit" class="btn btn-success mt-1" id="stripePayBtn">Pay securely with Stripe</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php if ($planChoices !== []): ?>
<script>
(function () {
  var form = document.getElementById('stripeMembershipCheckout');
  var btn = document.getElementById('stripePayBtn');
  if (!form || !btn) return;
  var endpoint = '../payments/create_checkout_session.php';
  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    btn.disabled = true;
    var originalText = btn.textContent;
    btn.textContent = 'Redirecting to Stripe…';
    try {
      var fd = new FormData(form);
      var res = await fetch(endpoint, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      });
      var data = await res.json().catch(function () { return {}; });
      if (!res.ok) throw new Error(data.error || ('HTTP ' + res.status));
      if (data.url) {
        window.location.href = data.url;
        return;
      }
      throw new Error(data.error || 'No checkout URL returned.');
    } catch (err) {
      alert(err.message || 'Could not start checkout.');
      btn.disabled = false;
      btn.textContent = originalText;
    }
  });
})();
</script>
<?php endif; ?>
