(function () {
  var form = document.getElementById('admin-training-form');
  if (!form || !window.UTTRest) return;

  var facultySelect = document.getElementById('admin-training-faculty');
  var majorSelect = document.getElementById('admin-training-major');
  var classSelect = document.getElementById('admin-training-class');
  var termSelect = document.getElementById('admin-training-term');
  var handlerSelect = document.getElementById('admin-training-handler');
  var searchInput = document.getElementById('admin-training-search');
  var tbody = document.getElementById('admin-training-tbody');
  var totalNode = document.getElementById('statCount');
  var importTrigger = document.getElementById('admin-training-import-trigger');
  var importFile = document.getElementById('admin-training-file');
  var exportButton = document.getElementById('admin-training-export');
  var requiredBox = document.getElementById('admin-training-required-box');
  var requiredTermsNode = document.getElementById('admin-training-required-terms');
  var requiredSyncNode = document.getElementById('admin-training-required-sync');
  var requiredMissingNode = document.getElementById('admin-training-required-missing');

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
      html.push('<option value="' + escapeHtml(value) + '" ' + (String(selectedValue) === String(value) ? 'selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function formatTerm(row) {
    var termText = (row.term || '').trim();
    var schoolYear = (row.school_year_label || row.year || '').trim();
    var termId = (row.term_id || '').trim();
    if (termText && schoolYear) return termText + ' (' + schoolYear + ')';
    if (termText) return termText;
    return termId || '--';
  }

  function formatHandler(row) {
    var name = (row.handler_name || row.display_name || row.admin_name || row.user_id || '--').trim();
    var meta = (row.responsibility || row.title || row.department_name || '').trim();
    return meta ? (name + ' - ' + meta) : name;
  }

  function rankClass(rank) {
    return String(rank || '---').replace('Loại ', '').replace(/\s+/g, '');
  }

  function clampLocalScore(input) {
    input.value = String(input.value || '').replace(/[^0-9]/g, '').slice(0, 2);
    var value = parseInt(input.value || '0', 10);
    if (Number.isNaN(value)) value = 0;
    if (value < 0) value = 0;
    if (value > 20) value = 20;
    input.value = String(value);
    return value;
  }

  function renderRequiredInfo(data) {
    var requiredSync = data.required_sync || { inserted: 0, required_terms: [] };
    var requiredTerms = requiredSync.required_terms || [];
    var missing = data.required_missing || [];
    if (!classSelect.value || !requiredTerms.length) {
      requiredBox.style.display = 'none';
      return;
    }
    requiredBox.style.display = '';
    requiredTermsNode.textContent = 'Học kỳ bắt buộc: ' + requiredTerms.join(' | ');
    requiredSyncNode.textContent = Number(requiredSync.inserted || 0) > 0
      ? 'Đã bổ sung tự động ' + Number(requiredSync.inserted || 0) + ' bản ghi điểm rèn luyện còn thiếu cho lớp này.'
      : 'Dữ liệu đã đồng bộ, không phát sinh bản ghi thiếu mới.';
    var missingParts = (missing || []).filter(function (row) {
      return Number(row.missing_count || 0) > 0;
    }).map(function (row) {
      return (row.term_id || '--') + ': ' + Number(row.missing_count || 0) + ' SV';
    });
    if (missingParts.length) {
      requiredMissingNode.style.display = '';
      requiredMissingNode.textContent = 'Vẫn còn học kỳ thiếu dữ liệu: ' + missingParts.join(' ; ');
    } else {
      requiredMissingNode.style.display = 'none';
      requiredMissingNode.textContent = '';
    }
  }

  function renderPlaceholder(message) {
    tbody.innerHTML = '<tr><td colspan="11" style="text-align: center; padding: 5rem 1rem; color: var(--text-muted); font-size: 0.85rem;">' + escapeHtml(message) + '</td></tr>';
    totalNode.textContent = '0';
  }

  function renderRows(rows) {
    if (!rows || !rows.length) {
      renderPlaceholder('Vui lòng chọn Học kỳ để tải dữ liệu.');
      return;
    }
    totalNode.textContent = String(rows.length);
    tbody.innerHTML = rows.map(function (row) {
      var total = Number(row.total || 0);
      var rank = total === 0 || !row.rank ? '---' : row.rank;
      var updatedBy = row.updated_by_name || row.updated_by || '--';
      var updatedAt = row.updated_at || '';
      return '<tr id="row-' + escapeHtml(row.user_id) + '" data-user-id="' + escapeHtml(row.user_id) + '">' +
        '<td style="text-align:center; font-weight:800; color: var(--primary); font-family: monospace;">' + escapeHtml(row.user_id) + '</td>' +
        '<td><div style="font-weight:800; color: var(--secondary); font-size: 0.85rem;">' + escapeHtml(row.name) + '</div><div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Sinh viên chính quy</div></td>' +
        ['s1', 's2', 's3', 's4', 's5'].map(function (key) {
          return '<td align="center"><input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="2" class="score-input ' + key + ' locked" value="' + escapeHtml(parseInt(row[key] || 0, 10)) + '" readonly style="display:inline-block; width:72px; min-width:72px; max-width:72px; text-align:center; border-radius:6px; border:1px solid transparent; font-weight:800; background:transparent; font-size:1rem; font-family:monospace; padding:4px 6px;"></td>';
        }).join('') +
        '<td align="center"><span class="total-bold" style="font-weight: 900; color: var(--secondary); font-size: 1rem; font-family: monospace;">' + total + '</span></td>' +
        '<td align="center"><span class="mini-badge rank-' + escapeHtml(rankClass(rank)) + '">' + escapeHtml(rank) + '</span></td>' +
        '<td><div style="font-size:0.74rem; font-weight:850; color:var(--secondary);">' + escapeHtml(updatedBy) + '</div><div style="font-size:0.66rem; color:#64748b; font-weight:700; margin-top:2px;">' + escapeHtml(updatedAt) + '</div></td>' +
        '<td style="text-align:right;"><div style="display:flex; justify-content:flex-end; gap:8px;">' +
          '<button type="button" class="btn-icon-link edit btn-edit" data-action="edit" title="Sửa điểm"><span class="material-symbols-outlined" style="font-size: 18px;">edit_square</span></button>' +
          '<button type="button" class="btn-icon-link save btn-save" data-action="save" style="display:none;" title="Lưu lại"><span class="material-symbols-outlined" style="font-size: 20px;">check_circle</span></button>' +
          '<button type="button" class="btn-icon-link delete btn-reset" data-action="reset" title="Xóa dữ liệu"><span class="material-symbols-outlined" style="font-size: 18px;">delete</span></button>' +
        '</div></td>' +
      '</tr>';
    }).join('');
  }

  function enableEdit(row) {
    row.querySelectorAll('.score-input').forEach(function (input) {
      input.removeAttribute('readonly');
      input.classList.remove('locked');
      input.style.border = '1.5px solid var(--primary)';
      input.style.background = '#fff';
    });
    row.querySelector('.btn-edit').style.display = 'none';
    row.querySelector('.btn-save').style.display = 'inline-flex';
  }

  function recomputeRow(row) {
    var sum = 0;
    row.querySelectorAll('.score-input').forEach(function (input) {
      sum += clampLocalScore(input);
    });
    row.querySelector('.total-bold').textContent = String(sum);
  }

  async function saveRow(row) {
    if (!termSelect.value) {
      alert('Vui lòng chọn Học kỳ đánh giá.');
      return;
    }
    if (!handlerSelect.value) {
      alert('Vui lòng chọn người nhập điểm.');
      return;
    }
    var userId = row.getAttribute('data-user-id');
    try {
      await UTTRest.api('/admins/training-scores/' + encodeURIComponent(userId) + '/' + encodeURIComponent(termSelect.value), {
        method: 'PATCH',
        body: {
          handler_assignment_id: handlerSelect.value,
          s1: row.querySelector('.s1').value,
          s2: row.querySelector('.s2').value,
          s3: row.querySelector('.s3').value,
          s4: row.querySelector('.s4').value,
          s5: row.querySelector('.s5').value
        }
      });
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể lưu điểm rèn luyện.');
    }
  }

  async function resetRow(row) {
    if (!termSelect.value) {
      alert('Vui lòng chọn Học kỳ đánh giá.');
      return;
    }
    if (!handlerSelect.value) {
      alert('Vui lòng chọn người nhập điểm.');
      return;
    }
    if (!confirm('Xóa điểm sinh viên này?')) return;
    var userId = row.getAttribute('data-user-id');
    try {
      await UTTRest.api('/admins/training-scores/' + encodeURIComponent(userId) + '/' + encodeURIComponent(termSelect.value) + '/reset', {
        method: 'POST',
        body: {
          handler_assignment_id: handlerSelect.value
        }
      });
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể đặt lại điểm rèn luyện.');
    }
  }

  function applySearchFilter() {
    var query = String(searchInput.value || '').toUpperCase();
    var visible = 0;
    Array.prototype.slice.call(tbody.querySelectorAll('tr')).forEach(function (row) {
      if (row.cells.length < 2) return;
      var matches = row.textContent.toUpperCase().indexOf(query) >= 0;
      row.style.display = matches ? '' : 'none';
      if (matches) visible += 1;
    });
    totalNode.textContent = String(visible);
  }

  async function importExcel(file) {
    if (!termSelect.value) {
      alert('Chọn học kỳ.');
      return;
    }
    if (!handlerSelect.value) {
      alert('Vui lòng chọn người nhập điểm trước khi nhập Excel.');
      return;
    }
    var reader = new FileReader();
    reader.onload = async function (event) {
      var data = new Uint8Array(event.target.result);
      var workbook = XLSX.read(data, { type: 'array' });
      var rows = XLSX.utils.sheet_to_json(workbook.Sheets[workbook.SheetNames[0]], { header: 1 });
      var tasks = [];
      for (var i = 1; i < rows.length; i += 1) {
        if (!rows[i][0]) continue;
        tasks.push(UTTRest.api('/admins/training-scores/' + encodeURIComponent(String(rows[i][0]).trim()) + '/' + encodeURIComponent(termSelect.value), {
          method: 'PATCH',
          body: {
            handler_assignment_id: handlerSelect.value,
            s1: Math.max(0, Math.min(20, parseInt(rows[i][2], 10) || 0)),
            s2: Math.max(0, Math.min(20, parseInt(rows[i][3], 10) || 0)),
            s3: Math.max(0, Math.min(20, parseInt(rows[i][4], 10) || 0)),
            s4: Math.max(0, Math.min(20, parseInt(rows[i][5], 10) || 0)),
            s5: Math.max(0, Math.min(20, parseInt(rows[i][6], 10) || 0))
          }
        }));
      }
      try {
        await Promise.all(tasks);
        await loadRows();
      } catch (error) {
        alert(error.message || 'Không thể nhập điểm rèn luyện từ Excel.');
      }
    };
    reader.readAsArrayBuffer(file);
  }

  function exportExcel() {
    var table = document.getElementById('tableDiem').cloneNode(true);
    table.querySelectorAll('tr').forEach(function (tr) {
      if (tr.cells.length) tr.deleteCell(-1);
    });
    var workbook = XLSX.utils.table_to_book(table);
    XLSX.writeFile(workbook, 'DiemRenLuyen_' + Date.now() + '.xlsx');
  }

  async function loadFilters() {
    var res = await UTTRest.api('/admins/training-scores/filters' + UTTRest.toQuery({
      faculty_id: facultySelect.value,
      major_id: majorSelect.value,
      class_id: classSelect.value
    }));
    var data = res.data || {};
    renderOptions(facultySelect, data.faculties || [], 'faculty_id', 'faculty_name', '-- Tất cả các Khoa --', facultySelect.value);
    renderOptions(majorSelect, data.majors || [], 'id_nganh', 'ten_nganh', '-- Tất cả các Ngành --', majorSelect.value);
    renderOptions(classSelect, data.classes || [], 'class_id', 'class_name', '-- Tất cả các Lớp --', classSelect.value);
    renderOptions(termSelect, data.terms || [], 'term_id', formatTerm, '-- Chọn Học kỳ đánh giá --', termSelect.value);
    renderOptions(handlerSelect, data.input_handlers || [], 'id', formatHandler, '-- Chọn người nhập --', handlerSelect.value);
    renderRequiredInfo(data);
  }

  async function loadRows() {
    if (!classSelect.value || !termSelect.value) {
      renderPlaceholder('Vui lòng chọn Học kỳ để tải dữ liệu.');
      return;
    }
    var res = await UTTRest.api('/admins/training-scores' + UTTRest.toQuery({
      class_id: classSelect.value,
      term_id: termSelect.value
    }));
    renderRows((res.data || {}).scores || []);
    applySearchFilter();
  }

  async function refresh() {
    try {
      await loadFilters();
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể tải danh sách điểm rèn luyện.');
    }
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    refresh();
  });
  facultySelect.addEventListener('change', function () {
    majorSelect.value = '';
    classSelect.value = '';
    termSelect.value = '';
    refresh();
  });
  majorSelect.addEventListener('change', function () {
    classSelect.value = '';
    termSelect.value = '';
    refresh();
  });
  classSelect.addEventListener('change', function () {
    termSelect.value = '';
    refresh();
  });
  termSelect.addEventListener('change', loadRows);
  searchInput.addEventListener('input', applySearchFilter);
  importTrigger.addEventListener('click', function () { importFile.click(); });
  importFile.addEventListener('change', function () {
    if (importFile.files && importFile.files[0]) {
      importExcel(importFile.files[0]);
    }
  });
  exportButton.addEventListener('click', exportExcel);
  tbody.addEventListener('click', function (event) {
    var button = event.target.closest('[data-action]');
    if (!button) return;
    var row = button.closest('tr');
    if (!row) return;
    var action = button.getAttribute('data-action');
    if (action === 'edit') enableEdit(row);
    if (action === 'save') saveRow(row);
    if (action === 'reset') resetRow(row);
  });
  tbody.addEventListener('input', function (event) {
    var input = event.target.closest('.score-input');
    if (!input) return;
    recomputeRow(input.closest('tr'));
  });
  tbody.addEventListener('blur', function (event) {
    var input = event.target.closest('.score-input');
    if (!input) return;
    clampLocalScore(input);
  }, true);

  refresh();
})();
