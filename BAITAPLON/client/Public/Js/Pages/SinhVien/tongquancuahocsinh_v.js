(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'tongquancuahocsinh_v') return;

  function setText(id, value) {
    const node = document.getElementById(id);
    if (node) node.textContent = value;
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function reviewMeta(review) {
    const status = String((review && review.status) || '');
    const teacherDecision = String((review && review.teacher_decision) || '');
    if (status === 'submitted') return ['#fef3c7', '#92400e', 'Chờ giảng viên', 'Yêu cầu đã gửi, giảng viên sẽ rà soát trước.'];
    if (status === 'forwarded_teacher') return ['#dbeafe', '#1d4ed8', 'GV đang rà soát', 'Giảng viên đang kiểm tra lại bài và điểm thành phần.'];
    if (status === 'teacher_responded') return ['#e0f2fe', '#0369a1', 'Chờ admin duyệt', 'Giảng viên đã đề xuất kết quả, admin đang duyệt cuối.'];
    if (status === 'closed_approved') return ['#dcfce7', '#166534', 'Đã cập nhật điểm', 'Admin đã duyệt và điểm mới đã được áp dụng.'];
    if (status === 'closed_rejected' && teacherDecision === 'keep_score') return ['#fee2e2', '#b91c1c', 'GV từ chối', 'Giảng viên kết luận điểm hiện tại là đúng.'];
    if (status === 'closed_rejected') return ['#fee2e2', '#b91c1c', 'Không được duyệt', 'Admin không chấp nhận cập nhật điểm theo đề xuất.'];
    return ['#f8fafc', '#475569', 'Đang xử lý', 'Yêu cầu đang được hệ thống xử lý.'];
  }

  function reviewDetail(review) {
    const meta = reviewMeta(review || {});
    const scoreParts = [];
    if (review && review.proposed_attendance_score !== null && review.proposed_attendance_score !== undefined && review.proposed_attendance_score !== '') {
      scoreParts.push('CC ' + review.proposed_attendance_score);
    }
    if (review && review.proposed_midterm_score !== null && review.proposed_midterm_score !== undefined && review.proposed_midterm_score !== '') {
      scoreParts.push('GK ' + review.proposed_midterm_score);
    }
    if (review && review.proposed_final_score !== null && review.proposed_final_score !== undefined && review.proposed_final_score !== '') {
      scoreParts.push('CK ' + review.proposed_final_score);
    }
    const note = String((review && (review.final_note || review.teacher_response || review.review_note || review.admin_note)) || '').trim();
    let text = meta[3];
    if (scoreParts.length) {
      text += ' Đề xuất: ' + scoreParts.join(' • ');
      if (review.proposed_total10 !== null && review.proposed_total10 !== undefined && review.proposed_total10 !== '') {
        text += ' • TK ' + review.proposed_total10;
      }
      text += '.';
    }
    if (note) {
      text += ' Ghi chú: ' + note;
    }
    return text;
  }

  function renderNotifications(rows) {
    const container = document.getElementById('student-dashboard-notifications');
    if (!container) return;
    if (!rows.length) {
      container.innerHTML = '<p style="margin: 0; font-size: 0.8rem; color: #b45309; font-weight: 700;">Hiện chưa có thông báo mới từ Admin.</p>';
      return;
    }
    container.innerHTML = rows.map(function (notice) {
      return '<div style="background: rgba(255,255,255,0.5); border: 1px solid #fde68a; border-radius: 10px; padding: 10px;">' +
        '<p style="margin: 0; font-size: 0.78rem; font-weight: 900; color: #78350f;">' + escapeHtml(notice.title) + '</p>' +
        '<p style="margin: 4px 0 0; font-size: 0.74rem; color: #92400e; font-weight: 600;">' + escapeHtml(notice.message) + '</p>' +
        '<p style="margin: 6px 0 0; font-size: 0.65rem; color: #a16207; font-weight: 700;">' + escapeHtml(notice.created_at || '') + '</p>' +
      '</div>';
    }).join('');
  }

  function renderReviews(rows) {
    const container = document.getElementById('student-dashboard-reviews');
    if (!container) return;
    if (!rows.length) {
      container.innerHTML = '<div style="padding:1rem; border:1px dashed #cbd5e1; border-radius:12px; font-size:0.78rem; color:#64748b; font-weight:700;">Chưa có yêu cầu phúc khảo nào. Bạn có thể gửi trực tiếp từ màn Bảng điểm chi tiết.</div>';
      return;
    }
    container.innerHTML = rows.map(function (review) {
      const badge = reviewMeta(review || {});
      const termLabel = ((review.term || '') + (review.year ? ' - Năm học ' + review.year : '')).trim();
      return '<div style="border:1px solid #e2e8f0; border-radius:12px; padding:12px;">' +
        '<div style="display:flex; justify-content:space-between; gap:8px; align-items:flex-start;">' +
          '<div><div style="font-size:0.8rem; font-weight:900; color:var(--secondary);">' + escapeHtml(review.course_id) + ' - ' + escapeHtml(review.course_name) + '</div><div style="font-size:0.68rem; color:#64748b; font-weight:700; margin-top:2px;">' + escapeHtml(termLabel || '--') + '</div></div>' +
          '<span style="display:inline-flex; align-items:center; justify-content:center; min-width:84px; height:28px; border-radius:999px; background:' + badge[0] + '; color:' + badge[1] + '; font-size:0.68rem; font-weight:900;">' + badge[2] + '</span>' +
        '</div>' +
        '<div style="font-size:0.72rem; color:#475569; font-weight:700; margin-top:8px;">' + escapeHtml(review.reason) + '</div>' +
        '<div style="font-size:0.69rem; color:#64748b; font-weight:700; margin-top:6px; line-height:1.45;">' + escapeHtml(reviewDetail(review || {})) + '</div>' +
      '</div>';
    }).join('');
  }

  async function loadDashboard() {
    const res = await UTTRest.api('/students/me/dashboard');
    const data = res.data || {};
    setText('student-dashboard-welcome', 'Chào mừng buổi sáng, ' + (data.username || 'Bạn') + '! 👋');
    setText('student-dashboard-course-done-chip', String(data.course_done || 0));
    setText('student-dashboard-term-label', data.term_label || '--');
    setText('student-dashboard-courses-count', String(data.courses_count || 0));
    setText('student-dashboard-total-gpa', Number(data.total_gpa || 0).toFixed(2));
    setText('student-dashboard-gpa-result', 'Xếp loại: ' + (data.gpa_result || '--'));
    setText('student-dashboard-total-credit', String(data.total_credit || 0));
    setText('student-dashboard-gpa-good', String(data.gpa_good || 0));
    const progress = data.num_courses ? Math.round((Number(data.course_done || 0) / Math.max(1, Number(data.num_courses || 0))) * 100) : 0;
    setText('student-dashboard-progress-percent', String(progress) + '%');
    setText('student-dashboard-gpa-term', Number(data.gpa_term || 0).toFixed(2));
    setText('student-dashboard-unread', 'Mới: ' + String(data.student_unread || 0));
    renderNotifications(data.student_notifications || []);
    renderReviews(data.review_requests || []);
  }

  loadDashboard().catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải dashboard sinh viên.');
  });
})();
