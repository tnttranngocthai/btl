(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_edit_sinhvien_v') return;

  const page = document.getElementById('admin-student-edit-page');
  const form = document.getElementById('admin-student-edit-form');
  if (!form || !page) return;

  const studentId = page.getAttribute('data-student-id') || '';
  const codeField = document.getElementById('admin-student-edit-code');
  const nameField = document.getElementById('admin-student-edit-name');
  const classField = document.getElementById('admin-student-edit-class');
  const avatarPreview = document.getElementById('admin-student-avatar-preview');
  const avatarInput = document.getElementById('admin-student-avatar-input');
  const avatarDelete = document.getElementById('admin-student-avatar-delete');
  const avatarAllowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

  function messageOf(value, fallback) {
    if (window.UTTRest && window.UTTRest.messageOf) {
      return window.UTTRest.messageOf(value, fallback);
    }
    if (value && typeof value === 'object' && value.message) {
      return value.message;
    }
    if (typeof value === 'string' && value.trim()) {
      return value.trim();
    }
    return fallback || '';
  }

  function validateAvatarFile(file) {
    if (!file) return 'Vui lòng chọn avatar.';
    if (file.type && avatarAllowedTypes.indexOf(file.type) === -1) {
      return 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WEBP.';
    }
    return '';
  }

  function applyAvatar(path) {
    if (!avatarPreview) return;
    if (window.UTTAvatar && window.UTTAvatar.applyBackground) {
      window.UTTAvatar.applyBackground(avatarPreview, path || '', true);
    }
    const normalized = window.UTTAvatar && window.UTTAvatar.normalizePath
      ? window.UTTAvatar.normalizePath(path || '')
      : '';
    const defaultUrl = window.UTTAvatar ? window.UTTAvatar.defaultUrl : '';
    if (avatarDelete) {
      avatarDelete.style.display = normalized && normalized !== defaultUrl ? 'inline-flex' : 'none';
    }
  }

  function fillForm(row) {
    const student = row || {};
    form.querySelector('[name="txtUserId"]').value = student.user_id || studentId;
    if (codeField) codeField.value = student.student_code || student.user_id || studentId;
    if (nameField) nameField.value = student.name || '';
    if (classField) classField.value = [student.class_name || '', student.faculty_name || ''].filter(Boolean).join(' - ');
    form.querySelector('[name="txtEmail"]').value = student.email || '';
    form.querySelector('[name="txtPhone"]').value = student.phone || '';
    form.querySelector('[name="txtAddress"]').value = student.address || '';
    applyAvatar(student.avatar || student.avt || '');
  }

  UTTRest.api('/admins/students/' + encodeURIComponent(studentId))
    .then(function (res) {
      fillForm(res.data || {});
    })
    .catch(function (error) {
      alert(messageOf(error, 'Không thể tải dữ liệu sinh viên.'));
    });

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) return;

    const fd = new FormData(form);
    const studentId = String(fd.get('txtUserId') || '').trim();
    if (!studentId) {
      alert('Thiếu mã sinh viên.');
      return;
    }

    try {
      await UTTRest.api('/admins/students/' + encodeURIComponent(studentId), {
        method: 'PATCH',
        body: {
          email: String(fd.get('txtEmail') || '').trim(),
          phone: String(fd.get('txtPhone') || '').trim(),
          address: String(fd.get('txtAddress') || '').trim()
        }
      });
      alert('Đã cập nhật hồ sơ sinh viên.');
      window.location.href = '/BAITAPLON/client/Admin_Sinhvien';
    } catch (error) {
      alert(messageOf(error, 'Không thể cập nhật sinh viên.'));
    }
  });

  if (avatarInput) {
    avatarInput.addEventListener('change', async function () {
      const file = avatarInput.files && avatarInput.files[0];
      if (!file) return;
      const validationMessage = validateAvatarFile(file);
      if (validationMessage) {
        alert(validationMessage);
        avatarInput.value = '';
        return;
      }
      const currentStudentId = String(form.querySelector('[name="txtUserId"]').value || studentId).trim();
      const uploadFile = window.UTTRest && window.UTTRest.prepareAvatarFile
        ? await window.UTTRest.prepareAvatarFile(file, { allowedTypes: avatarAllowedTypes })
        : file;
      const formData = new FormData();
      formData.append('avatar', uploadFile);
      try {
        const res = await UTTRest.api('/admins/users/' + encodeURIComponent(currentStudentId) + '/avatar', {
          method: 'POST',
          body: formData
        });
        applyAvatar(res && res.data ? res.data.avatar : '');
        alert(messageOf(res, 'Đã cập nhật avatar sinh viên.'));
      } catch (error) {
        alert(messageOf(error, 'Không thể cập nhật avatar sinh viên.'));
      } finally {
        avatarInput.value = '';
      }
    });
  }

  if (avatarDelete) {
    avatarDelete.addEventListener('click', async function () {
      const currentStudentId = String(form.querySelector('[name="txtUserId"]').value || studentId).trim();
      if (!currentStudentId || !confirm('Gỡ avatar hiện tại của sinh viên này?')) return;
      try {
        const res = await UTTRest.api('/admins/users/' + encodeURIComponent(currentStudentId) + '/avatar', {
          method: 'DELETE'
        });
        applyAvatar(res && res.data ? res.data.avatar : '');
        alert(messageOf(res, 'Đã gỡ avatar sinh viên.'));
      } catch (error) {
        alert(messageOf(error, 'Không thể gỡ avatar sinh viên.'));
      }
    });
  }
})();
