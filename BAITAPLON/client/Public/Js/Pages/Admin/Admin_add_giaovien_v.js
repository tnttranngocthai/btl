(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_add_giaovien_v') return;

  const form = document.getElementById('admin-teacher-create-form');
  const facultySelect = document.getElementById('admin-teacher-create-faculty');
  const departmentSelect = document.getElementById('admin-teacher-create-department');
  if (!form || !facultySelect || !departmentSelect) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  async function loadMeta() {
    try {
      const res = await UTTRest.api('/admins/teachers/meta');
      const data = res.data || {};
      facultySelect.innerHTML = ['<option value="">-- Chọn Khoa --</option>'].concat((data.faculties || []).map(function (row) {
        return '<option value="' + escapeHtml(row.faculty_id || '') + '">' + escapeHtml(row.faculty_name || row.faculty_id || '') + '</option>';
      })).join('');
      departmentSelect.innerHTML = ['<option value="">-- Chọn bộ môn --</option>'].concat((data.departments || []).map(function (row) {
        return '<option value="' + escapeHtml(row.department_id || '') + '">' + escapeHtml(row.department_name || row.department_id || '') + '</option>';
      })).join('');
    } catch (error) {
      alert(error.message || 'Không thể tải danh mục khoa/bộ môn.');
    }
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) return;

    const fd = new FormData(form);
    try {
      await UTTRest.api('/admins/teachers', {
        method: 'POST',
        body: {
          teacher_code: String(fd.get('teacher_code') || '').trim(),
          email: String(fd.get('email') || '').trim(),
          password: String(fd.get('password') || '').trim(),
          name: String(fd.get('name') || '').trim(),
          faculty_id: String(fd.get('faculty_id') || '').trim(),
          gender: String(fd.get('gender') || '').trim(),
          degree: String(fd.get('degree') || '').trim(),
          department_id: String(fd.get('department_id') || '').trim(),
          is_department_head: fd.get('is_department_head') ? 1 : 0,
          birthday: String(fd.get('birthday') || '').trim(),
          phone: String(fd.get('phone') || '').trim(),
          address: ''
        }
      });
      alert('Đã thêm giảng viên mới.');
      window.location.href = '/BAITAPLON/client/Admin_Giaovien';
    } catch (error) {
      alert(error.message || 'Không thể thêm giảng viên.');
    }
  });

  loadMeta();
})();
