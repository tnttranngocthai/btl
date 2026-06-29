(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_quanlygiaovien_v') {
    return;
  }

  const form = document.getElementById('admin-teachers-form');
  const keywordInput = document.getElementById('admin-teachers-keyword');
  const facultySelect = document.getElementById('admin-teachers-faculty');
  const tbody = document.getElementById('admin-teachers-tbody');
  const exportBtn = document.getElementById('admin-teachers-export');
  const addBtn = document.getElementById('admin-teachers-add');

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderFacultyOptions(rows) {
    const current = facultySelect.value;
    facultySelect.innerHTML = '<option value="">-- Tất cả khoa / viện --</option>' + (rows || []).map(function (row) {
      return '<option value="' + escapeHtml(row.faculty_id) + '">' + escapeHtml(row.faculty_name) + '</option>';
    }).join('');
    if (current) {
      facultySelect.value = current;
    }
  }

  function currentFilters() {
    return {
      keyword: keywordInput.value.trim(),
      faculty_id: facultySelect.value
    };
  }

  async function loadMeta() {
    const res = await window.UTTRest.api('/admins/teachers/meta');
    renderFacultyOptions((res.data && res.data.faculties) || []);
  }

  function renderRows(rows) {
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 4rem 1rem; color: var(--text-muted); font-size: 0.85rem;">Không tìm thấy dữ liệu.</td></tr>';
      return;
    }

    tbody.innerHTML = rows.map(function (row) {
      const teacherId = row.user_id || row.teacher_code;
      const head = String(row.is_department_head || '0') === '1';
      const statusClass = (row.work_status === 'Đang công tác') ? 'badge-success-mini' : 'badge-warning-mini';
      const avatar = window.UTTAvatar && window.UTTAvatar.normalizePath
        ? window.UTTAvatar.normalizePath(row.avatar || row.avt || '')
        : '/BAITAPLON/client/Public/Picture/avatar/default.png';
      return `
        <tr>
          <td>
            <div style="display:flex; align-items:center; gap:12px;">
              <div style="width:40px; height:40px; border-radius:12px; background:url('${escapeHtml(avatar)}') center/cover no-repeat; border:1px solid #e2e8f0; flex:none;"></div>
              <div style="display:flex; flex-direction:column; min-width:0;">
                <strong style="color: var(--secondary); font-size: 0.82rem;">${escapeHtml(row.name)}</strong>
                <span style="font-size: 0.72rem; color: var(--text-muted);">${escapeHtml(row.email || '--')}</span>
              </div>
            </div>
          </td>
          <td style="text-align:center; font-weight: 800; color: var(--primary); font-family: monospace; font-size: 0.8rem;">${escapeHtml(row.teacher_code || teacherId)}</td>
          <td><span style="font-weight:700; font-size:0.75rem;">${escapeHtml(row.degree || '--')}</span></td>
          <td><span style="font-size:0.75rem; font-weight:700; color:var(--secondary);">${escapeHtml(row.faculty_name || '--')}</span></td>
          <td>
            <div style="font-size:0.74rem; color:var(--secondary); font-weight:800;">${escapeHtml(row.department_name || '---')}</div>
            ${head ? '<div style="font-size:0.68rem; color:#7c3aed; font-weight:900;">TRUONG BO MON</div>' : ''}
          </td>
          <td style="text-align:center;"><span class="mini-badge ${statusClass}">${escapeHtml(row.work_status || '--')}</span></td>
          <td style="text-align:center;">
            <button type="button" class="btn-icon-link" data-teacher-schedule="${escapeHtml(teacherId)}" title="Xem lịch giảng dạy">
              <span class="material-symbols-outlined" style="font-size:18px;">calendar_month</span>
            </button>
          </td>
          <td style="text-align:right;">
            <div style="display:flex; justify-content:flex-end; gap:6px;">
              <button type="button" class="btn-icon-link edit" data-teacher-edit="${escapeHtml(teacherId)}" title="Chỉnh sửa">
                <span class="material-symbols-outlined" style="font-size:18px;">edit</span>
              </button>
              <button type="button" class="btn-icon-link delete" data-teacher-delete="${escapeHtml(teacherId)}" title="Xóa">
                <span class="material-symbols-outlined" style="font-size:18px;">delete</span>
              </button>
            </div>
          </td>
        </tr>`;
    }).join('');
  }

  async function loadRows() {
    const res = await window.UTTRest.api('/admins/teachers' + window.UTTRest.toQuery(currentFilters()));
    renderRows(res.data || []);
  }

  async function reloadAll() {
    await loadMeta();
    await loadRows();
  }

  async function createTeacher() {
    const teacherId = prompt('Mã giảng viên:', '');
    if (!teacherId) return;
    const name = prompt('Họ tên:', '');
    if (!name) return;
    const email = prompt('Email:', '');
    if (!email) return;
    const password = prompt('Mật khẩu mặc định:', '123456');
    if (!password) return;
    const degree = prompt('Học vị:', 'Thạc sĩ') || '';
    const gender = prompt('Giới tính:', 'Nam') || '';
    const birthday = prompt('Ngày sinh (YYYY-MM-DD):', '1980-01-01') || '';
    const phone = prompt('Số điện thoại:', '') || '';
    const address = prompt('Địa chỉ:', '') || '';
    const facultyId = facultySelect.value || prompt('faculty_id:', 'F001');
    if (!facultyId) return;
    const departmentId = prompt('department_id:', 'BM_CNTT') || '';
    const isHead = confirm('Đặt làm trưởng bộ môn?');

    await window.UTTRest.api('/admins/teachers', {
      method: 'POST',
      body: {
        teacher_id: teacherId,
        email: email,
        password: password,
        name: name,
        gender: gender,
        birthday: birthday,
        phone: phone,
        address: address,
        faculty_id: facultyId,
        degree: degree,
        department_id: departmentId,
        is_department_head: isHead
      }
    });
    await loadRows();
  }

  async function editTeacher(teacherId) {
    window.location.href = '/BAITAPLON/client/Admin_Giaovien/Edit/' + encodeURIComponent(teacherId);
  }

  async function deleteTeacher(teacherId) {
    if (!confirm('Bạn có chắc muốn xóa giảng viên này?')) {
      return;
    }
    await window.UTTRest.api('/admins/teachers/' + encodeURIComponent(teacherId), {
      method: 'DELETE'
    });
    await loadRows();
  }

  async function showSchedules(teacherId) {
    window.location.href = '/BAITAPLON/client/Admin_Giaovien/LichDay/' + encodeURIComponent(teacherId);
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    try {
      await loadRows();
    } catch (error) {
      alert(error.message);
    }
  });

  facultySelect.addEventListener('change', async function () {
    try {
      await loadRows();
    } catch (error) {
      alert(error.message);
    }
  });

  exportBtn.addEventListener('click', async function (event) {
    event.preventDefault();
    try {
      await window.UTTRest.download('/admins/teachers/export' + window.UTTRest.toQuery(currentFilters()), 'admin_teachers.csv');
    } catch (error) {
      alert(error.message);
    }
  });

  addBtn.addEventListener('click', async function (event) {
    event.preventDefault();
    try {
      await createTeacher();
    } catch (error) {
      alert(error.message);
    }
  });

  tbody.addEventListener('click', async function (event) {
    const editBtn = event.target.closest('[data-teacher-edit]');
    const deleteBtn = event.target.closest('[data-teacher-delete]');
    const scheduleBtn = event.target.closest('[data-teacher-schedule]');
    try {
      if (editBtn) await editTeacher(editBtn.getAttribute('data-teacher-edit'));
      if (deleteBtn) await deleteTeacher(deleteBtn.getAttribute('data-teacher-delete'));
      if (scheduleBtn) await showSchedules(scheduleBtn.getAttribute('data-teacher-schedule'));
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
