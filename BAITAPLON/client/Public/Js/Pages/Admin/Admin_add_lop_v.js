(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_add_lop_v') return;

  const form = document.getElementById('admin-class-create-form');
  const facultySelect = document.getElementById('faculty_id');
  const majorSelect = document.getElementById('id_nganh');
  if (!form || !facultySelect || !majorSelect) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  async function loadMajors() {
    const facultyId = facultySelect.value;
    try {
      const res = await UTTRest.api('/admins/classes/meta' + UTTRest.toQuery({ faculty_id: facultyId }));
      const faculties = (res.data && res.data.faculties) || [];
      facultySelect.innerHTML = ['<option value="">-- Chọn Khoa --</option>'].concat(faculties.map(function (row) {
        return '<option value="' + escapeHtml(row.faculty_id || '') + '">' + escapeHtml(row.faculty_name || row.faculty_id || '') + '</option>';
      })).join('');
      if (facultyId) {
        facultySelect.value = facultyId;
      }
      majorSelect.innerHTML = '<option value="">-- Chọn Ngành --</option>';
      if (!facultySelect.value) return;
      const majors = (res.data && res.data.majors) || [];
      majorSelect.innerHTML = ['<option value="">-- Chọn Ngành --</option>'].concat(majors.map(function (row) {
        const value = row.id_nganh || row.major_id || '';
        const label = row.ten_nganh || row.major_name || value;
        return '<option value="' + escapeHtml(value) + '">' + escapeHtml(label) + '</option>';
      })).join('');
    } catch (error) {
      alert(error.message || 'Không thể tải danh sách ngành.');
    }
  }

  facultySelect.addEventListener('change', loadMajors);

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) return;

    const fd = new FormData(form);
    try {
      await UTTRest.api('/admins/classes', {
        method: 'POST',
        body: {
          class_id: String(fd.get('class_id') || '').trim(),
          class_name: String(fd.get('class_name') || '').trim(),
          faculty_id: String(fd.get('faculty_id') || '').trim(),
          major_id: String(fd.get('id_nganh') || '').trim()
        }
      });
      alert('Đã tạo lớp hành chính mới.');
      window.location.href = '/BAITAPLON/client/Admin_Lop';
    } catch (error) {
      alert(error.message || 'Không thể tạo lớp.');
    }
  });

  loadMajors();
})();
