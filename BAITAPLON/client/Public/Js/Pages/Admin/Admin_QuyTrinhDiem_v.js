(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_QuyTrinhDiem_v') return;

  const state = { termId: '', teacherId: '', reviewHandlers: [], departmentHandlers: {} };
  const root = document.getElementById('admin-workflow-page');
  if (!root) return;

  const departmentWrap = document.getElementById('admin-workflow-departments');
  const currentTermNode = document.getElementById('admin-workflow-current-term');
  const windowStatusNode = document.getElementById('admin-workflow-window-status');
  const windowDeadlineNode = document.getElementById('admin-workflow-window-deadline');
  const termSelect = document.getElementById('admin-workflow-term-filter');
  const teacherSelect = document.getElementById('admin-workflow-teacher-filter');
  const pendingCorrectionsBody = document.getElementById('admin-workflow-pending-corrections');
  const respondedReviewsBody = document.getElementById('admin-workflow-responded-reviews');
  const closedReviewsBody = document.getElementById('admin-workflow-closed-reviews');
  const approvalHistoryBody = document.getElementById('admin-workflow-approval-history');
  const gradeChangesBody = document.getElementById('admin-workflow-grade-changes');
  const workflowListBody = document.getElementById('admin-workflow-list');
  const filterForm = document.getElementById('admin-workflow-filter-form');
  const openWindowForm = document.getElementById('admin-workflow-open-form');
  const closeWindowForm = document.getElementById('admin-workflow-close-form');
  const remindWindowForm = document.getElementById('admin-workflow-remind-form');

  const actionMap = {
    openWindow: { method: 'POST', path: '/admins/workflows/window/open' },
    closeWindow: { method: 'POST', path: '/admins/workflows/window/close' },
    remindWindow: { method: 'POST', path: '/admins/workflows/window/remind' },
    approveCorrection: { method: 'POST', dynamic: function (fd) { return '/admins/correction-requests/' + encodeURIComponent(fd.get('request_id')) + '/approve'; } },
    rejectCorrection: { method: 'POST', dynamic: function (fd) { return '/admins/correction-requests/' + encodeURIComponent(fd.get('request_id')) + '/reject'; } },
    rejectReview: { method: 'POST', dynamic: function (fd) { return '/admins/review-requests/' + encodeURIComponent(fd.get('request_id')) + '/reject'; } },
    finalizeReview: { method: 'POST', dynamic: function (fd) { return '/admins/review-requests/' + encodeURIComponent(fd.get('request_id')) + '/finalize'; } },
    updateStatus: { method: 'PATCH', dynamic: function (fd) { return '/admins/workflows/' + encodeURIComponent(fd.get('offering_id')) + '/status'; } }
  };

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function normalizeAction(action) {
    const raw = String(action || '').trim();
    if (!raw || raw === '#') return '';
    if (raw.indexOf('http://') === 0 || raw.indexOf('https://') === 0) {
      const parts = raw.split('/');
      return '/' + parts.slice(3).join('/').replace(/^BAITAPLON/, '').replace(/^\/+/, '');
    }
    return raw.replace(/^\/BAITAPLON/, '');
  }

  function formatDate(value) {
    if (!value) return '--';
    const d = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return escapeHtml(value);
    return d.toLocaleString('vi-VN');
  }

  function workflowLabel(status) {
    const map = { draft: 'Nhap nhap', pending: 'Cho duyet', locked: 'Da chot', reopened: 'Mo lai' };
    return map[status] || String(status || '--').toUpperCase();
  }

  function workflowColor(status) {
    const map = { draft: '#64748b', pending: '#f59e0b', locked: '#ef4444', reopened: '#10b981' };
    return map[status] || '#64748b';
  }

  function renderSelect(select, rows, valueKey, labelBuilder, placeholder, selected) {
    if (!select) return;
    const html = ['<option value="">' + placeholder + '</option>'];
    (rows || []).forEach(function (row) {
      const value = row[valueKey] || '';
      if (!value) return;
      html.push('<option value="' + escapeHtml(value) + '" ' + (String(selected) === String(value) ? 'selected' : '') + '>' + escapeHtml(labelBuilder(row)) + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function handlerOptions(selected, departmentId) {
    const rows = departmentId && state.departmentHandlers[departmentId]
      ? state.departmentHandlers[departmentId]
      : state.reviewHandlers;
    const html = ['<option value="">Người duyệt</option>'];
    rows.forEach(function (row) {
      const value = row.id || '';
      const labelParts = [
        row.handler_name || row.display_name || row.user_id || value,
        row.responsibility || row.title || ''
      ].filter(Boolean);
      const label = labelParts.join(' - ');
      html.push('<option value="' + escapeHtml(value) + '" ' + (String(selected) === String(value) ? 'selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    return html.join('');
  }

  function indexDepartmentHandlers(rows) {
    const grouped = {};
    (rows || []).forEach(function (row) {
      const departmentId = row.department_id || '';
      if (!departmentId) return;
      if (!grouped[departmentId]) grouped[departmentId] = [];
      grouped[departmentId].push(row);
    });
    return grouped;
  }

  function bindActionForms(scope) {
    (scope || document).querySelectorAll('form[data-rest-action], form[action*="Admin_QuyTrinhDiem/"]').forEach(function (form) {
      if (form.dataset.restBound === '1') return;
      form.dataset.restBound = '1';
      const configKey = form.getAttribute('data-rest-action') || '';
      const normalized = normalizeAction(form.getAttribute('action'));
      const config = actionMap[configKey] || actionMap[(normalized || '').split('/').pop()] || null;
      if (!config) return;
      form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const fd = new FormData(form);
        const body = {};
        fd.forEach(function (value, key) { body[key] = String(value || '').trim(); });
        const path = config.dynamic ? config.dynamic(fd) : config.path;
        try {
          const res = await UTTRest.api(path, { method: config.method, body: body });
          alert(res.message || 'Đã cập nhật quy trình điểm.');
          await loadPage();
        } catch (error) {
          alert(error.message || 'Không thể cập nhật quy trình điểm.');
        }
      });
    });
  }

  function renderDepartments(rows) {
    if (!departmentWrap) return;
    if (!rows.length) {
      departmentWrap.innerHTML = '<span style="font-size:0.72rem; color:#64748b; font-weight:700;">Chưa cấu hình đơn vị admin phụ trách.</span>';
      return;
    }
    departmentWrap.innerHTML = rows.map(function (dept) {
      return '<span style="display:inline-flex; align-items:center; gap:6px; height:30px; padding:0 12px; border-radius:999px; background:#eff6ff; color:#1d4ed8; font-size:0.72rem; font-weight:900; border:1px solid #bfdbfe;">' +
        escapeHtml(dept.department_name || dept.department_id || '--') +
        (String(dept.is_primary || 0) === '1' ? '<span style="color:#0f766e;">• chính</span>' : '') +
      '</span>';
    }).join('');
  }

  function renderPendingCorrections(rows) {
    if (!pendingCorrectionsBody) return;
    if (!rows.length) {
      pendingCorrectionsBody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Chưa có yêu cầu nhập lại điểm nào đã qua bộ môn để admin xử lý.</td></tr>';
      return;
    }
    pendingCorrectionsBody.innerHTML = rows.map(function (req) {
      const departmentId = req.admin_department_id || 'phong_dao_tao';
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.teacher_name || req.teacher_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.teacher_id || '') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.student_name || req.student_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">Mã SV: <strong>' + escapeHtml(req.student_id || '') + '</strong></div><div style="font-size:0.72rem; color:var(--primary); font-weight:800; margin-top:2px;">Lớp: ' + escapeHtml(req.class_id || '--') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.course_id || '') + ' - ' + escapeHtml(req.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.offering_id || '') + '</div></td>' +
        '<td><div style="font-size:0.75rem; color:#334155; font-weight:700;">' + escapeHtml(req.reason || '') + '</div><div style="margin-top:4px; font-size:0.68rem; color:#64748b;">' + formatDate(req.requested_at) + '</div><div style="margin-top:4px; font-size:0.68rem; color:#0f766e; font-weight:900;">Phòng duyệt: ' + escapeHtml(req.admin_department_name || departmentId) + '</div></td>' +
        '<td style="text-align:right;"><div style="display:flex; gap:6px; justify-content:flex-end; align-items:center; flex-wrap:wrap;">' +
          '<form method="POST" action="#" data-rest-action="approveCorrection" style="display:flex; gap:6px; align-items:center;">' +
            '<input type="hidden" name="request_id" value="' + Number(req.id || 0) + '">' +
            '<select name="handler_assignment_id" style="height:32px; width:210px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;" required>' + handlerOptions('', departmentId) + '</select>' +
            '<input type="datetime-local" name="expires_at" style="height:32px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
            '<input type="text" name="review_note" placeholder="Ghi chu duyet..." style="height:32px; width:120px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
            '<button type="submit" class="btn btn-primary btn-sm" style="height:32px; border-radius:8px; font-weight:900;">CẤP QUYỀN SỬA</button>' +
          '</form>' +
          '<form method="POST" action="#" data-rest-action="rejectCorrection" style="display:flex; gap:6px; align-items:center;">' +
            '<input type="hidden" name="request_id" value="' + Number(req.id || 0) + '">' +
            '<select name="handler_assignment_id" style="height:32px; width:210px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;" required>' + handlerOptions('', departmentId) + '</select>' +
            '<input type="text" name="review_note" placeholder="Ly do tu choi..." style="height:32px; width:120px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;" required>' +
            '<button type="submit" class="btn btn-outline btn-sm" style="height:32px; border-radius:8px; font-weight:900;">TU CHOI</button>' +
          '</form>' +
        '</div></td>' +
      '</tr>';
    }).join('');
  }

  function renderRespondedReviews(rows) {
    if (!respondedReviewsBody) return;
    if (!rows.length) {
      respondedReviewsBody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Chưa có yêu cầu phúc khảo nào đã được giảng viên rà soát.</td></tr>';
      return;
    }
    respondedReviewsBody.innerHTML = rows.map(function (req) {
      const currentLabel = 'CC: ' + escapeHtml(req.attendance_score ?? '--') + '<br>GK: ' + escapeHtml(req.midterm_score ?? '--') + '<br>CK: ' + escapeHtml(req.final_score ?? '--') + '<br>TK: <strong>' + escapeHtml(req.total10 ?? '--') + ((req.letter_grade && req.letter_grade !== '') ? ' / ' + escapeHtml(req.letter_grade) : '') + '</strong>';
      const proposedLabel = 'CC: ' + escapeHtml(req.proposed_attendance_score ?? '--') + '<br>GK: ' + escapeHtml(req.proposed_midterm_score ?? '--') + '<br>CK: ' + escapeHtml(req.proposed_final_score ?? '--') + '<br>TK dự kiến: <strong>' + escapeHtml(req.proposed_total10 ?? '--') + ((req.proposed_letter_grade && req.proposed_letter_grade !== '') ? ' / ' + escapeHtml(req.proposed_letter_grade) : '') + '</strong>';
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.student_name || req.student_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.student_id || '') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.course_id || '') + ' - ' + escapeHtml(req.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b;">' + escapeHtml(req.class_id || '') + ' • ' + escapeHtml(req.term_id || '') + '</div><div style="font-size:0.68rem; color:#2563eb; margin-top:2px;">Giảng viên: ' + escapeHtml(req.teacher_name || req.teacher_id) + '</div></td>' +
        '<td style="font-size:0.72rem; color:#334155; font-weight:700;"><div><strong>Hiện tại</strong><br>' + currentLabel + '</div><div style="margin-top:6px;"><strong>Giảng viên đề xuất</strong><br>' + proposedLabel + '</div></td>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;"><div>' + escapeHtml(req.teacher_response || '--') + '</div><div style="margin-top:4px; font-size:0.68rem; color:#64748b;">Đề xuất: Cập nhật lại điểm CC/GK/CK theo rà soát của giảng viên</div></td>' +
        '<td style="text-align:right;"><form method="POST" action="#" data-rest-action="finalizeReview" style="display:flex; flex-direction:column; gap:6px; align-items:flex-end;">' +
            '<input type="hidden" name="request_id" value="' + Number(req.id || 0) + '">' +
            '<select name="handler_assignment_id" style="height:32px; width:220px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;" required>' + handlerOptions('') + '</select>' +
            '<select name="final_decision" style="height:32px; width:220px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;"><option value="approved">Duyệt và áp dụng điểm giảng viên đề xuất</option><option value="rejected">Không chấp nhận cập nhật điểm</option></select>' +
            '<input type="text" name="final_note" placeholder="Kết luận cuối cùng..." style="height:32px; width:220px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;" required>' +
            '<button type="submit" class="btn btn-primary btn-sm" style="height:32px; border-radius:8px; font-weight:900;">CHOT KET QUA</button>' +
          '</form></td>' +
      '</tr>';
    }).join('');
  }

  function renderClosedReviews(rows) {
    if (!closedReviewsBody) return;
    if (!rows.length) {
      closedReviewsBody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Chưa có lịch sử phúc khảo nào đã được chốt.</td></tr>';
      return;
    }
    closedReviewsBody.innerHTML = rows.map(function (req) {
      const approved = (req.status || '') === 'closed_approved';
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.student_name || req.student_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(req.student_id || '') + '</div></td>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(req.course_id || '') + ' - ' + escapeHtml(req.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b;">' + escapeHtml(req.class_id || '') + ' • ' + escapeHtml(req.term_id || '') + '</div></td>' +
        '<td><div style="font-size:0.74rem; color:#334155; font-weight:800;">' + escapeHtml(req.final_handler_name || req.reviewed_handler_name || req.final_decision_by || '--') + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(req.final_handler_responsibility || req.reviewed_handler_responsibility || '--') + '</div></td>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;">' + escapeHtml(req.final_note || '--') + '</td>' +
        '<td style="text-align:center;"><span style="display:inline-flex; align-items:center; justify-content:center; min-width:110px; height:30px; border-radius:999px; background:' + (approved ? '#dcfce7' : '#fee2e2') + '; color:' + (approved ? '#166534' : '#b91c1c') + '; font-size:0.68rem; font-weight:900;">' + (approved ? 'CHAP NHAN' : 'GIU NGUYEN DIEM') + '</span></td>' +
        '<td style="text-align:right; font-size:0.72rem; color:#64748b; font-weight:800;">' + formatDate(req.final_decision_at || req.requested_at) + '</td>' +
      '</tr>';
    }).join('');
  }

  function renderApprovalHistory(rows) {
    if (!approvalHistoryBody) return;
    if (!rows.length) {
      approvalHistoryBody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Chưa có lịch sử phê duyệt nào.</td></tr>';
      return;
    }
    approvalHistoryBody.innerHTML = rows.map(function (item) {
      return '<tr>' +
        '<td><div style="font-size:0.74rem; color:#334155; font-weight:800;">' + escapeHtml(item.handler_name || item.actor_name || item.actor_user_id || '--') + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(item.actor_role || '--') + '</div></td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(item.department_name || item.department_id || '--') + '</td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(item.handler_responsibility || '--') + '</td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(item.note || '--') + '</td>' +
        '<td style="text-align:right; font-size:0.72rem; color:#64748b; font-weight:800;">' + formatDate(item.created_at) + '</td>' +
      '</tr>';
    }).join('');
  }

  function renderGradeChanges(rows) {
    if (!gradeChangesBody) return;
    if (!rows.length) {
      gradeChangesBody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Chưa có lịch sử chỉnh sửa điểm.</td></tr>';
      return;
    }
    gradeChangesBody.innerHTML = rows.map(function (log) {
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(log.student_name || log.user_id) + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(log.user_id || '') + ' • ' + escapeHtml(log.course_id || '') + ' • ' + escapeHtml(log.class_id || '') + '</div></td>' +
        '<td style="font-size:0.72rem; color:#334155; font-weight:700;">CC: ' + escapeHtml(log.old_attendance_score ?? '-') + ' → ' + escapeHtml(log.new_attendance_score ?? '-') + '<br>GK: ' + escapeHtml(log.old_midterm_score ?? '-') + ' → ' + escapeHtml(log.new_midterm_score ?? '-') + '<br>CK: ' + escapeHtml(log.old_final_score ?? '-') + ' → ' + escapeHtml(log.new_final_score ?? '-') + '</td>' +
        '<td><div style="font-size:0.78rem; font-weight:800; color:#1e293b;">' + escapeHtml(log.teacher_name || log.changed_by) + '</div><div style="font-size:0.7rem; color:#64748b; font-family:monospace;">' + escapeHtml(log.changed_by || '') + '</div></td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(log.note || '--') + '</td>' +
        '<td style="text-align:right; font-size:0.72rem; color:#64748b; font-weight:800;">' + formatDate(log.changed_at) + '</td>' +
      '</tr>';
    }).join('');
  }

  function renderWorkflowList(rows) {
    if (!workflowListBody) return;
    if (!rows.length) {
      workflowListBody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 2rem 1rem; color:#64748b;">Chưa có học phần nào trong bộ lọc hiện tại.</td></tr>';
      return;
    }
    workflowListBody.innerHTML = rows.map(function (row) {
      const status = row.status || 'draft';
      return '<tr>' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(row.course_id || '') + ' - ' + escapeHtml(row.course_name || '') + '</div><div style="font-size:0.72rem; color:#64748b; font-family:monospace;">' + escapeHtml(row.offering_id || '') + ' • ' + escapeHtml(row.term_id || '') + '</div></td>' +
        '<td><div style="font-size:0.78rem; font-weight:800; color:#1e293b;">' + escapeHtml(row.teacher_name || row.user_id || '--') + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(row.class_id || '--') + '</div></td>' +
        '<td style="text-align:center; font-size:0.78rem; font-weight:900; color:#1e293b;">' + escapeHtml(row.student_count || row.si_so || '0') + '</td>' +
        '<td style="text-align:center;"><span style="display:inline-flex; align-items:center; justify-content:center; min-width:100px; height:30px; border-radius:999px; background:' + workflowColor(status) + '1A; color:' + workflowColor(status) + '; font-size:0.68rem; font-weight:900; border:1px solid ' + workflowColor(status) + '55;">' + workflowLabel(status) + '</span></td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(row.note || row.reopen_note || '--') + '</td>' +
        '<td style="text-align:right;"><form method="POST" action="#" data-rest-action="updateStatus" style="display:flex; gap:6px; justify-content:flex-end; align-items:center; flex-wrap:wrap;">' +
            '<input type="hidden" name="offering_id" value="' + escapeHtml(row.offering_id || '') + '">' +
            '<select name="new_status" style="height:32px; width:120px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
              '<option value="pending">Cho duyet</option><option value="locked">Da chot</option><option value="reopened">Mo lai</option>' +
            '</select>' +
            '<input type="text" name="note" placeholder="Ghi chu..." style="height:32px; width:120px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
            '<button type="submit" class="btn btn-outline btn-sm" style="height:32px; border-radius:8px; font-weight:900;">CAP NHAT</button>' +
          '</form></td>' +
      '</tr>';
    }).join('');
  }

  async function loadPage() {
    const res = await UTTRest.api('/admins/workflows' + UTTRest.toQuery({ term_id: state.termId, teacher_id: state.teacherId }));
    const data = res.data || {};
    const meta = res.meta || {};
    state.reviewHandlers = data.review_handlers || [];
    state.departmentHandlers = indexDepartmentHandlers(data.department_handlers || []);
    state.termId = meta.selected_term || state.termId || '';
    state.teacherId = meta.selected_teacher || state.teacherId || '';

    renderSelect(termSelect, data.terms || [], 'term_id', function (row) {
      return (row.term || row.term_id || '') + ((row.year || '') ? (' - ' + row.year) : '');
    }, '-- Tất cả học kỳ --', state.termId);
    renderSelect(teacherSelect, data.teachers || [], 'user_id', function (row) {
      return (row.name || row.user_id || '--') + ' (' + (row.user_id || '') + ')';
    }, '-- Tất cả giảng viên --', state.teacherId);

    renderDepartments(data.admin_departments || []);
    if (currentTermNode) currentTermNode.textContent = (data.current_term && (data.current_term.term_id || data.current_term.term)) ? ((data.current_term.term || data.current_term.term_id) + ((data.current_term.year || '') ? (' - ' + data.current_term.year) : '')) : '--';
    if (windowStatusNode) windowStatusNode.textContent = String((data.window && Number(data.window.is_open || 0) === 1) ? 'DANG MO' : 'DANG DONG');
    if (windowStatusNode) windowStatusNode.style.color = (data.window && Number(data.window.is_open || 0) === 1) ? '#059669' : '#b91c1c';
    if (windowDeadlineNode) windowDeadlineNode.textContent = formatDate(data.window ? data.window.deadline_at : '');

    renderPendingCorrections(data.pending_requests || []);
    renderRespondedReviews(data.teacher_responded_review_requests || []);
    renderClosedReviews(data.closed_review_requests || []);
    renderApprovalHistory(data.approval_history || []);
    renderGradeChanges(data.recent_grade_changes || []);
    renderWorkflowList(data.list || []);
    bindActionForms(root);
  }

  if (filterForm) {
    filterForm.addEventListener('submit', function (event) {
      event.preventDefault();
      state.termId = termSelect ? termSelect.value : '';
      state.teacherId = teacherSelect ? teacherSelect.value : '';
      loadPage().catch(function (error) {
        alert(error.message || 'Không thể tải quy trình điểm.');
      });
    });
  }

  [openWindowForm, closeWindowForm, remindWindowForm].forEach(function (form) {
    if (!form) return;
    bindActionForms(form);
  });

  bindActionForms(root);
  loadPage().catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải quy trình điểm.');
  });
})();
