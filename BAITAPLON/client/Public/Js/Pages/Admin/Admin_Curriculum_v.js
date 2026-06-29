(function () {
  var form = document.getElementById('admin-curriculum-form');
  if (!form || !window.UTTRest) return;

  var facultySelect = document.getElementById('admin-curriculum-faculty');
  var majorSelect = document.getElementById('admin-curriculum-major');
  var tbody = document.getElementById('admin-curriculum-tbody');
  var emptyBox = document.getElementById('admin-curriculum-empty');
  var tableCard = document.getElementById('admin-curriculum-table-card');

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function renderOptions(select, rows, valueKey, labelKey, placeholder, selectedValue) {
    if (!select) return;
    var html = ['<option value="">' + placeholder + '</option>'];
    (rows || []).forEach(function (row) {
      var value = row[valueKey] || '';
      var label = row[labelKey] || value;
      html.push('<option value="' + value + '" ' + (String(selectedValue) === String(value) ? 'selected' : '') + '>' + escapeHtml(label) + '</option>');
    });
    select.innerHTML = html.join('');
  }

  function renderRows(rows) {
    if (!tbody) return;
    if (!majorSelect.value) {
      tableCard.style.display = 'none';
      emptyBox.style.display = 'block';
      emptyBox.innerHTML = '<p>Vui lòng chọn Khoa và Ngành để quản lý chương trình học.</p>';
      return;
    }

    if (!rows || !rows.length) {
      tableCard.style.display = 'none';
      emptyBox.style.display = 'block';
      emptyBox.innerHTML = '<span class="material-symbols-outlined" style="font-size: 48px; opacity: 0.3; margin-bottom: 1rem;">inbox</span><p>Ngành này chưa có môn học nào được đăng ký trong hệ thống.</p>';
      return;
    }

    tableCard.style.display = 'block';
    emptyBox.style.display = 'none';
    tbody.innerHTML = rows.map(function (row) {
      var year = Number(row.suggested_year || 1);
      var semester = Number(row.suggested_semester || 1);
      return '<tr>' +
        '<td style="font-weight: 800; color: var(--primary); font-family: monospace;">' + escapeHtml(row.course_id) + '</td>' +
        '<td style="font-weight: 700; color: var(--secondary);">' + escapeHtml(row.course_name) + '</td>' +
        '<td style="text-align: center; font-weight: 800;">' + escapeHtml(row.credits) + '</td>' +
        '<td style="text-align:center;"><select class="form-control-sm js-curriculum-year" data-course-id="' + escapeHtml(row.course_id) + '" style="width: 100px; border-radius: 6px;">' +
        [1, 2, 3, 4, 5].map(function (i) { return '<option value="' + i + '" ' + (i === year ? 'selected' : '') + '>Năm ' + i + '</option>'; }).join('') +
        '</select></td>' +
        '<td style="text-align:center;"><select class="form-control-sm js-curriculum-semester" data-course-id="' + escapeHtml(row.course_id) + '" style="width: 100px; border-radius: 6px;">' +
        '<option value="1" ' + (semester === 1 ? 'selected' : '') + '>Kỳ 1</option>' +
        '<option value="2" ' + (semester === 2 ? 'selected' : '') + '>Kỳ 2</option>' +
        '</select></td>' +
        '<td style="text-align:right;"><button type="button" class="btn btn-primary btn-sm js-curriculum-save" data-course-id="' + escapeHtml(row.course_id) + '" style="padding:0 12px; height:32px; border-radius:8px;"><span class="material-symbols-outlined" style="font-size:16px;">save</span></button></td>' +
        '</tr>';
    }).join('');
  }

  async function loadFilters() {
    var currentMajor = majorSelect.value;
    var res = await UTTRest.api('/admins/curriculum/filters' + UTTRest.toQuery({ faculty_id: facultySelect.value }));
    var data = res.data || {};
    renderOptions(facultySelect, data.faculties || [], 'faculty_id', 'faculty_name', '-- Chọn khoa --', facultySelect.value);
    renderOptions(majorSelect, data.majors || [], 'id_nganh', 'ten_nganh', '-- Chọn ngành --', currentMajor);
  }

  async function loadRows() {
    if (!majorSelect.value) {
      renderRows([]);
      return;
    }
    var res = await UTTRest.api('/admins/curriculum' + UTTRest.toQuery({ major_id: majorSelect.value }));
    renderRows(res.data || []);
  }

  async function refresh() {
    try {
      await loadFilters();
      await loadRows();
    } catch (error) {
      alert(error.message || 'Không thể tải chương trình đào tạo.');
    }
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    refresh();
  });

  facultySelect.addEventListener('change', function () {
    majorSelect.value = '';
    refresh();
  });

  majorSelect.addEventListener('change', refresh);

  document.addEventListener('click', async function (event) {
    var button = event.target.closest('.js-curriculum-save');
    if (!button) return;
    var courseId = button.getAttribute('data-course-id');
    var row = button.closest('tr');
    var yearSelect = row ? row.querySelector('.js-curriculum-year') : null;
    var semesterSelect = row ? row.querySelector('.js-curriculum-semester') : null;
    try {
      await UTTRest.api('/admins/curriculum/courses/' + encodeURIComponent(courseId), {
        method: 'PATCH',
        body: {
          suggested_year: yearSelect ? yearSelect.value : 1,
          suggested_semester: semesterSelect ? semesterSelect.value : 1
        }
      });
    } catch (error) {
      alert(error.message || 'Không thể cập nhật chương trình đào tạo.');
    }
  });

  refresh();
})();
