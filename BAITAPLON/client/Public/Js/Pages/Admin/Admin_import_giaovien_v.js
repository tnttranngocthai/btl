(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_import_giaovien_v') return;

  const form = document.getElementById('admin-teacher-import-form');
  if (!form) return;

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) return;
    const fd = new FormData(form);
    try {
      const res = await UTTRest.api('/admins/teachers/import', { method: 'POST', body: fd });
      const stats = res.data || {};
      alert((res.message || 'Đã nhập giảng viên.') + '\nInserted: ' + (stats.inserted || 0) + '\nSkipped: ' + (stats.skipped || 0));
      window.location.href = '/BAITAPLON/client/Admin_Giaovien';
    } catch (error) {
      alert(error.message || 'Không thể nhập giảng viên.');
    }
  });
})();
