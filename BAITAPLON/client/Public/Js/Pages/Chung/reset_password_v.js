(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'reset_password_v') return;

  const form = document.getElementById('reset-password-form');
  const userNameNode = document.getElementById('reset-password-user-name');
  const userIdInput = form ? form.querySelector('[name="user_id"]') : null;
  if (!form) return;

  function readStoredState() {
    try {
      return JSON.parse(sessionStorage.getItem('utt_forgot_password_state') || '{}');
    } catch (_) {
      return {};
    }
  }

  function applyState(state) {
    if (userNameNode && state.name) {
      userNameNode.textContent = state.name;
    }
    if (userIdInput && state.user_id) {
      userIdInput.value = state.user_id;
    }
  }

  window.UTTRest.api('/auth/forgot-password/state')
    .then(function (res) {
      const state = (res && res.data) || {};
      applyState(state);
      if (!state.can_reset) {
        throw new Error('Quy trình đặt lại mật khẩu chưa được xác minh.');
      }
    })
    .catch(function (error) {
      const cached = readStoredState();
      if (cached && cached.user_id) {
        applyState(cached);
        return;
      }
      alert(error.message || 'Không thể tải trạng thái đặt lại mật khẩu.');
      window.location.href = '/BAITAPLON/client/login/forgotPassword';
    });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    const newPassword = ((form.querySelector('[name="new_password"]') || {}).value || '').trim();
    const confirmPassword = ((form.querySelector('[name="confirm_password"]') || {}).value || '').trim();
    window.UTTRest.api('/auth/forgot-password/reset', {
      method: 'POST',
      body: {
        new_password: newPassword,
        confirm_password: confirmPassword
      }
    }).then(function () {
      sessionStorage.removeItem('utt_forgot_password_state');
      alert('Cập nhật mật khẩu thành công.');
      window.location.href = '/BAITAPLON/client/login';
    }).catch(function (error) {
      alert(error.message);
    });
  });
})();
