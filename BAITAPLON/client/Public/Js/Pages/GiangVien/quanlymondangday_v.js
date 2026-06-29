(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'quanlymondangday_v') return;

  var form = document.getElementById('teacher-courses-form');
  var keywordInput = document.getElementById('teacher-courses-keyword');
  var termSelect = document.getElementById('teacher-courses-term');
  var tbody = document.getElementById('teacher-courses-tbody');
  var openCount = document.getElementById('teacher-courses-open-count');
  var totalCount = document.getElementById('teacher-courses-total-count');
  var termLabel = document.getElementById('teacher-courses-term-label');
  if (!form || !tbody || !window.UTTRest) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function render(rows) {
    rows = rows || [];
    if (openCount) openCount.textContent = rows.length;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="teacher-courses-empty">Chưa có dữ liệu lớp học phần.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (row) {
      var examMode = String(row.exam_mode || 'standard');
      var modeLabel = examMode === 'computer_exam' ? 'Thi máy' : 'Môn thường';
      var workflowText = examMode === 'computer_exam'
        ? 'Bạn nhập CC; GK/CK từ hệ thống thi và trưởng bộ môn duyệt.'
        : 'Bạn nhập CC/GK; CK do trưởng bộ môn nhập.';
      return '<tr>' +
        '<td><span class="teacher-course-code">' + escapeHtml(row.ma_mon || row.course_id || '') + '</span></td>' +
        '<td><div class="teacher-course-name">' + escapeHtml(row.ten_mon || row.course_name || '') + '</div><div class="teacher-course-sub">Lớp: ' + escapeHtml(row.ma_lop_hp || row.offering_id || '') + '</div><div class="teacher-course-workflow"><span>' + escapeHtml(modeLabel) + '</span>' + escapeHtml(workflowText) + '</div></td>' +
        '<td style="text-align:center;">' + escapeHtml(row.so_tc || row.credits || 0) + ' TC</td>' +
        '<td style="text-align:center;">' + escapeHtml(row.si_so || row.student_count || 0) + '</td>' +
        '<td style="text-align:center;"><span class="teacher-course-pill">Đang giảng dạy</span></td>' +
        '<td style="text-align:right; padding-right:1.25rem;"><a href="/BAITAPLON/client/quanlymondangday/danhsach/' + encodeURIComponent(row.offering_id || '') + '" class="btn btn-primary teacher-course-detail">Chi tiết</a></td>' +
      '</tr>';
    }).join('');
  }

  function renderTerms(terms, selected) {
    if (!termSelect) return;
    var html = ['<option value="">Tất cả các kỳ</option>'];
    (terms || []).forEach(function (row) {
      var value = row.term_id || '';
      var label = 'Kỳ: ' + (row.year || '') + ' - ' + (row.term || '');
      html.push('<option value="' + escapeHtml(value) + '" ' + (String(selected) === String(value) ? 'selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    termSelect.innerHTML = html.join('');
  }

  async function loadRows() {
    var res = await UTTRest.api('/teachers/teaching-courses' + UTTRest.toQuery({
      keyword: keywordInput ? keywordInput.value : '',
      term_id: termSelect ? termSelect.value : ''
    }));
    var data = res.data || {};
    renderTerms(data.terms || [], (res.meta || {}).term_id || (termSelect ? termSelect.value : ''));
    render(data.courses || []);
    if (totalCount) totalCount.textContent = Number((data.summary || {}).tong_mon_dang_day || 0);
    if (termLabel) termLabel.textContent = 'Học kỳ đang xem: ' + (termSelect && termSelect.selectedOptions[0] ? termSelect.selectedOptions[0].textContent : '--');
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    loadRows().catch(function (error) {
      alert(error.message || 'Không thể tải danh sách môn đang dạy.');
    });
  });

  loadRows().catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải danh sách môn đang dạy.');
  });
})();
