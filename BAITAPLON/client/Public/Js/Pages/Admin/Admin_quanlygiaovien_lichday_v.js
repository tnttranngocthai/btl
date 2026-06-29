(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_quanlygiaovien_lichday_v') return;

  const page = document.getElementById('admin-teacher-schedules-page');
  const form = document.getElementById('admin-teacher-schedules-form');
  const termSelect = document.getElementById('admin-teacher-schedules-term');
  const classSelect = document.getElementById('admin-teacher-schedules-class');
  const tbody = document.getElementById('admin-teacher-schedules-tbody');
  const teacherNameEl = document.getElementById('admin-teacher-schedules-name');
  const teacherCodeEl = document.getElementById('admin-teacher-schedules-code');
  const teacherFacultyEl = document.getElementById('admin-teacher-schedules-faculty');
  if (!page || !form || !termSelect || !classSelect || !tbody) return;

  const teacherId = page.getAttribute('data-teacher-id');
  if (!teacherId) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderOptions(select, rows, valueKey, labelBuilder, placeholder, selectedValue) {
    const html = ['<option value="' + escapeHtml(selectedValue === 'Tất cả' || selectedValue === 'Tất cả lớp' ? '' : '') + '">' + placeholder + '</option>'];
    (rows || []).forEach(function (row) {
      const value = row[valueKey] || '';
      if (!value) return;
      html.push('<option value="' + escapeHtml(value) + '" ' + (String(selectedValue) === String(value) ? 'selected' : '') + '>' + escapeHtml(labelBuilder(row)) + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function renderRows(rows) {
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; padding: 4rem 1rem; color: var(--text-muted); font-size: 0.8rem;">Chưa có lịch dạy được phân công.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (row) {
      const status = row.system_status || 'COMPLETED';
      let label = 'HOÀN THÀNH';
      let cls = 'muted';
      if (status === 'ACTIVE') {
        label = 'ĐANG DẠY';
        cls = 'success';
      } else if (status === 'UPCOMING') {
        label = 'SẮP TỚI';
        cls = 'warning';
      }
      return '<tr>' +
        '<td style="text-align:center;"><span style="background:#f1f5f9; padding:4px 10px; border-radius:6px; font-weight:900; font-size:0.85rem; color:var(--secondary);">' + escapeHtml(row.term || '--') + '</span></td>' +
        '<td><div style="display:flex; flex-direction:column;"><strong style="color:var(--secondary); font-size:0.85rem; font-weight:800;">' + escapeHtml(row.course_name || '--') + '</strong><div style="margin-top:4px;"><span class="credit-badge" style="font-size:0.65rem; padding:1px 6px;">LỚP: ' + escapeHtml(row.class_name || row.class_id || '--') + '</span></div></div></td>' +
        '<td style="text-align:center;"><span style="font-family: monospace; font-weight: 800; color: var(--secondary); background: #f8fafc; padding: 3px 8px; border-radius: 4px; border: 1px solid #e2e8f0; font-size: 0.75rem;">' + escapeHtml(row.course_id || '--') + '</span></td>' +
        '<td style="text-align:center;"><span class="mini-badge-status ' + cls + '">' + label + '</span></td>' +
      '</tr>';
    }).join('');
  }

  function renderTeacherMeta(teacher) {
    if (!teacher) return;
    if (teacherNameEl) teacherNameEl.textContent = 'GV: ' + (teacher.name || 'Giảng viên');
    if (teacherCodeEl) teacherCodeEl.textContent = '#' + (teacher.teacher_code || teacherId || '--');
    if (teacherFacultyEl) {
      teacherFacultyEl.innerHTML = '<span class="material-symbols-outlined" style="font-size: 16px; color: var(--primary);">account_balance</span>' +
        escapeHtml(teacher.faculty_name || 'N/A');
    }
  }

  async function refresh() {
    const termId = termSelect.value || 'Tất cả';
    const classId = classSelect.value || 'Tất cả lớp';
    const res = await UTTRest.api('/admins/teachers/' + encodeURIComponent(teacherId) + '/schedules' + UTTRest.toQuery({
      term_id: termId,
      class_id: classId
    }));
    const data = res.data || {};
    renderTeacherMeta(data.teacher || null);
    renderOptions(termSelect, data.terms || [], 'term_id', function (row) {
      return 'Kỳ ' + (row.term || row.term_id || '--') + ' (' + (row.year || '--') + ')';
    }, 'Tất cả các học kỳ', data.selected_term || 'Tất cả');
    renderOptions(classSelect, data.classes || [], 'class_id', function (row) {
      return 'Lớp: ' + (row.class_name || row.class_id || '--');
    }, 'Tất cả lớp được phân công', data.selected_class || 'Tất cả lớp');
    renderRows(data.schedules || []);
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    refresh().catch(function (error) {
      alert(error.message || 'Không thể tải lịch dạy.');
    });
  });

  termSelect.addEventListener('change', function () {
    refresh().catch(function (error) {
      alert(error.message || 'Không thể tải lịch dạy.');
    });
  });

  classSelect.addEventListener('change', function () {
    refresh().catch(function (error) {
      alert(error.message || 'Không thể tải lịch dạy.');
    });
  });

  refresh().catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải lịch dạy.');
  });
})();
