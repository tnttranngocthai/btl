(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'forgot_password_v') return;

  const form = document.getElementById('forgot-password-form');
  if (!form) return;

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    const identifier = ((form.querySelector('[name="identifier"]') || {}).value || '').trim();
    window.UTTRest.api('/auth/forgot-password/request', {
      method: 'POST',
      body: { identifier: identifier }
    }).then(function (res) {
      try {
        sessionStorage.setItem('utt_forgot_password_state', JSON.stringify((res && res.data) || {}));
      } catch (_) {}
      window.location.href = '/BAITAPLON/client/login/verifyCode';
    }).catch(function (error) {
      alert(error.message);
    });
  });
})();
