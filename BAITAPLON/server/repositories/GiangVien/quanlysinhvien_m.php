<?php
class quanlysinhvien_m extends connectDB
{
    private function esc($value)
    {
        return mysqli_real_escape_string($this->con, (string)$value);
    }

    public function getclass($teacherId)
    {
        $teacherId = $this->esc($teacherId);
        $sql = "SELECT DISTINCT
                    co.offering_id,
                    co.class_id AS lop_hoc,
                    co.course_id,
                    c.course_name,
                    co.term_id,
                    f.faculty_id,
                    f.faculty_name
                FROM course_offerings co
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN nganh n ON n.id_nganh = c.id_nganh
                LEFT JOIN faculties f ON f.faculty_id = n.faculty_id
                WHERE co.user_id = '$teacherId'
                ORDER BY co.term_id DESC, co.course_id ASC, co.class_id ASC";
        return mysqli_query($this->con, $sql);
    }

    public function filterstudent($student, $offeringId, $teacherId)
    {
        $teacherId = $this->esc($teacherId);
        $student = $this->esc($student);
        $offeringId = $this->esc($offeringId);
        $offeringCondition = "('$offeringId' = '' OR co.offering_id = '$offeringId')";
        if (strpos($offeringId, 'course::') === 0) {
            $parts = explode('::', $offeringId, 3);
            $termId = $this->esc($parts[1] ?? '');
            $courseId = $this->esc($parts[2] ?? '');
            $offeringCondition = "co.term_id = '$termId' AND co.course_id = '$courseId'";
        }
        $sql = "SELECT DISTINCT
                    co.offering_id,
                    co.course_id,
                    c.course_name,
                    co.class_id AS lop_hoc,
                    co.term_id,
                    u.user_id AS ma_sv,
                    up.name AS ten_sv,
                    DATE_FORMAT(up.birthday,'%d/%m/%Y') AS ngay_sinh,
                    up.gender AS gioi_tinh,
                    u.email AS email,
                    f.faculty_name AS khoa,
                    e.status AS trang_thai
                FROM (
                    SELECT offering_id, user_id, MAX(status) AS status
                    FROM enrollments
                    GROUP BY offering_id, user_id
                ) e
                JOIN users u ON e.user_id = u.user_id
                JOIN userprofiles up ON u.user_id = up.user_id
                JOIN course_offerings co ON e.offering_id = co.offering_id
                JOIN courses c ON co.course_id = c.course_id
                JOIN nganh n ON n.id_nganh = c.id_nganh
                JOIN faculties f ON n.faculty_id = f.faculty_id
                WHERE u.role_id = 'student'
                  AND co.user_id = '$teacherId'
                  AND $offeringCondition
                  AND (u.user_id LIKE '%$student%' OR up.name LIKE '%$student%')
                ORDER BY co.term_id DESC, co.course_id ASC, up.name ASC";
        return mysqli_query($this->con, $sql);
    }
    

    public function checkStudentExists($userId, $sectionCode)
{
    $sql = "
        SELECT 1
        FROM enrollments e
        JOIN course_offerings co ON e.offering_id = co.offering_id
        WHERE e.user_id = '$userId'
        AND co.class_id = '$sectionCode'
        LIMIT 1
    ";

    $result = mysqli_query($this->con, $sql);
    return mysqli_num_rows($result) > 0;
} 
public function getinformationupdate($user_id, $offering_id)
    {
        $sql = "
            SELECT
            e.user_id            AS ma_sv,
            e.offering_id,
            co.class_id          AS lop_hoc,
            f.faculty_name       AS khoa,
            e.status             AS trang_thai
            FROM enrollments e
            JOIN course_offerings co ON e.offering_id = co.offering_id
            JOIN courses c           ON co.course_id = c.course_id
            JOIN nganh n           ON n.id_nganh = c.id_nganh
            JOIN faculties f         ON n.faculty_id = f.faculty_id
            WHERE e.user_id = '$user_id'
            AND e.offering_id = '$offering_id'
            LIMIT 1;

    ";
        return mysqli_query($this->con, $sql);
    }
public function updatestudent($user_id, $offering_id, $new_offering_id, $trang_thai, $teacherId, $targetOfferingId = '')
    {
        $user_id = $this->esc($user_id);
        $offering_id = $this->esc($offering_id);
        $new_offering_id = $this->esc($new_offering_id);
        $trang_thai = $this->esc($trang_thai);
        $teacherId = $this->esc($teacherId);
        $targetOfferingId = $this->esc($targetOfferingId);

        if ($targetOfferingId !== '') {
            $sql = "
                UPDATE enrollments e
                JOIN course_offerings target
                  ON target.offering_id = '$targetOfferingId'
                 AND target.user_id = '$teacherId'
                SET e.offering_id = target.offering_id,
                    e.status = '$trang_thai'
                WHERE e.user_id = '$user_id'
                  AND e.offering_id = '$offering_id'
                  AND ('$targetOfferingId' = '$offering_id' OR NOT EXISTS (
                      SELECT 1
                      FROM enrollments e2
                      WHERE e2.user_id = '$user_id'
                        AND e2.offering_id = target.offering_id
                  ));
            ";
            return mysqli_query($this->con, $sql);
        }

        $sql = "
            UPDATE enrollments e
            SET 
                e.offering_id   = (SELECT co.offering_id from course_offerings co JOIN academic_terms a ON a.term_id = co.term_id where co.class_id='$new_offering_id' and co.user_id='$teacherId' AND CURDATE() BETWEEN a.start_date AND a.end_date ORDER BY a.start_date DESC, co.offering_id DESC LIMIT 1),
                e.status = '$trang_thai'
            WHERE e.user_id = '$user_id'
            AND e.offering_id = '$offering_id'
            AND NOT EXISTS (
                SELECT 1
                FROM enrollments e2
                WHERE e2.user_id = '$user_id'
                    AND e2.offering_id = (SELECT co.offering_id from course_offerings co JOIN academic_terms a ON a.term_id = co.term_id where co.class_id='$new_offering_id' and co.user_id='$teacherId' AND CURDATE() BETWEEN a.start_date AND a.end_date ORDER BY a.start_date DESC, co.offering_id DESC LIMIT 1)
            );
        ";
        return mysqli_query($this->con, $sql);
    }
    public function deletestudent($user_id, $offering_id)
{
    $sql = "
        DELETE FROM enrollments
        WHERE user_id = '$user_id'
          AND offering_id = '$offering_id'
    ";

    return mysqli_query($this->con, $sql);
}

public function createstudent($user_id, $class_id, $trang_thai, $teacherId)
{
    $user_id = $this->esc($user_id);
    $class_id = $this->esc($class_id);
    $trang_thai = $this->esc($trang_thai);
    $teacherId = $this->esc($teacherId);

    $sql = "
        INSERT INTO enrollments (offering_id, user_id, status)
        SELECT target.offering_id, '$user_id', '$trang_thai'
        FROM (
            SELECT co.offering_id
            FROM course_offerings co
            JOIN academic_terms a ON a.term_id = co.term_id
            WHERE co.class_id = '$class_id'
              AND co.user_id = '$teacherId'
            ORDER BY
              (CURDATE() BETWEEN a.start_date AND a.end_date) DESC,
              a.start_date DESC,
              co.offering_id DESC
            LIMIT 1
        ) AS target
        WHERE EXISTS (
            SELECT 1
            FROM users u
            WHERE u.user_id = '$user_id'
              AND u.role_id = 'student'
        )
          AND NOT EXISTS (
            SELECT 1
            FROM enrollments e
            WHERE e.user_id = '$user_id'
              AND e.offering_id = target.offering_id
        )
    ";

    return mysqli_query($this->con, $sql);
}


}
?>
