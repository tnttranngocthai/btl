<?php
class Admin_LopHP_m extends connectDB {
    private function ensureCourseOfferingSchema() {
        $check = mysqli_query($this->con, "SHOW COLUMNS FROM course_offerings LIKE 'exam_mode'");
        if (!$check || mysqli_num_rows($check) === 0) {
            mysqli_query($this->con, "ALTER TABLE course_offerings ADD COLUMN exam_mode ENUM('standard','computer_exam') NOT NULL DEFAULT 'standard' AFTER term_id");
        }
    }

    private function ensureCohortPolicySchema() {
        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS cohort_training_policies (
            cohort INT NOT NULL PRIMARY KEY,
            first_start_year INT NOT NULL,
            note VARCHAR(255) NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        mysqli_query($this->con, "INSERT INTO cohort_training_policies (cohort, first_start_year, note) VALUES
            (74, 2023, 'K74 bat dau nam hoc 2023-2024'),
            (75, 2024, 'K75 bat dau nam hoc 2024-2025'),
            (76, 2025, 'K76 bat dau nam hoc 2025-2026')
        ON DUPLICATE KEY UPDATE
            first_start_year = VALUES(first_start_year),
            note = VALUES(note)");
    }

    private function extractCohortFromClassId($classId) {
        if (preg_match('/^(\d{2})/', (string)$classId, $matches)) {
            return (int)$matches[1];
        }
        return 0;
    }

    private function getCohortStartYear($cohort) {
        $this->ensureCohortPolicySchema();
        $cohort = (int)$cohort;
        if ($cohort <= 0) {
            return 0;
        }
        $sql = "SELECT first_start_year FROM cohort_training_policies WHERE cohort = $cohort LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            $row = mysqli_fetch_assoc($rs);
            return (int)($row['first_start_year'] ?? 0);
        }
        return 0;
    }
    

    public function layDanhSachKhoa() {
        return mysqli_query($this->con, "SELECT faculty_id, faculty_name FROM faculties");
    }


   public function layNganhTheoKhoa($id_khoa) {
        $sql = "SELECT id_nganh, ten_nganh FROM nganh WHERE faculty_id = ?";
        $stmt = $this->con->prepare($sql);
        $stmt->bind_param("s", $id_khoa);
        $stmt->execute();
        return $stmt->get_result();
    }


    public function layLopTheoNganh($id_nganh) {
        $sql = "SELECT class_id, class_name FROM classes WHERE id_nganh = ?";
        $stmt = $this->con->prepare($sql);
        $stmt->bind_param("s", $id_nganh);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function layThongTinLop($id_lop) {
        $sql = "SELECT c.enroll_year, c.class_name, n.faculty_id 
                FROM classes c 
                JOIN nganh n ON c.id_nganh = n.id_nganh 
                WHERE c.class_id = ? LIMIT 1";
        $stmt = $this->con->prepare($sql);
        $stmt->bind_param("s", $id_lop);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $cohort = $this->extractCohortFromClassId($id_lop);
        $row['cohort'] = $cohort;
        $row['first_start_year'] = $this->getCohortStartYear($cohort);
        $currentYear = (int)date('Y');
        $currentMonth = (int)date('n');
        $academicStartYear = $currentMonth < 9 ? ($currentYear - 1) : $currentYear;
        $row['current_study_year'] = max(1, $academicStartYear - (int)$row['first_start_year'] + 1);
        return $row;
    }

   public function layGVTheoKhoa($id_khoa) {
        $sql = "SELECT u.user_id, p.name FROM users u JOIN userprofiles p ON u.user_id = p.user_id 
                WHERE u.role_id = 'teacher' AND p.faculty_id = ?";
        $stmt = $this->con->prepare($sql);
        $stmt->bind_param("s", $id_khoa);
        $stmt->execute();
        return $stmt->get_result();
    }


    public function layKyHocPhuHop($id_lop) {
        $cohort = $this->extractCohortFromClassId($id_lop);
        $startYear = $this->getCohortStartYear($cohort);
        $sqlKy = "SELECT t.term_id, CONCAT(t.term, ' (', t.year, ')') as ten_ky, 'READY' as trang_thai
                  FROM academic_terms t 
                  WHERE t.start_date > CURDATE()";
        if ($startYear > 0) {
            $sqlKy .= " AND t.start_year >= " . (int)$startYear;
        }
        $sqlKy .= "
                  ORDER BY t.start_date ASC";
        
        $stmt = $this->con->prepare($sqlKy);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function layMonChuaHoc($id_nganh, $id_lop) {
        $sql = "SELECT course_id, course_name, credits, suggested_year, suggested_semester 
                FROM courses 
                WHERE id_nganh = ? AND course_id NOT IN (SELECT course_id FROM course_offerings WHERE class_id = ?)
                ORDER BY suggested_year ASC, suggested_semester ASC";
        $stmt = $this->con->prepare($sql);
        $stmt->bind_param("ss", $id_nganh, $id_lop);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function layKyHienTai() {
        $res = mysqli_query($this->con, "SELECT term_id FROM academic_terms WHERE NOW() BETWEEN start_date AND end_date LIMIT 1");
        $row = mysqli_fetch_assoc($res);
        return $row['term_id'] ?? '';
    }

    public function luuLichHoc($id_ky, $ds_tam) {
        $this->ensureCourseOfferingSchema();
        $this->con->begin_transaction();
        try {
            foreach ($ds_tam as $v) {
                $maHP = "HP_" . $v['maM'] . "_" . $v['maL'] . "_" . $id_ky;
                $examMode = mysqli_real_escape_string($this->con, $v['exam_mode'] ?? 'standard');
                if (!in_array($examMode, ['standard', 'computer_exam'], true)) {
                    $examMode = 'standard';
                }
                $this->con->query("INSERT INTO course_offerings (offering_id, course_id, class_id, user_id, term_id, exam_mode) VALUES ('$maHP','{$v['maM']}','{$v['maL']}','{$v['maG']}','$id_ky','$examMode')");
                $this->con->query("INSERT IGNORE INTO enrollments (offering_id, user_id, status) 
                                   SELECT '$maHP', user_id, 'Enrolled' FROM students WHERE class_id = '{$v['maL']}'");
            }
            $this->con->commit(); return true;
        } catch (Exception $e) { $this->con->rollback(); return false; }
    }
    


}
?>
