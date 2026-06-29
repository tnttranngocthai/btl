(function () {
  var ctx = window.__UTT_CONTEXT__ || {};
  var Rest = window.UTTRest;
  var Avatar = window.UTTAvatar || null;
  if (!Rest || ctx.page !== 'profile_v') return;

  var roleId = ctx.roleId || '';
  var updateForm = document.getElementById('profile-update-form');
  if (!updateForm) return;

  var avatarInput = document.getElementById('avatarInput');
  var bigAvatar = document.getElementById('bigAvatar');
  var bigAvatarImage = document.getElementById('bigAvatarImage');
  var deleteAvatarButton = document.getElementById('profile-delete-avatar');
  var importForm = document.getElementById('profile-import-form');
  var excelInput = document.getElementById('excelProfile');
  var feedback = document.getElementById('profile-feedback');
  var feedbackText = feedback ? feedback.querySelector('[data-feedback-text]') : null;
  var feedbackIcon = document.getElementById('profile-feedback-icon');
  var avatarAllowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
  var currentAvatarPath = '';

  var endpoint = roleId === 'student'
    ? '/students/me/profile'
    : (roleId === 'teacher' ? '/teachers/me/profile' : '/admins/me/profile');
  var roleName = roleId === 'student'
    ? 'Sinh viên'
    : (roleId === 'teacher'
      ? 'Giảng viên'
      : (roleId === 'admin' ? 'Quản trị viên' : (roleId || 'Người dùng')));

  function msg(value, fallback) {
    if (Rest && Rest.messageOf) return Rest.messageOf(value, fallback);
    if (value && typeof value === 'object' && value.message) return value.message;
    if (typeof value === 'string' && value.trim()) return value.trim();
    return fallback || '';
  }

  function field(name) {
    return updateForm.elements[name] || updateForm.querySelector('[name="' + name + '"]');
  }

  function val(name) {
    var f = field(name);
    return String((f && f.value) || '').trim();
  }

  function setVal(name, value) {
    var f = field(name);
    if (!f) return;
    f.value = value === undefined || value === null ? '' : value;
  }

  function setText(id, value, fallback) {
    var el = document.getElementById(id);
    if (!el) return;
    el.textContent = value !== undefined && value !== null && value !== '' ? value : (fallback || '--');
  }

  function extractAvatar(data) {
    return (data && (data.avatar || data.avt)) || '';
  }

  function appUrl(path, fallbackPath) {
    var p = String(path || '');
    if (!p) p = String(fallbackPath || '');
    if (!p) return '';
    if (/^https?:\/\//i.test(p)) return p;
    if (p.indexOf('/BAITAPLON/') === 0) return p;
    if (p[0] === '/') return '/BAITAPLON' + p;
    return '/BAITAPLON/' + p;
  }

  function dispatchShellUpdate(avatarPath, name) {
    if (Avatar && Avatar.dispatchUpdate) {
      Avatar.dispatchUpdate({
        avatar: avatarPath || '',
        name: name || ''
      });
    }
  }

  function setAvatar(path) {
    currentAvatarPath = path || '';
    if (!bigAvatar) return;
    var rawPath = path || '/Public/Picture/avatar/default.png';
    var defaultUrl = (Avatar && Avatar.defaultUrl) || appUrl('/Public/Picture/avatar/default.png');
    var normalized = Avatar && Avatar.normalizePath
      ? Avatar.normalizePath(rawPath)
      : appUrl(rawPath, '/Public/Picture/avatar/default.png');
    var finalUrl = normalized + (normalized.indexOf('?') === -1 ? '?v=' : '&v=') + Date.now();

    if (Avatar && Avatar.applyBackground) {
      Avatar.applyBackground(bigAvatar, path || '', true);
    } else {
      bigAvatar.style.backgroundImage = 'url("' + appUrl(rawPath, '/Public/Picture/avatar/default.png') + '?v=' + Date.now() + '")';
    }

    if (bigAvatarImage) {
      bigAvatarImage.onerror = function () {
        this.onerror = null;
        this.src = defaultUrl + '?v=' + Date.now();
      };
      bigAvatarImage.src = finalUrl;
    }

    if (deleteAvatarButton) {
      var resolved = Avatar && Avatar.normalizePath
        ? Avatar.normalizePath(rawPath)
        : normalized;
      deleteAvatarButton.style.display = resolved && resolved !== defaultUrl ? 'flex' : 'none';
    }
  }

  function setSection(name, visible) {
    document.querySelectorAll('[data-profile-section="' + name + '"]').forEach(function (node) {
      node.style.display = visible ? 'flex' : 'none';
    });
  }

  function setFeedback(message, success) {
    if (!feedback || !feedbackText || !feedbackIcon) {
      window.alert(message);
      return;
    }
    feedback.style.display = 'flex';
    feedbackText.textContent = message || '';
    feedback.style.background = success ? '#ecfdf5' : '#fef2f2';
    feedback.style.color = success ? '#10b981' : '#dc2626';
    feedback.style.borderColor = success ? '#d1fae5' : '#fecaca';
    feedbackIcon.textContent = success ? 'check_circle' : 'error';
  }

  function syncTime() {
    var el = document.getElementById('profile-sync-time');
    if (!el) return;
    el.textContent = 'Cập nhật: ' + new Date().toLocaleTimeString('vi-VN');
  }

  function hydrateProfile(profile) {
    var data = profile || {};
    var avatarPath = extractAvatar(data) || currentAvatarPath;

    setText('profile-display-name', data.name, 'Chưa có tên');
    setText('profile-role-badge', roleName, roleName);
    setText('profile-user-id', data.user_id, '--');
    setText('profile-faculty-name', data.faculty_name || data.department_name, 'Phòng Công nghệ Thông tin');
    setText('profile-department-head-name', data.department_head_name, 'Chưa phân công trưởng bộ môn');
    setText('profile-department-head-id', data.department_head_id || data.department_name, '--');
    setText('profile-class-name', data.class_name, '--');
    setText('profile-homeroom-teacher-name', data.homeroom_teacher_name, 'Chưa phân công giáo viên chủ nhiệm');
    setText('profile-homeroom-teacher-id', data.homeroom_teacher_id, '--');

    setVal('txtName', data.name || '');
    setVal('txtBirthday', String(data.birthday || '').slice(0, 10));
    setVal('txtGender', data.gender || 'Nam');
    setVal('txtPhone', data.phone || '');
    setVal('txtAddress', data.address || '');
    setVal('txtEmail', data.email || '');

    setSection('teacher-head', roleId === 'teacher');
    setSection('student-class', roleId === 'student' && !!data.class_name);
    setSection('student-homeroom', roleId === 'student');

    setAvatar(avatarPath);
    dispatchShellUpdate(avatarPath, data.name || '');
    syncTime();
  }

  async function loadProfile() {
    var res = await Rest.api(endpoint);
    hydrateProfile((res && res.data) || {});
  }

  async function uploadAvatar(file) {
    var uploadFile = Rest.prepareAvatarFile
      ? await Rest.prepareAvatarFile(file, { allowedTypes: avatarAllowedTypes })
      : file;
    var formData = new FormData();
    formData.append('avatar', uploadFile);
    var res = await Rest.api('/profile/avatar', { method: 'POST', body: formData });
    var avatarPath = extractAvatar(res && res.data) || currentAvatarPath;
    setAvatar(avatarPath);
    dispatchShellUpdate(avatarPath, val('txtName'));
    setFeedback(msg(res, 'Đã cập nhật ảnh đại diện.'), true);
  }

  if (avatarInput) {
    avatarInput.addEventListener('change', async function () {
      var file = avatarInput.files && avatarInput.files[0];
      if (!file) return;
      if (file.type && avatarAllowedTypes.indexOf(file.type) === -1) {
        setFeedback('Chỉ hỗ trợ ảnh JPG, PNG hoặc WEBP.', false);
        avatarInput.value = '';
        return;
      }
      try {
        await uploadAvatar(file);
      } catch (error) {
        setFeedback(msg(error, 'Không thể cập nhật ảnh đại diện.'), false);
      } finally {
        avatarInput.value = '';
      }
    });
  }

  if (deleteAvatarButton) {
    deleteAvatarButton.addEventListener('click', async function (event) {
      event.preventDefault();
      if (!window.confirm('Gỡ ảnh đại diện hiện tại?')) return;
      try {
        var res = await Rest.api('/profile/avatar', { method: 'DELETE' });
        setAvatar('');
        dispatchShellUpdate(extractAvatar(res && res.data), val('txtName'));
        setFeedback(msg(res, 'Đã gỡ ảnh đại diện.'), true);
      } catch (error) {
        setFeedback(msg(error, 'Không thể gỡ ảnh đại diện.'), false);
      }
    });
  }

  updateForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    var body = {
      name: val('txtName'),
      birthday: val('txtBirthday'),
      gender: val('txtGender'),
      phone: val('txtPhone'),
      address: val('txtAddress'),
      email: val('txtEmail')
    };

    try {
      var res = await Rest.api(endpoint, { method: 'PATCH', body: body });
      var next = (res && res.data) ? res.data : body;
      hydrateProfile(next);
      dispatchShellUpdate(extractAvatar(next) || currentAvatarPath, body.name);
      setFeedback(msg(res, 'Đã cập nhật hồ sơ.'), true);
    } catch (error) {
      setFeedback(msg(error, 'Không thể cập nhật hồ sơ.'), false);
    }
  });

  async function previewImport(file) {
    var formData = new FormData();
    formData.append('txtfile', file);
    var res = await Rest.api('/profile/import-preview', { method: 'POST', body: formData });
    var preview = (res && res.data && res.data.preview) ? res.data.preview : {};
    if (preview.name !== undefined) setVal('txtName', preview.name || '');
    if (preview.birthday !== undefined) setVal('txtBirthday', String(preview.birthday || '').slice(0, 10));
    if (preview.gender !== undefined) setVal('txtGender', preview.gender || '');
    if (preview.phone !== undefined) setVal('txtPhone', preview.phone || '');
    if (preview.address !== undefined) setVal('txtAddress', preview.address || '');
    setFeedback((res && res.message) || 'Đã đọc dữ liệu từ file Excel. Kiểm tra lại rồi bấm cập nhật hồ sơ.', true);
  }

  if (excelInput) {
    excelInput.addEventListener('change', async function () {
      var file = excelInput.files && excelInput.files[0];
      if (!file) return;
      try {
        await previewImport(file);
      } catch (error) {
        setFeedback(msg(error, 'Không thể đọc file Excel hồ sơ.'), false);
      } finally {
        excelInput.value = '';
      }
    });
  }

  if (importForm) {
    importForm.addEventListener('submit', function (event) {
      event.preventDefault();
    });
  }

  loadProfile().catch(function (error) {
    setFeedback(msg(error, 'Không thể tải hồ sơ từ API.'), false);
  });
})();
