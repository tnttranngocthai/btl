(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'Admin_Dashboard_v') return;

  var statFaculties = document.getElementById('admin-dashboard-stat-faculties');
  var statMajors = document.getElementById('admin-dashboard-stat-majors');
  var statStudents = document.getElementById('admin-dashboard-stat-students');
  var statLecturers = document.getElementById('admin-dashboard-stat-lecturers');
  var notifToday = document.getElementById('admin-dashboard-notif-today');
  var notifCount = document.getElementById('admin-dashboard-notification-count');
  var notifList = document.getElementById('admin-dashboard-notifications');
  var form = document.getElementById('admin-dashboard-notification-form');
  var chartCanvas = document.getElementById('studentChart');
  var feedback = document.getElementById('admin-dashboard-feedback');
  var feedbackText = feedback ? feedback.querySelector('[data-feedback-text]') : null;
  var chart = null;

  function setFeedback(message, success) {
    if (!feedback || !feedbackText) {
      if (message) window.alert(message);
      return;
    }
    feedback.style.display = message ? 'block' : 'none';
    feedbackText.textContent = message || '';
    if (success) {
      feedback.style.background = '#ecfdf5';
      feedback.style.borderLeftColor = '#10b981';
      feedbackText.style.color = '#047857';
    } else {
      feedback.style.background = '#fef2f2';
      feedback.style.borderLeftColor = '#ef4444';
      feedbackText.style.color = '#b91c1c';
    }
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function renderNotifications(rows) {
    rows = rows || [];
    if (notifCount) notifCount.textContent = rows.length + ' MỚI';
    if (!notifList) return;
    if (!rows.length) {
      notifList.innerHTML = '<p style="margin: 0; font-size: 0.72rem; color: #94a3b8; font-weight: 700;">Chưa có thông báo nào được gửi.</p>';
      return;
    }
    notifList.innerHTML = rows.map(function (notice) {
      var totalStudents = Number(notice.total_students || 0);
      var readStudents = Number(notice.read_students || 0);
      var progress = totalStudents > 0 ? Math.round((readStudents / totalStudents) * 100) : 0;
      var message = String(notice.message || '');
      if (message.length > 80) message = message.slice(0, 80) + '...';
      return '<div style="display: flex; gap: 12px; align-items: flex-start;">' +
        '<div style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary); margin-top: 6px; flex-shrink: 0;"></div>' +
        '<div style="width: 100%;">' +
        '<p style="margin: 0; font-size: 0.75rem; font-weight: 850; color: var(--secondary);">' + escapeHtml(notice.title || '') + '</p>' +
        '<p style="margin: 2px 0 0; font-size: 0.65rem; color: var(--text-muted); font-weight: 600;">' + escapeHtml(message) + '</p>' +
        '<p style="margin: 4px 0 0; font-size: 0.62rem; color: #64748b; font-weight: 700;">Đã đọc: ' + readStudents + '/' + totalStudents + ' (' + progress + '%)</p>' +
        '</div></div>';
    }).join('');
  }

  function renderChart(rows) {
    if (!chartCanvas || typeof Chart === 'undefined') return;
    var labels = (rows || []).map(function (row) { return row.tenkhoa || row.faculty_name || row.faculty_id || '--'; });
    var totals = (rows || []).map(function (row) { return Number(row.total || 0); });
    var ctx = chartCanvas.getContext('2d');
    var gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, '#3EB489');
    gradient.addColorStop(1, 'rgba(62, 180, 137, 0.05)');
    if (chart) chart.destroy();
    chart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'Sinh viên',
          data: totals,
          backgroundColor: gradient,
          borderRadius: 8,
          barThickness: 25,
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: 'rgba(15, 23, 42, 0.9)',
            padding: 12,
            cornerRadius: 10,
            titleFont: { family: 'Lexend', size: 12, weight: 'bold' },
            bodyFont: { family: 'Lexend', size: 11 },
            displayColors: false
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: { color: 'rgba(0,0,0,0.03)', drawBorder: false },
            ticks: { font: { family: 'Lexend', size: 10, weight: 600 }, color: '#94a3b8' }
          },
          x: {
            grid: { display: false },
            ticks: { font: { family: 'Lexend', size: 10, weight: 800 }, color: '#475569' }
          }
        }
      }
    });
  }

  async function loadDashboard() {
    var res = await UTTRest.api('/admins/dashboard');
    var data = res.data || {};
    var stats = data.stats || {};
    if (statFaculties) statFaculties.textContent = stats.faculties || 0;
    if (statMajors) statMajors.textContent = stats.majors || 0;
    if (statStudents) statStudents.textContent = Number(stats.students || 0).toLocaleString('vi-VN');
    if (statLecturers) statLecturers.textContent = stats.lecturers || 0;
    if (notifToday) notifToday.textContent = 'Hôm nay bạn đã phát ' + Number(data.notifications_today || 0) + ' thông báo đến sinh viên.';
    renderNotifications(data.notifications || []);
    renderChart(data.chart_data || []);
  }

  if (form) {
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      var fd = new FormData(form);
      try {
        await UTTRest.api('/notifications/send', {
          method: 'POST',
          body: {
            title: fd.get('title') || '',
            message: fd.get('message') || '',
            target_role: 'student'
          }
        });
        form.reset();
        setFeedback('Gửi thông báo thành công.', true);
        await loadDashboard();
      } catch (error) {
        setFeedback(error.message || 'Không thể gửi thông báo.', false);
      }
    });
  }

  loadDashboard().catch(function (error) {
    console.error(error);
    setFeedback(error.message || 'Không thể tải dashboard admin.', false);
  });
})();
