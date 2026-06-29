(function () {
  const context = window.__UTT_CONTEXT__ || {};
  const API_BASE = context.apiBase || '/BAITAPLON/server/api/v1';
  const STORAGE_KEY = 'utt_rest_session';
  let tokenPromise = null;


  function endpointPath(path) {
    const raw = String(path || '');
    const parts = raw.split('?');
    const clean = parts.shift().replace(/^\/+|\/+$/g, '');
    const query = new URLSearchParams(parts.join('?') || '');
    const seg = clean ? clean.split('/').map(function (item) { return decodeURIComponent(item); }) : [];

    function set(name, value) {
      if (value !== undefined && value !== null && String(value) !== '') query.set(name, value);
    }
    function build(file, params) {
      Object.keys(params || {}).forEach(function (key) { set(key, params[key]); });
      const qs = query.toString();
      return '/' + file.replace(/^\/+/, '') + (qs ? ('?' + qs) : '');
    }

    if (!seg.length) return build('index.php');

    if (seg[0] === 'auth') {
      if (seg[1] === 'forgot-password') return build('auth/forgot-password/' + (seg[2] || 'state') + '.php');
      return build('auth/' + (seg[1] || 'me') + '.php');
    }
    if (seg[0] === 'settings' && seg[1] === 'me') return build('settings/me.php');
    if (seg[0] === 'terms') return build('terms.php');
    if (seg[0] === 'avatars') return build('avatar.php', { user_id: seg[1] });
    if (seg[0] === 'profile') {
      if (seg[1] === 'avatar') return build('profile/avatar.php');
      if (seg[1] === 'import-preview') return build('profile/import-preview.php');
    }
    if (seg[0] === 'notifications') {
      if (seg[1] === 'me' && seg[2] === 'read-all') return build('notifications/read-all.php');
      if (seg[1] === 'me') return build('notifications/me.php');
      if (seg[1] === 'send') return build('notifications/send.php');
      if (seg[1] && seg[2] === 'read') return build('notifications/item.php', { notification_id: seg[1] });
    }

    if (seg[0] === 'students' && seg[1] === 'me') {
      if (seg[2] === 'dashboard') return build('students/me/dashboard.php');
      if (seg[2] === 'profile') return build('students/me/profile.php');
      if (seg[2] === 'program') return build('students/me/program.php');
      if (seg[2] === 'roadmap') return build('students/me/roadmap.php');
      if (seg[2] === 'reviews') return build('students/me/reviews.php');
      if (seg[2] === 'grades') {
        if (seg[3] === 'filters') return build('students/me/grades.php', { action: 'filters' });
        if (seg[3] === 'export') return build('students/me/grades.php', { action: 'export' });
        return build('students/me/grades.php', { course_id: seg[3] });
      }
      if (seg[2] === 'training-scores') {
        if (seg[3] === 'filters') return build('students/me/training-scores.php', { action: 'filters' });
        if (seg[3] === 'export') return build('students/me/training-scores.php', { action: 'export' });
        return build('students/me/training-scores.php');
      }
    }

    if (seg[0] === 'teachers') {
      if (seg[1] === 'me') {
        if (seg[2] === 'profile') return build('teachers/me/profile.php');
        if (seg[2] === 'offerings') return build('teachers/me/offerings.php');
        if (seg[2] === 'correction-requests') return build('teachers/me/correction-requests.php');
        if (seg[2] === 'department-correction-requests') return build('teachers/me/department-correction-requests.php');
      }
      if (seg[1] === 'computer-exam-approvals') return build('teachers/computer-exam-approvals.php');
      if (seg[1] === 'grade-entry' && seg[2] === 'meta') return build('teachers/grade-entry/meta.php');
      if (seg[1] === 'department-final-entry' && seg[2] === 'meta') return build('teachers/department-final-entry/meta.php');
      if (seg[1] === 'dashboard') return build('teachers/dashboard.php');
      if (seg[1] === 'teaching-courses') {
        if (seg[2] === 'export') return build('teachers/teaching-courses.php', { action: 'export' });
        return build('teachers/teaching-courses.php');
      }
      if (seg[1] === 'student-management') return build('teachers/student-management.php');
      if (seg[1] === 'correction-requests') {
        if (seg[2] === 'batch') return build('teachers/correction-requests.php', { action: 'batch' });
        return build('teachers/correction-requests.php');
      }
      if (seg[1] === 'review-requests') {
        if (seg[2] === 'assigned') return build('teachers/review-requests.php', { action: 'assigned' });
        if (seg[2] === 'history') return build('teachers/review-requests.php', { action: 'history' });
        if (seg[2] && seg[3] === 'respond') return build('teachers/review-requests.php', { request_id: seg[2], action: 'respond' });
      }
      if (seg[1] === 'department-correction-requests') {
        return build('teachers/department-correction-requests.php', { request_id: seg[2], action: seg[3] });
      }
      if (seg[1] === 'training-scores') {
        if (seg[2] === 'classes') return build('teachers/training-scores.php', { action: 'classes' });
        if (seg[2] && seg[3]) return build('teachers/training-scores.php', { user_id: seg[2], term_id: seg[3] });
        return build('teachers/training-scores.php');
      }
      if (seg[1] === 'offerings') {
        const offeringId = seg[2];
        if (seg[3] === 'submit') return build('teachers/offerings.php', { offering_id: offeringId, action: 'submit' });
        if (seg[3] === 'request-reopen') return build('teachers/offerings.php', { offering_id: offeringId, action: 'request_reopen' });
        if (seg[3] === 'students' && seg[4] === 'export') return build('teachers/offerings.php', { offering_id: offeringId, action: 'students_export' });
        if (seg[3] === 'students' && !seg[4]) return build('teachers/offerings.php', { offering_id: offeringId, action: 'students' });
        if (seg[3] === 'roster' && seg[4] === 'export') return build('teachers/offerings.php', { offering_id: offeringId, action: 'roster_export' });
        if (seg[3] === 'roster') return build('teachers/offerings.php', { offering_id: offeringId, action: 'roster' });
        if (seg[3] === 'grades' && seg[4] === 'import') return build('teachers/offerings.php', { offering_id: offeringId, action: 'grades_import' });
        if (seg[3] === 'students' && seg[4] && seg[5] === 'enrollment') return build('teachers/offerings.php', { offering_id: offeringId, student_id: seg[4], action: 'enrollment' });
        if (seg[3] === 'students' && seg[4] && seg[5] === 'grade') return build('teachers/offerings.php', { offering_id: offeringId, student_id: seg[4], action: 'grade' });
        if (seg[3] === 'students' && seg[4] && seg[5] === 'exam-scores') {
          if (seg[6] === 'approve') return build('teachers/offerings.php', { offering_id: offeringId, student_id: seg[4], action: 'exam_approve' });
          if (seg[6] === 'reject') return build('teachers/offerings.php', { offering_id: offeringId, student_id: seg[4], action: 'exam_reject' });
          return build('teachers/offerings.php', { offering_id: offeringId, student_id: seg[4], action: 'exam_score' });
        }
      }
    }

    if (seg[0] === 'admins') {
      if (seg[1] === 'me' && seg[2] === 'profile') return build('admins/me/profile.php');
      if (seg[1] === 'dashboard') return build('admins/dashboard.php');
      if (seg[1] === 'department-handlers') return build('admins/department-handlers.php');
      if (seg[1] === 'users' && seg[3] === 'avatar') return build('admins/users/avatar.php', { user_id: seg[2] });
      if (seg[1] === 'workflows') {
        if (seg[2] === 'window') {
          if (seg[3]) return build('admins/workflows/window.php', { action: seg[3] });
          return build('admins/workflows/window.php');
        }
        if (seg[2]) return build('admins/workflows.php', { offering_id: seg[2], action: seg[3] === 'status' ? 'status' : '' });
        return build('admins/workflows.php');
      }
      if (seg[1] === 'departments') {
        if (seg[2] === 'assignments') return build('admins/departments.php', { action: 'assignments', assignment_id: seg[3] });
        if (seg[2] === 'logs') return build('admins/departments.php', { action: 'logs' });
        return build('admins/departments.php');
      }
      if (seg[1] === 'curriculum') {
        if (seg[2] === 'filters') return build('admins/curriculum.php', { action: 'filters' });
        if (seg[2] === 'courses') return build('admins/curriculum/courses.php', { course_id: seg[3] });
        return build('admins/curriculum.php');
      }
      if (seg[1] === 'correction-requests') {
        if (seg[2] === 'pending') return build('admins/correction-requests.php', { action: 'pending' });
        return build('admins/correction-requests.php', { request_id: seg[2], action: seg[3] });
      }
      if (seg[1] === 'review-requests') {
        if (seg[2] === 'pending') return build('admins/review-requests.php', { action: 'pending' });
        if (seg[2] === 'responded') return build('admins/review-requests.php', { action: 'responded' });
        return build('admins/review-requests.php', { request_id: seg[2], action: seg[3] });
      }
      if (seg[1] === 'remediations') {
        if (seg[2] === 'filters') return build('admins/remediations.php', { action: 'filters' });
        return build('admins/remediations.php');
      }
      if (seg[1] === 'warnings') {
        if (seg[2] === 'filters') return build('admins/warnings.php', { action: 'filters' });
        return build('admins/warnings.php');
      }
      if (seg[1] === 'scholarships') {
        if (seg[2] === 'filters') return build('admins/scholarships.php', { action: 'filters' });
        if (seg[2] === 'notify') return build('admins/scholarships.php', { action: 'notify' });
        return build('admins/scholarships.php');
      }
      if (seg[1] === 'training-scores') {
        if (seg[2] === 'filters') return build('admins/training-scores.php', { action: 'filters' });
        if (seg[2] && seg[3] && seg[4] === 'reset') return build('admins/training-scores.php', { user_id: seg[2], term_id: seg[3], action: 'reset' });
        if (seg[2] && seg[3]) return build('admins/training-scores.php', { user_id: seg[2], term_id: seg[3] });
        return build('admins/training-scores.php');
      }
      if (seg[1] === 'students') {
        if (seg[2] === 'meta') return build('admins/students.php', { action: 'meta' });
        if (seg[2] === 'export') return build('admins/students.php', { action: 'export' });
        if (seg[2] === 'import') return build('admins/students.php', { action: 'import' });
        return build('admins/students.php', { student_id: seg[2] });
      }
      if (seg[1] === 'teachers') {
        if (seg[2] === 'meta') return build('admins/teachers.php', { action: 'meta' });
        if (seg[2] === 'export') return build('admins/teachers.php', { action: 'export' });
        if (seg[2] === 'import') return build('admins/teachers.php', { action: 'import' });
        if (seg[2] && seg[3] === 'schedules') return build('admins/teachers.php', { teacher_id: seg[2], action: 'schedules' });
        return build('admins/teachers.php', { teacher_id: seg[2] });
      }
      if (seg[1] === 'classes') {
        if (seg[2] === 'meta') return build('admins/classes.php', { action: 'meta' });
        if (seg[2] === 'export') return build('admins/classes.php', { action: 'export' });
        if (seg[2] === 'import') return build('admins/classes.php', { action: 'import' });
        if (seg[2] && seg[3] === 'offerings') return build('admins/classes.php', { class_id: seg[2], action: 'offerings' });
        if (seg[2] && seg[3] === 'homeroom-teacher') return build('admins/classes.php', { class_id: seg[2], action: 'homeroom_teacher' });
        return build('admins/classes.php', { class_id: seg[2] });
      }
      if (seg[1] === 'offerings' && seg[3] === 'grades') return build('admins/offerings.php', { offering_id: seg[2], action: 'grades' });
      if (seg[1] === 'course-offerings') return build('admins/course-offerings.php', { action: seg[2] });
    }

    if (/\.php$/i.test(clean)) return build(clean);
    return build(clean + '.php');
  }


  function readStorageItem(storage) {
    try {
      const raw = storage.getItem(STORAGE_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch (_) {
      return null;
    }
  }

  function readSession() {
    const sessionData = readStorageItem(window.sessionStorage);
    if (sessionData) return sessionData;
    if (!context.rememberUser) {
      window.localStorage.removeItem(STORAGE_KEY);
      return null;
    }
    return readStorageItem(window.localStorage);
  }

  function saveSession(payload, options) {
    const persistent = !!(options && options.persistent);
    const primaryStorage = persistent ? window.localStorage : window.sessionStorage;
    const secondaryStorage = persistent ? window.sessionStorage : window.localStorage;
    primaryStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
    secondaryStorage.removeItem(STORAGE_KEY);
  }

  function buildSessionPayload(payload) {
    const user = (payload && payload.user) || {};
    return {
      token: (payload && (payload.access_token || payload.token)) || '',
      expiresAt: (payload && (payload.expires_at || payload.expiresAt)) || '',
      userId: user.user_id || (payload && payload.userId) || '',
      roleId: user.role_id || (payload && payload.roleId) || '',
      email: user.email || (payload && payload.email) || ''
    };
  }

  function saveAuthSession(payload, options) {
    const session = buildSessionPayload(payload);
    if (session.token) {
      saveSession(session, options);
    }
    return session;
  }

  function clearSession() {
    window.localStorage.removeItem(STORAGE_KEY);
    window.sessionStorage.removeItem(STORAGE_KEY);
  }

  async function readResponsePayload(res) {
    const type = (res.headers.get('content-type') || '').toLowerCase();
    const raw = await res.text();
    const text = String(raw || '').trim();

    if (!text) {
      return {
        type: type,
        raw: '',
        payload: null,
        invalidJson: false
      };
    }

    const looksLikeJson = text[0] === '{' || text[0] === '[';
    if (type.indexOf('application/json') >= 0 || looksLikeJson) {
      try {
        return {
          type: type,
          raw: text,
          payload: JSON.parse(text),
          invalidJson: false
        };
      } catch (_) {
        return {
          type: type,
          raw: text,
          payload: null,
          invalidJson: true
        };
      }
    }

    return {
      type: type,
      raw: text,
      payload: text,
      invalidJson: false
    };
  }

  function buildResponseError(res, parsed, fallbackMessage) {
    const payload = parsed && parsed.payload;
    if (payload && typeof payload === 'object' && payload.message) {
      return new Error(payload.message);
    }
    if (parsed && parsed.invalidJson) {
      return new Error('Phan hoi API khong phai JSON hop le.');
    }
    if (parsed && !parsed.raw && parsed.type.indexOf('application/json') >= 0) {
      return new Error('May chu tra ve JSON rong.');
    }
    if (parsed && parsed.raw && parsed.raw[0] === '<') {
      return new Error('May chu tra ve HTML thay vi JSON API.');
    }
    return new Error(fallbackMessage || ('HTTP ' + res.status));
  }

  function messageOf(value, fallback) {
    if (value && typeof value === 'object' && value.message) {
      return value.message;
    }
    if (typeof value === 'string' && value.trim()) {
      return value.trim();
    }
    return fallback || '';
  }

  function normalizeApiSuccessPayload(payload) {
    if (payload === null || payload === undefined) {
      return {
        success: true,
        message: '',
        data: null
      };
    }
    if (typeof payload === 'object') {
      return payload;
    }
    return {
      success: true,
      message: '',
      data: payload
    };
  }

  function fileToDataUrl(file) {
    return new Promise(function (resolve, reject) {
      const reader = new FileReader();
      reader.onload = function () { resolve(reader.result || ''); };
      reader.onerror = function () { reject(new Error('Khong the doc tep anh.')); };
      reader.readAsDataURL(file);
    });
  }

  function loadImageFromUrl(url) {
    return new Promise(function (resolve, reject) {
      const image = new Image();
      image.onload = function () { resolve(image); };
      image.onerror = function () { reject(new Error('Khong the xu ly anh da chon.')); };
      image.src = url;
    });
  }

  function canvasToBlob(canvas, type, quality) {
    return new Promise(function (resolve, reject) {
      canvas.toBlob(function (blob) {
        if (!blob) {
          reject(new Error('Khong the nen anh dai dien.'));
          return;
        }
        resolve(blob);
      }, type, quality);
    });
  }

  function blobToUploadFile(blob, originalName) {
    const safeName = String(originalName || 'avatar.jpg').replace(/\.[^.]+$/, '') + '.jpg';
    try {
      return new File([blob], safeName, {
        type: blob.type || 'image/jpeg'
      });
    } catch (_) {
      blob.name = safeName;
      return blob;
    }
  }

  async function prepareAvatarFile(file, options) {
    const opts = Object.assign({
      maxBytes: 1900 * 1024,
      maxDimension: 1600,
      outputType: 'image/jpeg',
      allowedTypes: ['image/jpeg', 'image/png', 'image/webp'],
      qualitySteps: [0.9, 0.82, 0.74, 0.66, 0.58]
    }, options || {});

    if (!file) {
      throw new Error('Vui long chon anh dai dien.');
    }
    if (file.type && opts.allowedTypes.indexOf(file.type) === -1) {
      throw new Error('Chi ho tro anh JPG, PNG hoac WEBP.');
    }
    if (file.size <= opts.maxBytes) {
      return file;
    }

    const dataUrl = await fileToDataUrl(file);
    const image = await loadImageFromUrl(dataUrl);
    let width = image.naturalWidth || image.width || 0;
    let height = image.naturalHeight || image.height || 0;
    if (!width || !height) {
      throw new Error('Khong the doc kich thuoc anh dai dien.');
    }

    const largestSide = Math.max(width, height);
    if (largestSide > opts.maxDimension) {
      const scale = opts.maxDimension / largestSide;
      width = Math.max(1, Math.round(width * scale));
      height = Math.max(1, Math.round(height * scale));
    }

    const canvas = document.createElement('canvas');
    const context2d = canvas.getContext('2d');
    if (!context2d) {
      throw new Error('Trinh duyet khong ho tro xu ly anh dai dien.');
    }

    let bestBlob = null;
    for (let attempt = 0; attempt < 4; attempt += 1) {
      canvas.width = width;
      canvas.height = height;
      context2d.clearRect(0, 0, width, height);
      context2d.fillStyle = '#ffffff';
      context2d.fillRect(0, 0, width, height);
      context2d.drawImage(image, 0, 0, width, height);

      for (let i = 0; i < opts.qualitySteps.length; i += 1) {
        const blob = await canvasToBlob(canvas, opts.outputType, opts.qualitySteps[i]);
        if (!bestBlob || blob.size < bestBlob.size) {
          bestBlob = blob;
        }
        if (blob.size <= opts.maxBytes) {
          return blobToUploadFile(blob, file.name);
        }
      }

      width = Math.max(640, Math.round(width * 0.85));
      height = Math.max(640, Math.round(height * 0.85));
    }

    if (bestBlob && bestBlob.size <= opts.maxBytes * 1.15) {
      return blobToUploadFile(bestBlob, file.name);
    }

    throw new Error('Anh dai dien qua lon, vui long chon anh nho hon.');
  }

  async function issueTokenFromWebSession(options) {
    const res = await fetch(API_BASE + endpointPath('/auth/session-token'), {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    });
    const parsed = await readResponsePayload(res);
    const json = parsed.payload;
    if (parsed.invalidJson || !json || typeof json !== 'object') {
      throw buildResponseError(res, parsed, 'Khong the khoi tao API token tu web session.');
    }
    if (!res.ok || json.success === false || !json.access_token) {
      throw buildResponseError(res, parsed, 'Khong the khoi tao API token tu web session.');
    }
    const payload = saveAuthSession(json, options);
    if (!payload.userId && context.userId) payload.userId = context.userId;
    if (!payload.roleId && context.roleId) payload.roleId = context.roleId;
    saveSession(payload, options);
    return payload.token;
  }

  function isSameUser(sessionData) {
    return !!sessionData
      && !!context.userId
      && sessionData.userId === context.userId
      && sessionData.roleId === context.roleId;
  }

  function isExpired(sessionData) {
    if (!sessionData || !sessionData.expiresAt) return true;
    const expiresAt = new Date(sessionData.expiresAt.replace(' ', 'T'));
    return Number.isNaN(expiresAt.getTime()) || expiresAt.getTime() <= Date.now();
  }

  async function ensureToken(forceRefresh) {
    const current = readSession();
    if (!forceRefresh && isSameUser(current) && !isExpired(current) && current.token) {
      return current.token;
    }
    if (!forceRefresh && !context.userId && current && !isExpired(current) && current.token) {
      return current.token;
    }
    if (current && isExpired(current)) {
      clearSession();
    }

    if (!tokenPromise || forceRefresh) {
      tokenPromise = issueTokenFromWebSession().finally(function () {
        tokenPromise = null;
      });
    }
    return tokenPromise;
  }

  async function api(path, options) {
    const opts = options || {};
    const token = await ensureToken(!!opts.forceRefreshToken);
    const headers = Object.assign({}, opts.headers || {}, {
      Authorization: 'Bearer ' + token
    });

    let body = opts.body;
    if (body && !(body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(body);
    }

    const res = await fetch(API_BASE + endpointPath(path), {
      method: opts.method || 'GET',
      headers: headers,
      body: body
    });

    const parsed = await readResponsePayload(res);
    const payload = parsed.payload;

    if (parsed.invalidJson || (!payload && parsed.type.indexOf('application/json') >= 0)) {
      if (res.status === 401) {
        clearSession();
      }
      throw buildResponseError(res, parsed, 'HTTP ' + res.status);
    }

    if (!res.ok || (payload && payload.success === false)) {
      if (res.status === 401) {
        clearSession();
      }
      throw buildResponseError(res, parsed, 'HTTP ' + res.status);
    }
    return normalizeApiSuccessPayload(payload);
  }

  async function download(path, filename) {
    const token = await ensureToken(false);
    const res = await fetch(API_BASE + endpointPath(path), {
      headers: {
        Authorization: 'Bearer ' + token
      }
    });

    if (!res.ok) {
      throw new Error('Khong the tai file.');
    }

    const blob = await res.blob();
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename || 'download';
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.URL.revokeObjectURL(url);
  }

  function toQuery(params) {
    const search = new URLSearchParams();
    Object.keys(params || {}).forEach(function (key) {
      const value = params[key];
      if (value !== undefined && value !== null && value !== '') {
        search.set(key, value);
      }
    });
    const query = search.toString();
    return query ? ('?' + query) : '';
  }

  function pick(row, keys, fallback) {
    for (let i = 0; i < keys.length; i += 1) {
      const key = keys[i];
      if (row && row[key] !== undefined && row[key] !== null && row[key] !== '') {
        return row[key];
      }
    }
    return fallback === undefined ? '' : fallback;
  }

  window.UTTRest = {
    context: context,
    clearSession: clearSession,
    getSession: readSession,
    saveSession: saveSession,
    saveAuthSession: saveAuthSession,
    ensureToken: ensureToken,
    issueTokenFromWebSession: issueTokenFromWebSession,
    readResponsePayload: readResponsePayload,
    messageOf: messageOf,
    prepareAvatarFile: prepareAvatarFile,
    endpointPath: endpointPath,
    api: api,
    download: download,
    toQuery: toQuery,
    pick: pick
  };

  document.addEventListener('click', function (event) {
    const logoutLink = event.target.closest('[data-api-logout]');
    if (logoutLink) {
      event.preventDefault();
      const confirmMessage = logoutLink.getAttribute('data-confirm') || 'Bạn có chắc chắn muốn đăng xuất?';
      if (confirmMessage && !window.confirm(confirmMessage)) return;
      api('/auth/logout', { method: 'POST' })
        .catch(function () { return null; })
        .finally(function () {
          clearSession();
          window.location.href = context.baseUrl ? (context.baseUrl + '/login') : '/BAITAPLON/client/login';
        });
      return;
    }

    const readAllLink = event.target.closest('[data-api-notification-read-all]');
    if (readAllLink) {
      event.preventDefault();
      api('/notifications/me/read-all', { method: 'POST' })
        .then(function () {
          window.location.reload();
        })
        .catch(function (error) {
          window.alert(error.message || 'Không thể đánh dấu tất cả thông báo.');
        });
      return;
    }

    const readLink = event.target.closest('[data-api-notification-read]');
    if (readLink) {
      event.preventDefault();
      const notificationId = readLink.getAttribute('data-api-notification-read');
      if (!notificationId) return;
      api('/notifications/' + encodeURIComponent(notificationId) + '/read', { method: 'POST' })
        .then(function () {
          const redirectTo = readLink.getAttribute('data-redirect') || '';
          if (redirectTo) {
            window.location.href = redirectTo;
            return;
          }
          window.location.reload();
        })
        .catch(function (error) {
          window.alert(error.message || 'Không thể đánh dấu thông báo.');
        });
    }
  });
})();
