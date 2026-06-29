(function () {
  var form = document.getElementById('admin-warnings-form');
  if (!form || !window.UTTRest) return;

  var termSelect = document.getElementById('admin-warnings-term');
  var facultySelect = document.getElementById('admin-warnings-faculty');
  var majorSelect = document.getElementById('admin-warnings-major');
  var classSelect = document.getElementById('admin-warnings-class');
  var tbody = document.getElementById('admin-warnings-tbody');
  var totalNode = document.getElementById('admin-warnings-total');
  var highRiskNode = document.getElementById('admin-warnings-high-risk');
  var lowRiskNode = document.getElementById('admin-warnings-low-risk');
  var termLabelNode = document.getElementById('admin-warnings-term-label');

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

  function renderRows(rows) {
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 6rem 1rem; color: var(--text-muted); font-size: 0.85rem;">Chưa có dữ liệu rà soát.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (row) {
      var level = Number(row.level || 1);
      return '<tr>' +
        '<td><div style="display:flex; flex-direction:column;"><span style="font-weight:800; color: var(--secondary); font-size: 0.82rem;">' + escapeHtml(row.name) + '</span><span style="font-size:0.72rem; color: var(--text-muted); font-family: monospace;">' + escapeHtml(row.student_code) + ' • ' + escapeHtml(row.class_name) + '</span></div></td>' +
        '<td style="text-align:center;"><span style="font-weight:950; font-size:0.95rem; color:' + ((Number(row.gpa_4 || 0) < 2.0) ? 'var(--danger)' : 'var(--primary)') + ';">' + Number(row.gpa_4 || 0).toFixed(2) + '</span></td>' +
        '<td style="text-align:center; font-weight:800; font-size:0.85rem; color:' + ((Number(row.drl || 0) < 50) ? 'var(--danger)' : 'var(--secondary)') + ';">' + escapeHtml(row.drl || 0) + '</td>' +
        '<td style="text-align:center;"><span style="font-weight:850; color: var(--danger); background:#FFF5F5; padding:2px 8px; border-radius:4px; font-size:0.7rem;">' + escapeHtml(row.count_failed || 0) + ' môn</span></td>' +
        '<td style="text-align:center; font-weight:900; color:#b91c1c;">' + escapeHtml(row.count_thi_lai || 0) + '</td>' +
        '<td style="text-align:center; font-weight:900; color:#92400e;">' + escapeHtml(row.count_hoc_lai || 0) + '</td>' +
        '<td style="text-align:center;"><span class="badge-mini ' + (level === 2 ? 'badge-danger-mini' : 'badge-warning-mini') + '">CẤP ĐỘ ' + level + '</span></td>' +
        '<td style="text-align:left;"><div class="reason-tags-mini" style="display:flex; flex-wrap:wrap; gap:6px; justify-content:flex-start;">' +
            ((Number(row.gpa_4 || 0) < 2.0) ? '<span class="mini-tag danger">GPA</span>' : '') +
            ((Number(row.drl || 0) < 50) ? '<span class="mini-tag danger">ĐRL</span>' : '') +
            ((Number(row.count_failed || 0) >= 3) ? '<span class="mini-tag danger">NỢ MÔN</span>' : '') +
          '</div>' +
          (row.failed_courses ? '<div style="margin-top:6px; font-size:0.72rem; color: var(--text-muted);">' + escapeHtml(row.failed_courses) + '</div>' : '') +
        '</td>' +
      '</tr>';
    }).join('');
  }

  async function loadFilters() {
    var res = await UTTRest.api('/admins/warnings/filters' + UTTRest.toQuery({
      term_id: termSelect.value,
      faculty_id: facultySelect.value,
      major_id: majorSelect.value
    }));
    var data = res.data || {};
    renderOptions(termSelect, data.terms || [], 'term_id', function (row) { return (row.term || '') + ' (' + (row.year || '') + ')'; }, '-- Kỳ xét --', termSelect.value);
    renderOptions(facultySelect, data.faculties || [], 'faculty_id', 'faculty_name', '-- Tất cả khoa --', facultySelect.value);
    renderOptions(majorSelect, data.majors || [], 'id_nganh', 'ten_nganh', '-- Tất cả ngành --', majorSelect.value);
    renderOptions(classSelect, data.classes || [], 'class_id', 'class_name', '-- Tất cả lớp --', classSelect.value);
  }

  async function loadRows() {
    if (!termSelect.value) {
      renderRows([]);
      return;
    }
    var res = await UTTRest.api('/admins/warnings' + UTTRest.toQuery({
      term_id: termSelect.value,
      faculty_id: facultySelect.value,
      major_id: majorSelect.value,
      class_id: classSelect.value
    }));
    var meta = res.meta || {};
    if (totalNode) totalNode.textContent = String(meta.total || 0);
    if (highRiskNode) highRiskNode.textContent = String(meta.high_risk || 0);
    if (lowRiskNode) lowRiskNode.textContent = String((meta.total || 0) - (meta.high_risk || 0));
    if (termLabelNode) termLabelNode.textContent = termSelect.options[termSelect.selectedIndex] ? termSelect.options[termSelect.selectedIndex].textContent : '---';
    renderRows(res.data || []);
  }

  async function refresh() {
    try {
      await loadFilters();
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể tải cảnh báo học vụ.');
    }
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    refresh();
  });
  facultySelect.addEventListener('change', function () { majorSelect.value = ''; classSelect.value = ''; refresh(); });
  majorSelect.addEventListener('change', function () { classSelect.value = ''; refresh(); });
  classSelect.addEventListener('change', refresh);
  termSelect.addEventListener('change', refresh);

  refresh();
})();
