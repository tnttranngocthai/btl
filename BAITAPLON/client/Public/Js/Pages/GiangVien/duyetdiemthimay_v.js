(function () {
  var form = document.getElementById('computer-exam-approval-form');
  if (!form || !window.UTTRest) return;

  var termSelect = document.getElementById('computer-exam-term');
  var courseSelect = document.getElementById('computer-exam-course');
  var classSelect = document.getElementById('computer-exam-class');
  var statusSelect = document.getElementById('computer-exam-status');
  var tbody = document.getElementById('computer-exam-approval-tbody');
  var refreshBtn = document.getElementById('computer-exam-refresh');
  var totalEl = document.getElementById('computer-exam-total');
  var pendingEl = document.getElementById('computer-exam-pending');
  var processedEl = document.getElementById('computer-exam-processed');

  var state = {
    term_id: '',
    course_id: '',
    class_id: '',
    status: 'pending_head'
  };

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function score(value) {
    if (value === null || value === undefined || value === '') return '--';
    var num = Number(value);
    return Number.isFinite(num) ? num.toFixed(1) : String(value);
  }

  function termLabel(row) {
    var termId = row.term_id || '';
    var year = row.year || row.academic_year || '';
    var termText = row.term || row.term_label || '';
    if (termText && year) return termText + ' - ' + year;
    return termId || '--';
  }

  function statusMeta(status) {
    var map = {
      pending_head: { label: 'CHỜ TRƯỞNG BM DUYỆT', bg: '#fffbeb', color: '#92400e', border: '#fde68a' },
      approved_head: { label: 'ĐÃ DUYỆT', bg: '#ecfdf5', color: '#047857', border: '#bbf7d0' },
      rejected_head: { label: 'ĐÃ TỪ CHỐI', bg: '#fef2f2', color: '#b91c1c', border: '#fecaca' }
    };
    return map[status] || { label: status || '--', bg: '#f1f5f9', color: '#64748b', border: '#cbd5e1' };
  }

  function renderOptions(select, rows, valueKey, labelFn, placeholder, selectedValue) {
    if (!select) return;
    var html = ['<option value="">' + escapeHtml(placeholder) + '</option>'];
    (rows || []).forEach(function (row) {
      var value = row[valueKey] || '';
      var label = typeof labelFn === 'function' ? labelFn(row) : (row[labelFn] || value);
      html.push('<option value="' + escapeHtml(value) + '" ' + (String(value) === String(selectedValue) ? 'selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function renderPlaceholder(message) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:3rem 1rem; color:#64748b; font-weight:800;">' + escapeHtml(message) + '</td></tr>';
  }

  function renderSummary(summary) {
    var data = summary || {};
    var pending = Number(data.pending || 0);
    var approved = Number(data.approved || 0);
    var rejected = Number(data.rejected || 0);
    totalEl.textContent = String(Number(data.total || 0));
    pendingEl.textContent = String(pending);
    processedEl.textContent = String(approved + rejected);
  }

  function renderRows(rows) {
    if (!rows || !rows.length) {
      renderPlaceholder('Không có điểm thi máy phù hợp bộ lọc hoặc tài khoản này không phải trưởng bộ môn của học phần.');
      return;
    }

    tbody.innerHTML = rows.map(function (row) {
      var meta = statusMeta(row.import_status);
      var pending = String(row.import_status || '') === 'pending_head';
      var actionHtml = pending
        ? '<button type="button" class="btn btn-primary btn-sm computer-exam-approve" style="height:32px; border-radius:8px; font-weight:900;">DUYỆT</button>' +
          '<button type="button" class="btn btn-outline btn-sm computer-exam-reject" style="height:32px; border-radius:8px; font-weight:900; border-color:#ef4444; color:#b91c1c;">TỪ CHỐI</button>'
        : '<span style="font-size:0.72rem; color:#64748b; font-weight:800;">Đã xử lý</span>';

      return '<tr data-offering="' + escapeHtml(row.offering_id || '') + '" data-student="' + escapeHtml(row.student_id || '') + '">' +
        '<td><div style="font-weight:900; color:var(--secondary);">' + escapeHtml(row.student_name || row.student_id || '') + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace; font-weight:800;">' + escapeHtml(row.student_id || '') + '</div></td>' +
        '<td><div style="font-weight:900; color:#1e293b;">' + escapeHtml(row.course_id || '') + ' - ' + escapeHtml(row.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b; font-weight:800;">' + escapeHtml(row.class_id || '') + ' • ' + escapeHtml(row.term_id || '') + '</div><div style="font-size:0.68rem; color:#9a3412; font-weight:800;">GV phụ trách: ' + escapeHtml(row.teacher_name || row.teacher_id || '--') + '</div></td>' +
        '<td style="font-size:0.76rem; color:#334155; font-weight:800;">CC: ' + score(row.attendance_score) + '<br>GK: ' + score(row.midterm_score) + '<br>CK: ' + score(row.final_score) + '<br>TK: ' + score(row.total10) + '</td>' +
        '<td style="font-size:0.78rem; color:#7c2d12; font-weight:900; background:#fff7ed;">GK: ' + score(row.imported_midterm_score) + '<br>CK: ' + score(row.imported_final_score) + '</td>' +
        '<td><span style="display:inline-flex; padding:6px 10px; border-radius:999px; background:' + meta.bg + '; color:' + meta.color + '; border:1px solid ' + meta.border + '; font-size:0.68rem; font-weight:950;">' + escapeHtml(meta.label) + '</span><div style="margin-top:5px; font-size:0.68rem; color:#64748b; font-weight:700;">Import: ' + escapeHtml(row.imported_at || '--') + '</div></td>' +
        '<td style="text-align:right;"><div style="display:flex; justify-content:flex-end; gap:6px;">' + actionHtml + '</div></td>' +
      '</tr>';
    }).join('');
  }

  function readStateFromInputs() {
    state.term_id = termSelect.value || '';
    state.course_id = courseSelect.value || '';
    state.class_id = classSelect.value || '';
    state.status = statusSelect.value || 'pending_head';
  }

  async function loadData() {
    readStateFromInputs();
    renderPlaceholder('Đang tải danh sách điểm thi máy...');
    var res = await UTTRest.api('/teachers/computer-exam-approvals' + UTTRest.toQuery(state));
    var data = res.data || {};
    var filters = data.filters || {};
    renderOptions(termSelect, filters.terms || [], 'term_id', termLabel, 'Tất cả học kỳ', state.term_id);
    renderOptions(courseSelect, filters.courses || [], 'course_id', function (row) {
      return (row.course_id || '') + ' - ' + (row.course_name || '');
    }, 'Tất cả học phần', state.course_id);
    renderOptions(classSelect, filters.classes || [], 'class_id', function (row) {
      return (row.class_id || '') + ' - ' + (row.class_name || '');
    }, 'Tất cả lớp', state.class_id);
    statusSelect.value = state.status;
    renderSummary(data.summary || {});
    renderRows(data.rows || []);
  }

  async function decide(row, action) {
    var offeringId = row.getAttribute('data-offering') || '';
    var studentId = row.getAttribute('data-student') || '';
    var note = action === 'approve' ? 'Truong bo mon duyet diem thi may' : 'Truong bo mon tu choi diem thi may';
    var endpoint = '/teachers/offerings/' + encodeURIComponent(offeringId) + '/students/' + encodeURIComponent(studentId) + '/exam-scores/' + action;
    await UTTRest.api(endpoint, {
      method: 'POST',
      body: { note: note }
    });
    await loadData();
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    loadData().catch(function (error) {
      renderPlaceholder(error.message || 'Không thể tải danh sách điểm thi máy.');
    });
  });

  [termSelect, courseSelect].forEach(function (select) {
    select.addEventListener('change', function () {
      if (select === termSelect) {
        state.course_id = '';
        state.class_id = '';
        courseSelect.value = '';
        classSelect.value = '';
      } else {
        state.class_id = '';
        classSelect.value = '';
      }
      loadData().catch(function (error) {
        renderPlaceholder(error.message || 'Không thể tải dữ liệu.');
      });
    });
  });

  [classSelect, statusSelect].forEach(function (select) {
    select.addEventListener('change', function () {
      loadData().catch(function (error) {
        renderPlaceholder(error.message || 'Không thể tải dữ liệu.');
      });
    });
  });

  refreshBtn.addEventListener('click', function () {
    loadData().catch(function (error) {
      renderPlaceholder(error.message || 'Không thể tải dữ liệu.');
    });
  });

  tbody.addEventListener('click', function (event) {
    var approveBtn = event.target.closest('.computer-exam-approve');
    var rejectBtn = event.target.closest('.computer-exam-reject');
    if (!approveBtn && !rejectBtn) return;
    var row = event.target.closest('tr');
    if (!row) return;
    var action = approveBtn ? 'approve' : 'reject';
    decide(row, action).catch(function (error) {
      alert(error.message || 'Không thể xử lý điểm thi máy.');
    });
  });

  loadData().catch(function (error) {
    renderPlaceholder(error.message || 'Không thể tải danh sách điểm thi máy.');
  });
})();
