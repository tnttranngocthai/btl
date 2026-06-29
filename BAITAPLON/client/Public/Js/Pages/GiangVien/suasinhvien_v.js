(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'suasinhvien_v') {
    return;
  }

  const form = document.getElementById('teacher-edit-student-form');
  if (!form) return;

  const classSelect = document.getElementById('teacher-edit-student-class');
  const statusSelect = document.getElementById('teacher-edit-student-status');

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderClassOptions(rows, selectedClassId) {
    const seen = {};
    const html = ['<option value="">-- Chọn lớp học phần --</option>'];
    (rows || []).forEach(function (row) {
      const offeringId = row.offering_id || '';
      if (!offeringId || seen[offeringId]) return;
      seen[offeringId] = true;
      const classId = row.lop_hoc || row.class_id || '';
      const label = [row.course_id || '', row.course_name || '', classId, row.term_id || ''].filter(Boolean).join(' • ');
      html.push('<option value="' + escapeHtml(offeringId) + '" data-class-id="' + escapeHtml(classId) + '">' + escapeHtml(label || offeringId) + '</option>');
    });
    classSelect.innerHTML = html.join('');
    const currentOfferingId = form.getAttribute('data-offering-id') || '';
    classSelect.value = currentOfferingId || '';
    if (!classSelect.value && selectedClassId) {
      const matched = Array.prototype.find.call(classSelect.options, function (option) {
        return option.getAttribute('data-class-id') === selectedClassId;
      });
      if (matched) classSelect.value = matched.value;
    }
  }

  (function init() {
    const studentId = form.getAttribute('data-student-id') || '';
    const offeringId = form.getAttribute('data-offering-id') || '';
    window.UTTRest.api('/teachers/offerings/' + encodeURIComponent(offeringId) + '/students/' + encodeURIComponent(studentId) + '/enrollment')
      .then(function (res) {
        const data = res.data || {};
        const student = data.student || {};
        const display = form.querySelector('[name="txtcode"]');
        if (display) display.value = student.student_id || studentId;
        renderClassOptions(data.available_offerings || [], student.class_id || '');
        statusSelect.value = student.status || 'Enrolled';
      })
      .catch(function (error) {
        alert(error.message || 'Không thể tải dữ liệu sinh viên.');
      });
  })();

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    const studentId = form.getAttribute('data-student-id') || '';
    const offeringId = form.getAttribute('data-offering-id') || '';
    const targetOption = classSelect.options[classSelect.selectedIndex] || null;
    const targetClassId = targetOption ? (targetOption.getAttribute('data-class-id') || '') : '';
    const targetOfferingId = classSelect.value.trim();
    const status = statusSelect.value.trim();
    window.UTTRest.api('/teachers/offerings/' + encodeURIComponent(offeringId) + '/students/' + encodeURIComponent(studentId) + '/enrollment', {
      method: 'PATCH',
      body: {
        class_id: targetClassId,
        new_offering_id: targetOfferingId,
        status: status
      }
    }).then(function () {
      alert('Cập nhật thành công.');
      window.location.href = '/BAITAPLON/client/quanlysinhvien';
    }).catch(function (error) {
      alert(error.message);
    });
  });
})();
