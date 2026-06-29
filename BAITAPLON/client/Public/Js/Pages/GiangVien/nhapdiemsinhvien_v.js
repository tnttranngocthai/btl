(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'nhapdiemsinhvien_v') {
    return;
  }

  const state = {
    termId: '',
    courseId: '',
    classId: '',
    meta: null,
    rowsLoaded: false,
    initialTarget: null
  };

  const root = document.getElementById('teacher-grade-entry-page');
  if (!root) return;

  (function readInitialTarget() {
    try {
      const params = new URLSearchParams(window.location.search || '');
      const termId = params.get('term_id') || '';
      const courseId = params.get('course_id') || '';
      const classId = params.get('class_id') || '';
      const studentId = params.get('student_id') || '';
      if (termId && courseId && classId && studentId) {
        state.initialTarget = { termId: termId, courseId: courseId, classId: classId, studentId: studentId };
      }
    } catch (_) {
      state.initialTarget = null;
    }
  })();

  const els = {
    windowBanner: document.getElementById('teacher-grade-window-banner'),
    policyBanner: document.getElementById('teacher-grade-policy-banner'),
    termWarning: document.getElementById('teacher-grade-term-warning'),
    approvedCard: document.getElementById('teacher-grade-approved-card'),
    pendingCard: document.getElementById('teacher-grade-pending-card'),
    departmentCard: document.getElementById('teacher-grade-department-card'),
    approvedBody: document.getElementById('teacher-grade-approved-corrections'),
    pendingBody: document.getElementById('teacher-grade-pending-corrections'),
    departmentBody: document.getElementById('teacher-grade-department-corrections'),
    filterForm: document.getElementById('teacher-grade-entry-form'),
    termSelect: document.getElementById('teacher-grade-entry-term'),
    courseSelect: document.getElementById('teacher-grade-entry-course'),
    classSelect: document.getElementById('teacher-grade-entry-class'),
    statCount: document.getElementById('teacher-grade-stat-count'),
    statTerm: document.getElementById('teacher-grade-stat-term'),
    statClass: document.getElementById('teacher-grade-stat-class'),
    statStatus: document.getElementById('teacher-grade-stat-status'),
    attendanceHeader: document.getElementById('teacher-grade-attendance-header'),
    midtermHeader: document.getElementById('teacher-grade-midterm-header'),
    finalHeader: document.getElementById('teacher-grade-final-header'),
    importForm: document.getElementById('teacher-grade-import-form'),
    importInput: document.getElementById('excelFile'),
    importButton: document.getElementById('teacher-grade-import-button'),
    batchCorrectionButton: document.getElementById('teacher-grade-batch-correction-button'),
    tableBody: document.getElementById('teacher-grade-table-body'),
    correctionForm: document.getElementById('teacher-correction-request-form')
  };

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatTermDisplay(term, year, termId) {
    let termText = String(term || '').trim();
    let yearText = String(year || '').trim();
    const rawId = String(termId || '').trim();

    if (!termText && rawId) {
      const hk = rawId.match(/-HK([12])$/);
      if (hk) termText = 'Học kỳ ' + hk[1];
      const y = rawId.match(/\(([^)]+)\)/);
      if (!yearText && y) yearText = y[1];
    }

    if (termText) {
      const normalized = termText.match(/^(Học kỳ\s*\d+)/i);
      termText = normalized ? normalized[1] : termText.replace(/\(.+\)$/u, '').trim();
    }

    return termText && yearText ? (termText + ' - Năm học ' + yearText) : (rawId || '--');
  }

  function gradeMeta(total) {
    const value = Number(total || 0);
    if (value >= 8.5) return { letter: 'A', color: '#10b981' };
    if (value >= 7) return { letter: 'B', color: '#3b82f6' };
    if (value >= 5.5) return { letter: 'C', color: '#f59e0b' };
    if (value >= 4) return { letter: 'D', color: '#ef4444' };
    return { letter: 'F', color: '#64748b' };
  }

  function workflowMeta(status) {
    const labelMap = { draft: 'Nhap nhap', pending: 'Cho duyet', locked: 'Da chot', reopened: 'Mo lai' };
    const colorMap = { draft: '#64748b', pending: '#f59e0b', locked: '#ef4444', reopened: '#10b981' };
    return {
      label: labelMap[status] || String(status || '--').toUpperCase(),
      color: colorMap[status] || '#64748b'
    };
  }

  function isWindowOpen(windowData) {
    if (!windowData || Number(windowData.is_open || 0) !== 1) return false;
    if (!windowData.deadline_at) return true;
    return new Date(String(windowData.deadline_at).replace(' ', 'T')).getTime() >= Date.now();
  }

  function isDepartmentHead(meta) {
    const permissions = (meta && meta.selected_permissions) || {};
    return !!(
      Number(permissions.is_department_head || 0) === 1 ||
      (meta && meta.department_context && Number(meta.department_context.is_department_head || 0) === 1)
    );
  }

  function studentPermissions(student) {
    return student && student.permissions ? student.permissions : {};
  }

  function isSelectedCurrentTerm(meta) {
    return !!(meta.selected_term && meta.current_term_id && String(meta.selected_term) === String(meta.current_term_id));
  }

  function canEditStudent(student, meta) {
    const permissions = studentPermissions(student);
    return !!(
      Number(permissions.can_edit_attendance || 0) === 1 ||
      Number(permissions.can_edit_midterm || 0) === 1 ||
      Number(permissions.can_edit_final || 0) === 1
    );
  }

  function canApproveImportedStudent(student) {
    const permissions = studentPermissions(student);
    return Number(permissions.can_approve_imported_scores || 0) === 1;
  }

  function inputEditable(student, field) {
    const permissions = studentPermissions(student);
    if (field === 'attendance') return Number(permissions.can_edit_attendance || 0) === 1;
    if (field === 'midterm') return Number(permissions.can_edit_midterm || 0) === 1;
    if (field === 'final') return Number(permissions.can_edit_final || 0) === 1;
    return false;
  }

  function importStatusMeta(status) {
    const key = String(status || 'none');
    const map = {
      none: { label: 'Chưa import', color: '#64748b', bg: '#f1f5f9', border: '#cbd5e1' },
      pending_head: { label: 'Chờ trưởng bộ môn duyệt', color: '#b45309', bg: '#fffbeb', border: '#fcd34d' },
      approved_head: { label: 'Đã duyệt từ hệ thống thi', color: '#047857', bg: '#ecfdf5', border: '#86efac' },
      rejected_head: { label: 'Đã từ chối import', color: '#b91c1c', bg: '#fef2f2', border: '#fca5a5' }
    };
    return map[key] || map.none;
  }

  function displayScore(student, field) {
    const officialKey = field + '_score';
    const importedKey = field === 'midterm' ? 'imported_midterm_score' : 'imported_final_score';
    const official = student[officialKey];
    const imported = student[importedKey];
    if (student.exam_mode === 'computer_exam' && imported != null && imported !== '') {
      return imported;
    }
    return official;
  }

  function scorePolicy(meta) {
    return meta.score_policy || {
      attendance_weight: 0.1,
      midterm_weight: 0.3,
      final_weight: 0.6,
      retake_policy_label: 'thi_lai'
    };
  }

  function clampScore(value) {
    if (value === '' || value == null) return '';
    const parsed = Number(value);
    if (Number.isNaN(parsed)) return '';
    return Math.min(10, Math.max(0, parsed));
  }

  function currentOfferingId() {
    const row = els.tableBody ? els.tableBody.querySelector('.grade-row[data-offering]') : null;
    return row ? (row.getAttribute('data-offering') || '') : '';
  }

  function updateHeaders(meta) {
    const policy = scorePolicy(meta);
    const attendancePercent = Math.round(Number(policy.attendance_weight || 0.1) * 100);
    const midtermPercent = Math.round(Number(policy.midterm_weight || 0.3) * 100);
    const finalPercent = Math.round(Number(policy.final_weight || 0.6) * 100);
    if (els.attendanceHeader) els.attendanceHeader.textContent = 'Chuyên cần (' + attendancePercent + '%)';
    if (els.midtermHeader) els.midtermHeader.textContent = 'Giữa kỳ (' + midtermPercent + '%)';
    if (els.finalHeader) els.finalHeader.textContent = 'Cuối kỳ (' + finalPercent + '%)';
  }

  function renderBanners(meta) {
    const workflow = meta.workflow || null;
    const workflowInfo = workflowMeta(workflow ? workflow.status : 'draft');
    const globalOpen = isWindowOpen(meta.global_window);
    const deadlineText = meta.global_window && meta.global_window.deadline_at
      ? new Date(String(meta.global_window.deadline_at).replace(' ', 'T')).toLocaleString('vi-VN')
      : 'Không giới hạn';
    const currentTermLabel = formatTermDisplay('', '', meta.current_term_id || '');

    if (els.windowBanner) {
      const openText = globalOpen ? 'ĐỢT NHẬP ĐIỂM ĐANG MỞ TOÀN HỆ THỐNG' : 'ĐỢT NHẬP ĐIỂM ĐANG ĐÓNG';
      els.windowBanner.style.background = globalOpen ? '#ecfdf5' : '#fef2f2';
      els.windowBanner.style.color = globalOpen ? '#166534' : '#b91c1c';
      els.windowBanner.style.borderColor = globalOpen ? '#bbf7d0' : '#fecaca';
      els.windowBanner.style.borderLeftColor = globalOpen ? '#10b981' : '#ef4444';
      els.windowBanner.innerHTML = openText + '. Deadline: <strong>' + escapeHtml(deadlineText) + '</strong>. ' +
        (globalOpen ? ('Học kỳ được nhập tự do: <strong>' + escapeHtml(currentTermLabel) + '</strong>.') : 'Bạn chỉ có thể sửa điểm nếu admin đã phê duyệt yêu cầu sửa riêng theo từng sinh viên.');
    }

    if (els.policyBanner) {
      const policy = scorePolicy(meta);
      const policyLabel = String(policy.retake_policy_label || 'thi_lai') === 'hoc_lai'
        ? 'Khóa 75 trở đi: 20/30/50, trượt thì học lại'
        : 'Khóa 74: 10/30/60, dưới 4.0 và F thì được thi lại';
      const examMode = String(meta.selected_exam_mode || 'standard');
      const dept = meta.department_context && meta.department_context.department_name
        ? (' Đơn vị phụ trách: <strong>' + escapeHtml(meta.department_context.department_name) + '</strong>.')
        : '';
      const roleText = examMode === 'computer_exam'
        ? (isDepartmentHead(meta)
          ? '<strong>Môn thi máy:</strong> giảng viên phụ trách nhập CC, hệ thống thi import GK/CK, trưởng bộ môn duyệt GK/CK trước khi ghi chính thức.'
          : '<strong>Môn thi máy:</strong> bạn nhập CC; GK/CK do hệ thống thi chuyển về và trưởng bộ môn duyệt.')
        : (isDepartmentHead(meta)
          ? '<strong>Môn thường:</strong> giảng viên phụ trách nhập CC/GK, trưởng bộ môn nhập điểm CK.'
          : '<strong>Môn thường:</strong> bạn nhập CC/GK; điểm CK do trưởng bộ môn nhập.');
      els.policyBanner.innerHTML = escapeHtml(policyLabel) + '. ' +
        roleText + dept;
    }

    if (els.termWarning) {
      if (meta.selected_term && !isSelectedCurrentTerm(meta)) {
        els.termWarning.style.display = 'block';
        els.termWarning.innerHTML = 'Bạn đang xem học kỳ <strong>' + escapeHtml(formatTermDisplay('', '', meta.selected_term)) + '</strong>. Đợt nhập điểm chỉ cho phép nhập trực tiếp ở học kỳ hiện tại <strong>' + escapeHtml(currentTermLabel) + '</strong>. Với học kỳ khác, chỉ có thể sửa khi đã có dữ liệu điểm và được admin duyệt yêu cầu sửa.';
      } else {
        els.termWarning.style.display = 'none';
        els.termWarning.innerHTML = '';
      }
    }

    if (els.statStatus) {
      els.statStatus.textContent = workflowInfo.label;
      els.statStatus.style.color = workflowInfo.color;
    }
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

  function renderStats(meta) {
    if (els.statCount) els.statCount.textContent = String((meta.students || []).length);
    if (els.statTerm) els.statTerm.textContent = meta.selected_term ? formatTermDisplay('', '', meta.selected_term) : '--';
    if (els.statClass) els.statClass.textContent = meta.selected_class || '--';
  }

  function focusStudent(studentId) {
    if (!studentId) return;
    const node = document.getElementById('student-' + studentId);
    if (!node) return;
    node.scrollIntoView({ behavior: 'smooth', block: 'center' });
    node.style.background = '#fef3c7';
    const firstEditableInput = node.querySelector('input.grade-input:not([disabled])');
    if (firstEditableInput) {
      setTimeout(function () {
        firstEditableInput.focus();
        if (typeof firstEditableInput.select === 'function') {
          firstEditableInput.select();
        }
      }, 220);
    }
    setTimeout(function () { node.style.background = ''; }, 1600);
  }

  function applySelection(termId, courseId, classId, studentId) {
    state.termId = termId || '';
    state.courseId = courseId || '';
    state.classId = classId || '';
    state.rowsLoaded = true;
    loadMeta(true).then(function () {
      focusStudent(studentId || '');
    }).catch(function (error) {
      alert(error.message || 'Không thể tải dữ liệu nhập điểm.');
    });
  }

  function renderApprovedCorrections(rows) {
    if (!els.approvedBody || !els.approvedCard) return;
    if (!rows.length) {
      els.approvedCard.style.display = 'none';
      els.approvedBody.innerHTML = '';
      return;
    }
    els.approvedCard.style.display = 'block';
    els.approvedBody.innerHTML = rows.map(function (row) {
      return '<tr class="teacher-grade-filter-row" data-term="' + escapeHtml(row.term_id || '') + '" data-course="' + escapeHtml(row.course_id || '') + '" data-class="' + escapeHtml(row.class_id || '') + '" data-student="' + escapeHtml(row.student_id || '') + '" style="cursor:pointer;">' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#166534;">' + escapeHtml(row.student_name || row.student_id) + '</div><div style="font-size:0.7rem; color:#64748b; font-family:monospace;">' + escapeHtml(row.student_id || '') + '</div></td>' +
        '<td><div style="font-size:0.78rem; font-weight:800; color:#1e293b;">' + escapeHtml(row.course_id || '') + ' - ' + escapeHtml(row.course_name || '') + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(formatTermDisplay('', '', row.term_id || '')) + '</div></td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:800;">' + escapeHtml(row.class_id || '--') + '</td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(row.expires_at ? new Date(String(row.expires_at).replace(' ', 'T')).toLocaleString('vi-VN') : 'Không giới hạn') + '</td>' +
        '<td style="text-align:right;"><span style="display:inline-flex; align-items:center; justify-content:center; height:28px; padding:0 10px; border-radius:999px; font-size:0.68rem; font-weight:900; background:#ecfdf5; color:#166534; border:1px solid #bbf7d0;">BẤM ĐỂ SỬA</span></td>' +
      '</tr>';
    }).join('');
  }

  function renderPendingCorrections(rows) {
    if (!els.pendingBody || !els.pendingCard) return;
    if (!rows.length) {
      els.pendingCard.style.display = 'none';
      els.pendingBody.innerHTML = '';
      return;
    }
    els.pendingCard.style.display = 'block';
    els.pendingBody.innerHTML = rows.map(function (row) {
      const adminPending = String(row.status || '') === 'admin_pending';
      const label = adminPending ? 'ĐÃ QUA BỘ MÔN - CHỜ ADMIN' : 'ĐANG CHỜ BỘ MÔN';
      const style = adminPending
        ? 'background:#dbeafe; color:#1d4ed8; border:1px solid #93c5fd;'
        : 'background:#fef3c7; color:#92400e; border:1px solid #fcd34d;';
      return '<tr class="teacher-grade-filter-row" data-term="' + escapeHtml(row.term_id || '') + '" data-course="' + escapeHtml(row.course_id || '') + '" data-class="' + escapeHtml(row.class_id || '') + '" data-student="' + escapeHtml(row.student_id || '') + '" style="cursor:pointer;">' +
        '<td><div style="font-size:0.8rem; font-weight:800; color:#1e293b;">' + escapeHtml(row.student_name || row.student_id) + '</div><div style="font-size:0.7rem; color:#64748b; font-family:monospace;">' + escapeHtml(row.student_id || '') + '</div></td>' +
        '<td><div style="font-size:0.78rem; font-weight:800; color:#1e293b;">' + escapeHtml(row.course_id || '') + ' - ' + escapeHtml(row.course_name || '') + '</div><div style="font-size:0.68rem; color:#64748b;">' + escapeHtml(formatTermDisplay('', '', row.term_id || '')) + '</div></td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:800;">' + escapeHtml(row.class_id || '--') + '</td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(row.reason || '') + '</td>' +
        '<td style="text-align:right;"><span style="display:inline-flex; align-items:center; justify-content:center; height:28px; padding:0 10px; border-radius:999px; font-size:0.68rem; font-weight:900; ' + style + '">' + label + '</span></td>' +
      '</tr>';
    }).join('');
  }

  function renderDepartmentCorrections(rows) {
    if (!els.departmentBody || !els.departmentCard) return;
    if (!rows.length) {
      els.departmentCard.style.display = 'none';
      els.departmentBody.innerHTML = '';
      return;
    }
    els.departmentCard.style.display = 'block';
    els.departmentBody.innerHTML = rows.map(function (row) {
      return '<tr>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;">' + escapeHtml(row.teacher_name || row.teacher_id) + '</td>' +
        '<td><div style="font-size:0.78rem; font-weight:800; color:#1e293b;">' + escapeHtml(row.student_name || row.student_id) + '</div><div style="font-size:0.68rem; color:#64748b; font-family:monospace;">' + escapeHtml(row.student_id || '') + '</div></td>' +
        '<td style="font-size:0.74rem; color:#334155; font-weight:700;">' + escapeHtml(row.course_id || '') + ' - ' + escapeHtml(row.course_name || '') + '</td>' +
        '<td style="font-size:0.72rem; color:#475569; font-weight:700;">' + escapeHtml(row.reason || '') + '</td>' +
        '<td style="text-align:right;"><div style="display:flex; flex-direction:column; gap:6px; align-items:flex-end;">' +
          '<form method="POST" action="#" class="teacher-department-correction-form" data-action="approve" data-request-id="' + Number(row.id || 0) + '" style="display:flex; gap:6px;">' +
            '<input type="hidden" name="request_id" value="' + Number(row.id || 0) + '">' +
            '<input type="text" name="department_note" placeholder="Ghi chú bộ môn..." style="height:32px; width:170px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
            '<button type="submit" class="btn btn-primary btn-sm" style="height:32px; border-radius:8px; font-weight:900;">DUYỆT CHUYỂN ADMIN</button>' +
          '</form>' +
          '<form method="POST" action="#" class="teacher-department-correction-form" data-action="reject" data-request-id="' + Number(row.id || 0) + '" style="display:flex; gap:6px;">' +
            '<input type="hidden" name="request_id" value="' + Number(row.id || 0) + '">' +
            '<input type="text" name="department_note" placeholder="Lý do từ chối..." style="height:32px; width:170px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:0.72rem;">' +
            '<button type="submit" class="btn btn-outline btn-sm" style="height:32px; border-radius:8px; font-weight:900;">TỪ CHỐI</button>' +
          '</form>' +
        '</div></td>' +
      '</tr>';
    }).join('');
  }

  function rowCorrectionButton(student, meta) {
    const permissions = studentPermissions(student);
    if (Number(permissions.owns_offering || 0) !== 1) {
      return '';
    }
    const correctionStatus = String(student.correction_status || '');
    const pending = correctionStatus === 'department_pending' || correctionStatus === 'admin_pending';
    const approved = (meta.approved_permission_users || []).indexOf(student.user_id) !== -1;
    const consumed = Number(student.correction_consumed || 0) === 1;
    const directEdit = canEditStudent(student, meta);
    const disabled = pending || approved || directEdit || consumed;
    let text = 'XIN NHẬP LẠI';
    let style = 'background: #fff1f2; color: #e11d48; border-color: #fecdd3;';
    if (consumed) {
      text = 'ĐÃ SỬA 1 LẦN';
      style = 'background: #f1f5f9; color: #475569; border-color: #cbd5e1;';
    } else if (pending) {
      text = correctionStatus === 'admin_pending' ? 'CHỜ ADMIN' : 'CHỜ BỘ MÔN';
      style = correctionStatus === 'admin_pending'
        ? 'background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe;'
        : 'background: #fef3c7; color: #92400e; border-color: #fcd34d;';
    } else if (approved) {
      text = 'HÃY SỬA';
      style = 'background: #ecfdf5; color: #059669; border-color: #bbf7d0;';
    } else if (directEdit) {
      text = 'ĐANG ĐƯỢC SỬA';
      style = 'background: #eff6ff; color: #2563eb; border-color: #bfdbfe;';
    }
    return '<button type="button" class="btn btn-outline btn-sm btn-open-correction" data-student="' + escapeHtml(student.user_id || '') + '" data-name="' + escapeHtml(student.name || '') + '" data-offering="' + escapeHtml(student.offering_id || '') + '" style="border-radius: 8px; height: 32px; padding: 0 10px; font-weight: 850; ' + style + '" title="Giảng viên xin nhập lại điểm cho riêng sinh viên này, qua trưởng bộ môn rồi lên admin." ' + (disabled ? 'disabled' : '') + '>' + text + '</button>';
  }

  function renderStudents(meta) {
    if (!els.tableBody) return;
    const students = meta.students || [];
    if (!students.length) {
      els.tableBody.innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 6rem 2rem; color: #94a3b8;"><span class="material-symbols-outlined" style="font-size: 4rem; opacity: 0.1; display: block; margin-bottom: 2rem;">school_picker</span><div style="font-weight: 850; font-size: 1.1rem; color: #64748b;">Hệ thống chưa tìm thấy dữ liệu lớp học</div><p style="font-size: 0.8rem; margin-top: 5px; font-weight: 500;">Vui lòng sử dụng bộ lọc bên trên để bắt đầu quá trình nhập điểm.</p></td></tr>';
      return;
    }
    els.tableBody.innerHTML = students.map(function (student, index) {
      const hasOfficialTotal = student.total10 != null && student.total10 !== '';
      const editable = canEditStudent(student, meta);
      const attendanceEditable = inputEditable(student, 'attendance');
      const midtermEditable = inputEditable(student, 'midterm');
      const finalEditable = inputEditable(student, 'final');
      const canApproveImported = canApproveImportedStudent(student);
      const importMeta = importStatusMeta(student.import_status);
      const gMeta = hasOfficialTotal ? gradeMeta(student.total10 || 0) : { letter: '--', color: '#64748b' };
      const badges = [];
      badges.push('<span style="font-size: 0.62rem; background: ' + (student.exam_mode === 'computer_exam' ? '#fff7ed' : '#eff6ff') + '; color: ' + (student.exam_mode === 'computer_exam' ? '#c2410c' : '#1d4ed8') + '; border: 1px solid ' + (student.exam_mode === 'computer_exam' ? '#fdba74' : '#bfdbfe') + '; border-radius: 4px; padding: 2px 6px; font-weight: 900; display: inline-flex; align-items: center; gap: 4px; width: fit-content;">' + escapeHtml(student.exam_mode === 'computer_exam' ? 'THI MÁY' : 'MÔN THƯỜNG') + '</span>');
      if (student.correction_status) {
        const correctionBadgeText = String(student.correction_status || '') === 'admin_pending' ? 'ĐANG CHỜ ADMIN' : 'ĐANG CHỜ BỘ MÔN';
        const correctionBadgeStyle = String(student.correction_status || '') === 'admin_pending'
          ? 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;'
          : 'background: #fffbeb; color: #92400e; border: 1px solid #fef3c7;';
        badges.push('<span style="font-size: 0.62rem; ' + correctionBadgeStyle + ' border-radius: 4px; padding: 2px 6px; font-weight: 900; display: inline-flex; align-items: center; gap: 4px; width: fit-content;"><span class="material-symbols-outlined" style="font-size: 10px;">hourglass_empty</span>' + correctionBadgeText + '</span>');
      }
      if (Number(student.correction_consumed || 0) === 1) {
        badges.push('<span style="font-size: 0.62rem; background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; border-radius: 4px; padding: 2px 6px; font-weight: 900; display: inline-flex; align-items: center; gap: 4px; width: fit-content;"><span class="material-symbols-outlined" style="font-size: 10px;">history</span>ĐÃ SỬA XONG 1 LẦN</span>');
      }
      if (!isWindowOpen(meta.global_window) && (meta.approved_permission_users || []).indexOf(student.user_id) !== -1) {
        badges.push('<span style="font-size: 0.62rem; background: #ecfdf5; color: #059669; border: 1px solid #bbf7d0; border-radius: 4px; padding: 2px 6px; font-weight: 900; display: inline-flex; align-items: center; gap: 4px; width: fit-content;"><span class="material-symbols-outlined" style="font-size: 10px;">check_circle</span>ĐÃ DUYỆT - CHO PHÉP SỬA</span>');
      }
      if (student.exam_mode === 'computer_exam') {
        badges.push('<span style="font-size: 0.62rem; background: ' + importMeta.bg + '; color: ' + importMeta.color + '; border: 1px solid ' + importMeta.border + '; border-radius: 4px; padding: 2px 6px; font-weight: 900; display: inline-flex; align-items: center; gap: 4px; width: fit-content;">' + escapeHtml(importMeta.label) + '</span>');
      }
      const saveDisabled = !editable;
      const approveButtons = canApproveImported && String(student.import_status || '') === 'pending_head'
        ? '<button type="button" class="btn btn-outline btn-sm btn-approve-import" style="border-radius: 8px; height: 32px; padding: 0 10px; font-weight: 850; border-color:#10b981; color:#047857;">DUYỆT</button>' +
          '<button type="button" class="btn btn-outline btn-sm btn-reject-import" style="border-radius: 8px; height: 32px; padding: 0 10px; font-weight: 850; border-color:#ef4444; color:#b91c1c;">TỪ CHỐI</button>'
        : '';
      const attendanceValue = student.attendance_score == null ? '' : student.attendance_score;
      const midtermValue = displayScore(student, 'midterm');
      const finalValue = displayScore(student, 'final');
      const midtermHint = student.exam_mode === 'computer_exam'
        ? '<div style="margin-top:4px; font-size:0.62rem; color:#c2410c; font-weight:800;">GK từ hệ thống thi</div>'
        : (!midtermEditable ? '<div style="margin-top:4px; font-size:0.62rem; color:#64748b; font-weight:800;">Không có quyền nhập GK</div>' : '');
      const finalHint = student.exam_mode === 'computer_exam'
        ? '<div style="margin-top:4px; font-size:0.62rem; color:#c2410c; font-weight:800;">CK từ hệ thống thi</div>'
        : (finalEditable
          ? '<div style="margin-top:4px; font-size:0.62rem; color:#047857; font-weight:800;">Trưởng BM nhập CK</div>'
          : '<div style="margin-top:4px; font-size:0.62rem; color:#64748b; font-weight:800;">CK do trưởng BM nhập</div>');
      return '<tr id="student-' + escapeHtml(student.user_id || '') + '" class="grade-row" data-user="' + escapeHtml(student.user_id || '') + '" data-offering="' + escapeHtml(student.offering_id || '') + '" data-can-edit="' + (editable ? '1' : '0') + '">' +
        '<td style="text-align: center; color: var(--text-muted); font-size: 0.75rem; padding-left: 2rem;">' + String(index + 1).padStart(2, '0') + '</td>' +
        '<td><div style="display:flex; flex-direction:column;"><span style="font-weight:850; color: var(--secondary); font-size:0.85rem;">' + escapeHtml(student.name || '') + '</span><span style="font-size:0.7rem; color:#64748b; font-family:monospace; font-weight:700;">ID: ' + escapeHtml(student.user_id || '') + '</span><div style="margin-top:4px; display:flex; flex-direction:column; gap:4px;">' + badges.join('') + '</div></div></td>' +
        '<td style="text-align:center;"><input type="number" name="attendance" class="form-control-sm grade-input" style="text-align:center; font-weight:800; border-radius:8px; border:1.5px solid ' + (attendanceEditable ? '#cbd5e1' : '#e2e8f0') + '; background:' + (attendanceEditable ? 'white' : '#f8fafc') + ';" value="' + escapeHtml(attendanceValue) + '" step="0.1" min="0" max="10" ' + (attendanceEditable ? '' : 'disabled') + '></td>' +
        '<td style="text-align:center;"><input type="number" name="midterm" class="form-control-sm grade-input" style="text-align:center; font-weight:800; border-radius:8px; border:1.5px solid ' + (student.exam_mode === 'computer_exam' ? '#fdba74' : '#e2e8f0') + '; background:' + (midtermEditable ? 'white' : (student.exam_mode === 'computer_exam' ? '#fff7ed' : '#f8fafc')) + ';" value="' + escapeHtml(midtermValue ?? '') + '" step="0.1" min="0" max="10" ' + (midtermEditable ? '' : 'disabled') + '>' + midtermHint + '</td>' +
        '<td style="text-align:center;"><input type="number" name="final" class="form-control-sm grade-input" style="text-align:center; font-weight:800; border-radius:8px; border:1.5px solid ' + (student.exam_mode === 'computer_exam' ? '#fdba74' : (finalEditable ? '#86efac' : '#e2e8f0')) + '; background:' + (finalEditable ? 'white' : (student.exam_mode === 'computer_exam' ? '#fff7ed' : '#f8fafc')) + ';" value="' + escapeHtml(finalValue ?? '') + '" step="0.1" min="0" max="10" ' + (finalEditable ? '' : 'disabled') + '>' + finalHint + '</td>' +
        '<td style="text-align:center;"><span class="total-score" style="font-weight: 950; color: var(--primary); font-size: 1.05rem;">' + (hasOfficialTotal ? Number(student.total10 || 0).toFixed(1) : '--') + '</span></td>' +
        '<td style="text-align:center;"><span class="grade-badge" style="font-weight: 950; font-size: 0.75rem; background: ' + gMeta.color + '15; color: ' + gMeta.color + '; padding: 4px 10px; border-radius: 6px;">' + gMeta.letter + '</span></td>' +
        '<td style="text-align:right; padding-right:2rem;"><div style="display:flex; gap:6px; justify-content:flex-end;">' +
          '<button type="button" class="btn btn-outline btn-sm btn-focus-row" style="border-radius: 8px; height: 32px; padding: 0 12px; font-weight: 850; border-color:' + (editable ? 'var(--primary)' : '#e2e8f0') + '; color:' + (editable ? 'var(--primary)' : '#94a3b8') + ';" ' + (editable ? '' : 'disabled') + '><span class="material-symbols-outlined" style="font-size:16px; margin-right:4px;">edit_square</span> CHẤM ĐIỂM</button>' +
          '<button type="button" class="btn btn-primary btn-sm btn-save-row" style="border-radius: 8px; height: 32px; padding: 0 15px; font-weight: 850;" title="Lưu các thành phần bạn được phép cập nhật" ' + (saveDisabled ? 'disabled' : '') + '><span class="material-symbols-outlined" style="font-size: 18px;">save</span></button>' +
          approveButtons +
          rowCorrectionButton(student, meta) +
        '</div></td>' +
      '</tr>';
    }).join('');
  }

  function normalizeRowScores(row) {
    row.querySelectorAll('.grade-input').forEach(function (input) {
      input.addEventListener('input', function () {
        const clamped = clampScore(this.value);
        this.value = clamped === '' ? '' : clamped;
      });
      input.addEventListener('blur', function () {
        const clamped = clampScore(this.value);
        this.value = clamped === '' ? '' : Number(clamped).toFixed(1);
      });
      input.addEventListener('focus', function () {
        row.style.background = '#fcfdfd';
      });
      input.addEventListener('blur', function () {
        row.style.background = '';
      });
    });
  }

  function bindTableActions() {
    if (!els.tableBody) return;

    els.tableBody.querySelectorAll('.grade-row').forEach(normalizeRowScores);

    els.tableBody.querySelectorAll('.btn-focus-row').forEach(function (button) {
      button.addEventListener('click', function () {
        const row = button.closest('.grade-row');
        const input = row ? row.querySelector('input[name="attendance"]:not([disabled]), input[name="midterm"]:not([disabled]), input[name="final"]:not([disabled])') : null;
        if (input) input.focus();
      });
    });

    els.tableBody.querySelectorAll('.btn-save-row').forEach(function (button) {
      button.addEventListener('click', function () {
        const row = button.closest('.grade-row');
        if (!row || row.getAttribute('data-can-edit') !== '1') return;
        const original = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<span class="material-symbols-outlined animate-spin" style="font-size:18px;">sync</span>';
        UTTRest.api('/teachers/offerings/' + encodeURIComponent(row.getAttribute('data-offering') || '') + '/students/' + encodeURIComponent(row.getAttribute('data-user') || '') + '/grade', {
          method: 'PATCH',
          body: {
            attendance: (row.querySelector('input[name="attendance"]') || {}).value || '',
            midterm: (row.querySelector('input[name="midterm"]') || {}).value || '',
            final: (row.querySelector('input[name="final"]') || {}).value || '',
            term: state.termId
          }
        }).then(function (res) {
          const grade = (res && res.data) || (res && res.grade) || null;
          if (grade) {
            const hasOfficialTotal = grade.total10 != null && grade.total10 !== '';
            const meta = hasOfficialTotal ? gradeMeta(grade.total10 || 0) : { letter: '--', color: '#64748b' };
            const totalNode = row.querySelector('.total-score');
            const badge = row.querySelector('.grade-badge');
            if (totalNode) totalNode.textContent = hasOfficialTotal ? Number(grade.total10 || 0).toFixed(1) : '--';
            if (badge) {
              badge.textContent = meta.letter;
              badge.style.background = meta.color + '15';
              badge.style.color = meta.color;
            }
            ['attendance', 'midterm', 'final'].forEach(function (field) {
              const input = row.querySelector('input[name="' + field + '"]');
              const valueKey = field === 'attendance' ? 'attendance_score' : (field === 'midterm' ? 'midterm_score' : 'final_score');
              if (input && grade[valueKey] != null) input.value = grade[valueKey];
            });
          }
          button.innerHTML = '<span class="material-symbols-outlined" style="color:white; font-size:18px;">check_circle</span>';
          button.style.background = '#10b981';
          button.style.borderColor = '#10b981';
          setTimeout(function () {
            loadMeta(true).catch(function () {
              button.innerHTML = original;
              button.style.background = '';
              button.style.borderColor = '';
              button.disabled = false;
            });
          }, 1400);
        }).catch(function (error) {
          alert(error.message || 'Không thể lưu điểm.');
          button.innerHTML = original;
          button.disabled = false;
        });
      });
    });

    els.tableBody.querySelectorAll('.btn-approve-import').forEach(function (button) {
      button.addEventListener('click', function () {
        const row = button.closest('.grade-row');
        if (!row) return;
        UTTRest.api('/teachers/offerings/' + encodeURIComponent(row.getAttribute('data-offering') || '') + '/students/' + encodeURIComponent(row.getAttribute('data-user') || '') + '/exam-scores/approve', {
          method: 'POST',
          body: { note: 'Duyệt điểm import từ hệ thống thi' }
        }).then(function () {
          alert('Đã duyệt điểm tạm từ hệ thống thi.');
          return loadMeta(true);
        }).catch(function (error) {
          alert(error.message || 'Không thể duyệt điểm tạm.');
        });
      });
    });

    els.tableBody.querySelectorAll('.btn-reject-import').forEach(function (button) {
      button.addEventListener('click', function () {
        const row = button.closest('.grade-row');
        if (!row) return;
        const note = window.prompt('Nhập lý do từ chối dữ liệu import:', 'Sai dữ liệu từ hệ thống thi');
        if (note === null) return;
        UTTRest.api('/teachers/offerings/' + encodeURIComponent(row.getAttribute('data-offering') || '') + '/students/' + encodeURIComponent(row.getAttribute('data-user') || '') + '/exam-scores/reject', {
          method: 'POST',
          body: { note: note }
        }).then(function () {
          alert('Đã từ chối dữ liệu import.');
          return loadMeta(true);
        }).catch(function (error) {
          alert(error.message || 'Không thể từ chối dữ liệu import.');
        });
      });
    });

    els.tableBody.querySelectorAll('.btn-open-correction').forEach(function (button) {
      button.addEventListener('click', function () {
        openCorrectionModal(button.getAttribute('data-student') || '', button.getAttribute('data-name') || '', button.getAttribute('data-offering') || '');
      });
    });
  }

  function bindFilterRows() {
    root.querySelectorAll('.teacher-grade-filter-row').forEach(function (row) {
      row.addEventListener('click', function () {
        applySelection(row.getAttribute('data-term') || '', row.getAttribute('data-course') || '', row.getAttribute('data-class') || '', row.getAttribute('data-student') || '');
      });
    });
  }

  function clearRowsPlaceholder(message) {
    if (!els.tableBody) return;
    els.tableBody.innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 5rem 2rem; color: #94a3b8;"><span class="material-symbols-outlined" style="font-size: 3.5rem; opacity: 0.1; display: block; margin-bottom: 1.5rem;">filter_alt</span><div style="font-weight: 850; font-size: 1rem; color: #64748b;">' + escapeHtml(message) + '</div><p style="font-size: 0.8rem; margin-top: 5px; font-weight: 500;">Bộ chọn bên trên đã được cập nhật theo lựa chọn hiện tại.</p></td></tr>';
  }

  async function loadCorrectionPanels(meta) {
    const safeMeta = meta || state.meta || {};
    let pendingRows = safeMeta.pending_correction_requests || [];
    let departmentRows = safeMeta.department_pending_corrections || [];

    try {
      const pendingRes = await UTTRest.api('/teachers/me/correction-requests');
      pendingRows = (pendingRes && pendingRes.data) || [];
    } catch (_) {
      // Keep server-rendered meta rows if the dedicated endpoint fails.
    }

    if (isDepartmentHead(safeMeta)) {
      try {
        const departmentRes = await UTTRest.api('/teachers/me/department-correction-requests');
        departmentRows = (departmentRes && departmentRes.data) || [];
      } catch (_) {
        // Keep server-rendered meta rows if the dedicated endpoint fails.
      }
    } else {
      departmentRows = [];
    }

    renderPendingCorrections(pendingRows);
    renderDepartmentCorrections(departmentRows);
  }

  async function loadMeta(loadRows) {
    const shouldLoadRows = !!loadRows && !!state.termId && !!state.courseId && !!state.classId;
    const res = await UTTRest.api('/teachers/grade-entry/meta' + UTTRest.toQuery({
      term_id: state.termId,
      course_id: state.courseId,
      class_id: state.classId,
      load_students: shouldLoadRows ? '1' : '0'
    }));
    const meta = res.data || {};
    state.meta = meta;
    state.termId = meta.selected_term || state.termId || '';
    state.courseId = meta.selected_course || state.courseId || '';
    state.classId = meta.selected_class || state.classId || '';

    renderSelect(els.termSelect, meta.terms || [], 'term_id', function (row) {
      return formatTermDisplay(row.term || '', row.year || '', row.term_id || '');
    }, '-- Chọn học kỳ --', state.termId);

    renderSelect(els.courseSelect, meta.courses || [], 'course_id', function (row) {
      return (row.course_id || '') + ' - ' + (row.course_name || '');
    }, '-- Chọn môn học --', state.courseId);

    renderSelect(els.classSelect, meta.classes || [], 'class_id', function (row) {
      return row.class_id || '';
    }, '-- Chọn lớp học phần --', state.classId);

    updateHeaders(meta);
    renderBanners(meta);
    renderStats(meta);
    renderApprovedCorrections(meta.approved_correction_requests || []);
    await loadCorrectionPanels(meta);
    if (shouldLoadRows) {
      renderStudents(meta);
      bindTableActions();
    } else {
      if (!state.termId) {
        clearRowsPlaceholder('Chọn học kỳ để tải danh sách môn học.');
      } else if (!state.courseId) {
        clearRowsPlaceholder('Môn học đã được lọc theo học kỳ. Chọn môn để tải lớp học phần.');
      } else if (!state.classId) {
        clearRowsPlaceholder('Lớp học phần đã được lọc theo học kỳ và môn học. Chọn lớp rồi bấm Lọc để xem bảng điểm.');
      } else {
        clearRowsPlaceholder('Bấm Lọc để tải bảng điểm của lớp học phần đã chọn.');
      }
    }
    bindFilterRows();

    if (els.importButton) {
      const permissions = meta.selected_permissions || {};
      const enabled = !!currentOfferingId() && isWindowOpen(meta.global_window) && isSelectedCurrentTerm(meta) && Number(permissions.can_import_grades || 0) === 1;
      els.importButton.disabled = !enabled;
      if (String(meta.selected_exam_mode || 'standard') === 'computer_exam') {
        els.importButton.innerHTML = '<span class="material-symbols-outlined" style="font-size: 18px;">upload</span> Import GK/CK từ hệ thống thi';
      } else if (Number(permissions.can_edit_final || 0) === 1 && Number(permissions.can_edit_midterm || 0) === 0) {
        els.importButton.innerHTML = '<span class="material-symbols-outlined" style="font-size: 18px;">upload</span> Import điểm cuối kỳ CSV';
      } else if (Number(permissions.can_edit_midterm || 0) === 1 && Number(permissions.can_edit_final || 0) === 0) {
        els.importButton.innerHTML = '<span class="material-symbols-outlined" style="font-size: 18px;">upload</span> Import CC/GK CSV';
      } else {
        els.importButton.innerHTML = '<span class="material-symbols-outlined" style="font-size: 18px;">upload</span> Nhập điểm nhanh CSV';
      }
    }

    if (els.batchCorrectionButton) {
      const permissions = meta.selected_permissions || {};
      els.batchCorrectionButton.disabled = !(currentOfferingId() && Number(permissions.owns_offering || 0) === 1);
    }
  }

  async function submitDepartmentDecision(form) {
    const requestId = form.getAttribute('data-request-id') || '';
    const action = form.getAttribute('data-action') || 'approve';
    const noteInput = form.querySelector('input[name="department_note"]');
    const endpoint = '/teachers/department-correction-requests/' + encodeURIComponent(requestId) + '/' + (action === 'reject' ? 'reject' : 'approve');
    await UTTRest.api(endpoint, {
      method: 'POST',
      body: { note: noteInput ? noteInput.value.trim() : '' }
    });
  }

  async function submitCorrectionRequest() {
    const scopeNode = document.getElementById('formRequestScope');
    const scope = scopeNode ? String(scopeNode.value || 'single') : 'single';
    const endpoint = scope === 'class' ? '/teachers/correction-requests/batch' : '/teachers/correction-requests';
    const body = {
      offering_id: document.getElementById('formOfferingId').value || '',
      reason: (els.correctionForm.querySelector('[name="reason"]') || {}).value || ''
    };
    if (scope !== 'class') {
      body.student_id = document.getElementById('formStudentId').value || '';
    }
    return UTTRest.api(endpoint, {
      method: 'POST',
      body: body
    });
  }

  root.addEventListener('submit', function (event) {
    const form = event.target;
    if (form === els.filterForm) {
      event.preventDefault();
      state.termId = els.termSelect ? els.termSelect.value : '';
      state.courseId = els.courseSelect ? els.courseSelect.value : '';
      state.classId = els.classSelect ? els.classSelect.value : '';
      state.rowsLoaded = true;
      loadMeta(true).catch(function (error) {
        alert(error.message || 'Không thể tải dữ liệu nhập điểm.');
      });
      return;
    }
    if (form.classList.contains('teacher-department-correction-form')) {
      event.preventDefault();
      submitDepartmentDecision(form).then(function () {
        alert('Xử lý yêu cầu sửa điểm thành công.');
        return loadMeta(true);
      }).catch(function (error) {
        alert(error.message || 'Không thể xử lý yêu cầu sửa điểm.');
      });
      return;
    }
  });

  if (els.correctionForm) {
    els.correctionForm.addEventListener('submit', function (event) {
      event.preventDefault();
      submitCorrectionRequest().then(function (res) {
        const scopeNode = document.getElementById('formRequestScope');
        const scope = scopeNode ? String(scopeNode.value || 'single') : 'single';
        if (scope === 'class') {
          const data = (res && res.data) || {};
          alert('Đã gửi yêu cầu cho cả lớp. Tạo mới: ' + Number(data.created_count || 0) + ', bỏ qua: ' + Number(data.skipped_count || 0) + '.');
        } else {
          alert('Đã gửi yêu cầu nhập lại điểm.');
        }
        closeCorrectionModal();
        els.correctionForm.reset();
        return loadMeta(true);
      }).catch(function (error) {
        alert(error.message || 'Không thể gửi yêu cầu sửa điểm.');
      });
    });
  }

  if (els.termSelect) {
    els.termSelect.addEventListener('change', function () {
      state.termId = els.termSelect.value || '';
      state.courseId = '';
      state.classId = '';
      state.rowsLoaded = false;
      if (els.courseSelect) els.courseSelect.value = '';
      if (els.classSelect) els.classSelect.value = '';
      loadMeta(false).catch(function (error) {
        alert(error.message || 'Không thể tải danh sách môn học.');
      });
    });
  }

  if (els.courseSelect) {
    els.courseSelect.addEventListener('change', function () {
      state.courseId = els.courseSelect.value || '';
      state.classId = '';
      state.rowsLoaded = false;
      if (els.classSelect) els.classSelect.value = '';
      loadMeta(false).catch(function (error) {
        alert(error.message || 'Không thể tải danh sách lớp học phần.');
      });
    });
  }

  if (els.classSelect) {
    els.classSelect.addEventListener('change', function () {
      state.classId = els.classSelect.value || '';
      state.rowsLoaded = false;
      clearRowsPlaceholder(state.classId ? 'Bấm Lọc để tải bảng điểm của lớp học phần đã chọn.' : 'Chọn lớp học phần rồi bấm Lọc để xem bảng điểm.');
    });
  }

  if (els.importInput) {
    els.importInput.addEventListener('change', function () {
      const offeringId = currentOfferingId();
      if (!offeringId || !els.importInput.files || !els.importInput.files.length) {
        return;
      }
      const formData = new FormData();
      formData.append('file', els.importInput.files[0]);
      UTTRest.api('/teachers/offerings/' + encodeURIComponent(offeringId) + '/grades/import', {
        method: 'POST',
        body: formData
      }).then(function (res) {
        alert((res && res.message) || 'Nhập điểm CSV thành công.');
        els.importInput.value = '';
        return loadMeta(true);
      }).catch(function (error) {
        alert(error.message || 'Không thể import CSV.');
      });
    });
  }

  if (els.batchCorrectionButton) {
    els.batchCorrectionButton.addEventListener('click', function () {
      const offeringId = currentOfferingId();
      if (!offeringId) {
        alert('Chọn lớp học phần rồi bấm Lọc trước khi gửi yêu cầu cho cả lớp.');
        return;
      }
      window.openCorrectionModal('', 'Toàn bộ sinh viên của lớp học phần đang chọn', offeringId, 'class');
    });
  }

  window.openCorrectionModal = function (studentId, studentName, offeringId, scope) {
    const requestScope = scope || 'single';
    const modalTitle = document.querySelector('#correctionModal h2');
    const scopeNode = document.getElementById('formRequestScope');
    document.getElementById('modalStudentId').innerText = requestScope === 'class' ? 'CẢ LỚP' : (studentId || '');
    document.getElementById('modalStudentName').innerText = studentName || '';
    document.getElementById('formStudentId').value = requestScope === 'class' ? '' : (studentId || '');
    document.getElementById('formOfferingId').value = offeringId || '';
    if (scopeNode) scopeNode.value = requestScope;
    if (modalTitle) {
      modalTitle.innerText = requestScope === 'class'
        ? 'Yêu cầu nhập lại điểm cho cả lớp'
        : 'Yêu cầu nhập lại điểm cho sinh viên';
    }
    const modal = document.getElementById('correctionModal');
    if (modal) modal.style.display = 'flex';
  };

  window.closeCorrectionModal = function () {
    const modal = document.getElementById('correctionModal');
    if (modal) modal.style.display = 'none';
    if (els.correctionForm) els.correctionForm.reset();
  };

  loadMeta(false).catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải dữ liệu nhập điểm.');
  });

  if (state.initialTarget) {
    var target = state.initialTarget;
    state.initialTarget = null;
    applySelection(target.termId, target.courseId, target.classId, target.studentId);
  }
})();
