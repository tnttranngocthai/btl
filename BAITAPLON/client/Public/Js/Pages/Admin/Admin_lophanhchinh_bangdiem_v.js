(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_lophanhchinh_bangdiem_v') return;

  const page = document.getElementById('admin-offering-grades-page');
  const tbody = document.getElementById('admin-offering-grades-tbody');
  const offeringLabel = document.getElementById('admin-offering-grades-offering');
  if (!page || !tbody) return;
  const offeringId = page.getAttribute('data-offering-id') || '';

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderRows(rows) {
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:5rem 1rem; color:var(--text-muted); font-size: 0.8rem;">Lớp học phần này chưa có dữ liệu điểm.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (row) {
      const letter = row.letter_grade || '-';
      const badgeClass = letter === 'F' ? 'fail' : 'pass';
      return '<tr>' +
        '<td style="text-align: center; font-family: monospace; font-weight: 800; color: var(--primary); font-size: 0.8rem;">' + escapeHtml(row.user_id || '') + '</td>' +
        '<td><strong style="color: var(--secondary); font-size: 0.82rem;">' + escapeHtml(row.name || '') + '</strong></td>' +
        '<td style="text-align: center; font-weight: 700; color: var(--text-muted);">' + escapeHtml(row.attendance_score || '-') + '</td>' +
        '<td style="text-align: center; font-weight: 700; color: var(--text-muted);">' + escapeHtml(row.midterm_score || '-') + '</td>' +
        '<td style="text-align: center; font-weight: 700; color: var(--text-muted);">' + escapeHtml(row.final_score || '-') + '</td>' +
        '<td style="text-align: center;"><span style="font-weight: 950; color: var(--primary); font-size: 0.95rem;">' + escapeHtml(row.total10 || '-') + '</span></td>' +
        '<td style="text-align: center;">' + (letter === '-' ? '-' : '<span class="grade-badge-mini ' + badgeClass + '">' + escapeHtml(letter) + '</span>') + '</td>' +
      '</tr>';
    }).join('');
  }

  UTTRest.api('/admins/offerings/' + encodeURIComponent(offeringId) + '/grades')
    .then(function (res) {
      if (offeringLabel) offeringLabel.textContent = offeringId || '--';
      renderRows(res.data || []);
    })
    .catch(function (error) {
      console.error(error);
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:5rem 1rem; color:#ef4444; font-size: 0.8rem;">' + escapeHtml(error.message || 'Không thể tải bảng điểm.') + '</td></tr>';
    });
})();
