(function () {
  var form = document.getElementById('admin-scholarships-form');
  if (!form || !window.UTTRest) return;

  var facultySelect = document.getElementById('admin-scholarships-faculty');
  var majorSelect = document.getElementById('admin-scholarships-major');
  var cohortSelect = document.getElementById('admin-scholarships-cohort');
  var termSelect = document.getElementById('admin-scholarships-term');
  var tbody = document.getElementById('admin-scholarships-tbody');
  var pendingCard = document.getElementById('admin-scholarships-pending-card');
  var pendingTbody = document.getElementById('admin-scholarships-pending-tbody');
  var pendingNote = document.getElementById('admin-scholarships-pending-note');
  var notifyButton = document.getElementById('admin-scholarships-notify');
  var exportButton = document.getElementById('admin-scholarships-export');
  var totalStudents = document.getElementById('admin-scholarships-total-students');
  var limitNode = document.getElementById('admin-scholarships-limit');
  var topABNode = document.getElementById('admin-scholarships-top-ab');
  var topCNode = document.getElementById('admin-scholarships-top-c');
  var currentRows = [];
  var latestPastTermId = '';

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
    select.disabled = (rows || []).length === 0;
  }

  function classifyRow(row) {
    if (row && (row.drl === null || row.drl === '')) {
      return { label: 'Chờ ĐRL', amount: 0 };
    }
    var gpa = Number(row.gpa_4 || 0);
    var drl = Number(row.drl || 0);
    if (gpa >= 3.6 && drl >= 90) return { label: 'Xuất sắc', amount: Number(row.tong_tin || 15) * 520000 * 1.2 };
    if (gpa >= 3.2 && drl >= 80) return { label: 'Giỏi', amount: Number(row.tong_tin || 15) * 520000 * 1.1 };
    return { label: 'Khá', amount: Number(row.tong_tin || 15) * 520000 };
  }

  function exportRows() {
    if (!window.XLSX) {
      alert('Thiếu thư viện XLSX.');
      return;
    }
    var dataArr = [['Thứ hạng', 'Họ tên', 'Mã SV', 'Lớp', 'Tín chỉ', 'GPA (4)', 'ĐRL', 'Loại học bổng', 'Số tiền (VNĐ)']];
    currentRows.forEach(function (row, index) {
      var classified = classifyRow(row);
      dataArr.push([
        index + 1,
        row.name || '',
        row.student_code || '',
        row.class_name || '',
        row.tong_tin || 0,
        Number(row.gpa_4 || 0).toFixed(2),
        row.drl || 0,
        classified.label,
        Math.round(classified.amount || 0)
      ]);
    });
    var ws = XLSX.utils.aoa_to_sheet(dataArr);
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'HocBong');
    XLSX.writeFile(wb, 'HocBong_Report.xlsx');
  }

  function renderRows(rows) {
    currentRows = rows || [];
    var topAB = 0;
    var topC = 0;
    tbody.innerHTML = currentRows.length ? currentRows.map(function (row, index) {
      var rank = index + 1;
      var classified = classifyRow(row);
      if (classified.label === 'Khá') topC += 1; else topAB += 1;
      return '<tr>' +
        '<td style="text-align:center;"><span style="font-weight:850; color: var(--primary);">' + rank + '</span></td>' +
        '<td><div style="display:flex; flex-direction:column;"><span style="font-weight:800; color: var(--secondary); font-size: 0.82rem;">' + escapeHtml(row.name) + '</span><span style="font-size: 0.72rem; color: var(--text-muted); font-family: monospace;">#' + escapeHtml(row.student_code) + '</span></div></td>' +
        '<td style="text-align:center;"><span class="mini-badge-outline">' + escapeHtml(row.class_name) + '</span></td>' +
        '<td style="text-align:center; font-weight:800; color: var(--text-muted); font-size: 0.75rem;">' + escapeHtml(row.tong_tin || 0) + '</td>' +
        '<td style="text-align:center; font-weight:900; color: var(--primary); font-size: 0.95rem;">' + Number(row.gpa_4 || 0).toFixed(2) + '</td>' +
        '<td style="text-align:center; font-weight:800; font-size:0.85rem;">' + escapeHtml(row.drl || 0) + '</td>' +
        '<td style="text-align:center;"><span class="rank-tag-mini">' + classified.label + '</span></td>' +
        '<td style="text-align:right; font-weight:950; color: var(--secondary); font-size: 0.85rem;">' + Number(classified.amount).toLocaleString('vi-VN') + ' <small style="font-weight: 600; opacity: 0.6;">đ</small></td>' +
      '</tr>';
    }).join('') : '<tr><td colspan="8" style="text-align:center; padding: 5rem 1rem; color: var(--text-muted); font-size: 0.85rem;">Chưa có dữ liệu xét duyệt.</td></tr>';

    if (topABNode) topABNode.textContent = String(topAB);
    if (topCNode) topCNode.textContent = String(topC);
  }

  function renderPendingRows(rows, limit) {
    if (!pendingCard || !pendingTbody || !pendingNote) return;
    var pendingRows = rows || [];
    if (!pendingRows.length) {
      pendingCard.style.display = 'none';
      pendingNote.style.display = 'none';
      pendingTbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 3rem 1rem; color: var(--text-muted); font-size: 0.85rem;">Không có sinh viên chờ điểm rèn luyện.</td></tr>';
      return;
    }

    pendingNote.style.display = 'block';
    pendingNote.querySelector('p').textContent = 'Có ' + pendingRows.length + ' sinh viên nằm trong ngưỡng Top ' + limit + ' theo GPA nhưng chưa có điểm rèn luyện. Danh sách trên đang là danh sách học bổng tạm thời.';
    pendingCard.style.display = 'block';
    pendingTbody.innerHTML = pendingRows.map(function (row) {
      return '<tr>' +
        '<td style="text-align:center; font-weight:850; color:#b45309;">' + escapeHtml(row.overall_rank || '--') + '</td>' +
        '<td><div style="display:flex; flex-direction:column;"><span style="font-weight:800; color: var(--secondary); font-size: 0.82rem;">' + escapeHtml(row.name) + '</span><span style="font-size: 0.72rem; color: var(--text-muted); font-family: monospace;">#' + escapeHtml(row.student_code) + '</span></div></td>' +
        '<td style="text-align:center;"><span class="mini-badge-outline">' + escapeHtml(row.class_name) + '</span></td>' +
        '<td style="text-align:center; font-weight:800; color: var(--text-muted); font-size: 0.75rem;">' + escapeHtml(row.tong_tin || 0) + '</td>' +
        '<td style="text-align:center; font-weight:900; color: var(--primary); font-size: 0.95rem;">' + Number(row.gpa_4 || 0).toFixed(2) + '</td>' +
        '<td style="text-align:center;"><span class="mini-badge-outline" style="color:#b45309; border-color:#fcd34d; background:#fffbeb;">Chưa có</span></td>' +
        '<td style="font-size:0.75rem; font-weight:700; color:#92400e;">' + escapeHtml(row.pending_reason || 'Chưa có điểm rèn luyện') + '</td>' +
      '</tr>';
    }).join('');
  }

  async function loadFilters() {
    var res = await UTTRest.api('/admins/scholarships/filters' + UTTRest.toQuery({
      faculty_id: facultySelect.value,
      major_id: majorSelect.value,
      cohort: cohortSelect.value
    }));
    var data = res.data || {};
    renderOptions(facultySelect, data.faculties || [], 'faculty_id', 'faculty_name', '-- Tất cả khoa --', facultySelect.value);
    renderOptions(majorSelect, data.majors || [], 'id_nganh', 'ten_nganh', '-- Chọn ngành đào tạo --', majorSelect.value);
    renderOptions(cohortSelect, data.cohorts || [], 'cohort', function (row) { return 'Khóa ' + row.cohort; }, '-- Tất cả khóa --', cohortSelect.value);
    renderOptions(termSelect, data.terms || [], 'term_id', function (row) { return (row.term || '') + ' (' + (row.year || '') + ')'; }, '-- Chọn học kỳ --', termSelect.value);
    latestPastTermId = data.latest_past_term && data.latest_past_term.term_id ? data.latest_past_term.term_id : '';
  }

  async function loadRows() {
    if (!majorSelect.value || !termSelect.value) {
      renderRows([]);
      renderPendingRows([], 0);
      if (totalStudents) totalStudents.textContent = '0';
      if (limitNode) limitNode.textContent = '0';
      if (notifyButton) notifyButton.disabled = true;
      return;
    }
    var res = await UTTRest.api('/admins/scholarships' + UTTRest.toQuery({
      major_id: majorSelect.value,
      cohort: cohortSelect.value,
      term_id: termSelect.value
    }));
    var meta = res.meta || {};
    if (totalStudents) totalStudents.textContent = String(meta.tong_sv || 0);
    if (limitNode) limitNode.textContent = String(meta.limit || 0);
    latestPastTermId = meta.latest_past_term && meta.latest_past_term.term_id ? meta.latest_past_term.term_id : latestPastTermId;
    if (notifyButton) notifyButton.disabled = !(termSelect.value && latestPastTermId && termSelect.value === latestPastTermId);
    renderRows(res.data || []);
    renderPendingRows(meta.pending_training || [], meta.limit || 0);
  }

  async function refresh() {
    try {
      await loadFilters();
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể tải dữ liệu học bổng.');
    }
  }

  form.addEventListener('submit', function (event) { event.preventDefault(); refresh(); });
  facultySelect.addEventListener('change', function () { majorSelect.value = ''; cohortSelect.value = ''; termSelect.value = ''; refresh(); });
  majorSelect.addEventListener('change', function () { cohortSelect.value = ''; termSelect.value = ''; refresh(); });
  cohortSelect.addEventListener('change', function () { termSelect.value = ''; refresh(); });
  termSelect.addEventListener('change', refresh);

  if (notifyButton) {
    notifyButton.addEventListener('click', async function (event) {
      event.preventDefault();
      if (!termSelect.value || !majorSelect.value) {
        alert('Chọn học kỳ và ngành trước khi gửi thông báo.');
        return;
      }
      try {
        var res = await UTTRest.api('/admins/scholarships/notify', {
          method: 'POST',
          body: { term_id: termSelect.value, major_id: majorSelect.value, cohort: cohortSelect.value }
        });
        alert(res.message || 'Đã gửi thông báo học bổng.');
      } catch (error) {
        alert(error.message || 'Không thể gửi thông báo học bổng.');
      }
    });
  }

  if (exportButton) {
    exportButton.addEventListener('click', function () {
      exportRows();
    });
  }

  refresh();
})();
