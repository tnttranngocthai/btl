(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_add_sinhvien_v') return;

  const form = document.getElementById('admin-student-create-form');
  const facultySelect = document.getElementById('admin-student-create-faculty');
  const classSelect = document.getElementById('admin-student-create-class');
  if (!form || !facultySelect || !classSelect) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderOptions(select, rows, valueKey, labelKey, placeholder) {
    select.innerHTML = ['<option value="">' + placeholder + '</option>'].concat((rows || []).map(function (row) {
      const value = row[valueKey] || '';
      const label = row[labelKey] || value;
      return '<option value="' + escapeHtml(value) + '">' + escapeHtml(label) + '</option>';
    })).join('');
  }

  async function loadMeta() {
    try {
      const res = await UTTRest.api('/admins/students/meta' + UTTRest.toQuery({
        faculty_name: facultySelect.value,
        major_name: ''
      }));
      const data = res.data || {};
      renderOptions(facultySelect, data.faculties || [], 'faculty_name', 'faculty_name', '-- Chọn Khoa --');
      if (facultySelect.value) {
        const majors = data.majors || [];
        if (majors.length > 0) {
          const majorName = majors[0].ten_nganh || '';
          const classRes = await UTTRest.api('/admins/students/meta' + UTTRest.toQuery({
            faculty_name: facultySelect.value,
            major_name: majorName
          }));
          renderOptions(classSelect, (classRes.data || {}).classes || [], 'class_name', 'class_name', '-- Chọn Lớp --');
          return;
        }
      }
      classSelect.innerHTML = '<option value="">-- Chọn Lớp --</option>';
    } catch (error) {
      alert(error.message || 'Không thể tải danh mục khoa/lớp.');
    }
  }

  facultySelect.addEventListener('change', loadMeta);

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) return;

    const fd = new FormData(form);
    const body = {
      user_id: String(fd.get('userId') || '').trim(),
      email: String(fd.get('email') || '').trim(),
      password: String(fd.get('password') || '').trim(),
      name: String(fd.get('name') || '').trim(),
      student_code: String(fd.get('studentCode') || '').trim(),
      faculty_name: String(fd.get('facultyName') || '').trim(),
      class_name: String(fd.get('className') || '').trim(),
      gender: String(fd.get('gender') || '').trim(),
      dob: String(fd.get('dob') || '').trim(),
      academic_year: '',
      enroll_year: 0,
      study_status: 'Đang học'
    };

    try {
      await UTTRest.api('/admins/students', { method: 'POST', body: body });
      alert('Đã thêm sinh viên mới.');
      window.location.href = '/BAITAPLON/client/Admin_Sinhvien';
    } catch (error) {
      alert(error.message || 'Không thể thêm sinh viên.');
    }
  });

  loadMeta();
})();
