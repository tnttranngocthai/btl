(function () {
  var boot = window.__UTT_FRONTEND__ || {};
  var BASE_URL = boot.baseUrl || '/BAITAPLON/client';
  var API_BASE = boot.apiBase || '/BAITAPLON/server/api/v1';
  var routes = window.UTTFrontendRoutes || [];
  var root = document.getElementById('frontend-root');

  function stripBase(pathname) {
    if (!pathname) return '/';
    if (pathname.indexOf(BASE_URL) === 0) {
      pathname = pathname.slice(BASE_URL.length);
    }
    return pathname || '/';
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function findRoute(pathname) {
    var localPath = stripBase(pathname);
    for (var i = 0; i < routes.length; i += 1) {
      var match = localPath.match(routes[i].regex);
      if (match) {
        var params = {};
        var names = routes[i].paramNames || [];
        names.forEach(function (name, index) {
          params[name] = decodeURIComponent(match[index + 1] || '');
        });
        return Object.assign({}, routes[i], { params: params, localPath: localPath });
      }
    }
    return null;
  }

  function roleHome(roleId) {
    if (roleId === 'student') return BASE_URL + '/tongquancuahocsinh';
    if (roleId === 'teacher') return BASE_URL + '/thongke';
    if (roleId === 'admin') return BASE_URL + '/Admin_Dashboard';
    return BASE_URL + '/login';
  }

  function normalizeAppUrl(url) {
    if (!url) return url;
    return String(url).replace('http://localhost/BAITAPLON/client', BASE_URL);
  }

  function normalizeAvatarUrl(path) {
    var value = String(path == null ? '' : path).trim();
    if (!value || value === 'default.png') {
      return BASE_URL + '/Public/Picture/avatar/default.png';
    }

    value = normalizeAppUrl(value);
    if (/^https?:\/\//i.test(value)) {
      return value;
    }
    if (value.indexOf(BASE_URL + '/') === 0) {
      return value;
    }
    if (value.indexOf('/BAITAPLON/client/') === 0) {
      return value;
    }
    if (value.indexOf('/BAITAPLON/Public/') === 0) {
      return BASE_URL + value.slice('/BAITAPLON'.length);
    }
    if (value.indexOf('/BAITAPLON/') === 0) {
      return BASE_URL + value.slice('/BAITAPLON'.length);
    }
    if (value[0] === '/') {
      return BASE_URL + value;
    }
    if (value.indexOf('/Public/') === 0) {
      return BASE_URL + value;
    }
    if (value.indexOf('Public/') === 0) {
      return BASE_URL + '/' + value;
    }
    return BASE_URL + '/Public/Picture/avatar/' + value.replace(/^\/+/, '');
  }

  function avatarCssUrl(path, bustCache) {
    var url = normalizeAvatarUrl(path);
    if (bustCache) {
      url += (url.indexOf('?') === -1 ? '?v=' : '&v=') + Date.now();
    }
    return "url('" + escapeHtml(url) + "')";
  }

  function applyAvatarBackground(node, path, bustCache) {
    if (!node) return;
    node.style.backgroundImage = avatarCssUrl(path, bustCache);
  }

  window.UTTAvatar = {
    defaultUrl: normalizeAvatarUrl(''),
    normalizePath: normalizeAvatarUrl,
    cssUrl: avatarCssUrl,
    applyBackground: applyAvatarBackground,
    dispatchUpdate: function (payload) {
      window.dispatchEvent(new CustomEvent('utt:profile-updated', {
        detail: payload || {}
      }));
    }
  };

  function setContext(route, session) {
    var user = (session && session.user) || {};
    window.__UTT_CONTEXT__ = {
      baseUrl: BASE_URL,
      apiBase: API_BASE,
      page: route && route.page ? route.page : '',
      userId: user.user_id || session && session.userId || '',
      roleId: user.role_id || session && session.roleId || '',
      params: route && route.params ? route.params : {}
    };
  }

  function showLoading(message) {
    root.innerHTML = '<div class="frontend-loading"><div class="frontend-loading-card"><div class="frontend-spinner"></div><p>' + escapeHtml(message || 'Đang tải giao diện...') + '</p></div></div>';
  }

  function showError(message) {
    root.innerHTML = '<div class="frontend-error"><div class="frontend-error-card"><h2 style="margin-top:0; color: var(--secondary);">Không thể tải trang</h2><p>' + escapeHtml(message || 'Đã xảy ra lỗi không xác định.') + '</p><div style="margin-top:1rem;"><a href="' + BASE_URL + '/login" class="btn btn-primary" style="text-decoration:none;">Về trang đăng nhập</a></div></div></div>';
  }

  function showNotFound() {
    root.innerHTML = '<div class="frontend-not-found"><div class="frontend-not-found-card"><h2 style="margin-top:0; color: var(--secondary);">404 - Không tìm thấy trang</h2><p>URL hiện tại không được map trong frontend runtime mới.</p><div style="margin-top:1rem;"><a href="' + BASE_URL + '/login" class="btn btn-primary" style="text-decoration:none;">Về trang đăng nhập</a></div></div></div>';
  }

  function sidebarLinks(roleId, profile) {
    var isDepartmentHead = Number((profile || {}).is_department_head || 0) === 1;
    if (roleId === 'admin') {
      return [
        { href: BASE_URL + '/Admin_Dashboard', nav: 'dashboard', icon: 'dashboard', label: 'Tổng quan' },
        { section: 'Quản trị hệ thống' },
        { href: BASE_URL + '/Admin_LopHP', nav: 'hoc_phan', icon: 'edit_note', label: 'Quản lý Học phần' },
        { href: BASE_URL + '/Admin_Sinhvien', nav: 'sinh_vien', icon: 'groups', label: 'Quản lý Sinh viên' },
        { href: BASE_URL + '/Admin_Giaovien', nav: 'giao_vien', icon: 'supervisor_account', label: 'Quản lý Giảng viên' },
        { href: BASE_URL + '/Admin_Lop', nav: 'lop_khoa', icon: 'account_balance', label: 'Quản lý Lớp - Khoa' },
        { section: 'Công cụ Đào tạo' },
        { href: BASE_URL + '/Admin_DiemRenLuyen', nav: 'diem_ren_luyen', icon: 'verified', label: 'Điểm rèn luyện' },
        { href: BASE_URL + '/Admin_HocBong', nav: 'hoc_bong', icon: 'workspace_premium', label: 'Xét học bổng' },
        { href: BASE_URL + '/Admin_CanhBao', nav: 'canh_bao', icon: 'warning', label: 'Cảnh báo học vụ' },
        { href: BASE_URL + '/Admin_HocLai', nav: 'hoc_lai', icon: 'history_edu', label: 'Học lại / Thi lại' },
        { href: BASE_URL + '/Admin_QuyTrinhDiem', nav: 'quy_trinh_diem', icon: 'rule_settings', label: 'Quy trình nhập điểm' },
        { href: BASE_URL + '/Admin_Curriculum', nav: 'curriculum', icon: 'account_tree', label: 'Quản lý ngành học' },
        { href: BASE_URL + '/Admin_Department', nav: 'phong_ban_admin', icon: 'apartment', label: 'Phòng ban Admin' }
      ];
    }

    if (roleId === 'teacher') {
      var teacherLinks = [
        { href: BASE_URL + '/thongke', nav: 'dashboard', icon: 'dashboard', label: 'Dashboard' },
        { section: 'Giảng dạy' },
        { href: BASE_URL + '/nhapdiemsinhvien', nav: 'nhap_diem', icon: 'edit_square', label: 'Nhập điểm sinh viên' },
        { href: BASE_URL + '/quanlymondangday', nav: 'mon_day', icon: 'library_books', label: 'Môn học phụ trách' },
        { href: BASE_URL + '/quanlysinhvien', nav: 'lop_hp', icon: 'group', label: 'Danh sách lớp HP' },
        { href: BASE_URL + '/diemrenluyen', nav: 'diem_ren_luyen_cvht', icon: 'fact_check', label: 'Điểm rèn luyện CN' }
      ];
      if (isDepartmentHead) {
        teacherLinks.splice(3, 0, { href: BASE_URL + '/nhapdiemcuoikybomon', nav: 'nhap_ck_bomon', icon: 'playlist_add_check', label: 'Nhập CK bộ môn' });
        teacherLinks.splice(3, 0, { href: BASE_URL + '/duyetdiemthimay', nav: 'duyet_thi_may', icon: 'domain_verification', label: 'Duyệt thi máy' });
      }
      return teacherLinks;
    }

    return [
      { href: BASE_URL + '/tongquancuahocsinh', nav: 'dashboard', icon: 'dashboard', label: 'Cá nhân' },
      { section: 'Tiến độ học tập' },
      { href: BASE_URL + '/tracuudiem', nav: 'bang_diem', icon: 'auto_graph', label: 'Bảng điểm chi tiết' },
      { href: BASE_URL + '/tracuudiemrenluyen', nav: 'diem_ren_luyen_sv', icon: 'military_tech', label: 'Điểm rèn luyện' },
      { href: BASE_URL + '/tracuumon', nav: 'chuong_trinh_hoc', icon: 'menu_book', label: 'Chương trình học' }
    ];
  }

  function renderSidebar(roleId, activeNav, profile) {
    var html = [
      '<aside class="sidebar">',
      '  <div class="logo">',
      '    <div class="logo-icon"><span class="material-symbols-outlined">school</span></div>',
      '    <div class="logo-text"><h1>UTT System</h1><p>Smart Education</p></div>',
      '  </div>',
      '  <nav>'
    ];

    sidebarLinks(roleId, profile).forEach(function (item) {
      if (item.section) {
        html.push('<p class="section-title">' + escapeHtml(item.section) + '</p>');
        return;
      }
      html.push(
        '<a href="' + escapeHtml(item.href) + '" class="' + (item.nav === activeNav ? 'active' : '') + '">' +
          '<span class="material-symbols-outlined">' + escapeHtml(item.icon) + '</span>' +
          '<span>' + escapeHtml(item.label) + '</span>' +
        '</a>'
      );
    });

    html.push(
      '  </nav>',
      '  <div class="sidebar-footer" style="padding: 1.5rem; margin-top: auto; border-top: 1px solid var(--border);">',
      '    <a href="#" class="btn-logout-luxury" data-api-logout="1" data-confirm="Bạn có chắc chắn muốn đăng xuất?">',
      '      <span class="material-symbols-outlined">logout</span>',
      '      <span>Đăng xuất</span>',
      '    </a>',
      '  </div>',
      '</aside>'
    );

    return html.join('');
  }

  function roleLabel(roleId) {
    if (roleId === 'admin') return 'QUẢN TRỊ VIÊN';
    if (roleId === 'teacher') return 'GIẢNG VIÊN';
    if (roleId === 'student') return 'SINH VIÊN';
    return 'THÀNH VIÊN';
  }

  function renderNotifications(notifications, unreadCount, currentPath) {
    if (!notifications.length) {
      return '<div class="notify-empty-mini">Chưa có thông báo mới.</div>';
    }

    return '<div class="notify-list-mini">' + notifications.map(function (notice) {
      return '<a class="notify-item-mini ' + (Number(notice.is_read || 0) === 0 ? 'unread' : '') + '" href="#" data-api-notification-read="' + escapeHtml(notice.notification_id) + '" data-redirect="' + escapeHtml(currentPath) + '">' +
        '<p>' + escapeHtml(notice.title || '') + '</p>' +
        '<span>' + escapeHtml(notice.created_at || '') + '</span>' +
      '</a>';
    }).join('') + '</div>';
  }

  function renderHeader(user, route, profile, notifications, currentTermLabel) {
    var avatar = profile.avatar || profile.avt || user.avatar || user.avt || '';
    var name = profile.name || profile.username || profile.full_name || profile.user_name || user.user_id || 'Người dùng';
    var currentPath = location.pathname + location.search;
    var unreadCount = notifications.unreadCount || 0;
    return [
      '<header class="header">',
      '  <div class="header-left">',
      '    <div class="header-breadcrumb" style="display: flex; align-items: center; gap: 8px;">',
      '      <div style="width: 32px; height: 32px; border-radius: 8px; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center;">',
      '        <span class="material-symbols-outlined" style="font-size: 20px;">home_app_logo</span>',
      '      </div>',
      '      <div style="display: flex; flex-direction: column;">',
      '        <div style="display: flex; align-items: center; gap: 8px;">',
      '          <span style="font-size: 0.8rem; font-weight: 950; color: var(--secondary); letter-spacing: -0.5px; line-height: 1;">UTT SMART EDUCATION</span>',
      '          <span style="font-size: 0.6rem; font-weight: 900; background: #ecfdf5; color: #059669; padding: 2px 8px; border-radius: 6px; border: 1px solid #d1fae5; white-space: nowrap;">' + escapeHtml(currentTermLabel || 'Học kỳ hiện tại') + '</span>',
      '        </div>',
      '        <span id="page-indicator" style="font-size: 0.65rem; color: var(--primary); font-weight: 800; text-transform: uppercase;">' + escapeHtml(route.indicator || route.title || 'UTT SYSTEM') + '</span>',
      '      </div>',
      '    </div>',
      '  </div>',
      '  <div class="header-right">',
      '    <div class="header-notifications" style="margin-right: 1.25rem; display: flex; gap: 6px;">',
      '      <div class="notify-dropdown-hover">',
      '        <button class="notify-btn-mini" type="button" title="Thông báo">',
      '          <span class="material-symbols-outlined">notifications</span>',
                 unreadCount > 0 ? '          <span class="notify-badge-mini">' + (unreadCount > 99 ? '99+' : unreadCount) + '</span>' : '',
      '        </button>',
      '        <div class="notify-panel-mini">',
      '          <div class="notify-panel-head"><strong>Thông báo</strong><a href="#" data-api-notification-read-all="1">Đánh dấu đã đọc</a></div>',
                 renderNotifications(notifications.items || [], unreadCount, currentPath),
      '        </div>',
      '      </div>',
      '      <button class="notify-btn-mini" type="button"><span class="material-symbols-outlined">help</span></button>',
      '    </div>',
      '    <div class="profile-dropdown-hover">',
      '      <div class="profile-trigger-hover">',
      '        <div class="avatar-mini-wrapper">',
      '          <div class="avatar-mini" data-shell-avatar="1" style="background-image: ' + avatarCssUrl(avatar, false) + ';"></div>',
      '          <div class="status-dot online"></div>',
      '        </div>',
      '        <div class="profile-text-mini">',
      '          <p class="role-mini">' + escapeHtml(roleLabel(user.role_id)) + '</p>',
      '          <p class="name-mini" data-shell-profile-name="1">' + escapeHtml(name) + '</p>',
      '        </div>',
      '        <span class="material-symbols-outlined arrow-mini">keyboard_arrow_down</span>',
      '      </div>',
      '      <div class="dropdown-content-mini">',
      '        <div class="dropdown-label-mini">Tài khoản & Hồ sơ</div>',
                 user.role_id !== 'admin' ? '        <a href="' + BASE_URL + '/profile" class="dropdown-item-mini"><span class="material-symbols-outlined">account_circle</span><span>Thông tin cá nhân</span></a>' : '',
      '        <a href="' + BASE_URL + '/cai_dat" class="dropdown-item-mini"><span class="material-symbols-outlined">tune</span><span>Cài đặt hệ thống</span></a>',
      '        <div class="dropdown-sep-mini"></div>',
      '        <a href="#" class="dropdown-item-mini logout-mini" data-api-logout="1" data-confirm="Bạn có chắc chắn muốn đăng xuất?">',
      '          <span class="material-symbols-outlined">logout</span>',
      '          <span>Đăng xuất</span>',
      '        </a>',
      '      </div>',
      '    </div>',
      '  </div>',
      '</header>'
    ].join('');
  }

  async function appendScript(scriptNode) {
    return new Promise(function (resolve, reject) {
      var script = document.createElement('script');
      if (scriptNode.src) {
        script.src = normalizeAppUrl(scriptNode.getAttribute('src'));
        if (document.querySelector('script[src="' + script.src + '"]')) {
          resolve();
          return;
        }
        script.onload = function () { resolve(); };
        script.onerror = function () { reject(new Error('Không thể tải script: ' + script.src)); };
      } else {
        script.textContent = scriptNode.textContent || '';
      }
      document.body.appendChild(script);
      if (!scriptNode.src) resolve();
    });
  }

  function appendStyles(styleNodes, route) {
    var cssHref = BASE_URL + '/Public/Css/Pages/' + route.section + '/' + route.page + '.css';
    if (!document.querySelector('link[href^="' + cssHref + '"]')) {
      var pageCss = document.createElement('link');
      pageCss.rel = 'stylesheet';
      pageCss.href = cssHref + '?v=' + Date.now();
      document.head.appendChild(pageCss);
    }

    styleNodes.forEach(function (node) {
      var href = normalizeAppUrl(node.getAttribute('href'));
      if (!href) return;
      if (document.querySelector('link[href^="' + href + '"]')) return;
      var link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = href;
      document.head.appendChild(link);
    });
  }

  function normalizeLinks(container) {
    container.querySelectorAll('[href]').forEach(function (node) {
      node.setAttribute('href', normalizeAppUrl(node.getAttribute('href')));
    });
    container.querySelectorAll('[src]').forEach(function (node) {
      node.setAttribute('src', normalizeAppUrl(node.getAttribute('src')));
    });
  }

  function injectRouteParams(route) {
    var params = route.params || {};
    if (route.page === 'chitietdiem_v') {
      var gradePage = document.getElementById('student-grade-detail-page');
      if (gradePage) {
        gradePage.dataset.courseId = params.courseId || '';
        gradePage.dataset.termId = params.termId || '';
      }
    }
    if (route.page === 'danhsachsinhvien_v') {
      var rosterInput = document.getElementById('teacher-roster-offering');
      if (rosterInput) rosterInput.value = params.offeringId || '';
    }
    if (route.page === 'suasinhvien_v') {
      var editForm = document.getElementById('teacher-edit-student-form');
      if (editForm) {
        editForm.dataset.studentId = params.studentId || '';
        editForm.dataset.offeringId = params.offeringId || '';
      }
    }
    if (route.page === 'Admin_edit_giaovien_v') {
      var teacherPage = document.getElementById('admin-teacher-edit-page');
      if (teacherPage) teacherPage.dataset.teacherId = params.teacherId || '';
    }
    if (route.page === 'Admin_lophanhchinh_bangdiem_v') {
      var gradesPage = document.getElementById('admin-offering-grades-page');
      if (gradesPage) gradesPage.dataset.offeringId = params.offeringId || '';
    }
    if (route.page === 'Admin_lophanhchinh_chitiet_v') {
      var classPage = document.getElementById('admin-class-detail-page');
      if (classPage) classPage.dataset.classId = params.classId || '';
    }
    if (route.page === 'Admin_edit_sinhvien_v') {
      var studentPage = document.getElementById('admin-student-edit-page');
      if (studentPage) studentPage.dataset.studentId = params.studentId || '';
    }
    if (route.page === 'Admin_quanlygiaovien_lichday_v') {
      var schedulesPage = document.getElementById('admin-teacher-schedules-page');
      if (schedulesPage) schedulesPage.dataset.teacherId = params.teacherId || '';
    }
  }

  async function loadTemplate(route) {
    var content = document.getElementById('app-content');
    if (!content) throw new Error('Không tìm thấy vùng nội dung chính.');

    var templateUrl = BASE_URL + '/Public/Templates/Pages/' + route.section + '/' + route.page + '.html?v=' + Date.now();
    var response = await fetch(templateUrl, { cache: 'no-store' });
    if (!response.ok) {
      throw new Error('Không thể tải template của trang ' + route.page + '.');
    }

    var html = await response.text();
    var parser = new DOMParser();
    var doc = parser.parseFromString(html, 'text/html');
    var styleNodes = Array.prototype.slice.call(doc.querySelectorAll('link[rel="stylesheet"]'));
    var scriptNodes = Array.prototype.slice.call(doc.querySelectorAll('script'));
    styleNodes.forEach(function (node) { node.parentNode.removeChild(node); });
    scriptNodes.forEach(function (node) { node.parentNode.removeChild(node); });

    appendStyles(styleNodes, route);
    content.innerHTML = doc.body.innerHTML;
    normalizeLinks(content);
    injectRouteParams(route);

    for (var i = 0; i < scriptNodes.length; i += 1) {
      await appendScript(scriptNodes[i]);
    }

    var pageScript = document.createElement('script');
    pageScript.src = BASE_URL + '/Public/Js/Pages/' + route.section + '/' + route.page + '.js?v=' + Date.now();
    await new Promise(function (resolve, reject) {
      pageScript.onload = function () { resolve(); };
      pageScript.onerror = function () { resolve(); };
      document.body.appendChild(pageScript);
    });
  }

  async function fetchJson(path, options) {
    var endpoint = window.UTTRest && window.UTTRest.endpointPath ? window.UTTRest.endpointPath(path) : path;
    var response = await fetch(API_BASE + endpoint, options || {});
    var payload = await response.json().catch(function () { return null; });
    if (!response.ok || !payload || payload.success === false) {
      throw new Error(payload && payload.message ? payload.message : ('HTTP ' + response.status));
    }
    return payload;
  }

  async function restoreSession() {
    var session = window.UTTRest && window.UTTRest.getSession ? window.UTTRest.getSession() : null;
    if (session && session.token) return session;

    if (window.__UTT_CONTEXT__ && window.__UTT_CONTEXT__.rememberUser && window.UTTRest && window.UTTRest.issueTokenFromWebSession) {
      try {
        await window.UTTRest.issueTokenFromWebSession();
        return window.UTTRest.getSession();
      } catch (_) {
        return null;
      }
    }

    return null;
  }

  async function validateSession(requiredRole) {
    var session = await restoreSession();
    if (!session || !session.token) return null;

    try {
      var auth = await window.UTTRest.api('/auth/me');
      var user = auth.data || {};
      if (requiredRole && user.role_id !== requiredRole) {
        window.location.href = roleHome(user.role_id);
        return null;
      }
      session.user = user;
      if (window.UTTRest.saveSession) window.UTTRest.saveSession(session);
      return session;
    } catch (_) {
      if (window.UTTRest.clearSession) window.UTTRest.clearSession();
      return null;
    }
  }

  async function fetchLayoutData(session) {
    var user = session.user || {};
    var roleId = user.role_id || session.roleId || '';
    var profilePath = '/auth/me';
    if (roleId === 'student') profilePath = '/students/me/profile';
    else if (roleId === 'teacher') profilePath = '/teachers/me/profile';
    else if (roleId === 'admin') profilePath = '/admins/me/profile';

    var currentTermLabel = 'Học kỳ hiện tại';
    var notifications = { items: [], unreadCount: 0 };
    var profile = {};

    var results = await Promise.allSettled([
      window.UTTRest.api(profilePath),
      window.UTTRest.api('/notifications/me?limit=6'),
      fetchJson('/terms')
    ]);

    if (results[0].status === 'fulfilled') profile = results[0].value.data || {};
    if (results[1].status === 'fulfilled') {
      notifications.items = results[1].value.data || [];
      notifications.unreadCount = Number((results[1].value.meta || {}).unread_count || 0);
    }
    if (results[2].status === 'fulfilled') {
      var terms = results[2].value.data || [];
      var active = terms.find(function (term) { return Number(term.is_active || 0) === 1; }) || terms[0];
      if (active) {
        currentTermLabel = String(active.term || '').trim();
        if (active.year) currentTermLabel += ' - Năm học ' + active.year;
      }
    }

    return {
      profile: profile,
      notifications: notifications,
      currentTermLabel: currentTermLabel
    };
  }

  function renderAppShell(route, session, layoutData) {
    root.innerHTML = [
      '<div class="container">',
         renderSidebar(session.user.role_id, route.activeNav, layoutData.profile),
      '  <main class="main">',
      '    <div id="app-header">' + renderHeader(session.user, route, layoutData.profile, layoutData.notifications, layoutData.currentTermLabel) + '</div>',
      '    <div class="content-wrapper" id="app-content"></div>',
      '  </main>',
      '</div>'
    ].join('');
  }

  function renderStandaloneShell() {
    root.innerHTML = '<div id="app-content"></div>';
  }

  window.addEventListener('utt:profile-updated', function (event) {
    var detail = event && event.detail ? event.detail : {};
    document.querySelectorAll('[data-shell-avatar="1"]').forEach(function (node) {
      applyAvatarBackground(node, detail.avatar || '', true);
    });
    if (detail.name) {
      document.querySelectorAll('[data-shell-profile-name="1"]').forEach(function (node) {
        node.textContent = detail.name;
      });
    }
  });

  async function bootRoute() {
    var route = findRoute(location.pathname);
    if (!route) {
      showNotFound();
      return;
    }

    if (route.redirect === 'auto-home') {
      var restored = await validateSession('');
      window.location.href = restored && restored.user ? roleHome(restored.user.role_id) : (BASE_URL + '/login');
      return;
    }

    if (route.layout === 'standalone') {
      var currentSession = await validateSession('');
      if (route.page === 'login_v' && currentSession && currentSession.user) {
        window.location.href = roleHome(currentSession.user.role_id);
        return;
      }
      setContext(route, currentSession || {});
      renderStandaloneShell();
      await loadTemplate(route);
      document.title = 'UTT System - ' + (route.title || 'Smart Education');
      return;
    }

    showLoading('Đang xác thực phiên đăng nhập...');
    var session = await validateSession(route.role || '');
    if (!session || !session.user) {
      window.location.href = BASE_URL + '/login';
      return;
    }

    setContext(route, session);
    var layoutData = await fetchLayoutData(session);
    if (
      (route.page === 'duyetdiemthimay_v' || route.page === 'nhapdiemcuoikybomon_v') &&
      Number((layoutData.profile || {}).is_department_head || 0) !== 1
    ) {
      window.location.href = BASE_URL + '/thongke';
      return;
    }
    renderAppShell(route, session, layoutData);
    await loadTemplate(route);
    document.title = 'UTT System - ' + (route.title || 'Smart Education');
  }

  bootRoute().catch(function (error) {
    console.error(error);
    showError(error.message || 'Không thể khởi tạo frontend runtime.');
  });
})();
