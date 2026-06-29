<?php
class Admin_Lop_m extends connectDB {
  private function ensureHomeroomSchema() {
    mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS class_homeroom_assignments (
        class_id VARCHAR(100) NOT NULL,
        teacher_id VARCHAR(100) NOT NULL,
        assigned_by VARCHAR(100) NULL,
        assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (class_id),
        INDEX idx_homeroom_teacher (teacher_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $check = mysqli_query($this->con, "SHOW COLUMNS FROM classes LIKE 'homeroom_teacher_id'");
    if (!$check || mysqli_num_rows($check) === 0) {
        mysqli_query($this->con, "ALTER TABLE classes ADD COLUMN homeroom_teacher_id VARCHAR(100) NULL AFTER enroll_year");
    }
  }
    
  // crud cho lớp. 
   public function Show_Data($search = "", $faculty_id = "", $id_nganh = "") {
    $this->ensureHomeroomSchema();
    $sql = "SELECT c.*, f.faculty_name, n.ten_nganh 
            FROM classes c
            LEFT JOIN faculties f ON c.faculty_id = f.faculty_id
            LEFT JOIN nganh n ON c.id_nganh = n.id_nganh
            WHERE 1=1";

    if (!empty($search)) {
        $sql .= " AND (c.class_name LIKE '%$search%' OR c.class_id LIKE '%$search%')";
    }
    if (!empty($faculty_id)) {
        $sql .= " AND c.faculty_id = '$faculty_id'";
    }
    if (!empty($id_nganh)) {
        $sql .= " AND c.id_nganh = '$id_nganh'";
    }
    $sql .= " ORDER BY c.class_id DESC";
    return mysqli_query($this->con, $sql);
}


    public function Get_Faculties() {
        return mysqli_query($this->con, "SELECT * FROM faculties");
 }

   
    public function Get_Nganh_By_Faculty($f_id = "") {
    $sql = "SELECT * FROM nganh";
    if (!empty($f_id)) {
        $sql .= " WHERE faculty_id = '$f_id'";
    }
    return mysqli_query($this->con, $sql);
}
   

    public function Admin_Lop_ins($class_id, $class_name, $faculty_id, $id_nganh) {
        $sql = "INSERT INTO classes (class_id, class_name, faculty_id, id_nganh) 
                VALUES ('$class_id', '$class_name', '$faculty_id', '$id_nganh')";
        return mysqli_query($this->con, $sql);
    }



    // chi tiết
public function Get_Class_Info($class_id) {
    $this->ensureHomeroomSchema();
    $sql = "SELECT c.*, f.faculty_name, n.ten_nganh 
            FROM classes c
            LEFT JOIN faculties f ON c.faculty_id = f.faculty_id
            LEFT JOIN nganh n ON c.id_nganh = n.id_nganh
            WHERE c.class_id = '$class_id'";
    return mysqli_query($this->con, $sql);
}

public function getHomeroomTeacherOptions($facultyId = '')
{
    $facultyFilter = '';
    if ($facultyId !== '') {
        $facultyId = mysqli_real_escape_string($this->con, $facultyId);
        $facultyFilter = " AND t.faculty_id = '$facultyId'";
    }
    $sql = "SELECT t.user_id, up.name, t.teacher_code
            FROM teachers t
            JOIN userprofiles up ON up.user_id = t.user_id
            WHERE 1=1 $facultyFilter
            ORDER BY up.name ASC";
    return mysqli_query($this->con, $sql);
}

public function assignHomeroomTeacher($classId, $teacherId, $assignedBy)
{
    $this->ensureHomeroomSchema();
    $classId = mysqli_real_escape_string($this->con, $classId);
    $teacherId = mysqli_real_escape_string($this->con, $teacherId);
    $assignedBy = mysqli_real_escape_string($this->con, $assignedBy);
    mysqli_query($this->con, "UPDATE classes SET homeroom_teacher_id = '$teacherId' WHERE class_id = '$classId'");
    return mysqli_query($this->con, "INSERT INTO class_homeroom_assignments (class_id, teacher_id, assigned_by, assigned_at)
            VALUES ('$classId', '$teacherId', '$assignedBy', NOW())
            ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), assigned_by = VALUES(assigned_by), assigned_at = NOW()");
}

public function getHomeroomTeacherByClass($classId)
{
    $this->ensureHomeroomSchema();
    $classId = mysqli_real_escape_string($this->con, $classId);
    $sql = "SELECT c.homeroom_teacher_id, up.name, t.teacher_code, cha.assigned_at, cha.assigned_by
            FROM classes c
            LEFT JOIN teachers t ON t.user_id = c.homeroom_teacher_id
            LEFT JOIN userprofiles up ON up.user_id = c.homeroom_teacher_id
            LEFT JOIN class_homeroom_assignments cha ON cha.class_id = c.class_id
            WHERE c.class_id = '$classId'
            LIMIT 1";
    $rs = mysqli_query($this->con, $sql);
    return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
}

public function Get_Terms_By_Year($namNhapHoc) {
    $sql = "SELECT term_id, CONCAT(term, ' (', year, ')') as ky_nam 
            FROM academic_terms 
            WHERE year >= $namNhapHoc 
            ORDER BY year DESC, term DESC";
    return mysqli_query($this->con, $sql);
}

public function Get_LopHP_By_Class($maLopHC, $maKy = "") {
    $sql = "SELECT DISTINCT
                   t.term_id,
                   co.offering_id,
                   CONCAT(t.term, ' (', t.year, ')') AS ky_nam, 
                   c.course_name,
                   up.name AS giang_vien, 
                   (SELECT COUNT(DISTINCT st.user_id) FROM students st WHERE st.class_id = '$maLopHC') AS si_so_hc, 
                   (SELECT COUNT(DISTINCT e.user_id) FROM enrollments e WHERE e.offering_id = co.offering_id) AS si_so_mon 
            FROM course_offerings co 
            JOIN academic_terms t ON co.term_id = t.term_id 
            JOIN courses c ON co.course_id = c.course_id 
            LEFT JOIN userprofiles up ON co.user_id = up.user_id 
            WHERE co.class_id = '$maLopHC'";
    if (!empty($maKy)) { $sql .= " AND co.term_id = '$maKy'"; }
    $sql .= " ORDER BY t.year DESC, t.term DESC";
    return mysqli_query($this->con, $sql);
}


// bảng điểm
 
    public function Get_BangDiem_By_Offering($offering_id) {
    $sql = "
        SELECT 
            DISTINCT up.user_id,
            up.name,
            g.attendance_score,
            g.midterm_score,
            g.final_score,
            ROUND(g.total10, 1) AS total10,
            ROUND(g.total4, 2) AS total4,
            g.letter_grade
        FROM (
            SELECT DISTINCT offering_id, user_id
            FROM enrollments
        ) e
        JOIN userprofiles up 
            ON e.user_id = up.user_id
        LEFT JOIN grades g 
            ON g.user_id = e.user_id 
            AND g.offering_id = e.offering_id
        WHERE e.offering_id = '$offering_id'
        ORDER BY up.name ASC
    ";

    return mysqli_query($this->con, $sql);
}




public function get_f_id($name) {
        $sql = "SELECT faculty_id FROM faculties WHERE faculty_name = '$name' LIMIT 1";
        $res = mysqli_query($this->con, $sql);
        if($row = mysqli_fetch_array($res)) return $row['faculty_id'];
        return null;
    }

    
    public function get_n_id($name) {
        $sql = "SELECT id_nganh FROM nganh WHERE ten_nganh = '$name' LIMIT 1";
        $res = mysqli_query($this->con, $sql);
        if($row = mysqli_fetch_array($res)) return $row['id_nganh'];
        return null;
    }
   
}
?>
