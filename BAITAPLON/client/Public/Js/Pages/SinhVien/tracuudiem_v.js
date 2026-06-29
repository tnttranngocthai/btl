(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'tracuudiem_v') return;

  const form = document.getElementById('student-grades-filter-form');
  const termSelect = document.getElementById('student-grades-term');
  const courseInput = document.getElementById('student-grades-course');
  const tbody = document.getElementById('student-grades-tbody');
  const reviewForm = document.getElementById('student-review-form');
  const reviewModal = document.getElementById('reviewModal');
  const reviewCourseLabel = document.getElementById('reviewCourseLabel');
  const reviewGradeId = document.getElementById('reviewGradeId');
  const reviewOfferingId = document.getElementById('reviewOfferingId');
  const gpaResultEl = document.getElementById('student-grade-gpa-result');
  const totalGpaEl = document.getElementById('student-grade-total-gpa');
  const totalCreditEl = document.getElementById('student-grade-total-credit');
  const forecastTitleEl = document.getElementById('student-grade-forecast-title');
  const forecastSubEl = document.getElementById('student-grade-forecast-sub');
  const policyClassEl = document.getElementById('student-grade-policy-class');
  const policySummaryEl = document.getElementById('student-grade-policy-summary');
  const policyFormulaEl = document.getElementById('student-grade-policy-formula');
  const policyRetakeEl = document.getElementById('student-grade-policy-retake');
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

  function scoreCell(value) {
    if (value === null || value === undefined || value === '') return '--';
    const parsed = Number(value);
    return Number.isFinite(parsed) ? parsed.toFixed(1) : String(value);
  }

  function getCohort(classId) {
    const match = String(classId || '').match(/^(\d{2})/);
    return match ? Number(match[1]) : 0;
  }

  function reviewMap(rows) {
    const map = {};
    (rows || []).forEach(function (row) {
      const gradeId = Number(row.grade_id || 0);
      if (gradeId > 0 && !map[gradeId]) map[gradeId] = row;
    });
    return map;
  }

  function deriveForecast(gpa) {
    if (gpa >= 3.6) {
      return {
        title: 'Top học tập: Xuất sắc',
        sub: 'Bạn đang ở nhóm thành tích rất cao của hệ thống.'
      };
    }
    if (gpa >= 3.2) {
      return {
        title: 'Top học tập: Giỏi',
        sub: 'Bạn đang có nền tảng tốt để bứt lên mức Xuất sắc.'
      };
    }
    if (gpa >= 2.5) {
      return {
        title: 'Top học tập: Khá',
        sub: 'Tăng nhẹ điểm các môn trọng số cao để lên Giỏi.'
      };
    }
    if (gpa > 0) {
      return {
        title: 'Top học tập: Cần cải thiện',
        sub: 'Ưu tiên các học phần đang ở mức C/D để tăng GPA nhanh.'
      };
    }
    return {
      title: 'Tiến độ học tập',
      sub: 'Tiếp tục duy trì để cải thiện xếp loại.'
    };
  }

  function reviewStatusMeta(review) {
    const status = String((review && review.status) || '');
    const teacherDecision = String((review && review.teacher_decision) || '');
    if (status === 'submitted') {
      return { bg: '#fef3c7', color: '#92400e', label: 'CHỜ GIẢNG VIÊN', sub: 'Yêu cầu đã gửi, giảng viên sẽ rà soát trước.' };
    }
    if (status === 'forwarded_teacher') {
      return { bg: '#dbeafe', color: '#1d4ed8', label: 'GV ĐANG RÀ SOÁT', sub: 'Giảng viên đang kiểm tra lại bài và điểm thành phần.' };
    }
    if (status === 'teacher_responded') {
      return { bg: '#e0f2fe', color: '#0369a1', label: 'CHỜ ADMIN DUYỆT', sub: 'Giảng viên đã đề xuất kết quả, admin đang duyệt cuối.' };
    }
    if (status === 'closed_approved') {
      return { bg: '#dcfce7', color: '#166534', label: 'ĐÃ CẬP NHẬT ĐIỂM', sub: 'Admin đã duyệt và hệ thống đã cập nhật điểm mới.' };
    }
    if (status === 'closed_rejected') {
      if (teacherDecision === 'keep_score') {
        return { bg: '#fee2e2', color: '#b91c1c', label: 'GV TỪ CHỐI', sub: 'Giảng viên kết luận điểm hiện tại là đúng.' };
      }
      return { bg: '#fee2e2', color: '#b91c1c', label: 'KHÔNG ĐƯỢC DUYỆT', sub: 'Admin không chấp nhận cập nhật điểm theo đề xuất.' };
    }
    return { bg: '#f8fafc', color: '#475569', label: 'ĐANG XỬ LÝ', sub: 'Yêu cầu đang được hệ thống xử lý.' };
  }

  function reviewSummary(review) {
    if (!review) return '';
    const meta = reviewStatusMeta(review);
    const note = String(review.final_note || review.teacher_response || review.admin_note || review.review_note || '').trim();
    const scoreParts = [];
    if (review.proposed_attendance_score !== null && review.proposed_attendance_score !== undefined && review.proposed_attendance_score !== '') {
      scoreParts.push('CC ' + review.proposed_attendance_score);
    }
    if (review.proposed_midterm_score !== null && review.proposed_midterm_score !== undefined && review.proposed_midterm_score !== '') {
      scoreParts.push('GK ' + review.proposed_midterm_score);
    }
    if (review.proposed_final_score !== null && review.proposed_final_score !== undefined && review.proposed_final_score !== '') {
      scoreParts.push('CK ' + review.proposed_final_score);
    }
    let extra = '';
    if (scoreParts.length) {
      extra = 'Đề xuất: ' + scoreParts.join(' • ');
      if (review.proposed_total10 !== null && review.proposed_total10 !== undefined && review.proposed_total10 !== '') {
        extra += ' • TK ' + review.proposed_total10;
      }
    }
    if (note) {
      return extra ? (meta.sub + ' ' + extra + '. Ghi chú: ' + note) : (meta.sub + ' Ghi chú: ' + note);
    }
    return extra ? (meta.sub + ' ' + extra + '.') : meta.sub;
  }

  function renderSummary(data) {
    const summary = data.summary || {};
    const policy = data.score_policy || {};
    const totalGpa = Number(summary.total_gpa || 0);
    const forecast = deriveForecast(totalGpa);
    if (gpaResultEl) gpaResultEl.textContent = summary.gpa_result || '--';
    if (totalGpaEl) totalGpaEl.textContent = num(totalGpa, 2);
    if (totalCreditEl) totalCreditEl.textContent = String(summary.total_credit || 0);
    if (forecastTitleEl) forecastTitleEl.textContent = forecast.title;
    if (forecastSubEl) forecastSubEl.textContent = forecast.sub;
    if (policyClassEl) policyClassEl.textContent = 'Quy chế điểm của lớp ' + (data.student_class_id || '--');
    if (policyFormulaEl) policyFormulaEl.textContent = 'Công thức: ' + (policy.formula_label || '--');
    if (policyRetakeEl) policyRetakeEl.textContent = 'Trượt: ' + (policy.retake_action_label || '--');
    if (policySummaryEl) {
      policySummaryEl.textContent = policy.retake_policy_label === 'hoc_lai'
        ? 'Khóa 75 trở đi: tính 20/30/50, trượt thì học lại.'
        : 'Khóa 74: tính 10/30/60, dưới 4.0 và F thì được thi lại.';
    }
  }

  function reviewBadge(review) {
    const meta = reviewStatusMeta(review || {});
    const hint = reviewSummary(review || {});
    return '<div style="display:flex; flex-direction:column; align-items:center; gap:4px;">' +
      '<span title="' + escapeHtml(review.reason || '') + '" style="display:inline-flex; align-items:center; justify-content:center; min-width:124px; min-height:32px; padding:0 12px; border-radius:999px; font-size:0.68rem; font-weight:900; background:' + meta.bg + '; color:' + meta.color + ';">' + escapeHtml(meta.label) + '</span>' +
      '<span style="max-width:180px; font-size:0.64rem; line-height:1.35; color:#64748b; font-weight:700; text-align:center;">' + escapeHtml(hint) + '</span>' +
    '</div>';
  }

  function rowReviewAction(row, reviews) {
    const review = reviews[Number(row.grade_id || 0)];
    if (review) return reviewBadge(review);
    return '<button type="button" class="btn btn-outline btn-sm student-review-trigger" style="height:32px; border-radius:8px; font-weight:900;" data-grade-id="' + escapeHtml(row.grade_id) + '" data-course-name="' + escapeHtml(row.course_name) + '" data-course-id="' + escapeHtml(row.course_id) + '" data-term-id="' + escapeHtml(row.term_id) + '" data-offering-id="' + escapeHtml(row.offering_id) + '" data-teacher-name="' + escapeHtml(row.teacher_name || '') + '">GỬI PHÚC KHẢO</button>';
  }

  function renderRows(rows, reviews) {
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="13" style="padding: 5rem; text-align: center;"><div style="display:flex; flex-direction:column; align-items:center; gap:15px;"><div style="width:60px; height:60px; border-radius:50%; background:#f8fafc; display:flex; align-items:center; justify-content:center; color:#cbd5e1;"><span class="material-symbols-outlined" style="font-size:32px;">history_edu</span></div><p style="margin:0; font-size:0.85rem; font-weight:900; color:#94a3b8;">Chưa có dữ liệu học tập cho giai đoạn này.</p></div></td></tr>';
      return;
    }

    tbody.innerHTML = rows.map(function (row, index) {
      const gradeLetter = row.grade_letter || row.letter_grade || '--';
      let badgeClass = 'primary';
      if (gradeLetter === 'A' || gradeLetter === 'A+') badgeClass = 'success';
      else if (gradeLetter === 'F') badgeClass = 'danger';
      else if (gradeLetter === 'D' || gradeLetter === 'D+') badgeClass = 'warning';
      const cohort = getCohort(row.class_id);
      const rowRetakeLabel = cohort >= 75 ? 'Học lại' : 'Thi lại';
      const hasRelearn = Number(row.max_attempt_no || 1) > 1;
      const hasExamRetake = Number(row.max_exam_attempt_no || 1) > 1;
      const latestResolvedPass = String(row.latest_pass_status || '') === '1';
      const passed = String(row.pass_status || '') === '1';
      const resultLabel = passed ? 'Đạt' : ('Chưa đạt - ' + rowRetakeLabel);
      const resultBg = passed ? '#dcfce7' : '#fee2e2';
      const resultColor = passed ? '#166534' : '#b91c1c';
      let extra = '';
      if (!passed && cohort >= 75 && hasRelearn) {
        extra = '<span style="font-size:0.66rem; color:' + (latestResolvedPass ? '#166534' : '#92400e') + '; font-weight:900;">Đã học lại: ' + num(row.relearn_score, 1) + (row.latest_letter_grade ? ' / ' + escapeHtml(row.latest_letter_grade) : '') + '</span>';
      } else if (!passed && cohort < 75 && hasExamRetake) {
        extra = '<span style="font-size:0.66rem; color:' + (latestResolvedPass ? '#166534' : '#92400e') + '; font-weight:900;">Điểm thi lại: ' + num(row.exam_retake_score, 1) + (row.latest_letter_grade ? ' / ' + escapeHtml(row.latest_letter_grade) : '') + '</span>';
      }
      return '<tr class="animate-row">' +
        '<td style="text-align:center; color:var(--text-muted); font-size:0.75rem; font-weight:900;">' + String(index + 1).padStart(2, '0') + '</td>' +
        '<td><span class="glass-tag" style="background:#f1f5f9; color:var(--secondary); font-family:monospace; font-weight:850; padding:4px 10px; border-radius:8px; border:1.5px solid #e2e8f0;">' + escapeHtml(row.course_id) + '</span></td>' +
        '<td><div style="display:flex; flex-direction:column; gap:2px;"><span style="font-weight:900; color:var(--secondary); font-size:0.85rem; letter-spacing:-0.2px;">' + escapeHtml(row.course_name) + '</span><span style="font-size:0.65rem; color:#94a3b8; font-weight:700; text-transform:uppercase;">Lớp: ' + escapeHtml(row.class_id) + '</span></div></td>' +
        '<td>' + (row.teacher_name ? '<div style="display:flex; flex-direction:column; gap:2px;"><span style="font-size:0.78rem; font-weight:850; color:var(--secondary);">' + escapeHtml(row.teacher_name) + '</span><span style="font-size:0.66rem; color:#94a3b8; font-family:monospace;">' + escapeHtml(row.teacher_id || '--') + '</span></div>' : '<span style="font-size:0.72rem; color:#94a3b8; font-weight:700;">Chưa có phân công</span>') + '</td>' +
        '<td style="text-align:center;"><span style="font-weight:950; color:var(--secondary); font-size:0.82rem;">' + escapeHtml(row.credits) + '</span></td>' +
        '<td style="text-align:center;"><span style="font-weight:950; color:#0f766e; font-size:0.82rem; background:#ecfdf5; padding:5px 10px; border-radius:8px; border:1px solid #bbf7d0;">' + escapeHtml(scoreCell(row.attendance_score)) + '</span></td>' +
        '<td style="text-align:center;"><span style="font-weight:950; color:#1d4ed8; font-size:0.82rem; background:#eff6ff; padding:5px 10px; border-radius:8px; border:1px solid #bfdbfe;">' + escapeHtml(scoreCell(row.midterm_score)) + '</span></td>' +
        '<td style="text-align:center;"><span style="font-weight:950; color:#b45309; font-size:0.82rem; background:#fffbeb; padding:5px 10px; border-radius:8px; border:1px solid #fde68a;">' + escapeHtml(scoreCell(row.final_score)) + '</span></td>' +
        '<td style="text-align:center;"><span style="font-weight:950; color:var(--secondary); font-size:0.85rem; background:#f8fafc; padding:5px 12px; border-radius:8px; border:1px solid #f1f5f9;">' + num(row.final_grade_10 || row.total10, 1) + '</span></td>' +
        '<td style="text-align:center;"><span style="font-weight:950; color:var(--secondary); font-size:0.85rem; background:#f8fafc; padding:5px 12px; border-radius:8px; border:1px solid #f1f5f9;">' + num(row.final_grade_4 || row.total4, 2) + '</span></td>' +
        '<td style="text-align:center;"><span class="badge-mini ' + badgeClass + '" style="padding:6px 14px; font-size:0.75rem; font-weight:950; border-radius:8px; min-width:40px; display:inline-block;">' + escapeHtml(gradeLetter) + '</span></td>' +
        '<td style="text-align:center;"><div style="display:flex; flex-direction:column; align-items:center; gap:6px;"><span style="display:inline-flex; align-items:center; justify-content:center; min-width:120px; min-height:32px; padding:0 12px; border-radius:999px; font-size:0.68rem; font-weight:900; background:' + resultBg + '; color:' + resultColor + ';">' + escapeHtml(resultLabel) + '</span><span style="font-size:0.66rem; color:#64748b; font-weight:800;">' + escapeHtml(cohort >= 75 ? 'Quy chế 20/30/50' : 'Quy chế 10/30/60') + '</span>' + extra + '</div></td>' +
        '<td style="text-align:center;">' + rowReviewAction(row, reviews) + '</td>' +
      '</tr>';
    }).join('');
  }

  async function hydrateFilters() {
    const res = await UTTRest.api('/students/me/grades/filters');
    const data = res.data || {};
    const terms = data.terms || [];
    const selected = termSelect.value || data.selected_term_id || '';
    renderSummary(data);
    const html = ['<option value="">-- Tất cả / học kỳ hiện tại --</option>'];
    terms.forEach(function (term) {
      let label = String(term.term || '').trim();
      if (term.year) label += ' - Năm học ' + term.year;
      html.push('<option value="' + escapeHtml(term.term_id || '') + '">' + escapeHtml(label || term.term_id || '--') + '</option>');
    });
    termSelect.innerHTML = html.join('');
    if (selected) termSelect.value = selected;
  }

  async function loadRows() {
    const query = UTTRest.toQuery({ term_id: termSelect.value, course: courseInput.value.trim() });
    const [gradesRes, reviewsRes] = await Promise.all([
      UTTRest.api('/students/me/grades' + query),
      UTTRest.api('/students/me/reviews?limit=200')
    ]);
    renderRows(gradesRes.data || [], reviewMap(reviewsRes.data || []));
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    const submitter = event.submitter;
    const query = UTTRest.toQuery({ term_id: termSelect.value, course: courseInput.value.trim() });
    try {
      if (submitter && submitter.name === 'btnXuatexcel') {
        await UTTRest.download('/students/me/grades/export' + query, 'bang_diem.csv');
        return;
      }
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể tải bảng điểm.');
    }
  });

  tbody.addEventListener('click', function (event) {
    const trigger = event.target.closest('.student-review-trigger');
    if (!trigger) return;
    window.openReviewModal(
      trigger.getAttribute('data-grade-id'),
      trigger.getAttribute('data-course-name'),
      trigger.getAttribute('data-course-id'),
      trigger.getAttribute('data-term-id'),
      trigger.getAttribute('data-offering-id'),
      trigger.getAttribute('data-teacher-name')
    );
  });

  reviewForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    const reason = String(reviewForm.querySelector('[name="reason"]').value || '').trim();
    if (!reason) {
      alert('Vui lòng nhập lý do phúc khảo.');
      return;
    }
    try {
      const res = await UTTRest.api('/students/me/reviews', {
        method: 'POST',
        body: {
          grade_id: Number(reviewGradeId.value || 0),
          offering_id: reviewOfferingId.value,
          reason: reason
        }
      });
      alert(res.message || 'Đã gửi yêu cầu phúc khảo.');
      reviewForm.reset();
      window.closeReviewModal();
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể gửi yêu cầu phúc khảo.');
    }
  });

  window.openReviewModal = function (gradeId, courseName, courseCode, termId, offeringId, teacherName) {
    reviewGradeId.value = gradeId || '';
    reviewOfferingId.value = offeringId || '';
    reviewCourseLabel.textContent = (courseCode || '') + ' - ' + (courseName || '') + ' • ' + (termId || '') + (teacherName ? ' • GV: ' + teacherName : '');
    reviewModal.style.display = 'flex';
  };

  window.closeReviewModal = function () {
    reviewModal.style.display = 'none';
  };

  hydrateFilters().then(loadRows).catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải dữ liệu bảng điểm.');
  });
})();
