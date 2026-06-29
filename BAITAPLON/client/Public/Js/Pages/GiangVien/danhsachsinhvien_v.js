(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'danhsachsinhvien_v') {
    return;
  }

  const form = document.getElementById('teacher-roster-form');
  const offeringInput = document.getElementById('teacher-roster-offering');
  const keywordInput = document.getElementById('teacher-roster-keyword');
  const exportBtn = document.getElementById('teacher-roster-export');
  const tbody = document.getElementById('teacher-roster-tbody');

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderMessage(message) {
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 3rem 1rem; color: #64748b; font-weight: 750;">' + escapeHtml(message) + '</td></tr>';
  }

  async function loadRoster() {
    const offeringId = offeringInput ? offeringInput.value.trim() : '';
    if (!offeringId) {
      renderMessage('Không xác định được lớp học phần cần xem.');
      return;
    }
    const keyword = keywordInput ? keywordInput.value.trim() : '';
    renderMessage('Đang tải danh sách sinh viên...');
    const res = await window.UTTRest.api('/teachers/offerings/' + encodeURIComponent(offeringId) + '/roster' + window.UTTRest.toQuery({ keyword: keyword }));
    const students = (res.data && res.data.students) || [];
    if (!students.length) {
      renderMessage('Không tìm thấy sinh viên nào trong lớp này.');
      return;
    }
    tbody.innerHTML = students.map(function (sv, index) {
      return '' +
        '<tr>' +
          '<td style="text-align: center; color: var(--text-muted); font-size: 0.75rem;">' + escapeHtml(String(index + 1).padStart(2, '0')) + '</td>' +
          '<td><span style="font-family: monospace; font-weight: 700; color: var(--secondary); background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">' + escapeHtml(sv.ma_sv || '') + '</span></td>' +
          '<td><span style="font-weight: 850; color: var(--secondary); font-size: 0.85rem;">' + escapeHtml(sv.ten_sv || sv.ho_ten || '') + '</span></td>' +
          '<td><span style="font-size: 0.8rem; color: var(--secondary);">' + escapeHtml(sv.ngay_sinh || '--') + '</span></td>' +
          '<td style="text-align: center;"><span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted);">' + escapeHtml(sv.gioi_tinh || '--') + '</span></td>' +
          '<td style="font-size: 0.75rem; color: var(--text-muted);">' + escapeHtml(sv.email || '--') + '</td>' +
          '<td style="text-align: center;"><span style="font-size: 0.65rem; font-weight: 900; background: #def7ec; color: #03543f; padding: 4px 10px; border-radius: 6px; text-transform: uppercase;">' + escapeHtml(sv.trang_thai || '--') + '</span></td>' +
        '</tr>';
    }).join('');
  }

  if (form) {
    form.addEventListener('submit', function (event) {
      if (event.submitter === exportBtn) {
        event.preventDefault();
        window.UTTRest.download('/teachers/offerings/' + encodeURIComponent(offeringInput.value.trim()) + '/roster/export', 'teacher_roster.csv').catch(function (error) {
          alert(error.message);
        });
        return;
      }
      event.preventDefault();
      loadRoster().catch(function (error) {
        renderMessage(error.message || 'Không thể tải danh sách sinh viên.');
      });
    });
  }

  loadRoster().catch(function (error) {
    console.error(error);
    renderMessage(error.message || 'Không thể tải danh sách sinh viên.');
  });
})();
