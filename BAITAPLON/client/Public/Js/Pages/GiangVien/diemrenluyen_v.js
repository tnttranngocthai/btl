(function () {
  var form = document.getElementById('teacher-training-form');
  if (!form || !window.UTTRest) return;

  var classSelect = document.getElementById('teacher-training-class');
  var termSelect = document.getElementById('teacher-training-term');
  var tbody = document.getElementById('teacher-training-tbody');
  var state = {
    classId: '',
    termId: ''
  };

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
      html.push('<option value="' + escapeHtml(value) + '" ' + (String(value) === String(selectedValue) ? 'selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function formatTerm(row) {
    var termText = (row.term || '').trim();
    var schoolYear = (row.school_year_label || row.year || '').trim();
    var termId = (row.term_id || '').trim();
    if (!termText && termId) {
      var hk = termId.match(/HK\s*([0-9]+)/i);
      if (hk) termText = 'Học kỳ ' + hk[1];
    }
    if (termText && schoolYear) return termText + ' - Niên khóa ' + schoolYear;
    return termId || '--';
  }

  function clampTrainingScoreInput(input) {
    input.value = String(input.value || '').replace(/[^0-9]/g, '').slice(0, 2);
    var raw = parseInt(input.value || '0', 10);
    if (Number.isNaN(raw) || raw < 0) raw = 0;
    if (raw > 20) raw = 20;
    input.value = String(raw);
    return raw;
  }

  function renderPlaceholder(message) {
    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:3rem 1rem; color:#64748b;">' + escapeHtml(message) + '</td></tr>';
  }

  function renderRows(rows) {
    if (!rows || !rows.length) {
      renderPlaceholder('Chưa có lớp chủ nhiệm hoặc chưa chọn đủ bộ lọc.');
      return;
    }
    tbody.innerHTML = rows.map(function (row) {
      return '<tr id="rl-' + escapeHtml(row.user_id) + '" data-user-id="' + escapeHtml(row.user_id) + '">' +
        '<td style="font-family:monospace; font-weight:800; color:var(--primary);">' + escapeHtml(row.user_id) + '</td>' +
        '<td style="font-weight:800; color:var(--secondary);">' + escapeHtml(row.name) + '</td>' +
        ['s1', 's2', 's3', 's4', 's5'].map(function (field) {
          return '<td style="text-align:center; min-width:100px; white-space:nowrap;"><input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="2" value="' + escapeHtml(Math.max(0, Math.min(20, parseInt(row[field] || 0, 10)))) + '" class="form-control-sm rl-input ' + field + '" style="display:inline-block; width:72px; min-width:72px; max-width:72px; text-align:center; font-weight:800; font-family:monospace; padding:6px 8px;"></td>';
        }).join('') +
        '<td style="text-align:center; font-weight:900; color:var(--primary);" class="rl-total">' + escapeHtml(parseInt(row.total || 0, 10)) + '</td>' +
        '<td style="text-align:right;"><button type="button" class="btn btn-primary btn-sm rl-save" style="height:32px; border-radius:8px;">LƯU</button></td>' +
      '</tr>';
    }).join('');
  }

  function recomputeRow(row) {
    var total = 0;
    row.querySelectorAll('.rl-input').forEach(function (input) {
      total += clampTrainingScoreInput(input);
    });
    row.querySelector('.rl-total').textContent = String(total);
  }

  async function saveTrainingScore(row) {
    if (!state.classId || !state.termId) {
      alert('Chưa chọn đủ lớp và học kỳ.');
      return;
    }
    row.querySelectorAll('.rl-input').forEach(clampTrainingScoreInput);
    try {
      await UTTRest.api('/teachers/training-scores/' + encodeURIComponent(row.getAttribute('data-user-id')) + '/' + encodeURIComponent(state.termId), {
        method: 'PATCH',
        body: {
          class_id: state.classId,
          s1: row.querySelector('.s1').value || 0,
          s2: row.querySelector('.s2').value || 0,
          s3: row.querySelector('.s3').value || 0,
          s4: row.querySelector('.s4').value || 0,
          s5: row.querySelector('.s5').value || 0
        }
      });
      recomputeRow(row);
    } catch (error) {
      alert(error.message || 'Không thể lưu điểm rèn luyện.');
    }
  }

  async function loadFilters() {
    var res = await UTTRest.api('/teachers/training-scores/classes' + UTTRest.toQuery({ class_id: state.classId || classSelect.value }));
    var data = res.data || {};
    renderOptions(classSelect, data.classes || [], 'class_id', 'class_name', '-- Chọn lớp --', data.selected_class || state.classId || classSelect.value);
    renderOptions(termSelect, data.terms || [], 'term_id', formatTerm, '-- Chọn học kỳ --', state.termId || termSelect.value);
  }

  async function loadRows() {
    if (!state.classId || !state.termId) {
      renderPlaceholder('Chưa có lớp chủ nhiệm hoặc chưa chọn đủ bộ lọc.');
      return;
    }
    var res = await UTTRest.api('/teachers/training-scores' + UTTRest.toQuery({
      class_id: state.classId,
      term_id: state.termId
    }));
    var data = res.data || {};
    renderOptions(termSelect, data.terms || [], 'term_id', formatTerm, '-- Chọn học kỳ --', state.termId);
    renderRows(data.students || []);
  }

  async function refresh() {
    try {
      await loadFilters();
    } catch (error) {
      alert(error.message || 'Không thể tải điểm rèn luyện lớp chủ nhiệm.');
    }
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    state.classId = classSelect.value || '';
    state.termId = termSelect.value || '';
    loadRows().catch(function (error) {
      alert(error.message || 'Không thể tải điểm rèn luyện lớp chủ nhiệm.');
    });
  });
  classSelect.addEventListener('change', function () {
    state.classId = classSelect.value || '';
    state.termId = '';
    termSelect.value = '';
    loadFilters().then(function () {
      renderPlaceholder(state.classId ? 'Học kỳ đã được tải theo lớp chủ nhiệm. Chọn học kỳ rồi bấm Tải dữ liệu.' : 'Chọn lớp chủ nhiệm để tải học kỳ đánh giá.');
    }).catch(function (error) {
      alert(error.message || 'Không thể tải học kỳ đánh giá.');
    });
  });
  termSelect.addEventListener('change', function () {
    state.termId = termSelect.value || '';
    renderPlaceholder(state.termId ? 'Bấm Tải dữ liệu để xem điểm rèn luyện của lớp đã chọn.' : 'Chọn học kỳ rồi bấm Tải dữ liệu.');
  });
  tbody.addEventListener('click', function (event) {
    var button = event.target.closest('.rl-save');
    if (!button) return;
    var row = button.closest('tr');
    if (row) saveTrainingScore(row);
  });
  tbody.addEventListener('input', function (event) {
    var input = event.target.closest('.rl-input');
    if (!input) return;
    recomputeRow(input.closest('tr'));
  });
  tbody.addEventListener('blur', function (event) {
    var input = event.target.closest('.rl-input');
    if (!input) return;
    clampTrainingScoreInput(input);
  }, true);

  refresh().then(function () {
    renderPlaceholder('Chọn lớp chủ nhiệm để tải học kỳ đánh giá, sau đó bấm Tải dữ liệu.');
  });
})();
