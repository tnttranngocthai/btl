(function () {
  function route(regex, config) {
    return Object.assign({ regex: regex }, config || {});
  }

  window.UTTFrontendRoutes = [
    route(/^\/?$/, { redirect: 'auto-home' }),

    route(/^\/login\/?$/, { page: 'login_v', section: 'Chung', layout: 'standalone', title: 'Đăng nhập' }),
    route(/^\/login\/forgotPassword\/?$/, { page: 'forgot_password_v', section: 'Chung', layout: 'standalone', title: 'Quên mật khẩu' }),
    route(/^\/login\/verifyCode\/?$/, { page: 'verify_code_v', section: 'Chung', layout: 'standalone', title: 'Xác thực mã' }),
    route(/^\/login\/resetPassword\/?$/, { page: 'reset_password_v', section: 'Chung', layout: 'standalone', title: 'Đặt lại mật khẩu' }),

    route(/^\/profile\/?$/, { page: 'profile_v', section: 'Chung', layout: 'app', protected: true, title: 'Hồ sơ cá nhân', indicator: 'HỒ SƠ CÁ NHÂN' }),
    route(/^\/cai_dat\/?$/, { page: 'cai_dat_v', section: 'Chung', layout: 'app', protected: true, title: 'Cài đặt', indicator: 'CÀI ĐẶT HỆ THỐNG' }),

    route(/^\/tongquancuahocsinh(?:\/Get_data)?\/?$/, { page: 'tongquancuahocsinh_v', section: 'SinhVien', layout: 'app', protected: true, role: 'student', activeNav: 'dashboard', title: 'Tổng quan sinh viên', indicator: 'TRANG CÁ NHÂN' }),
    route(/^\/tracuudiem(?:\/Get_data)?\/?$/, { page: 'tracuudiem_v', section: 'SinhVien', layout: 'app', protected: true, role: 'student', activeNav: 'bang_diem', title: 'Tra cứu điểm', indicator: 'BẢNG ĐIỂM CHI TIẾT' }),
    route(/^\/(?:tracuudiem|chitietdiem)\/chitiet\/([^/]+)\/([^/]+)\/?$/, { page: 'chitietdiem_v', section: 'GiangVien', layout: 'app', protected: true, role: 'student', activeNav: 'bang_diem', title: 'Chi tiết điểm', indicator: 'CHI TIẾT KẾT QUẢ', paramNames: ['courseId', 'termId'] }),
    route(/^\/tracuudiemrenluyen(?:\/Get_data)?\/?$/, { page: 'tracuudiemrenluyen_v', section: 'SinhVien', layout: 'app', protected: true, role: 'student', activeNav: 'diem_ren_luyen_sv', title: 'Điểm rèn luyện', indicator: 'ĐIỂM RÈN LUYỆN' }),
    route(/^\/tracuumon(?:\/Get_data)?\/?$/, { page: 'tracuumon_v', section: 'SinhVien', layout: 'app', protected: true, role: 'student', activeNav: 'chuong_trinh_hoc', title: 'Chương trình học', indicator: 'CHƯƠNG TRÌNH HỌC' }),
    route(/^\/LoTrinhHocTap(?:\/Get_data)?\/?$/, { page: 'LoTrinhHocTap_v', section: 'SinhVien', layout: 'app', protected: true, role: 'student', activeNav: 'chuong_trinh_hoc', title: 'Lộ trình học tập', indicator: 'LỘ TRÌNH HỌC TẬP' }),

    route(/^\/thongke(?:\/Get_data)?\/?$/, { page: 'thongke_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'dashboard', title: 'Dashboard giảng viên', indicator: 'DASHBOARD GIẢNG VIÊN' }),
    route(/^\/nhapdiemsinhvien(?:\/Get_data)?\/?$/, { page: 'nhapdiemsinhvien_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'nhap_diem', title: 'Nhập điểm sinh viên', indicator: 'NHẬP ĐIỂM SINH VIÊN' }),
    route(/^\/nhapdiemcuoikybomon(?:\/Get_data)?\/?$/, { page: 'nhapdiemcuoikybomon_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'nhap_ck_bomon', title: 'Nhập điểm cuối kỳ bộ môn', indicator: 'NHẬP ĐIỂM CUỐI KỲ BỘ MÔN' }),
    route(/^\/duyetdiemthimay(?:\/Get_data)?\/?$/, { page: 'duyetdiemthimay_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'duyet_thi_may', title: 'Duyệt điểm thi máy', indicator: 'DUYỆT ĐIỂM THI MÁY' }),
    route(/^\/quanlymondangday(?:\/Get_data)?\/?$/, { page: 'quanlymondangday_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'mon_day', title: 'Môn học phụ trách', indicator: 'MÔN HỌC PHỤ TRÁCH' }),
    route(/^\/quanlymondangday\/danhsach\/([^/]+)\/?$/, { page: 'danhsachsinhvien_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'mon_day', title: 'Danh sách sinh viên lớp học phần', indicator: 'DANH SÁCH LỚP HỌC PHẦN', paramNames: ['offeringId'] }),
    route(/^\/quanlysinhvien(?:\/Get_data)?\/?$/, { page: 'quanlysinhvien_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'lop_hp', title: 'Quản lý sinh viên', indicator: 'DANH SÁCH LỚP HP' }),
    route(/^\/quanlysinhvien\/sua\/([^/]+)\/([^/]+)\/?$/, { page: 'suasinhvien_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'lop_hp', title: 'Sửa sinh viên lớp học phần', indicator: 'CẬP NHẬT SINH VIÊN', paramNames: ['studentId', 'offeringId'] }),
    route(/^\/diemrenluyen(?:\/Get_data)?\/?$/, { page: 'diemrenluyen_v', section: 'GiangVien', layout: 'app', protected: true, role: 'teacher', activeNav: 'diem_ren_luyen_cvht', title: 'Điểm rèn luyện cố vấn', indicator: 'ĐIỂM RÈN LUYỆN CỐ VẤN' }),

    route(/^\/Admin_Dashboard(?:\/Get_data)?\/?$/, { page: 'Admin_Dashboard_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'dashboard', title: 'Dashboard admin', indicator: 'BẢNG ĐIỀU KHIỂN' }),
    route(/^\/Admin_Sinhvien(?:\/Get_data)?\/?$/, { page: 'Admin_sinhvien_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'sinh_vien', title: 'Quản lý sinh viên', indicator: 'QUẢN LÝ SINH VIÊN' }),
    route(/^\/Admin_Sinhvien\/Add_sinhvien\/?$/, { page: 'Admin_add_sinhvien_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'sinh_vien', title: 'Thêm sinh viên', indicator: 'THÊM SINH VIÊN' }),
    route(/^\/Admin_Sinhvien\/Edit\/([^/]+)\/?$/, { page: 'Admin_edit_sinhvien_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'sinh_vien', title: 'Sửa sinh viên', indicator: 'CHỈNH SỬA HỒ SƠ SINH VIÊN', paramNames: ['studentId'] }),
    route(/^\/Admin_Sinhvien\/ImportExcel\/?$/, { page: 'Admin_import_sinhvien_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'sinh_vien', title: 'Import sinh viên', indicator: 'NHẬP DỮ LIỆU SINH VIÊN' }),

    route(/^\/Admin_Giaovien(?:\/Get_data)?\/?$/, { page: 'Admin_quanlygiaovien_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'giao_vien', title: 'Quản lý giảng viên', indicator: 'QUẢN LÝ GIẢNG VIÊN' }),
    route(/^\/Admin_Giaovien\/Add_giaovien\/?$/, { page: 'Admin_add_giaovien_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'giao_vien', title: 'Thêm giảng viên', indicator: 'THÊM GIẢNG VIÊN' }),
    route(/^\/Admin_Giaovien\/Edit\/([^/]+)\/?$/, { page: 'Admin_edit_giaovien_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'giao_vien', title: 'Sửa giảng viên', indicator: 'CHỈNH SỬA GIẢNG VIÊN', paramNames: ['teacherId'] }),
    route(/^\/Admin_Giaovien\/LichDay\/([^/]+)\/?$/, { page: 'Admin_quanlygiaovien_lichday_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'giao_vien', title: 'Lịch dạy giảng viên', indicator: 'LỊCH DẠY GIẢNG VIÊN', paramNames: ['teacherId'] }),
    route(/^\/Admin_Giaovien\/ImportExcel\/?$/, { page: 'Admin_import_giaovien_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'giao_vien', title: 'Import giảng viên', indicator: 'NHẬP DỮ LIỆU GIẢNG VIÊN' }),

    route(/^\/Admin_Lop(?:\/Get_data)?\/?$/, { page: 'Admin_lophanhchinh_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'lop_khoa', title: 'Quản lý lớp hành chính', indicator: 'QUẢN LÝ LỚP HÀNH CHÍNH' }),
    route(/^\/Admin_Lop\/Add_lop\/?$/, { page: 'Admin_add_lop_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'lop_khoa', title: 'Thêm lớp hành chính', indicator: 'THÊM LỚP HÀNH CHÍNH' }),
    route(/^\/Admin_Lop\/ViewDetails\/([^/]+)\/?$/, { page: 'Admin_lophanhchinh_chitiet_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'lop_khoa', title: 'Chi tiết lớp hành chính', indicator: 'CHI TIẾT LỚP HÀNH CHÍNH', paramNames: ['classId'] }),
    route(/^\/Admin_Lop\/DiemChiTiet\/([^/]+)\/?$/, { page: 'Admin_lophanhchinh_bangdiem_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'lop_khoa', title: 'Bảng điểm học phần', indicator: 'BẢNG ĐIỂM HỌC PHẦN', paramNames: ['offeringId'] }),
    route(/^\/Admin_Lop\/ImportExcel\/?$/, { page: 'Admin_import_lop_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'lop_khoa', title: 'Import lớp', indicator: 'NHẬP DỮ LIỆU LỚP' }),

    route(/^\/Admin_LopHP(?:\/Get_data)?\/?$/, { page: 'Admin_LopHP_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'hoc_phan', title: 'Quản lý học phần', indicator: 'QUẢN LÝ HỌC PHẦN' }),
    route(/^\/Admin_QuyTrinhDiem(?:\/Get_data)?\/?$/, { page: 'Admin_QuyTrinhDiem_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'quy_trinh_diem', title: 'Quy trình điểm', indicator: 'QUY TRÌNH NHẬP ĐIỂM' }),
    route(/^\/Admin_CanhBao(?:\/Get_data)?\/?$/, { page: 'Admin_CanhBao_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'canh_bao', title: 'Cảnh báo học vụ', indicator: 'CẢNH BÁO HỌC VỤ' }),
    route(/^\/Admin_HocBong(?:\/Get_data)?\/?$/, { page: 'Admin_HocBong_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'hoc_bong', title: 'Học bổng', indicator: 'XÉT HỌC BỔNG' }),
    route(/^\/Admin_HocLai(?:\/Get_data)?\/?$/, { page: 'Admin_HocLai_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'hoc_lai', title: 'Học lại thi lại', indicator: 'HỌC LẠI / THI LẠI' }),
    route(/^\/Admin_DiemRenLuyen(?:\/Get_data)?\/?$/, { page: 'Admin_DiemRenLuyen_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'diem_ren_luyen', title: 'Điểm rèn luyện', indicator: 'ĐIỂM RÈN LUYỆN' }),
    route(/^\/Admin_Curriculum(?:\/Get_data)?\/?$/, { page: 'Admin_Curriculum_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'curriculum', title: 'Quản lý ngành học', indicator: 'QUẢN LÝ NGÀNH HỌC' }),
    route(/^\/Admin_Department(?:\/Get_data)?\/?$/, { page: 'Admin_Department_v', section: 'Admin', layout: 'app', protected: true, role: 'admin', activeNav: 'phong_ban_admin', title: 'Phòng ban admin', indicator: 'PHÒNG BAN ADMIN' })
  ];
})();
