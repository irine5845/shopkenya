// ShopKenya front-end helpers

document.addEventListener('DOMContentLoaded', function () {
  // Auto-dismiss flash alerts after 5 seconds
  document.querySelectorAll('.alert').forEach(function (alert) {
    setTimeout(function () {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
      bsAlert.close();
    }, 5000);
  });

  // Confirm before destructive actions (delete product, cancel order, etc.)
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm(el.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });
});

/**
 * Polls the STK push status endpoint after a customer initiates an
 * M-Pesa payment on the checkout page, and updates the UI accordingly.
 */
function pollMpesaStatus(checkoutRequestId, orderId) {
  const statusBox = document.getElementById('mpesa-status');
  let attempts = 0;

  const interval = setInterval(function () {
    attempts++;
    fetch('/mpesa/status.php?checkout_request_id=' + encodeURIComponent(checkoutRequestId))
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.status === 'completed') {
          clearInterval(interval);
          statusBox.innerHTML = '<div class="alert alert-success">Payment received! Redirecting...</div>';
          window.location.href = '/customer/orders.php?paid=' + orderId;
        } else if (data.status === 'failed') {
          clearInterval(interval);
          statusBox.innerHTML = '<div class="alert alert-danger">Payment failed or was cancelled. Please try again.</div>';
        } else if (attempts >= 20) {
          clearInterval(interval);
          statusBox.innerHTML = '<div class="alert alert-warning">Still waiting for confirmation. Check "My Orders" shortly.</div>';
        }
      })
      .catch(function () {
        // network hiccup - keep polling until attempts run out
      });
  }, 3000);
}
