(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'nhapdiemcuoikybomon_v') return;

  var state = {
    term_id: '',
    course_id: '',
    class_id: '',
    teacher_id: '',
    policy: {
      attendance_weight: 0.1,
      midterm_weight: 0.3,
      final_weight: 0.6
    }
  };

  try {
    var initialParams = new URLSearchParams(window.location.search || '');
    state.term_id = initialParams.get('term_id') || '';
    state.course_id = initialParams.get('course_id') || '';
    state.class_id = initialParams.get('class_id') || '';
    state.teacher_id = initialParams.get('teacher_id') || '';
  } catch (_) {}

  var els = {
    banner: document.getElementById('department-final-window-banner'),
    form: document.getElementById('department-final-filter-form'),
    term: document.getElementById('department-final-term'),
    course: document.getElementById('department-final-course'),
    teacher: document.getElementById('department-final-teacher'),
    classSelect: document.getElementById('department-final-class'),
    totalOfferings: document.getElementById('department-final-total-offerings'),
    pendingOfferings: document.getElementById('department-final-pending-offerings'),
    lockedOfferings: document.getElementById('department-final-locked-offerings'),
    studentCount: document.getElementById('department-final-student-count'),
    offeringsBody: document.getElementById('department-final-offerings-tbody'),
    selectedSubtitle: document.getElementById('department-final-selected-subtitle'),
    selectedTeacher: document.getElementById('department-final-selected-teacher'),
    selectedClass: document.getElementById('department-final-selected-class'),
    selectedTerm: document.getElementById('department-final-selected-term'),
    selectedStatus: document.getElementById('department-final-selected-status'),
    gradeBody: document.getElementById('department-final-grade-tbody')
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
    var parsed = Number(value);
    return Number.isFinite(parsed) ? parsed.toFixed(1) : String(value);
  }

  function clampScore(value) {
    if (value === '' || value === null || value === undefined) return '';
    var parsed = Number(value);
    if (!Number.isFinite(parsed)) return '';
    var clamped = Math.min(10, Math.max(0, parsed));
    return String(Math.round(clamped * 10) / 10);
  }

  function workflowMeta(status) {
    var map = {
      draft: { label: 'Nháp', bg: '#f8fafc', color: '#475569', border: '#cbd5e1' },
      pending: { label: 'Chờ duyệt', bg: '#fffbeb', color: '#92400e', border: '#fde68a' },
      locked: { label: 'Đã khóa', bg: '#fef2f2', color: '#b91c1c', border: '#fecaca' },
      reopened: { label: 'Mở lại', bg: '#ecfdf5', color: '#047857', border: '#bbf7d0' }
    };
    return map[String(status || 'draft')] || map.draft;
  }

  function gradeLetter(total) {
    var value = Number(total || 0);
    if (value >= 8.5) return 'A';
    if (value >= 7) return 'B';
    if (value >= 5.5) return 'C';
    if (value >= 4) return 'D';
    return 'F';
  }

  function computeTotal(student, finalValue, policy) {
    var attendance = Number(student.attendance_score || 0);
    var midterm = Number(student.midterm_score || 0);
    var finalScore = Number(finalValue || 0);
    var total =
      attendance * Number(policy.attendance_weight || 0.1) +
      midterm * Number(policy.midterm_weight || 0.3) +
      finalScore * Number(policy.final_weight || 0.6);
    return Math.round(total * 10) / 10;
  }

  function formatTermLabel(row) {
    var term = String(row.term_label || '').trim();
    var year = String(row.academic_year || row.year || '').trim();
    if (term && year) return term + ' - Năm học ' + year;
    return String(row.term_id || '--');
  }

  function renderSelect(select, rows, valueKey, labelFn, placeholder, selectedValue) {
    var html = ['<option value="">' + escapeHtml(placeholder) + '</option>'];
    (rows || []).forEach(function (row) {
      var value = row[valueKey] || '';
      if (!value) return;
      var label = typeof labelFn === 'function' ? labelFn(row) : (row[labelFn] || value);
      html.push('<option value="' + escapeHtml(value) + '"' + (String(value) === String(selectedValue) ? ' selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function renderBanner(data) {
    var windowData = data.global_window || null;
    var open = !!(windowData && Number(windowData.is_open || 0) === 1);
    var currentTerm = String(data.current_term_id || '--');
    if (open) {
      els.banner.style.background = '#ecfdf5';
      els.banner.style.color = '#166534';
      els.banner.style.borderColor = '#bbf7d0';
      els.banner.innerHTML = 'Đợt nhập điểm đang mở. Trưởng bộ môn nhập CK cho các lớp môn thường của giảng viên khác trong kỳ hiện hành <strong>' + escapeHtml(currentTerm) + '</strong>.';
    } else {
      els.banner.style.background = '#fef2f2';
      els.banner.style.color = '#991b1b';
      els.banner.style.borderColor = '#fecaca';
      els.banner.innerHTML = 'Đợt nhập điểm hiện đang đóng. Bạn chỉ xem được danh sách lớp, không nên tiếp tục nhập CK khi chưa mở đợt.';
    }
  }

  function renderStats(summary) {
    var data = summary || {};
    els.totalOfferings.textContent = String(data.total_offerings || 0);
    els.pendingOfferings.textContent = String(data.pending || 0);
    els.lockedOfferings.textContent = String(data.locked || 0);
    els.studentCount.textContent = String(data.selected_students || 0);
  }

  function renderSelectedOffering(offering) {
    if (!offering) {
      els.selectedSubtitle.textContent = 'Chưa chọn lớp học phần.';
      els.selectedTeacher.textContent = '--';
      els.selectedClass.textContent = '--';
      els.selectedTerm.textContent = '--';
      els.selectedStatus.textContent = '--';
      return;
    }

    els.selectedSubtitle.textContent = (offering.course_id || '') + ' - ' + (offering.course_name || '');
    els.selectedTeacher.textContent = (offering.teacher_name || offering.teacher_id || '--') + ' (' + (offering.teacher_id || '--') + ')';
    els.selectedClass.textContent = (offering.class_id || '--') + ' - ' + (offering.class_name || '--');
    els.selectedTerm.textContent = formatTermLabel(offering);
    els.selectedStatus.textContent = workflowMeta(offering.workflow_status).label;
  }

  function renderOfferings(rows) {
    if (!rows || !rows.length) {
      els.offeringsBody.innerHTML = '<tr><td colspan="7" class="department-final-placeholder">Không có lớp môn thường nào của giảng viên khác phù hợp với bộ lọc.</td></tr>';
      return;
    }

    els.offeringsBody.innerHTML = rows.map(function (row) {
      var selected = String(state.term_id) === String(row.term_id || '') &&
        String(state.course_id) === String(row.course_id || '') &&
        String(state.class_id) === String(row.class_id || '');
      var meta = workflowMeta(row.workflow_status);
      return '<tr class="' + (selected ? 'department-final-row-selected' : '') + '">' +
        '<td><div class="department-final-offering-code">' + escapeHtml(row.course_id || '') + '</div><div class="department-final-offering-main">' + escapeHtml(row.course_name || '') + '</div></td>' +
        '<td><div class="department-final-offering-main">' + escapeHtml(row.class_id || '') + '</div><div class="department-final-offering-sub">' + escapeHtml(row.class_name || '--') + '</div></td>' +
        '<td><div class="department-final-offering-main">' + escapeHtml(row.teacher_name || row.teacher_id || '--') + '</div><div class="department-final-offering-sub">' + escapeHtml(row.teacher_id || '--') + '</div></td>' +
        '<td><div class="department-final-offering-main">' + escapeHtml(formatTermLabel(row)) + '</div></td>' +
        '<td style="text-align:center;"><span class="department-final-score-chip">' + escapeHtml(row.student_count || '0') + '</span></td>' +
        '<td><span class="department-final-status-chip" style="background:' + meta.bg + '; color:' + meta.color + '; border:1px solid ' + meta.border + ';">' + escapeHtml(meta.label) + '</span></td>' +
        '<td class="department-final-action-col"><button type="button" class="btn btn-primary btn-sm department-final-open-btn" data-term="' + escapeHtml(row.term_id || '') + '" data-course="' + escapeHtml(row.course_id || '') + '" data-class="' + escapeHtml(row.class_id || '') + '" data-teacher="' + escapeHtml(row.teacher_id || '') + '">MỞ BẢNG CK</button></td>' +
      '</tr>';
    }).join('');
  }

  function renderGradePlaceholder(message) {
    els.gradeBody.innerHTML = '<tr><td colspan="8" class="department-final-placeholder">' + escapeHtml(message) + '</td></tr>';
  }

  function renderStudents(rows, policy) {
    if (!rows || !rows.length) {
      renderGradePlaceholder('Lớp học phần này chưa có dữ liệu sinh viên hoặc chưa chọn lớp.');
      return;
    }

    els.gradeBody.innerHTML = rows.map(function (row, index) {
      var permissions = row.permissions || {};
      var finalValue = row.final_score === null || row.final_score === undefined ? '' : Number(row.final_score).toFixed(1);
      var total = computeTotal(row, finalValue === '' ? 0 : finalValue, policy);
      var editable = Number(permissions.can_edit_final || 0) === 1;

      return '<tr data-offering="' + escapeHtml(row.offering_id || '') + '" data-user="' + escapeHtml(row.user_id || '') + '" data-attendance="' + escapeHtml(row.attendance_score == null ? '' : row.attendance_score) + '" data-midterm="' + escapeHtml(row.midterm_score == null ? '' : row.midterm_score) + '">' +
        '<td class="department-final-col-stt">' + escapeHtml(String(index + 1).padStart(2, '0')) + '</td>' +
        '<td><div class="department-final-offering-main">' + escapeHtml(row.name || row.user_id || '') + '</div><div class="department-final-offering-sub">' + escapeHtml(row.user_id || '') + '</div></td>' +
        '<td class="department-final-col-score"><span class="department-final-score-chip">' + escapeHtml(score(row.attendance_score)) + '</span></td>' +
        '<td class="department-final-col-score"><span class="department-final-score-chip">' + escapeHtml(score(row.midterm_score)) + '</span></td>' +
        '<td class="department-final-col-score"><input type="number" min="0" max="10" step="0.1" inputmode="decimal" class="department-final-grade-input" value="' + escapeHtml(finalValue) + '"' + (editable ? '' : ' disabled') + '></td>' +
        '<td class="department-final-col-score"><span class="department-final-score-chip department-final-total">' + escapeHtml(total.toFixed(1)) + '</span></td>' +
        '<td class="department-final-col-score"><span class="department-final-score-chip department-final-letter">' + escapeHtml(gradeLetter(total)) + '</span></td>' +
        '<td class="department-final-action-col"><button type="button" class="btn btn-primary btn-sm department-final-save-btn"' + (editable ? '' : ' disabled') + '>LƯU CK</button></td>' +
      '</tr>';
    }).join('');
  }

  function readState() {
    state.term_id = els.term.value || '';
    state.course_id = els.course.value || '';
    state.class_id = els.classSelect.value || '';
    state.teacher_id = els.teacher.value || '';
  }

  function syncUrl() {
    var params = new URLSearchParams();
    if (state.term_id) params.set('term_id', state.term_id);
    if (state.course_id) params.set('course_id', state.course_id);
    if (state.class_id) params.set('class_id', state.class_id);
    if (state.teacher_id) params.set('teacher_id', state.teacher_id);
    var next = (window.__UTT_CONTEXT__.baseUrl || '/BAITAPLON') + '/nhapdiemcuoikybomon' + (params.toString() ? ('?' + params.toString()) : '');
    window.history.replaceState({}, '', next);
  }

  async function loadData(loadStudents) {
    readState();
    renderGradePlaceholder('Đang tải bảng nhập điểm cuối kỳ...');
    var res = await UTTRest.api('/teachers/department-final-entry/meta' + UTTRest.toQuery({
      term_id: state.term_id,
      course_id: state.course_id,
      class_id: state.class_id,
      teacher_id: state.teacher_id,
      load_students: loadStudents ? 1 : 0
    }));
    var data = res.data || {};
    var filters = data.filters || {};
    renderSelect(els.term, filters.terms || [], 'term_id', formatTermLabel, 'Tất cả học kỳ', state.term_id);
    renderSelect(els.course, filters.courses || [], 'course_id', function (row) {
      return (row.course_id || '') + ' - ' + (row.course_name || '');
    }, 'Tất cả học phần', state.course_id);
    renderSelect(els.teacher, filters.teachers || [], 'teacher_id', function (row) {
      return (row.teacher_name || row.teacher_id || '') + ' - ' + (row.teacher_id || '');
    }, 'Tất cả giảng viên', state.teacher_id);
    renderSelect(els.classSelect, filters.classes || [], 'class_id', function (row) {
      return (row.class_id || '') + ' - ' + (row.class_name || '');
    }, 'Tất cả lớp', state.class_id);

    renderBanner(data);
    renderStats(data.summary || {});
    renderOfferings(data.offerings || []);
    renderSelectedOffering(data.selected_offering || null);
    state.policy = data.score_policy || state.policy;
    renderStudents(data.students || [], state.policy);
    state.term_id = els.term.value || '';
    state.course_id = els.course.value || '';
    state.teacher_id = els.teacher.value || '';
    state.class_id = els.classSelect.value || '';
    syncUrl();
  }

  els.form.addEventListener('submit', function (event) {
    event.preventDefault();
    loadData(true).catch(function (error) {
      renderGradePlaceholder(error.message || 'Không thể tải dữ liệu nhập CK.');
    });
  });

  [els.term, els.course, els.teacher, els.classSelect].forEach(function (node) {
    node.addEventListener('change', function () {
      if (node === els.term) {
        els.course.value = '';
        els.classSelect.value = '';
        els.teacher.value = '';
      } else if (node === els.course) {
        els.classSelect.value = '';
      }
      loadData(false).catch(function (error) {
        renderGradePlaceholder(error.message || 'Không thể tải dữ liệu nhập CK.');
      });
    });
  });

  els.offeringsBody.addEventListener('click', function (event) {
    var button = event.target.closest('.department-final-open-btn');
    if (!button) return;
    state.term_id = button.getAttribute('data-term') || '';
    state.course_id = button.getAttribute('data-course') || '';
    state.class_id = button.getAttribute('data-class') || '';
    state.teacher_id = button.getAttribute('data-teacher') || '';
    els.term.value = state.term_id;
    els.course.value = state.course_id;
    els.classSelect.value = state.class_id;
    els.teacher.value = state.teacher_id;
    loadData(true).catch(function (error) {
      renderGradePlaceholder(error.message || 'Không thể tải bảng CK.');
    });
  });

  els.gradeBody.addEventListener('input', function (event) {
    var input = event.target.closest('.department-final-grade-input');
    if (!input) return;
    var row = input.closest('tr');
    if (!row) return;
    var rawValue = input.value;
    var parsed = Number(rawValue);
    var value = rawValue;
    if (rawValue !== '' && Number.isFinite(parsed)) {
      if (parsed < 0 || parsed > 10) {
        value = clampScore(rawValue);
        input.value = value;
      }
    }
    var attendance = row.getAttribute('data-attendance') || 0;
    var midterm = row.getAttribute('data-midterm') || 0;
    var total = Math.round((
      (Number(attendance || 0) * Number(state.policy.attendance_weight || 0.1)) +
      (Number(midterm || 0) * Number(state.policy.midterm_weight || 0.3)) +
      (Number((value === '' ? 0 : value) || 0) * Number(state.policy.final_weight || 0.6))
    ) * 10) / 10;
    var totalNode = row.querySelector('.department-final-total');
    var letterNode = row.querySelector('.department-final-letter');
    if (totalNode) totalNode.textContent = total.toFixed(1);
    if (letterNode) letterNode.textContent = gradeLetter(total);
  });

  els.gradeBody.addEventListener('blur', function (event) {
    var input = event.target.closest('.department-final-grade-input');
    if (!input) return;
    var value = clampScore(input.value);
    input.value = value;
  }, true);

  els.gradeBody.addEventListener('click', function (event) {
    var button = event.target.closest('.department-final-save-btn');
    if (!button) return;
    var row = button.closest('tr');
    if (!row) return;
    var input = row.querySelector('.department-final-grade-input');
    var offeringId = row.getAttribute('data-offering') || '';
    var studentId = row.getAttribute('data-user') || '';
    var attendance = row.getAttribute('data-attendance');
    var midterm = row.getAttribute('data-midterm');
    var finalValue = clampScore(input ? input.value : '');
    if (finalValue === '') {
      alert('Bạn cần nhập điểm cuối kỳ.');
      return;
    }
    if (input) input.value = finalValue;
    button.disabled = true;
    button.textContent = 'ĐANG LƯU';
    UTTRest.api('/teachers/offerings/' + encodeURIComponent(offeringId) + '/students/' + encodeURIComponent(studentId) + '/grade', {
      method: 'PUT',
      body: {
        attendance_score: attendance === '' ? null : attendance,
        midterm_score: midterm === '' ? null : midterm,
        final_score: finalValue
      }
    }).then(function () {
      button.textContent = 'ĐÃ LƯU';
      return loadData(true);
    }).catch(function (error) {
      alert(error.message || 'Không thể lưu điểm cuối kỳ.');
      button.disabled = false;
      button.textContent = 'LƯU CK';
    });
  });

  loadData(!!(state.term_id && state.course_id && state.class_id)).catch(function (error) {
    renderGradePlaceholder(error.message || 'Không thể tải dữ liệu nhập điểm cuối kỳ.');
  });
})();
