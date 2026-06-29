(function () {
  var form = document.getElementById('admin-classes-form');
  if (!form || !window.UTTRest) return;

  var keywordInput = document.getElementById('admin-classes-keyword');
  var facultySelect = document.getElementById('admin-classes-faculty');
  var majorSelect = document.getElementById('admin-classes-major');
  var tbody = document.getElementById('admin-classes-tbody');
  var totalNode = document.getElementById('admin-classes-total');
  var exportButton = document.getElementById('admin-classes-export');
  var addButton = document.getElementById('admin-classes-add');
  var importLink = document.getElementById('admin-classes-import-link');
  var debounce = null;

  function selectedFilters() {
    return {
      keyword: keywordInput ? keywordInput.value.trim() : '',
      faculty_id: facultySelect ? facultySelect.value : '',
      major_id: majorSelect ? majorSelect.value : ''
    };
  }

  function renderOptions(select, rows, valueKey, labelKey, placeholder, selectedValue) {
    if (!select) return;
    var html = ['<option value="">' + placeholder + '</option>'];
    (rows || []).forEach(function (row) {
      var value = row[valueKey] || '';
      var label = row[labelKey] || value;
      html.push('<option value="' + value + '" ' + (String(selectedValue) === String(value) ? 'selected' : '') + '>' + label + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function renderRows(rows) {
    if (!tbody) return;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 6rem 1rem; color: var(--text-muted);"><span class="material-symbols-outlined" style="font-size: 3rem; opacity: 0.2; display: block; margin-bottom: 1rem;">folder_off</span>Dữ liệu trống.</td></tr>';
      if (totalNode) totalNode.textContent = '0';
      return;
    }

    tbody.innerHTML = rows.map(function (row) {
      return '<tr>' +
        '<td style="text-align:center;"><span style="font-family: monospace; font-weight: 900; color: var(--primary); background: var(--primary-light); padding: 2px 8px; border-radius: 4px; font-size: 0.75rem;">' + escapeHtml(row.class_id) + '</span></td>' +
        '<td><strong style="color: var(--secondary); font-size: 0.85rem;">' + escapeHtml(row.class_name) + '</strong></td>' +
        '<td><div style="display:flex; align-items:center; gap:6px; font-size:0.8rem;"><span class="material-symbols-outlined" style="font-size:14px; color: var(--text-muted);">business</span><span style="font-weight:700;">' + escapeHtml(row.faculty_name || '---') + '</span></div></td>' +
        '<td><span style="color: var(--text-muted); font-size: 0.8rem;">' + escapeHtml(row.ten_nganh || '---') + '</span></td>' +
        '<td style="text-align:right;"><a href="/BAITAPLON/client/Admin_Lop/ViewDetails/' + encodeURIComponent(row.class_id) + '" class="btn btn-outline btn-sm" style="padding:4px 12px; font-size:0.7rem; border-color: var(--primary); color: var(--primary);">CHI TIẾT</a></td>' +
      '</tr>';
    }).join('');
    if (totalNode) totalNode.textContent = String(rows.length);
  }

  async function loadMeta() {
    var currentMajor = majorSelect ? majorSelect.value : '';
    var res = await UTTRest.api('/admins/classes/meta' + UTTRest.toQuery({ faculty_id: facultySelect ? facultySelect.value : '' }));
    var data = res.data || {};
    renderOptions(facultySelect, data.faculties || [], 'faculty_id', 'faculty_name', '-- Tất cả Khoa --', facultySelect ? facultySelect.value : '');
    renderOptions(majorSelect, data.majors || [], 'id_nganh', 'ten_nganh', '-- Tất cả Ngành --', currentMajor);
  }

  async function loadRows() {
    var res = await UTTRest.api('/admins/classes' + UTTRest.toQuery(selectedFilters()));
    renderRows(res.data || []);
  }

  async function refresh() {
    try {
      await loadMeta();
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể tải danh sách lớp.');
    }
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    refresh();
  });

  if (keywordInput) {
    keywordInput.addEventListener('input', function () {
      clearTimeout(debounce);
      debounce = setTimeout(refresh, 250);
    });
  }

  if (facultySelect) {
    facultySelect.addEventListener('change', function () {
      if (majorSelect) majorSelect.value = '';
      refresh();
    });
  }

  if (majorSelect) {
    majorSelect.addEventListener('change', refresh);
  }

  if (exportButton) {
    exportButton.addEventListener('click', function (event) {
      event.preventDefault();
      UTTRest.download('/admins/classes/export' + UTTRest.toQuery(selectedFilters()), 'admin_classes.csv').catch(function (error) {
        alert(error.message || 'Không thể xuất danh sách lớp.');
      });
    });
  }

  if (addButton) {
    addButton.addEventListener('click', async function (event) {
      event.preventDefault();
      if (!facultySelect.value || !majorSelect.value) {
        alert('Chọn khoa và ngành trước khi thêm lớp.');
        return;
      }
      var classId = prompt('Mã lớp');
      if (!classId) return;
      var className = prompt('Tên lớp');
      if (!className) return;
      try {
        await UTTRest.api('/admins/classes', {
          method: 'POST',
          body: {
            class_id: classId.trim(),
            class_name: className.trim(),
            faculty_id: facultySelect.value,
            major_id: majorSelect.value
          }
        });
        await refresh();
      } catch (error) {
        alert(error.message || 'Không thể thêm lớp.');
      }
    });
  }

  if (importLink) {
    importLink.addEventListener('click', function (event) {
      event.preventDefault();
      var input = document.createElement('input');
      input.type = 'file';
      input.accept = '.csv,.xls,.xlsx';
      input.onchange = async function () {
        if (!input.files || !input.files[0]) return;
        var formData = new FormData();
        formData.append('file', input.files[0]);
        try {
          var res = await UTTRest.api('/admins/classes/import', { method: 'POST', body: formData });
          alert((res.message || 'Đã nhập danh sách lớp.') + ' Inserted: ' + (res.data && res.data.inserted || 0) + ', skipped: ' + (res.data && res.data.skipped || 0));
          await refresh();
        } catch (error) {
          alert(error.message || 'Không thể nhập danh sách lớp.');
        }
      };
      input.click();
    });
  }

  refresh();
})();
