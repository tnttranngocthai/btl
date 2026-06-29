(function () {
  var ctx = window.__UTT_CONTEXT__ || {};
  if (ctx.page !== 'login_v') return;

  var form = document.getElementById('login-form');
  if (!form) return;
  if (!window.UTTRest || !window.UTTRest.readResponsePayload) return;

  function redirectByRole(roleId) {
    var map = {
      student: '/BAITAPLON/client/tongquancuahocsinh',
      teacher: '/BAITAPLON/client/thongke',
      admin: '/BAITAPLON/client/Admin_Dashboard'
    };
    window.location.href = map[roleId] || '/BAITAPLON';
  }

  function messageFromParsedResponse(parsed) {
    var raw = String((parsed && parsed.raw) || '');
    if (raw.indexOf('Database connection failed') >= 0) {
      return 'Không kết nối được cơ sở dữ liệu. Kiểm tra MySQL/XAMPP.';
    }
    raw = raw.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    return raw ? raw.slice(0, 220) : 'API đăng nhập lỗi. Kiểm tra XAMPP/MySQL.';
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var data = new FormData(form);
    var username = String(data.get('username') || data.get('user_id') || '').trim();
    var password = String(data.get('password') || '').trim();
    var remember = !!data.get('remember');

    fetch('/BAITAPLON/server/api/v1/auth/login.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        username: username,
        password: password,
        remember: remember
      })
    }).then(function (res) {
      return window.UTTRest.readResponsePayload(res).then(function (parsed) {
        var json = parsed && parsed.payload;
        if (parsed.invalidJson || !json || typeof json !== 'object') {
          throw new Error(messageFromParsedResponse(parsed));
        }
        if (!res.ok || json.success === false) {
          throw new Error(json.message || 'Đăng nhập thất bại.');
        }
        return json;
      });
    }).then(function (json) {
      if (window.UTTRest.saveAuthSession) window.UTTRest.saveAuthSession(json, { persistent: remember });
      redirectByRole(((json.user || {}).role_id || ''));
    }).catch(function (error) {
      var msg = window.UTTRest && window.UTTRest.messageOf
        ? window.UTTRest.messageOf(error, 'Đăng nhập thất bại.')
        : ((error && error.message) ? error.message : 'Đăng nhập thất bại.');
      alert(msg);
    });
  });
})();
