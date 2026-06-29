(function () {
  var form = document.getElementById('admin-remediations-form');
  if (!form || !window.UTTRest) return;

  var facultySelect = document.getElementById('admin-remediations-faculty');
  var majorSelect = document.getElementById('admin-remediations-major');
  var cohortSelect = document.getElementById('admin-remediations-cohort');
  var termSelect = document.getElementById('admin-remediations-term');
  var classSelect = document.getElementById('admin-remediations-class');
  var tbody = document.getElementById('admin-remediations-tbody');
  var totalNode = document.getElementById('admin-remediations-total');
  var studentNode = document.getElementById('admin-remediations-students');
  var ratioNode = document.getElementById('admin-remediations-ratio');
  var costNode = document.getElementById('admin-remediations-total-cost');
  var currentRows = [];
  var policyMode = 'mixed';
  var table = document.getElementById('tableHocLai');

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function renderOptions(select, rows, valueKey, labelFn, placeholder, selectedValue) {
    if (!select) return;
    var html = ['<option value="">' + placeholder + '</option>'];
    (rows || []).forEach(function (row) {
      var value = row[valueKey] || '';
      var label = typeof labelFn === 'function' ? labelFn(row) : (row[labelFn] || value);
      html.push('<option value="' + value + '" ' + (String(selectedValue) === String(value) ? 'selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function syncDisabledState() {
    if (majorSelect) majorSelect.disabled = !facultySelect.value;
    if (cohortSelect) cohortSelect.disabled = !majorSelect.value || !cohortSelect.options.length || cohortSelect.options.length <= 1;
    if (classSelect) classSelect.disabled = !majorSelect.value || !classSelect.options.length || classSelect.options.length <= 1;
  }

  function computeStats(rows) {
    var seen = {};
    var totalCost = 0;
    var relearn = 0;
    var retake = 0;
    (rows || []).forEach(function (row) {
      seen[row.user_id] = true;
      totalCost += Number(row.estimated_fee || row.hoc_phi || 0);
      if ((row.remediation_action || '') === 'Học lại') relearn += 1; else retake += 1;
    });
    if (totalNode) totalNode.textContent = String((rows || []).length);
    if (studentNode) studentNode.textContent = String(Object.keys(seen).length);
    if (ratioNode) {
      if (policyMode === 'retake_only') {
        ratioNode.textContent = String(retake);
      } else if (policyMode === 'relearn_only') {
        ratioNode.textContent = String(relearn);
      } else {
        ratioNode.textContent = relearn + ' / ' + retake;
      }
    }
    if (costNode) costNode.innerHTML = Number(totalCost).toLocaleString('vi-VN') + ' <small style="font-size: 0.7rem; opacity: 0.7;">VNĐ</small>';
  }

  function resolvePolicyMode() {
    var cohort = Number(cohortSelect && cohortSelect.value ? cohortSelect.value : 0);
    if (cohort === 74) return 'retake_only';
    if (cohort >= 75) return 'relearn_only';
    return 'mixed';
  }

  function syncPolicyColumns() {
    policyMode = resolvePolicyMode();
    if (!table) return;
    table.classList.toggle('policy-retake-only', policyMode === 'retake_only');
    table.classList.toggle('policy-relearn-only', policyMode === 'relearn_only');
  }

  function renderRows(rows) {
    currentRows = rows || [];
    syncPolicyColumns();
    computeStats(rows || []);
    var colspan = policyMode === 'mixed' ? 12 : 10;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="' + colspan + '" style="text-align: center; padding: 5rem 1rem; color: var(--text-muted); font-size: 0.85rem;"><span class="material-symbols-outlined" style="font-size: 2.5rem; opacity: 0.2; display: block; margin-bottom: 0.5rem;">assignment_turned_in</span>Chưa phát hiện học phần cần học lại hoặc thi lại.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (row, index) {
      var failedTotal = row.failed_total10 !== undefined && row.failed_total10 !== null ? Number(row.failed_total10).toFixed(1) : '0.0';
      var retakeScore = row.exam_retake_score !== null && row.exam_retake_score !== '' ? Number(row.exam_retake_score).toFixed(1) : '--';
      var relearnScore = row.relearn_score !== null && row.relearn_score !== '' ? Number(row.relearn_score).toFixed(1) : '--';
      return '<tr>' +
        '<td style="text-align:center;"><span style="font-weight:850; color: var(--text-muted); opacity:0.6; font-size:0.75rem;">' + String(index + 1).padStart(2, '0') + '</span></td>' +
        '<td><div style="display:flex; flex-direction:column;"><strong style="color: var(--secondary); font-size: 0.82rem;">' + escapeHtml(row.name) + '</strong><div style="display:flex; align-items:center; gap:6px; font-size:0.7rem; font-family:monospace;"><span style="color: var(--primary); font-weight:800;">#' + escapeHtml(row.user_id) + '</span><span style="color: var(--text-muted); opacity:0.8;">' + escapeHtml(row.class_name) + '</span></div></div></td>' +
        '<td><div style="display:flex; flex-direction:column;"><strong style="color: var(--secondary); font-size: 0.8rem;">' + escapeHtml(row.course_name) + '</strong><span style="font-size: 0.7rem; color: var(--text-muted); font-family: monospace;">' + escapeHtml(row.course_id) + ' • ' + escapeHtml(row.credits || 0) + ' TC • ' + escapeHtml((row.term || '') + ' (' + (row.year || '') + ')') + '</span></div></td>' +
        '<td style="text-align:center;"><span style="font-weight:850; color:' + ((row.remediation_action || '') === 'Thi lại' ? '#b91c1c' : '#92400e') + '; background:' + ((row.remediation_action || '') === 'Thi lại' ? '#fee2e2' : '#fffbeb') + '; padding:2px 8px; border-radius:4px; font-size:0.72rem;">' + escapeHtml(row.remediation_action || '--') + '</span></td>' +
        '<td style="text-align:center; font-weight:900; color: var(--danger);">' + failedTotal + (row.failed_letter_grade ? ' / ' + escapeHtml(row.failed_letter_grade) : '') + '</td>' +
        '<td class="col-retake" style="text-align:center; font-weight:800; color:' + (row.has_exam_retake ? 'var(--primary)' : 'var(--text-muted)') + ';">' + (row.has_exam_retake ? 'Đã thi lại' : 'Chưa') + '</td>' +
        '<td class="col-retake" style="text-align:center; font-weight:900; color: var(--secondary);">' + retakeScore + '</td>' +
        '<td class="col-relearn" style="text-align:center; font-weight:800; color:' + (row.has_relearned ? 'var(--primary)' : 'var(--text-muted)') + ';">' + (row.has_relearned ? 'Đã học lại' : 'Chưa') + '</td>' +
        '<td class="col-relearn" style="text-align:center; font-weight:900; color: var(--secondary);">' + relearnScore + '</td>' +
        '<td style="text-align:center;"><span class="mini-badge-outline">' + escapeHtml(row.process_status || '--') + '</span></td>' +
        '<td style="text-align:center; font-weight:800; font-size:0.82rem;">' + escapeHtml(row.drl || 0) + '</td>' +
        '<td style="text-align:right; font-weight:950; color: var(--secondary); font-size:0.85rem;">' + Number(row.estimated_fee || row.hoc_phi || 0).toLocaleString('vi-VN') + ' <small style="font-weight: 600; opacity: 0.6;">đ</small></td>' +
      '</tr>';
    }).join('');
  }

  function exportRows() {
    if (!window.XLSX) {
      alert('Thiếu thư viện XLSX.');
      return;
    }
    var dataArr = [['STT', 'Họ tên', 'Mã SV', 'Lớp', 'Học phần', 'Quy chế', 'Điểm trượt', 'Đã thi lại', 'Điểm thi lại', 'Đã học lại', 'Điểm học lại', 'Trạng thái', 'ĐRL', 'Chi phí dự kiến']];
    currentRows.forEach(function (row, index) {
      dataArr.push([
        String(index + 1).padStart(2, '0'),
        row.name || '',
        row.user_id || '',
        row.class_name || '',
        [row.course_name || '', row.course_id || ''].filter(Boolean).join(' - '),
        row.remediation_action || '',
        (row.failed_total10 !== undefined && row.failed_total10 !== null ? Number(row.failed_total10).toFixed(1) : '') + (row.failed_letter_grade ? ' / ' + row.failed_letter_grade : ''),
        row.has_exam_retake ? 'Đã thi lại' : 'Chưa',
        row.exam_retake_score !== null && row.exam_retake_score !== '' ? Number(row.exam_retake_score).toFixed(1) : '',
        row.has_relearned ? 'Đã học lại' : 'Chưa',
        row.relearn_score !== null && row.relearn_score !== '' ? Number(row.relearn_score).toFixed(1) : '',
        row.process_status || '',
        row.drl || 0,
        Math.round(Number(row.estimated_fee || row.hoc_phi || 0))
      ]);
    });
    var ws = XLSX.utils.aoa_to_sheet(dataArr);
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'HocLaiThiLai');
    XLSX.writeFile(wb, 'Bao_Cao_HocLai_ThiLai_UTT.xlsx');
  }

  async function loadFilters() {
    var res = await UTTRest.api('/admins/remediations/filters' + UTTRest.toQuery({
      faculty_id: facultySelect.value,
      major_id: majorSelect.value,
      cohort: cohortSelect.value,
      term_id: termSelect.value
    }));
    var data = res.data || {};
    renderOptions(facultySelect, data.faculties || [], 'faculty_id', 'faculty_name', '-- Chọn khoa --', facultySelect.value);
    renderOptions(majorSelect, data.majors || [], 'id_nganh', 'ten_nganh', '-- Chọn ngành --', majorSelect.value);
    renderOptions(cohortSelect, data.cohorts || [], 'cohort', function (row) { return 'Khóa ' + row.cohort; }, '-- Tất cả khóa --', cohortSelect.value);
    renderOptions(termSelect, data.terms || [], 'term_id', function (row) { return (row.term || '') + ' - ' + (row.year || ''); }, '-- Tất cả học kỳ --', termSelect.value);
    renderOptions(classSelect, data.classes || [], 'class_id', 'class_name', '-- Tất cả lớp --', classSelect.value);
    syncDisabledState();
  }

  async function loadRows() {
    if (!majorSelect.value) {
      renderRows([]);
      return;
    }
    var res = await UTTRest.api('/admins/remediations' + UTTRest.toQuery({
      major_id: majorSelect.value,
      cohort: cohortSelect.value,
      term_id: termSelect.value,
      class_id: classSelect.value
    }));
    renderRows(res.data || []);
  }

  async function refresh() {
    try {
      await loadFilters();
      syncPolicyColumns();
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể tải dữ liệu học lại / thi lại.');
    }
  }

  form.addEventListener('submit', function (event) { event.preventDefault(); refresh(); });
  facultySelect.addEventListener('change', function () { majorSelect.value = ''; cohortSelect.value = ''; termSelect.value = ''; classSelect.value = ''; refresh(); });
  majorSelect.addEventListener('change', function () { cohortSelect.value = ''; termSelect.value = ''; classSelect.value = ''; refresh(); });
  cohortSelect.addEventListener('change', function () { termSelect.value = ''; classSelect.value = ''; refresh(); });
  termSelect.addEventListener('change', refresh);
  classSelect.addEventListener('change', refresh);

  window.exportExcelHL = exportRows;

  refresh();
})();
