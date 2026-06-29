(function () {
  var root = document.getElementById('student-grade-detail-page');
  if (!root || !window.UTTRest) return;

  var courseId = root.getAttribute('data-course-id') || '';
  var content = document.getElementById('student-grade-detail-content');
  if (!courseId || !content) return;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function num(value) {
    var parsed = Number(value || 0);
    return Number.isFinite(parsed) ? parsed.toFixed(1) : '0.0';
  }

  function percent(value) {
    var parsed = Number(value || 0);
    if (!Number.isFinite(parsed)) parsed = 0;
    if (parsed < 0) parsed = 0;
    if (parsed > 10) parsed = 10;
    return parsed * 10;
  }

  function render(detail) {
    content.innerHTML = '<div class="card" style="padding: 2rem; border-radius: 20px;">' +
      '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--border);">' +
        '<div style="display: flex; align-items: center; gap: 15px;">' +
          '<div style="width: 54px; height: 54px; border-radius: 14px; background: #f8fafc; display: flex; align-items: center; justify-content: center; color: var(--primary);"><span class="material-symbols-outlined" style="font-size: 32px;">menu_book</span></div>' +
          '<div><h3 style="margin: 0; font-size: 1.25rem; color: var(--secondary); font-weight: 950;">' + escapeHtml(detail.course_name || '') + '</h3>' +
          '<span style="font-size: 0.8rem; color: var(--text-muted); font-weight: 700; font-family: monospace;">MÃ HP: ' + escapeHtml(detail.course_id || courseId) + '</span></div>' +
        '</div>' +
        '<div style="text-align: right;"><span style="font-size: 0.7rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">Học kỳ hiện tại</span><span style="font-size: 0.9rem; font-weight: 950; color: var(--secondary);">' + escapeHtml(detail.term_id || '--') + '</span></div>' +
      '</div>' +
      '<div class="grid col-4 gap-1" style="margin-bottom: 2rem;">' +
        '<div class="stat-card-mini" style="background: #f8fafc; border: 1px solid #e2e8f0; height: auto; padding: 1.2rem;">' +
          '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;"><span style="font-size: 0.75rem; font-weight: 850; color: var(--text-muted);">CHUYÊN CẦN (10%)</span><span class="material-symbols-outlined" style="font-size: 18px; color: #3498db;">check_circle</span></div>' +
          '<h4 style="margin: 0; font-size: 1.8rem; font-weight: 950; color: var(--secondary);">' + num(detail.attendance_score) + '</h4>' +
          '<div style="height: 4px; background: #e2e8f0; border-radius: 10px; margin-top: 10px;"><div style="width:' + percent(detail.attendance_score) + '%; height:100%; background:#3498db; border-radius:10px;"></div></div>' +
        '</div>' +
        '<div class="stat-card-mini" style="background: #f8fafc; border: 1px solid #e2e8f0; height: auto; padding: 1.2rem;">' +
          '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;"><span style="font-size: 0.75rem; font-weight: 850; color: var(--text-muted);">GIỮA KỲ (30%)</span><span class="material-symbols-outlined" style="font-size: 18px; color: #f39c12;">edit_square</span></div>' +
          '<h4 style="margin: 0; font-size: 1.8rem; font-weight: 950; color: var(--secondary);">' + num(detail.midterm_score) + '</h4>' +
          '<div style="height: 4px; background: #e2e8f0; border-radius: 10px; margin-top: 10px;"><div style="width:' + percent(detail.midterm_score) + '%; height:100%; background:#f39c12; border-radius:10px;"></div></div>' +
        '</div>' +
        '<div class="stat-card-mini" style="background: #f8fafc; border: 1px solid #e2e8f0; height: auto; padding: 1.2rem;">' +
          '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;"><span style="font-size: 0.75rem; font-weight: 850; color: var(--text-muted);">CUỐI KỲ (60%)</span><span class="material-symbols-outlined" style="font-size: 18px; color: #e74c3c;">auto_graph</span></div>' +
          '<h4 style="margin: 0; font-size: 1.8rem; font-weight: 950; color: var(--secondary);">' + num(detail.final_score) + '</h4>' +
          '<div style="height: 4px; background: #e2e8f0; border-radius: 10px; margin-top: 10px;"><div style="width:' + percent(detail.final_score) + '%; height:100%; background:#e74c3c; border-radius:10px;"></div></div>' +
        '</div>' +
        '<div class="stat-card-mini" style="background: var(--primary); border: none; height: auto; padding: 1.2rem; color: white;">' +
          '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;"><span style="font-size: 0.75rem; font-weight: 850; color: rgba(255,255,255,0.6);">ĐIỂM TỔNG KẾT</span><span style="font-size: 1.2rem; font-weight: 950; color: var(--primary); background: rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 8px;">' + escapeHtml(detail.letter_grade || '--') + '</span></div>' +
          '<h4 style="margin: 0; font-size: 2.2rem; font-weight: 950; color: white;">' + num(detail.total10) + '</h4>' +
          '<p style="margin: 5px 0 0; font-size: 0.7rem; font-weight: 700; color: rgba(255,255,255,0.5);">THANG ĐIỂM 10.00</p>' +
        '</div>' +
      '</div>' +
      '<div style="display: flex; justify-content: flex-end; gap: 12px; padding-top: 1rem; border-top: 1px dashed var(--border);">' +
        '<button type="button" onclick="window.history.back()" class="btn btn-outline" style="width: 100%; height: 48px; border-radius: 12px; font-weight: 900;">QUAY LẠI TRANG TRA CỨU</button>' +
      '</div>' +
    '</div>';
  }

  UTTRest.api('/students/me/grades/' + encodeURIComponent(courseId))
    .then(function (res) {
      var rows = res.data || [];
      if (!rows.length) return;
      render(rows[0]);
    })
    .catch(function (error) {
      console.error(error);
    });
})();
