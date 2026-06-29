(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'quanlysinhvien_v') {
    return;
  }

  const form = document.getElementById('teacher-student-mgmt-form');
  const keywordInput = document.getElementById('teacher-student-mgmt-keyword');
  const classSelect = document.getElementById('teacher-student-mgmt-class');
  const tbody = document.getElementById('teacher-student-mgmt-tbody');
  const countEl = document.getElementById('teacher-student-mgmt-count');
  const selectedClassEl = document.getElementById('teacher-student-mgmt-selected-class');
  const keywordLabelEl = document.getElementById('teacher-student-mgmt-keyword-label');

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function currentFilters() {
    return {
      keyword: keywordInput ? keywordInput.value.trim() : '',
      offering_id: classSelect ? classSelect.value : ''
    };
  }

  function renderOfferings(rows, selectedValue) {
    if (!classSelect) return;
    const html = ['<option value="">-- Tất cả các lớp --</option>'];
    const grouped = {};
    (rows || []).forEach(function (row) {
      const courseId = row.course_id || '';
      const termId = row.term_id || '';
      if (!courseId || !termId) return;
      const key = termId + '::' + courseId;
      if (!grouped[key]) {
        grouped[key] = {
          value: 'course::' + termId + '::' + courseId,
          course_id: courseId,
          course_name: row.course_name || '',
          term_id: termId,
          classes: []
        };
      }
      if (row.lop_hoc && grouped[key].classes.indexOf(row.lop_hoc) === -1) {
        grouped[key].classes.push(row.lop_hoc);
      }
    });
    Object.keys(grouped).forEach(function (key) {
      const row = grouped[key];
      const classText = row.classes.length ? (row.classes.length + ' lớp: ' + row.classes.join(', ')) : 'Chưa có lớp';
      const label = [row.course_id || '', row.course_name || '', classText, row.term_id || '']
        .filter(Boolean)
        .join(' • ');
      html.push('<option value="' + escapeHtml(row.value) + '">' + escapeHtml(label || row.value) + '</option>');
    });
    classSelect.innerHTML = html.join('');
    if (selectedValue) {
      classSelect.value = selectedValue;
    }
  }

  function renderRows(rows) {
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 4rem; color: var(--text-muted);">Không tìm thấy sinh viên nào phù hợp.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (row, index) {
      const studentId = row.ma_sv || row.user_id || '';
      const offeringId = row.offering_id || '';
      const classId = row.lop_hoc || '';
      const status = row.trang_thai || '';
      return '' +
        '<tr>' +
          '<td style="text-align: center; color: var(--text-muted); font-size: 0.75rem;">' + escapeHtml(String(index + 1).padStart(2, '0')) + '</td>' +
          '<td><div style="display:flex; flex-direction:column;"><span style="font-weight:850; color: var(--secondary); font-size:0.85rem;">' + escapeHtml(row.ten_sv || '') + '</span><span style="font-size:0.7rem; color: var(--text-muted);">' + escapeHtml(row.email || '') + '</span></div></td>' +
          '<td><span style="font-family: monospace; font-weight: 800; color: var(--secondary); background: #f1f5f9; padding: 2px 7px; border-radius: 5px;">' + escapeHtml(studentId) + '</span></td>' +
          '<td><span style="font-weight: 800; color: var(--secondary);">' + escapeHtml(row.course_id || '') + ' - ' + escapeHtml(row.course_name || '') + '</span><br><span style="font-size: 0.72rem; color: var(--text-muted); font-family: monospace;">' + escapeHtml(classId) + ' • ' + escapeHtml(row.term_id || '') + '</span></td>' +
          '<td><span style="font-size: 0.8rem; color: var(--secondary);">' + escapeHtml(row.ngay_sinh || '--') + '</span></td>' +
          '<td style="text-align:center;"><span style="font-size: 0.65rem; font-weight: 900; background: #def7ec; color: #03543f; padding: 4px 10px; border-radius: 6px; text-transform: uppercase;">' + escapeHtml(status) + '</span></td>' +
          '<td style="text-align:right;"><div style="display:flex; justify-content:flex-end; gap:6px;">' +
            '<button type="button" class="btn-icon" data-enrollment-edit="' + escapeHtml(studentId) + '" data-offering-id="' + escapeHtml(offeringId) + '" data-class-id="' + escapeHtml(classId) + '" data-status="' + escapeHtml(status) + '" style="background:#f0fdf4; color:#16a34a; width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; border:none; cursor:pointer;">' +
              '<span class="material-symbols-outlined" style="font-size:18px;">edit_note</span>' +
            '</button>' +
            '<button type="button" class="btn-icon" data-enrollment-delete="' + escapeHtml(studentId) + '" data-offering-id="' + escapeHtml(offeringId) + '" style="background:#fef2f2; color:#ef4444; width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; border:none; cursor:pointer;">' +
              '<span class="material-symbols-outlined" style="font-size:18px;">delete_forever</span>' +
            '</button>' +
          '</div></td>' +
        '</tr>';
    }).join('');
  }

  async function loadRows() {
    const filters = currentFilters();
    const res = await window.UTTRest.api('/teachers/student-management' + window.UTTRest.toQuery(filters));
    const data = res.data || {};
    renderOfferings(data.offerings || [], data.selected_offering || filters.offering_id);
    renderRows(data.students || []);
    if (countEl) countEl.textContent = String((data.students || []).length);
    if (selectedClassEl) selectedClassEl.textContent = data.selected_label || 'Tất cả lớp';
    if (keywordLabelEl) keywordLabelEl.textContent = data.keyword || '--';
  }

  async function editEnrollment(button) {
    const studentId = button.getAttribute('data-enrollment-edit');
    const offeringId = button.getAttribute('data-offering-id');
    if (!studentId || !offeringId) return;
    window.location.href = '/BAITAPLON/client/quanlysinhvien/sua/' + encodeURIComponent(studentId) + '/' + encodeURIComponent(offeringId);
  }

  async function deleteEnrollment(button) {
    const studentId = button.getAttribute('data-enrollment-delete');
    const offeringId = button.getAttribute('data-offering-id');
    if (!confirm('Xác nhận xóa sinh viên khỏi lớp học phần này?')) return;
    await window.UTTRest.api('/teachers/offerings/' + encodeURIComponent(offeringId) + '/students/' + encodeURIComponent(studentId) + '/enrollment', {
      method: 'DELETE'
    });
    await loadRows();
  }

  if (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      loadRows().catch(function (error) { alert(error.message); });
    });
  }

  if (tbody) {
    tbody.addEventListener('click', function (event) {
      const editButton = event.target.closest('[data-enrollment-edit]');
      const deleteButton = event.target.closest('[data-enrollment-delete]');
      Promise.resolve()
        .then(function () {
          if (editButton) return editEnrollment(editButton);
          if (deleteButton) return deleteEnrollment(deleteButton);
          return null;
        })
        .catch(function (error) {
          alert(error.message);
        });
    });
  }

  loadRows().catch(function (error) {
    console.error(error);
  });
})();
