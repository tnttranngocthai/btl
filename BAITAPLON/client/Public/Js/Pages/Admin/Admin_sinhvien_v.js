(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_sinhvien_v') {
    return;
  }

  const form = document.getElementById('admin-students-form');
  const keywordInput = document.getElementById('admin-students-keyword');
  const facultySelect = document.getElementById('admin-students-faculty');
  const majorSelect = document.getElementById('admin-students-major');
  const classSelect = document.getElementById('admin-students-class');
  const tbody = document.getElementById('admin-students-tbody');
  const totalEl = document.getElementById('admin-students-total');
  const exportBtn = document.getElementById('admin-students-export');
  const addBtn = document.getElementById('admin-students-add');

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function optionValue(row, keys) {
    return window.UTTRest.pick(row, keys, '');
  }

  function renderOptions(select, rows, valueKeys, labelKeys, placeholder) {
    const current = select.value;
    const html = [`<option value="">${placeholder}</option>`];
    (rows || []).forEach(function (row) {
      const value = optionValue(row, valueKeys);
      const label = optionValue(row, labelKeys);
      if (!value) {
        return;
      }
      html.push(`<option value="${escapeHtml(value)}">${escapeHtml(label || value)}</option>`);
    });
    select.innerHTML = html.join('');
    if (current) {
      select.value = current;
    }
    select.disabled = rows.length === 0;
  }

  function currentFilters() {
    return {
      keyword: keywordInput.value.trim(),
      faculty_id: facultySelect.value,
      major_id: majorSelect.value,
      class_id: classSelect.value
    };
  }

  async function loadMeta() {
    const filters = currentFilters();
    const meta = await window.UTTRest.api('/admins/students/meta' + window.UTTRest.toQuery({
      faculty_id: filters.faculty_id,
      major_id: filters.major_id
    }));
    const data = meta.data || {};
    renderOptions(facultySelect, data.faculties || [], ['faculty_id'], ['faculty_name', 'ten_khoa'], '-- Tất cả Khoa --');
    renderOptions(majorSelect, data.majors || [], ['id_nganh', 'major_id'], ['ten_nganh', 'major_name'], '-- Tất cả Ngành --');
    renderOptions(classSelect, data.classes || [], ['class_id'], ['class_name'], '-- Tất cả Lớp --');
  }

  function renderRows(rows) {
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 4rem 1rem; color: var(--text-muted); font-size: 0.85rem;">Không tìm thấy dữ liệu sinh viên.</td></tr>';
      totalEl.innerHTML = 'Tổng cộng: <span style="color: var(--primary);">0</span> sinh viên';
      return;
    }

    tbody.innerHTML = rows.map(function (row) {
      const studentId = row.user_id || row.student_code;
      const cohort = (row.class_id || '').slice(0, 2);
      const avatar = window.UTTAvatar && window.UTTAvatar.normalizePath
        ? window.UTTAvatar.normalizePath(row.avatar || row.avt || '')
        : '/BAITAPLON/client/Public/Picture/avatar/default.png';
      return `
        <tr>
          <td style="text-align:center; font-weight: 800; color: var(--primary); font-family: monospace; font-size: 0.8rem;">${escapeHtml(row.student_code || studentId)}</td>
          <td>
            <div style="display:flex; align-items:center; gap:12px;">
              <div style="width:40px; height:40px; border-radius:12px; background:url('${escapeHtml(avatar)}') center/cover no-repeat; border:1px solid #e2e8f0; flex:none;"></div>
              <div style="display:flex; flex-direction:column; min-width:0;">
                <strong style="color: var(--secondary); font-size: 0.82rem;">${escapeHtml(row.name)}</strong>
                <span style="font-size: 0.72rem; color: var(--text-muted);">${escapeHtml(row.email || '--')}</span>
              </div>
            </div>
          </td>
          <td>
            <div style="display:flex; flex-direction:column;">
              <span style="font-weight: 750; font-size: 0.78rem;">${escapeHtml(row.class_name || row.class_id || '--')}</span>
              <span style="font-size: 0.68rem; color: var(--text-muted);">${escapeHtml(row.ten_nganh || '--')}</span>
            </div>
          </td>
          <td><span style="font-size: 0.75rem; font-weight: 750; color: var(--secondary);">${escapeHtml(row.faculty_name || '--')}</span></td>
          <td style="text-align:center; font-weight: 750; font-size: 0.75rem;">${escapeHtml(cohort || '--')}</td>
          <td style="text-align:center;"><span class="mini-badge badge-success-mini">${escapeHtml(row.status || 'Đang học')}</span></td>
          <td style="text-align:right;">
            <div style="display:flex; justify-content:flex-end; gap:6px;">
              <button type="button" class="btn-icon-link edit" data-student-edit="${escapeHtml(studentId)}" title="Chỉnh sửa hồ sơ">
                <span class="material-symbols-outlined" style="font-size:18px;">edit</span>
              </button>
              <button type="button" class="btn-icon-link delete" data-student-delete="${escapeHtml(studentId)}" title="Xóa sinh viên">
                <span class="material-symbols-outlined" style="font-size:18px;">delete</span>
              </button>
            </div>
          </td>
        </tr>`;
    }).join('');
    totalEl.innerHTML = 'Tổng cộng: <span style="color: var(--primary);">' + rows.length + '</span> sinh viên';
  }

  async function loadRows() {
    const res = await window.UTTRest.api('/admins/students' + window.UTTRest.toQuery(currentFilters()));
    renderRows(res.data || []);
  }

  async function reloadAll() {
    await loadMeta();
    await loadRows();
  }

  async function editStudent(studentId) {
    window.location.href = '/BAITAPLON/client/Admin_Sinhvien/Edit/' + encodeURIComponent(studentId);
  }

  async function deleteStudent(studentId) {
    if (!confirm('Xác nhận xóa sinh viên này?')) {
      return;
    }
    await window.UTTRest.api('/admins/students/' + encodeURIComponent(studentId), {
      method: 'DELETE'
    });
    await loadRows();
  }

  async function createStudent() {
    const userId = prompt('Mã sinh viên / user_id:');
    if (!userId) return;
    const name = prompt('Họ tên:');
    if (!name) return;
    const email = prompt('Email:');
    if (!email) return;
    const password = prompt('Mật khẩu mặc định:', '123456');
    if (!password) return;
    const gender = prompt('Giới tính:', 'Nam') || '';
    const birthday = prompt('Ngày sinh (YYYY-MM-DD):', '2005-01-01') || '';
    const phone = prompt('Số điện thoại:', '') || '';
    const address = prompt('Địa chỉ:', '') || '';
    const selectedFacultyOption = facultySelect.options[facultySelect.selectedIndex] || null;
    const selectedClassOption = classSelect.options[classSelect.selectedIndex] || null;
    const facultyName = (selectedFacultyOption && selectedFacultyOption.text && facultySelect.value)
      ? selectedFacultyOption.text
      : (prompt('Tên khoa:', 'Khoa CNTT') || '');
    if (!facultyName) return;
    const className = (selectedClassOption && selectedClassOption.text && classSelect.value)
      ? selectedClassOption.text
      : (prompt('Tên lớp hành chính:', '') || '');
    if (!className) return;
    await window.UTTRest.api('/admins/students', {
      method: 'POST',
      body: {
        user_id: userId,
        student_code: userId,
        name: name,
        email: email,
        password: password,
        gender: gender,
        birthday: birthday,
        phone: phone,
        address: address,
        faculty_name: facultyName,
        class_name: className,
        study_status: 'Đang học'
      }
    });
    await reloadAll();
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    try {
      await reloadAll();
    } catch (error) {
      alert(error.message);
    }
  });

  facultySelect.addEventListener('change', function () {
    majorSelect.value = '';
    classSelect.value = '';
    loadMeta()
      .then(loadRows)
      .catch(function (error) {
        alert(error.message);
      });
  });

  majorSelect.addEventListener('change', function () {
    classSelect.value = '';
    loadMeta()
      .then(loadRows)
      .catch(function (error) {
        alert(error.message);
      });
  });

  classSelect.addEventListener('change', function () {
    loadRows().catch(function (error) {
      alert(error.message);
    });
  });

  exportBtn.addEventListener('click', async function (event) {
    event.preventDefault();
    try {
      await window.UTTRest.download('/admins/students/export' + window.UTTRest.toQuery(currentFilters()), 'admin_students.csv');
    } catch (error) {
      alert(error.message);
    }
  });

  addBtn.addEventListener('click', async function (event) {
    event.preventDefault();
    try {
      await createStudent();
    } catch (error) {
      alert(error.message);
    }
  });

  tbody.addEventListener('click', async function (event) {
    const editBtn = event.target.closest('[data-student-edit]');
    const deleteBtn = event.target.closest('[data-student-delete]');

    try {
      if (editBtn) {
        await editStudent(editBtn.getAttribute('data-student-edit'));
      }
      if (deleteBtn) {
        await deleteStudent(deleteBtn.getAttribute('data-student-delete'));
      }
    } catch (error) {
      alert(error.message);
    }
  });

  function init() {
    reloadAll().catch(function (error) {
      console.error(error);
    });
  }

  init();
})();
