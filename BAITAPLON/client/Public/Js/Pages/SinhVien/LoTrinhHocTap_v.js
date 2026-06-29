(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'LoTrinhHocTap_v') return;

  const headline = document.getElementById('student-roadmap-headline');
  const content = document.getElementById('student-roadmap-content');
  const policyClass = document.getElementById('student-roadmap-policy-class');
  const policyText = document.getElementById('student-roadmap-policy-text');
  const formulaLabel = document.getElementById('student-roadmap-formula-label');
  const retakeLabel = document.getElementById('student-roadmap-retake-label');
  if (!content) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function num(value) {
    const parsed = Number(value || 0);
    return Number.isFinite(parsed) ? parsed.toFixed(1) : '0.0';
  }

  function getCohort(className) {
    const match = String(className || '').match(/^(\d{2})/);
    return match ? Number(match[1]) : 0;
  }

  function updatePolicy(className, cohort) {
    const normalizedClass = className || '--';
    const formula = cohort >= 75 ? '20/30/50' : '10/30/60';
    const retakeAction = cohort >= 75 ? 'Học lại' : 'Thi lại';
    if (policyClass) policyClass.textContent = 'Quy chế khóa của lớp ' + normalizedClass;
    if (policyText) {
      policyText.textContent = cohort >= 75
        ? 'Khóa 75 trở đi: điểm tổng kết 20/30/50, trượt thì học lại.'
        : 'Khóa 74: điểm tổng kết 10/30/60, dưới 4.0 và F thì được thi lại.';
    }
    if (formulaLabel) formulaLabel.textContent = 'Công thức: ' + formula;
    if (retakeLabel) retakeLabel.textContent = 'Trượt: ' + retakeAction;
  }

  function renderRoadmap(roadmap, cohort) {
    const years = Object.keys(roadmap || {}).sort(function (a, b) { return Number(a) - Number(b); });
    if (!years.length) {
      content.innerHTML = '<div class="card" style="padding:2rem; text-align:center; border-radius:20px; border:1.5px solid var(--border);"><p style="margin:0; color:#64748b; font-size:0.9rem; font-weight:700;">Chưa tải được dữ liệu lộ trình học tập cho sinh viên này.</p></div>';
      return;
    }

    content.innerHTML = years.map(function (year) {
      const semesters = roadmap[year] || {};
      return '<div class="year-block">' +
        '<div style="display:flex; align-items:center; gap:12px; margin-bottom:1.5rem;"><span style="font-size:1.1rem; font-weight:950; color:var(--secondary); background:#f1f5f9; padding:6px 16px; border-radius:10px;">NĂM THỨ ' + escapeHtml(year) + '</span><div style="flex:1; height:2px; background:#f1f5f9;"></div></div>' +
        '<div style="display:grid; grid-template-columns:1fr 1fr; gap:2rem;">' + [1, 2].map(function (sem) {
          const courses = semesters[sem] || [];
          const body = courses.length ? courses.map(function (course) {
            let statusLabel = 'Chưa học';
            let statusClass = 'pending';
            let statusIcon = 'schedule';
            if ((course.status || '') === 'passed') {
              statusLabel = 'Đạt (' + num(course.score) + ')';
              statusClass = 'passed';
              statusIcon = 'check_circle';
            } else if ((course.status || '') === 'failed') {
              statusLabel = 'Trượt - ' + escapeHtml(course.retake_action_label || (cohort >= 75 ? 'Học lại' : 'Thi lại')) + ' (' + num(course.score) + ')';
              statusClass = 'failed';
              statusIcon = 'error';
            }
            const hasRelearn = Number(course.max_attempt_no || 1) > 1;
            const hasExamRetake = Number(course.max_exam_attempt_no || 1) > 1;
            const latestResolvedPass = String(course.latest_pass_status || '') === '1';
            let extra = '';
            if ((course.status || '') === 'failed' && hasRelearn && Number(course.cohort || cohort) >= 75) {
              extra = '<div style="margin-top:4px; font-size:0.68rem; font-weight:900; color:' + (latestResolvedPass ? '#166534' : '#92400e') + ';">Đã học lại: ' + num(course.relearn_score) + '</div>';
            } else if ((course.status || '') === 'failed' && hasExamRetake && Number(course.cohort || cohort) < 75) {
              extra = '<div style="margin-top:4px; font-size:0.68rem; font-weight:900; color:' + (latestResolvedPass ? '#166534' : '#92400e') + ';">Điểm thi lại: ' + num(course.exam_retake_score) + '</div>';
            }
            return '<div class="course-roadmap-item ' + statusClass + '" style="display:flex; justify-content:space-between; align-items:center; padding:12px; border-radius:12px; transition:all 0.3s;">' +
              '<div><p style="margin:0; font-size:0.82rem; font-weight:850; color:var(--secondary);">' + escapeHtml(course.course_name) + '</p><span style="font-size:0.7rem; color:#94a3b8; font-family:monospace; font-weight:700;">' + escapeHtml(course.course_id) + ' • ' + escapeHtml(course.credits) + ' TC</span>' + extra + '</div>' +
              '<div class="status-tag-mini ' + statusClass + '" style="display:flex; align-items:center; gap:4px; padding:4px 10px; border-radius:8px; font-size:0.65rem; font-weight:900; text-transform:uppercase;"><span class="material-symbols-outlined" style="font-size:14px;">' + statusIcon + '</span>' + statusLabel + '</div>' +
            '</div>';
          }).join('') : '<p style="font-size:0.75rem; color:#94a3b8; font-weight:600; text-align:center; font-style:italic; margin-top:1rem;">Không có dữ liệu đề xuất cho kỳ này.</p>';
          return '<div class="sem-card card" style="padding:1.5rem; border-radius:20px; background:white; border:1.5px solid var(--border); box-shadow:var(--shadow-premium);"><h3 style="margin:0 0 1.2rem; font-size:0.9rem; font-weight:950; color:var(--primary); display:flex; align-items:center; gap:8px;"><span class="material-symbols-outlined" style="font-size:18px;">calendar_today</span>HỌC KỲ ' + sem + '</h3><div style="display:flex; flex-direction:column; gap:10px;">' + body + '</div></div>';
        }).join('') + '</div></div>';
    }).join('');
  }

  async function loadRoadmap() {
    const res = await UTTRest.api('/students/me/roadmap');
    const data = res.data || {};
    const student = data.student || {};
    const cohort = getCohort(student.class_name || student.class_id || '');
    if (headline) headline.textContent = 'Ngành: ' + (student.ten_nganh || '--') + ' | Khoa: ' + (student.faculty_name || '--');
    updatePolicy(student.class_name || student.class_id || '', cohort);
    renderRoadmap(data.roadmap || {}, cohort);
  }

  loadRoadmap().catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải lộ trình học tập.');
  });
})();
