(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'cai_dat_v') return;

  const passwordForm = document.getElementById('settings-password-form');
  const preferencesForm = document.getElementById('settings-preferences-form');
  const feedback = document.getElementById('settings-password-feedback');
  const feedbackText = feedback ? feedback.querySelector('[data-feedback-text]') : null;
  const feedbackIcon = feedback ? feedback.querySelector('.material-symbols-outlined') : null;
  const deviceName = document.getElementById('settings-device-name');
  const deviceIp = document.getElementById('settings-device-ip');

  function showFeedback(message, success) {
    if (!feedback || !feedbackText || !feedbackIcon) {
      alert(message);
      return;
    }
    feedback.style.display = 'flex';
    feedback.style.color = success ? '#059669' : '#e11d48';
    feedbackIcon.textContent = success ? 'verified' : 'error';
    feedbackText.textContent = message;
  }

  UTTRest.api('/settings/me')
    .then(function (res) {
      const data = (res && res.data) || {};
      const preferences = data.preferences || {};
      const device = data.device_info || {};
      if (preferencesForm) {
        const showEmail = preferencesForm.querySelector('[name="show_email"]');
        const loginAlert = preferencesForm.querySelector('[name="login_alert"]');
        if (showEmail) showEmail.checked = Number(preferences.show_email || 0) === 1;
        if (loginAlert) loginAlert.checked = Number(preferences.login_alert || 0) === 1;
      }
      if (deviceName) {
        deviceName.textContent = (device.browser || 'Trình duyệt') + ' trên ' + (device.device || 'Thiết bị') + ' (Thiết bị hiện tại)';
      }
      if (deviceIp) {
        deviceIp.textContent = 'IP: ' + (device.ip || 'Không xác định');
      }
    })
    .catch(function () {});

  if (passwordForm) {
    passwordForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const fd = new FormData(passwordForm);
      try {
        const res = await UTTRest.api('/auth/change-password', {
          method: 'POST',
          body: {
            current_password: String(fd.get('current_password') || '').trim(),
            new_password: String(fd.get('new_password') || '').trim(),
            confirm_password: String(fd.get('confirm_password') || '').trim()
          }
        });
        showFeedback(res.message || 'Đã đổi mật khẩu.', true);
        passwordForm.reset();
      } catch (error) {
        showFeedback(error.message || 'Không thể đổi mật khẩu.', false);
      }
    });
  }

  if (preferencesForm) {
    preferencesForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      if (preferencesForm.dataset.confirm && !confirm(preferencesForm.dataset.confirm)) return;
      const fd = new FormData(preferencesForm);
      try {
        const res = await UTTRest.api('/settings/me', {
          method: 'PATCH',
          body: {
            show_email: fd.get('show_email') ? 1 : 0,
            login_alert: fd.get('login_alert') ? 1 : 0
          }
        });
        showFeedback(res.message || 'Đã lưu cài đặt.', true);
      } catch (error) {
        showFeedback(error.message || 'Không thể lưu cài đặt.', false);
      }
    });
  }
})();
