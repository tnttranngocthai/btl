(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'thongke_v') return;

  var form = document.getElementById('teacher-dashboard-form');
  var courseSelect = document.getElementById('teacher-dashboard-course');
  var departmentCorrectionCountNode = document.getElementById('teacher-dashboard-department-correction-count');
  var departmentCorrectionTbody = document.getElementById('teacher-dashboard-department-correction-tbody');
  var ownCorrectionCountNode = document.getElementById('teacher-dashboard-own-correction-count');
  var ownCorrectionTbody = document.getElementById('teacher-dashboard-own-correction-tbody');
  var assignedCountNode = document.getElementById('teacher-dashboard-review-count');
  var assignedTbody = document.getElementById('teacher-dashboard-assigned-review-tbody');
  var passNode = document.getElementById('teacher-dashboard-rate-pass');
  var failNode = document.getElementById('teacher-dashboard-rate-fail');
  var passBar = document.getElementById('teacher-dashboard-rate-pass-bar');
  var failBar = document.getElementById('teacher-dashboard-rate-fail-bar');
  var summaryText = document.getElementById('teacher-dashboard-summary-text');
  var retakeTbody = document.getElementById('teacher-dashboard-retake-tbody');
  var correctionHistoryTbody = document.getElementById('teacher-dashboard-correction-history-tbody');
  var reviewHistoryTbody = document.getElementById('teacher-dashboard-review-history-tbody');
  var chartCanvas = document.getElementById('gradeDistributionChart');
  var chart = null;
  if (!form || !window.UTTRest) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function renderCourseOptions(rows, selected) {
    if (!courseSelect) return;
    var html = ['<option value="">-- Tất cả học phần bạn đang phụ trách --</option>'];
    (rows || []).forEach(function (row) {
      var value = row.course_id || '';
      var label = (row.course_id || '') + ' - ' + (row.course_name || '');
      html.push('<option value="' + escapeHtml(value) + '" ' + (String(selected) === String(value) ? 'selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    courseSelect.innerHTML = html.join('');
  }

  function clampReviewScoreInput(input) {
    if (!input) return;
    var raw = String(input.value == null ? '' : input.value).trim();
    if (raw === '') return;
    var value = Number(raw);
    if (!Number.isFinite(value)) {
      input.value = '';
      return;
    }
    if (value < 0) value = 0;
    if (value > 10) value = 10;
    input.value = value.toFixed(1).replace(/\.0$/, '');
  }

  function clampReviewScoreInputLive(input) {
    if (!input) return;
    var raw = String(input.value == null ? '' : input.value).trim();
    if (raw === '') return;
    if (raw.charAt(0) === '-') {
      input.value = '0';
      return;
    }
    var value = Number(raw);
    if (!Number.isFinite(value)) return;
    if (value > 10) {
      input.value = '10';
    } else if (value < 0) {
      input.value = '0';
    }
  }

  function renderAssigned(rows) {
    if (assignedCountNode) assignedCountNode.textContent = (rows || []).length + ' yêu cầu đang chờ';
    if (!assignedTbody) return;
    if (!rows || !rows.length) {
      assignedTbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Hiện chưa có yêu cầu phúc khảo nào đang chờ bạn rà soát.</td></tr>';
      return;
    }
    assignedTbody.innerHTML = rows.map(function (req) {
      var reviewStatus = (req.status || '') === 'submitted'
        ? '<div style="margin-top:4px; font-size:0.68rem; color:#92400e; font-weight:900;">Mới gửi từ sinh viên</div>'
        : '<div style="margin-top:4px; font-size:0.68rem; color:#1d4ed8; font-weight:900;">Admin đã chuyển rà soát</div>';
      var attendanceValue = req.attendance_score == null ? '' : escapeHtml(req.attendance_score);
      var midtermValue = req.midterm_score == null ? '' : escapeHtml(req.midterm_score);
      var finalValue = req.final_score == null ? '' : escapeHtml(req.final_score);
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.student_name || req.student_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.student_id || '') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.course_id || '') + ' - ' + escapeHtml(req.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b;">' + escapeHtml(req.class_id || '') + ' • ' + escapeHtml(req.term_id || '') + '</div></td>' +
        '<td style="font-size:0.72rem; color:#334155; font-weight:700;">CC: ' + escapeHtml(req.attendance_score ?? '--') + '<br>GK: ' + escapeHtml(req.midterm_score ?? '--') + '<br>CK: ' + escapeHtml(req.final_score ?? '--') + '<br>TK: <strong>' + escapeHtml(req.total10 ?? '--') + ((req.letter_grade && req.letter_grade !== '') ? ' / ' + escapeHtml(req.letter_grade) : '') + '</strong></td>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;">' + escapeHtml(req.reason || '') + reviewStatus + (req.admin_note ? '<div style="margin-top:4px; font-size:0.68rem; color:#2563eb;">Admin: ' + escapeHtml(req.admin_note) + '</div>' : '') + '</td>' +
        '<td style="text-align:right;"><form class="teacher-dashboard-review-form" data-request-id="' + Number(req.id || 0) + '" style="display:flex; flex-direction:column; gap:6px; align-items:flex-end;">' +
        '<select name="teacher_decision" style="height:32px; width:220px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;"><option value="request_adjustment">Chấp nhận và cập nhật điểm</option><option value="keep_score">Từ chối, giữ nguyên điểm</option></select>' +
        '<div style="display:flex; gap:6px; width:220px;">' +
        '<input type="number" name="attendance_score" min="0" max="10" step="0.1" value="' + attendanceValue + '" placeholder="CC" style="height:32px; width:33%; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
        '<input type="number" name="midterm_score" min="0" max="10" step="0.1" value="' + midtermValue + '" placeholder="GK" style="height:32px; width:33%; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
        '<input type="number" name="final_score" min="0" max="10" step="0.1" value="' + finalValue + '" placeholder="CK" style="height:32px; width:34%; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
        '</div>' +
        '<input type="text" name="teacher_response" placeholder="Kết quả rà soát..." style="height:32px; width:220px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;" required>' +
        '<button type="submit" class="btn btn-primary btn-sm" style="height:32px; border-radius:8px; font-weight:900;">GỬI KẾT QUẢ</button>' +
        '</form></td>' +
        '</tr>';
    }).join('');
  }

  function renderDepartmentCorrections(rows) {
    if (departmentCorrectionCountNode) {
      departmentCorrectionCountNode.textContent = (rows || []).length + ' yêu cầu đang chờ';
    }
    if (!departmentCorrectionTbody) return;
    if (!rows || !rows.length) {
      departmentCorrectionTbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Hiện chưa có yêu cầu sửa điểm nào đang chờ trưởng bộ môn duyệt.</td></tr>';
      return;
    }
    departmentCorrectionTbody.innerHTML = rows.map(function (req) {
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.teacher_name || req.teacher_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.teacher_id || '') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.student_name || req.student_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.student_id || '') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.course_id || '') + ' - ' + escapeHtml(req.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b;">' + escapeHtml(req.class_id || '') + ' • ' + escapeHtml(req.term_id || '') + '</div></td>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;">' + escapeHtml(req.reason || '') + '</td>' +
        '<td style="text-align:right;"><div style="display:flex; flex-direction:column; gap:6px; align-items:flex-end;">' +
        '<form class="teacher-dashboard-department-correction-form" data-request-id="' + Number(req.id || 0) + '" data-action="approve" style="display:flex; gap:6px;">' +
        '<input type="text" name="department_note" placeholder="Ghi chú duyệt..." style="height:32px; width:170px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
        '<button type="submit" class="btn btn-primary btn-sm" style="height:32px; border-radius:8px; font-weight:900;">DUYỆT CHUYỂN ADMIN</button>' +
        '</form>' +
        '<form class="teacher-dashboard-department-correction-form" data-request-id="' + Number(req.id || 0) + '" data-action="reject" style="display:flex; gap:6px;">' +
        '<input type="text" name="department_note" placeholder="Lý do từ chối..." style="height:32px; width:170px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;" required>' +
        '<button type="submit" class="btn btn-outline btn-sm" style="height:32px; border-radius:8px; font-weight:900;">TỪ CHỐI</button>' +
        '</form>' +
        '</div></td>' +
        '</tr>';
    }).join('');
  }

  function gotoApprovedCorrection(req) {
    var params = new URLSearchParams();
    params.set('term_id', req.term_id || '');
    params.set('course_id', req.course_id || '');
    params.set('class_id', req.class_id || '');
    params.set('student_id', req.student_id || '');
    window.location.href = (window.__UTT_CONTEXT__.baseUrl || '/BAITAPLON') + '/nhapdiemsinhvien?' + params.toString();
  }

  function renderOwnCorrections(pendingRows, approvedRows) {
    var pending = pendingRows || [];
    var approved = approvedRows || [];
    var rows = pending.concat(approved.map(function (req) {
      return Object.assign({}, req, { status: 'approved' });
    }));
    if (ownCorrectionCountNode) {
      ownCorrectionCountNode.textContent = rows.length + ' yêu cầu';
    }
    if (!ownCorrectionTbody) return;
    if (!rows.length) {
      ownCorrectionTbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Hiện chưa có yêu cầu xin sửa điểm nào cần bạn theo dõi.</td></tr>';
      return;
    }
    ownCorrectionTbody.innerHTML = rows.map(function (req) {
      var status = String(req.status || '');
      var statusLabel = 'ĐANG CHỜ';
      var statusStyle = 'background:#fef3c7; color:#92400e; border:1px solid #fcd34d;';
      var actionHtml = '<span style="font-size:0.68rem; color:#64748b; font-weight:800;">Đang chờ xử lý</span>';
      if (status === 'admin_pending') {
        statusLabel = 'CHỜ ADMIN';
        statusStyle = 'background:#dbeafe; color:#1d4ed8; border:1px solid #93c5fd;';
      } else if (status === 'approved') {
        statusLabel = 'ĐÃ ĐƯỢC DUYỆT';
        statusStyle = 'background:#dcfce7; color:#166534; border:1px solid #86efac;';
        actionHtml = '<button type="button" class="btn btn-primary btn-sm teacher-own-correction-open" data-request=\'' + JSON.stringify({
          term_id: req.term_id || '',
          course_id: req.course_id || '',
          class_id: req.class_id || '',
          student_id: req.student_id || ''
        }).replace(/'/g, '&#39;') + '\' style="height:32px; border-radius:8px; font-weight:900;">MỞ ĐỂ SỬA</button>';
      }
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.student_name || req.student_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.student_id || '') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.course_id || '') + ' - ' + escapeHtml(req.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b;">' + escapeHtml(req.class_id || '') + ' • ' + escapeHtml(req.term_id || '') + '</div></td>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;">' + escapeHtml(req.reason || '') + '</td>' +
        '<td style="text-align:center;"><span style="display:inline-flex; align-items:center; justify-content:center; min-width:120px; height:30px; border-radius:999px; font-size:0.68rem; font-weight:900; ' + statusStyle + '">' + statusLabel + '</span></td>' +
        '<td style="text-align:right;">' + actionHtml + '</td>' +
        '</tr>';
    }).join('');

    ownCorrectionTbody.querySelectorAll('.teacher-own-correction-open').forEach(function (button) {
      button.addEventListener('click', function () {
        try {
          var req = JSON.parse(button.getAttribute('data-request') || '{}');
          gotoApprovedCorrection(req);
        } catch (_) { }
      });
    });
  }

  function renderRetake(rows) {
    if (!retakeTbody) return;
    if (!rows || !rows.length) {
      retakeTbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 5rem 2rem; color: #94a3b8;"><span class="material-symbols-outlined" style="font-size: 4rem; opacity: 0.1; display: block; margin-bottom: 1.5rem;">verified_user</span><div style="font-weight: 850; font-size: 1.1rem; color: #64748b;">Mọi sinh viên đều vượt qua kỳ thi!</div><p style="font-size: 0.8rem; margin-top: 5px; font-weight: 500;">Không có sinh viên nào nằm trong danh sách chưa đạt.</p></td></tr>';
      return;
    }
    retakeTbody.innerHTML = rows.map(function (r) {
      return '<tr><td style="padding-left: 1.75rem;"><span style="font-family: monospace; font-weight: 900; color: var(--secondary); background: #f1f5f9; padding: 2px 8px; border-radius: 6px;">' + escapeHtml(r.user_id || '') + '</span></td><td style="font-weight: 850; color: var(--secondary);">' + escapeHtml(r.name || '') + '</td><td><span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700;">' + escapeHtml(r.course_id || '') + ' • ' + escapeHtml(r.class_id || '') + '</span><br><span style="font-size: 0.68rem; color: #94a3b8; font-family: monospace;">' + escapeHtml(r.offering_id || '') + '</span></td><td style="text-align: center;"><span style="font-size: 1rem; font-weight: 950; color: #ef4444;">' + Number(r.total10 || 0).toFixed(1) + '</span></td><td style="text-align: center;"><div style="display: flex; align-items: center; justify-content: center; gap: 6px;"><span class="status-dot" style="width: 6px; height: 6px; background: #ef4444; border-radius: 50%;"></span><span style="font-size: 0.7rem; font-weight: 950; color: #b91c1c; text-transform: uppercase;">' + escapeHtml((r.status || '').replace('Hoc lai', 'HỌC LẠI').replace('Thi lai', 'THI LẠI') || 'HỌC LẠI') + '</span></div></td></tr>';
    }).join('');
  }

  function renderCorrectionHistory(rows) {
    if (!correctionHistoryTbody) return;
    if (!rows || !rows.length) {
      correctionHistoryTbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 4rem 2rem; color:#64748b;">Chưa có lịch sử xin sửa điểm nào đã hoàn tất.</td></tr>';
      return;
    }
    correctionHistoryTbody.innerHTML = rows.map(function (req) {
      var scoreFlow = 'CC: ' + escapeHtml(req.old_attendance_score ?? '--') + ' → ' + escapeHtml(req.new_attendance_score ?? '--') +
        '<br>GK: ' + escapeHtml(req.old_midterm_score ?? '--') + ' → ' + escapeHtml(req.new_midterm_score ?? '--') +
        '<br>CK: ' + escapeHtml(req.old_final_score ?? '--') + ' → ' + escapeHtml(req.new_final_score ?? '--') +
        '<br>TK: <strong>' + escapeHtml(req.old_total10 ?? '--') + ' → ' + escapeHtml(req.new_total10 ?? '--') + '</strong>';
      var noteText = req.change_note || req.review_note || req.department_note || req.reason || '--';
      if (/^API (update|import|insert)$/i.test(String(noteText || '').trim())) {
        noteText = req.review_note || req.department_note || req.reason || '--';
      }
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.student_name || req.student_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.student_id || '') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.course_id || '') + ' - ' + escapeHtml(req.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b;">' + escapeHtml(req.class_id || '') + ' • ' + escapeHtml(req.term_id || '') + '</div></td>' +
        '<td style="font-size:0.72rem; color:#334155; font-weight:700;">' + scoreFlow + '</td>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;"><span style="display:inline-flex; align-items:center; justify-content:center; min-width:110px; height:30px; border-radius:999px; background:#dcfce7; color:#166534; font-size:0.68rem; font-weight:900;">ĐÃ SỬA XONG</span><div style="margin-top:6px; font-size:0.68rem; color:#64748b;">' + escapeHtml(noteText) + '</div></td>' +
        '<td style="text-align:right; font-size:0.72rem; color:#64748b; font-weight:800;">' + escapeHtml(req.corrected_at || req.requested_at || '') + '</td>' +
        '</tr>';
    }).join('');
  }

  function renderReviewHistory(rows) {
    if (!reviewHistoryTbody) return;
    if (!rows || !rows.length) {
      reviewHistoryTbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 4rem 2rem; color:#64748b;">Chưa có lịch sử phúc khảo nào.</td></tr>';
      return;
    }
    reviewHistoryTbody.innerHTML = rows.map(function (req) {
      var statusLabel = 'ĐÃ RÀ SOÁT', statusBg = '#e0f2fe', statusColor = '#0369a1';
      if ((req.status || '') === 'closed_approved') { statusLabel = 'ADMIN ĐÃ CHẤP NHẬN'; statusBg = '#dcfce7'; statusColor = '#166534'; }
      else if ((req.status || '') === 'closed_rejected') { statusLabel = 'ADMIN KHÔNG CHẤP NHẬN'; statusBg = '#fee2e2'; statusColor = '#b91c1c'; }
      var scoreChangeText;
      if ((req.teacher_decision || '') === 'keep_score') {
        scoreChangeText = 'Giữ nguyên điểm hiện tại';
      } else {
        scoreChangeText = 'CC: ' + escapeHtml(req.from_attendance_score ?? '--') + ' → ' + escapeHtml(req.to_attendance_score ?? '--') +
          '<br>GK: ' + escapeHtml(req.from_midterm_score ?? '--') + ' → ' + escapeHtml(req.to_midterm_score ?? '--') +
          '<br>CK: ' + escapeHtml(req.from_final_score ?? '--') + ' → ' + escapeHtml(req.to_final_score ?? '--') +
          '<br>TK: <strong>' + escapeHtml(req.from_total10 ?? '--') + ' → ' + escapeHtml(req.to_total10 ?? '--') + '</strong>';
      }
      return '<tr><td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.student_name || req.student_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.student_id || '') + '</div></td><td><div style="font-size:0.78rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.course_id || '') + ' - ' + escapeHtml(req.course_name || '') + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(req.class_id || '') + ' • ' + escapeHtml(req.term_id || '') + '</div></td><td style="font-size:0.74rem; color:#334155; font-weight:700;">' + scoreChangeText + '<div style="margin-top:6px;">' + escapeHtml(req.teacher_response || '--') + '</div>' + (req.final_note ? '<div style="margin-top:4px; font-size:0.68rem; color:#64748b;">Kết luận admin: ' + escapeHtml(req.final_note) + '</div>' : '') + '</td><td style="text-align:center;"><span style="display:inline-flex; align-items:center; justify-content:center; min-width:120px; height:30px; border-radius:999px; background:' + statusBg + '; color:' + statusColor + '; font-size:0.68rem; font-weight:900;">' + statusLabel + '</span></td><td style="text-align:right; font-size:0.72rem; color:#64748b; font-weight:800;">' + escapeHtml(req.teacher_responded_at || req.final_decision_at || req.requested_at || '') + '</td></tr>';
    }).join('');
  }

  function renderRate(rate) {
    rate = rate || {};
    var pass = Number(rate.pass || 0);
    var fail = Number(rate.fail || 0);
    if (passNode) passNode.textContent = pass + '%';
    if (failNode) failNode.textContent = fail + '%';
    if (passBar) passBar.style.width = pass + '%';
    if (failBar) failBar.style.width = fail + '%';
    if (summaryText) {
      if (pass > 80) summaryText.textContent = 'Lớp học có kết quả học tập rất tốt. Duy trì phương pháp giảng dạy hiện tại.';
      else if (pass > 50) summaryText.textContent = 'Kết quả ở mức trung bình. Cần rà soát các sinh viên có điểm quá thấp.';
      else summaryText.textContent = 'Tỷ lệ trượt cao. Cần xem xét lại đề thi hoặc nội dung giảng dạy.';
    }
  }

  function renderChart(distribution) {
    if (!chartCanvas || typeof Chart === 'undefined') return;
    distribution = distribution || {};
    var labels = ['0 - 3.9', '4.0 - 4.9', '5.0 - 5.9', '6.0 - 6.9', '7.0 - 7.9', '8.0 - 10'];
    var values = [distribution.d0_4 || 0, distribution.d4_5 || 0, distribution.d5_6 || 0, distribution.d6_7 || 0, distribution.d7_8 || 0, distribution.d8_10 || 0];
    var ctx = chartCanvas.getContext('2d');
    var gradient = ctx.createLinearGradient(0, 0, 0, 250);
    gradient.addColorStop(0, '#3EB489');
    gradient.addColorStop(1, 'rgba(62, 180, 137, 0.05)');
    if (chart) chart.destroy();
    chart = new Chart(ctx, {
      type: 'bar',
      data: { labels: labels, datasets: [{ label: 'Số lượng sinh viên', data: values, backgroundColor: gradient, borderColor: '#3EB489', borderWidth: 0, borderRadius: 8, barThickness: 35 }] },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1e293b', padding: 12, cornerRadius: 10, titleFont: { family: "'Lexend', sans-serif", size: 13, weight: 'bold' }, bodyFont: { family: "'Lexend', sans-serif", size: 12 }, displayColors: false } },
        scales: {
          y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)', drawBorder: false }, ticks: { font: { family: "'Lexend', sans-serif", size: 11, weight: 600 }, color: '#94a3b8' } },
          x: { grid: { display: false }, ticks: { font: { family: "'Lexend', sans-serif", size: 11, weight: 800 }, color: '#475569' } }
        }
      }
    });
  }

  async function loadDashboard() {
    var res = await UTTRest.api('/teachers/dashboard' + UTTRest.toQuery({ course_id: courseSelect ? courseSelect.value : '' }));
    var data = res.data || {};
    renderCourseOptions(data.courses || [], data.selected_course || '');
    renderOwnCorrections(data.correction_pending_requests || [], data.correction_approved_requests || []);
    renderAssigned(data.assigned_review_requests || []);
    renderRate(data.pass_fail_rate || {});
    renderChart(data.grade_distribution || {});
    renderRetake(data.retake || []);
    renderCorrectionHistory(data.correction_history || []);
    renderReviewHistory(data.review_history || []);
    try {
      var correctionRes = await UTTRest.api('/teachers/me/department-correction-requests');
      renderDepartmentCorrections((correctionRes && correctionRes.data) || []);
    } catch (_) {
      renderDepartmentCorrections([]);
    }
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    loadDashboard().catch(function (error) {
      alert(error.message || 'Không thể tải thống kê giảng dạy.');
    });
  });

  document.addEventListener('submit', function (event) {
    var departmentForm = event.target.closest('.teacher-dashboard-department-correction-form');
    if (departmentForm) {
      event.preventDefault();
      var departmentRequestId = departmentForm.getAttribute('data-request-id');
      var departmentAction = departmentForm.getAttribute('data-action') || 'approve';
      var departmentFd = new FormData(departmentForm);
      UTTRest.api('/teachers/department-correction-requests/' + encodeURIComponent(departmentRequestId) + '/' + (departmentAction === 'reject' ? 'reject' : 'approve'), {
        method: 'POST',
        body: { note: departmentFd.get('department_note') || '' }
      }).then(function () {
        return loadDashboard();
      }).catch(function (error) {
        alert(error.message || 'Không thể xử lý yêu cầu sửa điểm.');
      });
      return;
    }

    var reviewForm = event.target.closest('.teacher-dashboard-review-form');
    if (!reviewForm) return;
    event.preventDefault();
    reviewForm.querySelectorAll('input[type="number"]').forEach(clampReviewScoreInput);
    var requestId = reviewForm.getAttribute('data-request-id');
    var fd = new FormData(reviewForm);
    UTTRest.api('/teachers/review-requests/' + encodeURIComponent(requestId) + '/respond', {
      method: 'POST',
      body: {
        teacher_decision: fd.get('teacher_decision') || 'keep_score',
        teacher_response: fd.get('teacher_response') || '',
        attendance_score: fd.get('attendance_score'),
        midterm_score: fd.get('midterm_score'),
        final_score: fd.get('final_score')
      }
    }).then(function () {
      return loadDashboard();
    }).catch(function (error) {
      alert(error.message || 'Không thể gửi rà soát phúc khảo.');
    });
  });

  document.addEventListener('blur', function (event) {
    var input = event.target.closest('.teacher-dashboard-review-form input[type="number"]');
    if (!input) return;
    clampReviewScoreInput(input);
  }, true);

  document.addEventListener('input', function (event) {
    var input = event.target.closest('.teacher-dashboard-review-form input[type="number"]');
    if (!input) return;
    clampReviewScoreInputLive(input);
  });

  loadDashboard().catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải thống kê giảng dạy.');
  });
})();
