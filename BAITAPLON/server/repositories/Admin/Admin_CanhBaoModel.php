<?php
class Admin_CanhBaoModel extends connectDB {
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

    private function getFailCondition($alias = 'g') {
        return "(" . $alias . ".pass_status = '0' OR " . $alias . ".pass_status = 0 OR " . $alias . ".pass_status = 'FAIL' OR " . $alias . ".letter_grade = 'F' OR " . $alias . ".total10 < 4.0)";
    }

    private function esc($value) {
        return mysqli_real_escape_string($this->con, (string)$value);
    }

    private function cohortEligibleCondition($classAlias, $termId) {
        $termId = $this->esc($termId);
        return "COALESCE(
                    (SELECT ctp.first_start_year
                     FROM cohort_training_policies ctp
                     WHERE ctp.cohort = CAST(LEFT($classAlias.class_id, 2) AS UNSIGNED)
                     LIMIT 1),
                    $classAlias.enroll_year
                ) <= COALESCE((SELECT start_year FROM academic_terms WHERE term_id = '$termId' LIMIT 1), $classAlias.enroll_year)";
    }
    
    public function getTerms() {
        return mysqli_query($this->con, "SELECT * FROM academic_terms WHERE end_date < CURRENT_DATE ORDER BY start_year DESC, term_id DESC");
    }

    public function getFaculties() {
        return mysqli_query($this->con, "SELECT * FROM faculties");
    }

    public function getClassesByMajorAndTerm($majorId, $termId = '', $facultyId = '') {
        $this->ensureCohortPolicySchema();
        $majorId = $this->esc($majorId);
        $termId = $this->esc($termId);
        $facultyId = $this->esc($facultyId);

        $where = ["c.id_nganh = '$majorId'"];
        if ($facultyId !== '') {
            $where[] = "c.faculty_id = '$facultyId'";
        }
        if ($termId !== '') {
            $where[] = $this->cohortEligibleCondition('c', $termId);
        }

        $sql = "SELECT c.class_id, c.class_name
                FROM classes c
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.enroll_year ASC, c.class_id ASC";

        return mysqli_query($this->con, $sql);
    }

    public function getWarningList($term_id, $faculty_id = '', $id_nganh = '', $class_id = '') {
        $this->ensureCohortPolicySchema();
        $failCondition = $this->getFailCondition('g');
        $where = "WHERE co.term_id = '$term_id'";
        if (!empty($faculty_id)) $where .= " AND c.faculty_id = '$faculty_id'";
        if (!empty($id_nganh))   $where .= " AND c.id_nganh = '$id_nganh'";
        if (!empty($class_id))   $where .= " AND c.class_id = '$class_id'";
        $where .= " AND " . $this->cohortEligibleCondition('c', $term_id);

        $sql = "SELECT * FROM (
            SELECT 
                s.student_code, 
                up.name, 
                c.class_name, 
                s.user_id,
                ROUND(SUM(g.total4 * crs.credits) / SUM(crs.credits), 2) as gpa_4,
                COALESCE((SELECT total_score FROM student_training_score WHERE user_id = s.user_id AND term_id = '$term_id' LIMIT 1), 0) as drl,
                COUNT(DISTINCT CASE WHEN $failCondition THEN crs.course_id END) as count_failed,
                COUNT(DISTINCT CASE WHEN $failCondition AND CAST(LEFT(c.class_id, 2) AS UNSIGNED) < 75 THEN crs.course_id END) as count_thi_lai,
                COUNT(DISTINCT CASE WHEN $failCondition AND CAST(LEFT(c.class_id, 2) AS UNSIGNED) >= 75 THEN crs.course_id END) as count_hoc_lai,
                GROUP_CONCAT(DISTINCT
                    CASE
                        WHEN $failCondition THEN CONCAT(
                            crs.course_name,
                            ' (',
                            CASE
                                WHEN CAST(LEFT(c.class_id, 2) AS UNSIGNED) < 75 THEN 'Thi lại'
                                ELSE 'Học lại'
                            END,
                            ')'
                        )
                    END
                    SEPARATOR ', '
                ) as failed_courses
            FROM students s
            JOIN userprofiles up ON s.user_id = up.user_id
            JOIN classes c ON s.class_id = c.class_id
            JOIN grades g ON s.user_id = g.user_id
            JOIN course_offerings co ON g.offering_id = co.offering_id
            JOIN courses crs ON co.course_id = crs.course_id
            $where
            GROUP BY s.user_id
        ) AS temp 
        WHERE gpa_4 < 2.0 OR drl < 50 OR count_failed >= 3
        ORDER BY gpa_4 ASC";

        return mysqli_query($this->con, $sql);
    }
}
?>
