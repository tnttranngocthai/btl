(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_lophanhchinh_chitiet_v') return;

  const page = document.getElementById('admin-class-detail-page');
  const homeroomForm = document.getElementById('admin-class-homeroom-form');
  const homeroomSelect = document.getElementById('admin-class-homeroom-teacher');
  const homeroomName = document.getElementById('admin-class-homeroom-name');
  const homeroomCode = document.getElementById('admin-class-homeroom-code');
  const classTitle = document.getElementById('admin-class-title');
  const classCode = document.getElementById('admin-class-code');
  const classFacultyChip = document.getElementById('admin-class-faculty-chip');
  const classMajorChip = document.getElementById('admin-class-major-chip');
  const termSelect = document.getElementById('admin-class-term-filter');
  const tbody = document.getElementById('admin-class-offerings-tbody');
  if (!page || !homeroomForm || !homeroomSelect || !termSelect || !tbody) return;

  const classId = page.dataset.classId || '';

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderHomeroom(row) {
    if (!row || !row.name) {
      homeroomName.textContent = 'Chưa phân công';
      homeroomCode.textContent = 'Sau khi phân công, giáo viên chủ nhiệm sẽ nhập điểm rèn luyện cho lớp này.';
      return;
    }
    homeroomName.textContent = row.name;
    homeroomCode.textContent = row.teacher_code ? ('Mã GV: ' + row.teacher_code) : '--';
  }

  function renderClassMeta(row) {
    if (!row) return;
    if (classTitle) classTitle.textContent = row.class_name || '--';
    if (classCode) classCode.textContent = '#' + (row.class_id || classId || '--');
    if (classFacultyChip) classFacultyChip.innerHTML = '<span class="material-symbols-outlined">account_balance</span>' + escapeHtml(row.faculty_name || '--');
    if (classMajorChip) classMajorChip.innerHTML = '<span class="material-symbols-outlined">auto_stories</span>' + escapeHtml(row.ten_nganh || '--');
  }

  function renderOptions(options, selectedId) {
    const html = ['<option value="">-- Chọn giáo viên chủ nhiệm --</option>'];
    (options || []).forEach(function (teacher) {
      html.push('<option value="' + escapeHtml(teacher.user_id || '') + '">' + escapeHtml((teacher.name || teacher.user_id) + ' (' + (teacher.teacher_code || '--') + ')') + '</option>');
    });
    homeroomSelect.innerHTML = html.join('');
    if (selectedId) homeroomSelect.value = selectedId;
  }

  function renderTerms(terms) {
    const current = termSelect.value;
    const html = ['<option value="">-- Tất cả học kỳ --</option>'];
    (terms || []).forEach(function (term) {
      html.push('<option value="' + escapeHtml(term.term_id || '') + '">' + escapeHtml(term.ky_nam || term.term_id || '--') + '</option>');
    });
    termSelect.innerHTML = html.join('');
    if (current) termSelect.value = current;
  }

  function renderOfferings(rows) {
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:5rem 2rem;"><span class="material-symbols-outlined" style="font-size:2.5rem; opacity:0.2; display:block; margin-bottom:0.5rem;">event_busy</span><p style="margin:0; color:var(--text-muted); font-size:0.8rem; font-weight:600;">Lớp hành chính này chưa có học phần.</p></td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (row) {
      return '<tr>' +
        '<td style="text-align:center;"><span style="font-weight:850; color:var(--secondary); background:#f1f5f9; padding:4px 10px; border-radius:6px; font-size:0.75rem;">' + escapeHtml(row.ky_nam || row.term_id || '--') + '</span></td>' +
        '<td><div style="display:flex; flex-direction:column;"><strong style="color:var(--secondary); font-size:0.85rem; font-weight:800;">' + escapeHtml(row.course_name) + '</strong><span style="font-size:0.7rem; color:var(--primary); font-weight:800; font-family:monospace; margin-top:2px;">CODE: ' + escapeHtml(row.offering_id) + '</span></div></td>' +
        '<td>' + (row.giang_vien ? '<div style="display:flex; align-items:center; gap:8px;"><div style="width:32px; height:32px; border-radius:8px; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; border:1.5px solid rgba(62, 180, 137, 0.1);"><span class="material-symbols-outlined" style="font-size:16px;">person_book</span></div><span style="color:var(--secondary); font-weight:850; font-size:0.8rem;">' + escapeHtml(row.giang_vien) + '</span></div>' : '<span style="color:#94a3b8; font-size:0.7rem; font-weight:850;">CHƯA PHÂN CÔNG</span>') + '</td>' +
        '<td style="text-align:center;"><div style="display:flex; align-items:center; justify-content:center; gap:4px; font-family:monospace;"><span style="color:var(--primary); font-size:0.9rem; font-weight:950;">' + escapeHtml(row.si_so_mon) + '</span><span style="color:#cbd5e1; font-weight:300;">/</span><span style="color:var(--text-muted); font-weight:700; font-size:0.8rem;">' + escapeHtml(row.si_so_hc) + '</span></div></td>' +
        '<td style="text-align:right;"><a href="/BAITAPLON/client/Admin_Lop/DiemChiTiet/' + encodeURIComponent(row.offering_id || '') + '" class="btn btn-outline btn-sm" style="border-radius:8px; font-size:0.7rem;"><span class="material-symbols-outlined" style="font-size:16px;">analytics</span>BẢNG ĐIỂM</a></td>' +
      '</tr>';
    }).join('');
  }

  async function loadDetail() {
    const res = await UTTRest.api('/admins/classes/' + encodeURIComponent(classId));
    const data = res.data || {};
    renderClassMeta(data.class || data);
    renderHomeroom(data.homeroom_teacher || {});
    renderOptions(data.homeroom_teacher_options || [], (data.homeroom_teacher || {}).homeroom_teacher_id || '');
    renderTerms(data.terms || []);
  }

  async function loadOfferings() {
    const res = await UTTRest.api('/admins/classes/' + encodeURIComponent(classId) + '/offerings' + UTTRest.toQuery({ term_id: termSelect.value }));
    renderOfferings(res.data || []);
  }

  homeroomForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    try {
      const res = await UTTRest.api('/admins/classes/' + encodeURIComponent(classId) + '/homeroom-teacher', {
        method: 'POST',
        body: { teacher_id: homeroomSelect.value }
      });
      renderHomeroom(res.data || {});
      alert(res.message || 'Đã phân công giáo viên chủ nhiệm.');
    } catch (error) {
      alert(error.message || 'Không thể phân công giáo viên chủ nhiệm.');
    }
  });

  termSelect.onchange = function () {
    loadOfferings().catch(function (error) {
      alert(error.message || 'Không thể tải danh sách học phần.');
    });
  };

  loadDetail().then(loadOfferings).catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải chi tiết lớp hành chính.');
  });
})();
