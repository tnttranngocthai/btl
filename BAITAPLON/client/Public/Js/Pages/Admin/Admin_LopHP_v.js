(function () {
  var root = document.getElementById('admin-course-offering-setup');
  if (!root || !window.UTTRest) return;

  var currentTermId = root.getAttribute('data-current-term') || '';
  var facultySelect = document.getElementById('cbKhoa');
  var majorSelect = document.getElementById('cbNganh');
  var classSelect = document.getElementById('cbLop');
  var termSelect = document.getElementById('cbKy');
  var courseSelect = document.getElementById('cbMon');
  var teacherSelect = document.getElementById('cbGV');
  var examModeSelect = document.getElementById('cbExamMode');
  var addButton = document.getElementById('admin-course-offering-add');
  var saveButton = document.getElementById('btnLuu');
  var tbody = document.getElementById('tblTam') ? document.getElementById('tblTam').querySelector('tbody') : null;
  var totalNode = document.getElementById('lblTong');
  var warnNode = document.getElementById('credit-warn');
  var cart = [];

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

  function buildCourseOptions(payload) {
    var dsMon = payload.dsMon || [];
    var studyYear = parseInt((payload.lopInfo && payload.lopInfo.current_study_year) || '1', 10);
    if (studyYear < 1) studyYear = 1;

    var suggestions = [];
    var others = [];
    dsMon.forEach(function (row) {
      if (parseInt(row.suggested_year || '0', 10) === studyYear) suggestions.push(row);
      else others.push(row);
    });

    var html = ['<option value="">-- Chọn Môn --</option>'];
    if (suggestions.length) {
      html.push('<optgroup label="GỢI Ý CHO NĂM ' + studyYear + '">');
      suggestions.forEach(function (row) {
        html.push(
          '<option value="' + escapeHtml(row.course_id) + '" data-tin="' + escapeHtml(row.credits || 0) + '" style="font-weight:900; color:var(--primary);">' +
          '⭐️ [N' + escapeHtml(row.suggested_year || '') + '-K' + escapeHtml(row.suggested_semester || '') + '] ' +
          escapeHtml(row.course_name || row.course_id) + ' (' + escapeHtml(row.credits || 0) + ' tín)</option>'
        );
      });
      html.push('</optgroup>');
    }
    if (others.length) {
      html.push('<optgroup label="TẤT CẢ MÔN KHÁC">');
      others.forEach(function (row) {
        html.push(
          '<option value="' + escapeHtml(row.course_id) + '" data-tin="' + escapeHtml(row.credits || 0) + '">' +
          '[N' + escapeHtml(row.suggested_year || '') + '-K' + escapeHtml(row.suggested_semester || '') + '] ' +
          escapeHtml(row.course_name || row.course_id) + ' (' + escapeHtml(row.credits || 0) + ' tín)</option>'
        );
      });
      html.push('</optgroup>');
    }
    courseSelect.innerHTML = html.join('');
  }

  function renderCart() {
    var total = 0;
    if (!tbody) return;
    if (!cart.length) {
      tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 2rem; color: #94a3b8; font-size: 0.8rem;">Chưa có học phần.</td></tr>';
    } else {
      tbody.innerHTML = cart.map(function (item, index) {
        total += Number(item.tin || 0);
        return '<tr>' +
          '<td style="font-weight:700; color: var(--secondary); font-size:0.8rem;">' + escapeHtml(item.tenL) + '</td>' +
          '<td><span style="font-weight:800; font-size:0.8rem;">' + escapeHtml(item.tenM) + '</span></td>' +
          '<td style="text-align:center;"><span class="mini-badge" style="background:' + (item.exam_mode === 'computer_exam' ? '#fff7ed' : '#eff6ff') + '; color:' + (item.exam_mode === 'computer_exam' ? '#c2410c' : '#1d4ed8') + '; border:1px solid ' + (item.exam_mode === 'computer_exam' ? '#fdba74' : '#bfdbfe') + ';">' + escapeHtml(item.exam_mode === 'computer_exam' ? 'Thi trên máy' : 'Môn thường') + '</span></td>' +
          '<td style="text-align:center;"><span class="credit-badge">' + escapeHtml(item.tin) + ' tín</span></td>' +
          '<td style="text-align:center;"><button type="button" class="btn-remove" data-index="' + index + '"><span class="material-symbols-outlined" style="font-size: 18px;">delete</span></button></td>' +
          '</tr>';
      }).join('');
    }

    totalNode.textContent = String(total);
    var isValid = total >= 10 && total <= 17;
    saveButton.disabled = !isValid;
    warnNode.textContent = isValid ? 'TÍN CHỈ HỢP LỆ' : 'YÊU CẦU 10 - 17 TÍN CHỈ';
    warnNode.style.color = isValid ? '#059669' : '#ef4444';
  }

  async function loadFaculties() {
    var res = await UTTRest.api('/admins/course-offerings/faculties');
    renderOptions(facultySelect, res.data || [], 'faculty_id', 'faculty_name', '-- Chọn Khoa --', facultySelect.value);
  }

  async function loadMajors() {
    renderOptions(majorSelect, [], 'id_nganh', 'ten_nganh', '-- Chọn Ngành --', '');
    renderOptions(classSelect, [], 'class_id', 'class_name', '-- Chọn Lớp --', '');
    renderOptions(termSelect, [], 'term_id', 'ten_ky', '-- Chọn Kỳ --', '');
    courseSelect.innerHTML = '<option value="">-- Chọn Môn --</option>';
    if (!facultySelect.value) {
      renderOptions(teacherSelect, [], 'user_id', 'name', '-- Chọn Giảng viên --', '');
      return;
    }
    var majorRes = await UTTRest.api('/admins/course-offerings/majors' + UTTRest.toQuery({ faculty_id: facultySelect.value }));
    renderOptions(majorSelect, majorRes.data || [], 'id_nganh', 'ten_nganh', '-- Chọn Ngành --', majorSelect.value);
    var teacherRes = await UTTRest.api('/admins/course-offerings/teachers' + UTTRest.toQuery({ faculty_id: facultySelect.value }));
    renderOptions(teacherSelect, teacherRes.data || [], 'user_id', 'name', '-- Chọn Giảng viên --', teacherSelect.value);
  }

  async function loadClasses() {
    cart = [];
    renderCart();
    renderOptions(classSelect, [], 'class_id', 'class_name', '-- Chọn Lớp --', '');
    renderOptions(termSelect, [], 'term_id', 'ten_ky', '-- Chọn Kỳ --', '');
    courseSelect.innerHTML = '<option value="">-- Chọn Môn --</option>';
    if (!majorSelect.value) return;
    var res = await UTTRest.api('/admins/course-offerings/classes' + UTTRest.toQuery({ major_id: majorSelect.value }));
    renderOptions(classSelect, res.data || [], 'class_id', 'class_name', '-- Chọn Lớp --', classSelect.value);
  }

  async function loadSetup() {
    cart = [];
    renderCart();
    renderOptions(termSelect, [], 'term_id', 'ten_ky', '-- Chọn Kỳ --', '');
    courseSelect.innerHTML = '<option value="">-- Chọn Môn --</option>';
    if (!classSelect.value || !majorSelect.value) return;
    var res = await UTTRest.api('/admins/course-offerings/setup' + UTTRest.toQuery({
      class_id: classSelect.value,
      major_id: majorSelect.value
    }));
    var payload = res.data || {};
    if (!currentTermId && payload.dsKy && payload.dsKy.length) {
      currentTermId = payload.dsKy[0].term_id || '';
    }
    renderOptions(termSelect, payload.dsKy || [], 'term_id', function (row) {
      return row.ten_ky || row.term_id || '';
    }, '-- Chọn Kỳ --', currentTermId || termSelect.value);
    buildCourseOptions(payload);
  }

  function addToCart() {
    if (!courseSelect.value || !classSelect.value || !teacherSelect.value) {
      alert('Thiếu thông tin.');
      return;
    }
    if (cart.some(function (item) { return item.maM === courseSelect.value && item.maL === classSelect.value; })) {
      alert('Đã tồn tại.');
      return;
    }
    var selectedCourse = courseSelect.options[courseSelect.selectedIndex];
    cart.push({
      maL: classSelect.value,
      tenL: classSelect.options[classSelect.selectedIndex] ? classSelect.options[classSelect.selectedIndex].text : classSelect.value,
      maM: courseSelect.value,
      tenM: selectedCourse ? selectedCourse.text : courseSelect.value,
      maG: teacherSelect.value,
      exam_mode: examModeSelect ? examModeSelect.value : 'standard',
      tin: parseInt(selectedCourse ? selectedCourse.getAttribute('data-tin') : '0', 10) || 0
    });
    renderCart();
  }

  async function saveOfferings() {
    if (!cart.length || !termSelect.value) {
      alert('Thiếu dữ liệu lưu.');
      return;
    }
    if (!confirm('Xác nhận lưu và ghi danh?')) return;
    try {
      await UTTRest.api('/admins/course-offerings/bulk', {
        method: 'POST',
        body: {
          term_id: termSelect.value,
          items: cart
        }
      });
      alert('Thành công!');
      cart = [];
      renderCart();
      await loadSetup();
    } catch (error) {
      alert(error.message || 'Không thể tạo lớp học phần.');
    }
  }

  facultySelect.addEventListener('change', function () {
    majorSelect.value = '';
    classSelect.value = '';
    teacherSelect.value = '';
    loadMajors().catch(function (error) { alert(error.message || 'Không thể tải ngành.'); });
  });
  majorSelect.addEventListener('change', function () {
    classSelect.value = '';
    loadClasses().catch(function (error) { alert(error.message || 'Không thể tải lớp.'); });
  });
  classSelect.addEventListener('change', function () {
    loadSetup().catch(function (error) { alert(error.message || 'Không thể tải cấu hình học phần.'); });
  });
  addButton.addEventListener('click', addToCart);
  saveButton.addEventListener('click', saveOfferings);
  tbody.addEventListener('click', function (event) {
    var button = event.target.closest('.btn-remove');
    if (!button) return;
    var index = parseInt(button.getAttribute('data-index') || '-1', 10);
    if (index >= 0) {
      cart.splice(index, 1);
      renderCart();
    }
  });

  renderCart();
  loadFaculties().catch(function (error) {
    alert(error.message || 'Không thể tải danh sách khoa.');
  });
})();
