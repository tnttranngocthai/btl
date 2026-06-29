(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'tracuumon_v') return;

  const form = document.getElementById('student-program-filter-form');
  const keywordInput = document.getElementById('student-program-keyword');
  const yearSelect = document.getElementById('student-program-year');
  const semesterSelect = document.getElementById('student-program-semester');
  const statusSelect = document.getElementById('student-program-status');
  const tbody = document.getElementById('student-program-tbody');
  const policyClass = document.getElementById('student-program-policy-class');
  const policyText = document.getElementById('student-program-policy-text');
  const formulaLabel = document.getElementById('student-program-formula-label');
  const retakeLabel = document.getElementById('student-program-retake-label');
  if (!form || !tbody) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function num(value, digits) {
    const parsed = Number(value || 0);
    return Number.isFinite(parsed) ? parsed.toFixed(digits) : (0).toFixed(digits);
  }

  function getCohort(classId) {
    const match = String(classId || '').match(/^(\d{2})/);
    return match ? Number(match[1]) : 0;
  }

  function setText(id, value) {
    const node = document.getElementById(id);
    if (node) node.textContent = value;
  }

  function updatePolicy(classId, cohort) {
    const normalizedClassId = classId || '--';
    const formula = cohort >= 75 ? '20/30/50' : '10/30/60';
    const retakeAction = cohort >= 75 ? 'Học lại' : 'Thi lại';
    if (policyClass) policyClass.textContent = 'Quy chế của lớp ' + normalizedClassId;
    if (policyText) {
      policyText.textContent = cohort >= 75
        ? 'Khóa 75 trở đi tính 20/30/50, trượt thì học lại.'
        : 'Khóa 74 tính 10/30/60, dưới 4.0 và F thì được thi lại.';
    }
    if (formulaLabel) formulaLabel.textContent = 'Công thức: ' + formula;
    if (retakeLabel) retakeLabel.textContent = 'Trượt: ' + retakeAction;
  }

  function renderYearOptions(years, selectedYear) {
    if (!yearSelect) return;
    const rows = Array.isArray(years) ? years : [];
    yearSelect.innerHTML = '<option value="">Tất cả</option>' + rows.map(function (year) {
      const value = String((year && (year.value || year.suggested_year)) || '');
      const label = String((year && year.school_year_label) || '').trim() || ('Năm ' + value);
      const selected = value === String(selectedYear || '') ? ' selected' : '';
      return '<option value="' + escapeHtml(value) + '"' + selected + '>' + escapeHtml(label) + '</option>';
    }).join('');
  }

  function renderSemesterOptions(semesters, selectedSemester) {
    if (!semesterSelect) return;
    const rows = Array.isArray(semesters) ? semesters : [];
    semesterSelect.innerHTML = '<option value="">Tất cả</option>' + rows.map(function (semester) {
      const value = String((semester && (semester.value || semester.suggested_semester)) || '');
      const label = String((semester && semester.label) || '').trim() || ('Học kỳ ' + value);
      const selected = value === String(selectedSemester || '') ? ' selected' : '';
      return '<option value="' + escapeHtml(value) + '"' + selected + '>' + escapeHtml(label) + '</option>';
    }).join('');
  }

  function renderRows(courses, cohort) {
    const formula = cohort >= 75 ? '20/30/50' : '10/30/60';
    const retakeAction = cohort >= 75 ? 'Học lại' : 'Thi lại';
    if (!courses.length) {
      tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:4rem 2rem; color:#94a3b8; font-weight:700;">Không có học phần phù hợp với bộ lọc hiện tại.</td></tr>';
      return;
    }
    tbody.innerHTML = courses.map(function (course, index) {
      const status = course.status || 'not_started';
      let statusLabel = 'Chưa học';
      let statusBg = '#e2e8f0';
      let statusColor = '#64748b';
      if (status === 'passed') {
        statusLabel = 'Đã đạt'; statusBg = '#d1fae5'; statusColor = '#059669';
      } else if (status === 'failed') {
        statusLabel = 'Chưa đạt - ' + (course.retake_action_label || retakeAction); statusBg = '#fee2e2'; statusColor = '#dc2626';
      }
      const hasRelearn = Number(course.max_attempt_no || 1) > 1;
      const hasExamRetake = Number(course.max_exam_attempt_no || 1) > 1;
      const latestResolvedPass = String(course.latest_pass_status || '') === '1';
      let extra = '';
      if (status === 'failed' && hasRelearn && Number(course.cohort || cohort) >= 75) {
        extra = '<span style="font-size:0.66rem; color:' + (latestResolvedPass ? '#166534' : '#92400e') + '; font-weight:900;">Đã học lại: ' + num(course.relearn_score, 1) + '</span>';
      } else if (status === 'failed' && hasExamRetake && Number(course.cohort || cohort) < 75) {
        extra = '<span style="font-size:0.66rem; color:' + (latestResolvedPass ? '#166534' : '#92400e') + '; font-weight:900;">Điểm thi lại: ' + num(course.exam_retake_score, 1) + '</span>';
      }
      return '<tr>' +
        '<td style="text-align:center; font-weight:800; color:#94a3b8;">' + String(index + 1).padStart(2, '0') + '</td>' +
        '<td><span style="font-family:monospace; font-weight:800; color:var(--secondary);">' + escapeHtml(course.course_id) + '</span></td>' +
        '<td><div style="font-size:0.82rem; font-weight:850; color:var(--secondary);">' + escapeHtml(course.course_name) + '</div></td>' +
        '<td>' + (course.teacher_name ? '<div style="font-size:0.78rem; font-weight:800; color:var(--secondary);">' + escapeHtml(course.teacher_name) + '</div><div style="font-size:0.68rem; color:#64748b; font-family:monospace;">' + escapeHtml(course.teacher_id || '--') + '</div>' : '<span style="font-size:0.72rem; color:#94a3b8; font-weight:700;">Chưa có phân công thực tế</span>') + '</td>' +
        '<td style="text-align:center; font-size:0.74rem; font-weight:800; color:#475569;">' + escapeHtml(course.curriculum_term_label || ('N' + (course.suggested_year || '--') + ' - HK' + (course.suggested_semester || '--'))) + '</td>' +
        '<td style="text-align:center; font-weight:900; color:var(--primary);">' + escapeHtml(course.credits || 0) + '</td>' +
        '<td style="text-align:center;"><span style="display:inline-flex; align-items:center; justify-content:center; min-width:96px; height:30px; border-radius:999px; font-size:0.68rem; font-weight:900; background:' + statusBg + '; color:' + statusColor + ';">' + escapeHtml(statusLabel) + '</span></td>' +
        '<td style="text-align:center;">' + (course.total10 !== null && course.total10 !== undefined ? '<div style="display:flex; flex-direction:column; gap:3px; align-items:center;"><span style="font-weight:900; color:var(--secondary);">' + num(course.total10, 1) + (course.letter_grade ? ' / ' + escapeHtml(course.letter_grade) : '') + '</span><span style="font-size:0.66rem; color:#64748b; font-weight:800;">' + escapeHtml(course.score_policy_formula || formula) + '</span>' + extra + '</div>' : '<span style="color:#94a3b8; font-weight:700;">--</span>') + '</td>' +
        '<td style="font-size:0.74rem; color:#475569; font-weight:700;">' + escapeHtml(course.completed_term || '--') + '</td>' +
      '</tr>';
    }).join('');
  }

  async function loadProgram() {
    const query = UTTRest.toQuery({
      keyword: keywordInput.value.trim(),
      year: yearSelect.value,
      semester: semesterSelect.value,
      status: statusSelect.value
    });
    const res = await UTTRest.api('/students/me/program' + query);
    const data = res.data || {};
    const student = data.student || {};
    const filters = data.filters || {};
    const summary = data.summary || {};
    const cohort = getCohort(student.class_id || student.class_name || '');
    updatePolicy(student.class_id || student.class_name || '', cohort);
    renderYearOptions(data.years || [], filters.year || yearSelect.value);
    renderSemesterOptions(data.semesters || [], filters.semester || semesterSelect.value);
    if (yearSelect && filters.year !== undefined) yearSelect.value = filters.year || '';
    if (semesterSelect && filters.semester !== undefined) semesterSelect.value = filters.semester || '';
    setText('student-program-headline', [student.ten_nganh || '--', student.faculty_name || '--', student.class_name || '--'].join(' | '));
    setText('student-program-credit-progress', String(summary.completed_credits || 0) + '/' + String(summary.total_credits || 0) + ' TC');
    setText('student-program-course-progress', String(summary.completed_courses || 0) + '/' + String(summary.total_courses || 0) + ' môn đã hoàn thành');
    setText('student-program-total-courses', String(summary.total_courses || 0));
    setText('student-program-completed-courses', String(summary.completed_courses || 0));
    setText('student-program-pending-courses', String(summary.pending_courses || 0));
    setText('student-program-failed-courses', String(summary.failed_courses || 0));
    setText('student-program-course-count', String((data.courses || []).length) + ' học phần');
    if (statusSelect && filters.status !== undefined) statusSelect.value = filters.status || '';
    renderRows(data.courses || [], cohort);
  }

  if (yearSelect) {
    yearSelect.addEventListener('change', async function () {
      if (semesterSelect) semesterSelect.value = '';
      try {
        await loadProgram();
      } catch (error) {
        alert(error.message || 'Không thể tải chương trình học.');
      }
    });
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    try {
      await loadProgram();
    } catch (error) {
      alert(error.message || 'Không thể tải chương trình học.');
    }
  });

  loadProgram().catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải chương trình học.');
  });
})();
