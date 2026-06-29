(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'verify_code_v') return;

  const form = document.getElementById('verify-code-form');
  const maskedEmailNode = document.getElementById('verify-code-masked-email');
  const demoCodeNode = document.getElementById('verify-code-demo-code');
  if (!form) return;

  function readStoredState() {
    try {
      return JSON.parse(sessionStorage.getItem('utt_forgot_password_state') || '{}');
    } catch (_) {
      return {};
    }
  }

  function applyState(state) {
    if (maskedEmailNode && state.masked_email) {
      maskedEmailNode.textContent = state.masked_email;
    }
    if (demoCodeNode) {
      const wrap = demoCodeNode.closest('[data-demo-reset-code-wrap]');
      if (state.demo_reset_code) {
        demoCodeNode.textContent = state.demo_reset_code;
        if (wrap) wrap.style.display = 'block';
      } else if (wrap) {
        wrap.style.display = 'none';
      }
    }
  }

  window.UTTRest.api('/auth/forgot-password/state')
    .then(function (res) {
      const state = (res && res.data) || {};
      applyState(state);
      if (state && state.has_reset_request) {
        try {
          sessionStorage.setItem('utt_forgot_password_state', JSON.stringify(state));
        } catch (_) {}
      }
    })
    .catch(function () {
      applyState(readStoredState());
    });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    const code = ((form.querySelector('[name="otp_code"]') || {}).value || '').trim();
    window.UTTRest.api('/auth/forgot-password/verify', {
      method: 'POST',
      body: { code: code }
    }).then(function () {
      window.location.href = '/BAITAPLON/client/login/resetPassword';
    }).catch(function (error) {
      alert(error.message);
    });
  });
})();
