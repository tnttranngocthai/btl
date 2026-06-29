(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_Department_v') return;

  const form = document.getElementById('admin-departments-form');
  const assignmentIdInput = document.getElementById('admin-departments-assignment-id');
  const departmentSelect = document.getElementById('admin-departments-department');
  const userSelect = document.getElementById('admin-departments-user');
  const displayNameInput = document.getElementById('admin-departments-display-name');
  const titleInput = document.getElementById('admin-departments-title');
  const responsibilityInput = document.getElementById('admin-departments-responsibility');
  const primaryInput = document.getElementById('admin-departments-primary');
  const submitButton = document.getElementById('admin-departments-submit');
  const assignmentsTbody = document.getElementById('admin-departments-assignments');
  const logsTbody = document.getElementById('admin-departments-logs');
  const formCard = document.getElementById('assignment-form');
  if (!form || !departmentSelect || !userSelect || !assignmentsTbody || !logsTbody) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatDate(value) {
    if (!value) return '--';
    const date = new Date(value.replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return escapeHtml(value);
    return date.toLocaleString('vi-VN');
  }

  function renderOptions(select, rows, valueKey, labelBuilder, placeholder) {
    const current = select.value;
    const html = ['<option value="">' + placeholder + '</option>'];
    (rows || []).forEach(function (row) {
      const value = row[valueKey] || '';
      if (!value) return;
      html.push('<option value="' + escapeHtml(value) + '">' + escapeHtml(labelBuilder(row)) + '</option>');
    });
    select.innerHTML = html.join('');
    if (current) select.value = current;
  }

  function resetForm() {
    assignmentIdInput.value = '0';
    form.reset();
    submitButton.textContent = 'LƯU';
    if (formCard) formCard.style.border = '1px solid #e2e8f0';
  }

  function fillForm(row) {
    assignmentIdInput.value = String(row.id || 0);
    departmentSelect.value = row.department_id || '';
    userSelect.value = row.user_id || '';
    displayNameInput.value = row.display_name || '';
    titleInput.value = row.title || '';
    responsibilityInput.value = row.responsibility || '';
    primaryInput.checked = String(row.is_primary || 0) === '1';
    submitButton.textContent = 'CẬP NHẬT';
    if (formCard) {
      formCard.style.border = '2px solid #2563eb';
      formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    displayNameInput.focus();
  }

  function renderAssignments(rows) {
    if (!rows.length) {
      assignmentsTbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:2rem 1rem; color:#64748b;">Chưa có phân công phòng ban nào.</td></tr>';
      return;
    }
    assignmentsTbody.innerHTML = rows.map(function (item) {
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(item.department_name || item.department_id) + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(item.department_code || '') + '</div></td>' +
        '<td><div style="font-size:0.78rem; font-weight:900; color:#1e293b;">' + escapeHtml(item.display_name || item.admin_name || item.user_id) + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(item.title || '--') + '</div></td>' +
        '<td><div style="font-size:0.78rem; font-weight:800; color:#1e293b;">' + escapeHtml(item.admin_name || item.user_id) + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(item.user_id || '') + '</div></td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(item.responsibility || '--') + (String(item.is_primary || 0) === '1' ? '<div style="font-size:0.68rem; color:#0f766e; font-weight:900;">ĐẦU MỐI CHÍNH</div>' : '') + '</td>' +
        '<td style="font-size:0.72rem; color:#64748b; font-weight:800;">' + formatDate(item.assigned_at) + '</td>' +
        '<td style="text-align:right;">' +
          '<button type="button" class="btn btn-primary btn-sm" data-dept-edit="' + escapeHtml(item.id) + '" style="height:32px; border-radius:8px; font-weight:900; margin-right:6px;">SỬA</button>' +
          '<button type="button" class="btn btn-outline btn-sm" data-dept-delete="' + escapeHtml(item.id) + '" style="height:32px; border-radius:8px; font-weight:900;">GỠ</button>' +
        '</td>' +
      '</tr>';
    }).join('');
  }

  function renderLogs(rows) {
    if (!rows.length) {
      logsTbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:2rem 1rem; color:#64748b;">Chưa có nhật ký phân công phòng ban.</td></tr>';
      return;
    }
    logsTbody.innerHTML = rows.map(function (log) {
      return '<tr>' +
        '<td style="font-size:0.74rem; font-weight:800; color:#1e293b;">' + escapeHtml(log.department_name || log.department_id || '--') + '</td>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;">' + escapeHtml(log.admin_name || log.user_id || '--') + '</td>' +
        '<td style="font-size:0.72rem; color:#2563eb; font-weight:900;">' + escapeHtml(log.action_code || '--') + '</td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(log.changed_by_name || log.changed_by || '--') + '</td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(log.note || '--') + '</td>' +
        '<td style="text-align:right; font-size:0.72rem; color:#64748b; font-weight:800;">' + formatDate(log.changed_at) + '</td>' +
      '</tr>';
    }).join('');
  }

  async function loadMeta() {
    const res = await UTTRest.api('/admins/departments');
    const data = res.data || {};
    renderOptions(departmentSelect, data.departments || [], 'department_id', function (row) {
      return row.department_name || row.department_id;
    }, '-- Chọn phòng --');
    renderOptions(userSelect, data.admins || [], 'user_id', function (row) {
      const name = row.admin_name || row.name || row.user_id;
      return name + ' (' + (row.user_id || '') + ')';
    }, '-- Chọn admin --');
  }

  async function loadRows() {
    const [assignmentsRes, logsRes] = await Promise.all([
      UTTRest.api('/admins/departments/assignments'),
      UTTRest.api('/admins/departments/logs')
    ]);
    renderAssignments(assignmentsRes.data || []);
    renderLogs(logsRes.data || []);
  }

  async function refresh() {
    await loadMeta();
    await loadRows();
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    const id = Number(assignmentIdInput.value || 0);
    const payload = {
      department_id: departmentSelect.value,
      user_id: userSelect.value,
      display_name: displayNameInput.value.trim(),
      title: titleInput.value.trim(),
      responsibility: responsibilityInput.value.trim(),
      is_primary: primaryInput.checked ? 1 : 0
    };

    try {
      if (id > 0) {
        await UTTRest.api('/admins/departments/assignments/' + encodeURIComponent(id), { method: 'PATCH', body: payload });
        alert('Đã cập nhật phân công phòng ban.');
      } else {
        await UTTRest.api('/admins/departments/assignments', { method: 'POST', body: payload });
        alert('Đã thêm phân công phòng ban.');
      }
      resetForm();
      await refresh();
    } catch (error) {
      alert(error.message || 'Không thể lưu phân công phòng ban.');
    }
  });

  assignmentsTbody.addEventListener('click', async function (event) {
    const editBtn = event.target.closest('[data-dept-edit]');
    const deleteBtn = event.target.closest('[data-dept-delete]');
    try {
      if (editBtn) {
        const id = editBtn.getAttribute('data-dept-edit');
        const res = await UTTRest.api('/admins/departments/assignments/' + encodeURIComponent(id));
        fillForm(res.data || {});
      }
      if (deleteBtn) {
        const id = deleteBtn.getAttribute('data-dept-delete');
        if (!confirm('Gỡ phân công phòng ban này?')) return;
        await UTTRest.api('/admins/departments/assignments/' + encodeURIComponent(id), { method: 'DELETE' });
        alert('Đã gỡ phân công phòng ban.');
        resetForm();
        await refresh();
      }
    } catch (error) {
      alert(error.message || 'Không thể thao tác với phân công phòng ban.');
    }
  });

  refresh().catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải dữ liệu phòng ban.');
  });
})();
