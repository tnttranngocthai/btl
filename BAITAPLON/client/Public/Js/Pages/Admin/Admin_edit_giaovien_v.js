(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_edit_giaovien_v') return;

  const page = document.getElementById('admin-teacher-edit-page');
  const form = document.getElementById('admin-teacher-edit-form');
  if (!form || !page) return;

  const teacherId = page.getAttribute('data-teacher-id') || '';
  const codeNode = document.getElementById('admin-teacher-edit-code');
  const userIdDisplay = document.getElementById('admin-teacher-edit-user-id-display');
  const facultySelect = form.querySelector('[name="faculty_id"]');
  const departmentSelect = form.querySelector('[name="department_id"]');
  const avatarPreview = document.getElementById('admin-teacher-avatar-preview');
  const avatarInput = document.getElementById('admin-teacher-avatar-input');
  const avatarDelete = document.getElementById('admin-teacher-avatar-delete');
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

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderOptions(select, rows, valueKey, labelKey, placeholder) {
    const html = ['<option value="">' + placeholder + '</option>'];
    (rows || []).forEach(function (row) {
      const value = row[valueKey] || '';
      if (!value) return;
      html.push('<option value="' + escapeHtml(value) + '">' + escapeHtml(row[labelKey] || value) + '</option>');
    });
    select.innerHTML = html.join('');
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
    form.querySelector('[name="user_id"]').value = row.user_id || teacherId;
    if (userIdDisplay) userIdDisplay.value = row.user_id || teacherId;
    if (codeNode) codeNode.textContent = '#' + (row.user_id || teacherId || '--');
    form.querySelector('[name="name"]').value = row.name || '';
    facultySelect.value = row.faculty_id || '';
    form.querySelector('[name="degree"]').value = row.degree || '';
    departmentSelect.value = row.department_id || '';
    form.querySelector('[name="is_department_head"]').checked = String(row.is_department_head || 0) === '1';
    form.querySelector('[name="phone"]').value = row.phone || '';
    form.querySelector('[name="work_status"]').value = row.work_status || 'Đang công tác';
    form.querySelector('[name="email"]').value = row.email || '';
    form.querySelector('[name="teacher_code"]').value = row.teacher_code || '';
    form.querySelector('[name="gender"]').value = row.gender || 'Nam';
    form.querySelector('[name="birthday"]').value = row.birthday || '';
    form.querySelector('[name="address"]').value = row.address || '';
    applyAvatar(row.avatar || row.avt || '');
  }

  Promise.all([
    UTTRest.api('/admins/teachers/meta'),
    UTTRest.api('/admins/teachers/' + encodeURIComponent(teacherId))
  ]).then(function (responses) {
    const meta = responses[0].data || {};
    const teacher = responses[1].data || {};
    renderOptions(facultySelect, meta.faculties || [], 'faculty_id', 'faculty_name', '-- Chọn khoa --');
    renderOptions(departmentSelect, meta.departments || [], 'department_id', 'department_name', '-- Chọn bộ môn --');
    fillForm(teacher);
  }).catch(function (error) {
    alert(messageOf(error, 'Không thể tải dữ liệu giảng viên.'));
  });

  form.addEventListener('submit', async function (event) {
    event.preventDefault();

    const fd = new FormData(form);
    const currentTeacherId = String(fd.get('user_id') || '').trim();
    if (!currentTeacherId) {
      alert('Thiếu mã giảng viên.');
      return;
    }

    try {
      await UTTRest.api('/admins/teachers/' + encodeURIComponent(currentTeacherId), {
        method: 'PATCH',
        body: {
          name: String(fd.get('name') || '').trim(),
          faculty_id: String(fd.get('faculty_id') || '').trim(),
          degree: String(fd.get('degree') || '').trim(),
          department_id: String(fd.get('department_id') || '').trim(),
          is_department_head: fd.get('is_department_head') ? 1 : 0,
          phone: String(fd.get('phone') || '').trim(),
          work_status: String(fd.get('work_status') || '').trim(),
          email: String(fd.get('email') || '').trim(),
          teacher_code: String(fd.get('teacher_code') || '').trim(),
          gender: String(fd.get('gender') || '').trim(),
          birthday: String(fd.get('birthday') || '').trim(),
          address: String(fd.get('address') || '').trim()
        }
      });
      alert('Đã cập nhật hồ sơ giảng viên.');
      window.location.href = '/BAITAPLON/client/Admin_Giaovien';
    } catch (error) {
      alert(messageOf(error, 'Không thể cập nhật giảng viên.'));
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
      const currentTeacherId = String(form.querySelector('[name="user_id"]').value || teacherId).trim();
      const uploadFile = window.UTTRest && window.UTTRest.prepareAvatarFile
        ? await window.UTTRest.prepareAvatarFile(file, { allowedTypes: avatarAllowedTypes })
        : file;
      const formData = new FormData();
      formData.append('avatar', uploadFile);
      try {
        const res = await UTTRest.api('/admins/users/' + encodeURIComponent(currentTeacherId) + '/avatar', {
          method: 'POST',
          body: formData
        });
        applyAvatar(res && res.data ? res.data.avatar : '');
        alert(messageOf(res, 'Đã cập nhật avatar giảng viên.'));
      } catch (error) {
        alert(messageOf(error, 'Không thể cập nhật avatar giảng viên.'));
      } finally {
        avatarInput.value = '';
      }
    });
  }

  if (avatarDelete) {
    avatarDelete.addEventListener('click', async function () {
      const currentTeacherId = String(form.querySelector('[name="user_id"]').value || teacherId).trim();
      if (!currentTeacherId || !confirm('Gỡ avatar hiện tại của giảng viên này?')) return;
      try {
        const res = await UTTRest.api('/admins/users/' + encodeURIComponent(currentTeacherId) + '/avatar', {
          method: 'DELETE'
        });
        applyAvatar(res && res.data ? res.data.avatar : '');
        alert(messageOf(res, 'Đã gỡ avatar giảng viên.'));
      } catch (error) {
        alert(messageOf(error, 'Không thể gỡ avatar giảng viên.'));
      }
    });
  }
})();
