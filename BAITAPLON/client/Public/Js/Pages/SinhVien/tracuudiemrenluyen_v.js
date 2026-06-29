(function () {
  if (!window.UTTRest || window.__UTT_CONTEXT__.page !== 'tracuudiemrenluyen_v') return;

  const form = document.getElementById('student-training-filter-form');
  const termSelect = document.getElementById('student-training-term');
  const totalScore = document.getElementById('student-training-total-score');
  const rankNode = document.getElementById('student-training-rank');
  if (!form || !termSelect || !totalScore || !rankNode) return;

  function rankLabel(score) {
    if (score >= 90) return 'XUẤT SẮC';
    if (score >= 80) return 'TỐT';
    if (score >= 65) return 'KHÁ';
    if (score >= 50) return 'TRUNG BÌNH';
    return 'KÉM';
  }

  function num(value) {
    const parsed = Number(value || 0);
    return Number.isFinite(parsed) ? parsed : 0;
  }

  async function hydrateFilters() {
    const res = await UTTRest.api('/students/me/training-scores/filters');
    const data = res.data || {};
    const terms = data.terms || [];
    const selected = termSelect.value || data.selected_term_id || '';
    const html = ['<option value="">-- Lựa chọn thời điểm đánh giá --</option>'];
    terms.forEach(function (term) {
      let label = String(term.term || '').trim();
      if (term.school_year_label || term.year) label += ' - Nien khoa ' + String(term.school_year_label || term.year);
      html.push('<option value="' + String(term.term_id || '') + '">' + label + '</option>');
    });
    termSelect.innerHTML = html.join('');
    if (selected) termSelect.value = selected;
  }

  async function loadScores() {
    const res = await UTTRest.api('/students/me/training-scores' + UTTRest.toQuery({ term_id: termSelect.value }));
    const row = (res.data || [])[0] || {};
    document.querySelectorAll('[data-training-key]').forEach(function (node) {
      const key = node.getAttribute('data-training-key');
      const maxNode = node.querySelector('.training-score-value')?.parentElement?.querySelector('span:last-child');
      const maxMatch = maxNode ? String(maxNode.textContent || '').match(/\/(\s*)(\d+)/) : null;
      const maxScore = maxMatch ? Number(maxMatch[2]) : 20;
      const value = num(row[key]);
      const scoreNode = node.querySelector('.training-score-value');
      const barNode = node.querySelector('.training-score-bar');
      if (scoreNode) scoreNode.textContent = String(value);
      if (barNode) barNode.style.width = Math.min(100, (value / Math.max(1, maxScore)) * 100) + '%';
    });
    const total = num(row.total_score);
    totalScore.textContent = String(total);
    rankNode.textContent = String(row.rank || rankLabel(total)).toUpperCase();
  }

  async function reloadScoresWithGuard() {
    if (!termSelect.value) return;
    try {
      await loadScores();
    } catch (error) {
      alert(error.message || 'Không thể tải điểm rèn luyện.');
    }
  }

  termSelect.addEventListener('change', function () {
    reloadScoresWithGuard();
  });

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    const submitter = event.submitter;
    try {
      if (submitter && submitter.name === 'btnXuatexcel') {
        await UTTRest.download('/students/me/training-scores/export' + UTTRest.toQuery({ term_id: termSelect.value }), 'diem_ren_luyen.csv');
        return;
      }
      await loadScores();
    } catch (error) {
      alert(error.message || 'Không thể tải điểm rèn luyện.');
    }
  });

  hydrateFilters().then(loadScores).catch(function (error) {
    console.error(error);
    alert(error.message || 'Không thể tải dữ liệu điểm rèn luyện.');
  });
})();
