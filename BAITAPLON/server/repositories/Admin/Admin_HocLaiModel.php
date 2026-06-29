<?php
class Admin_HocLaiModel extends connectDB {
    private function esc($value) {
        return mysqli_real_escape_string($this->con, (string)$value);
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

    private function cohortEligibleCondition($classAlias, $termId) {
        $this->ensureCohortPolicySchema();
        $termId = $this->esc($termId);
        return "COALESCE(
                    (SELECT ctp.first_start_year
                     FROM cohort_training_policies ctp
                     WHERE ctp.cohort = CAST(LEFT($classAlias.class_id, 2) AS UNSIGNED)
                     LIMIT 1),
                    $classAlias.enroll_year
                ) <= COALESCE((SELECT start_year FROM academic_terms WHERE term_id = '$termId' LIMIT 1), $classAlias.enroll_year)";
    }

    private function getFailCondition($alias = 'g') {
        return "(" . $alias . ".pass_status = '0' OR " . $alias . ".pass_status = 0 OR " . $alias . ".pass_status = 'FAIL' OR " . $alias . ".letter_grade = 'F' OR " . $alias . ".total10 < 4.0)";
    }

    public function getFaculties() {
        return mysqli_query($this->con, "SELECT faculty_id, faculty_name FROM faculties");
    }

    public function getTermsByCohort($cohort = '') {
        $cohort = (int)$cohort;
        $sql = "SELECT term_id, term, year FROM academic_terms";
        if ($cohort > 0) {
            $startYear = $this->getCohortStartYear($cohort);
            if ($startYear > 0) {
                $sql .= " WHERE start_year >= $startYear";
            }
        }
        $sql .= " ORDER BY start_date DESC, term_id DESC";
        return mysqli_query($this->con, $sql);
    }

    public function getNganhByFaculty($faculty_id) {
        $faculty_id = $this->esc($faculty_id);
        $sql = "SELECT id_nganh, ten_nganh FROM nganh WHERE faculty_id = '$faculty_id'";
        $result = mysqli_query($this->con, $sql);
        return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    }

    public function getKhoaByNganh($id_nganh) {
        return $this->getKhoaByNganhAndTerm($id_nganh, '');
    }

    public function getKhoaByNganhAndTerm($id_nganh, $termId = '') {
        $id_nganh = $this->esc($id_nganh);
        $termId = $this->esc($termId);
        $where = ["c.id_nganh = '$id_nganh'", "LEFT(c.class_id, 2) REGEXP '^[0-9]{2}$'"];
        if ($termId !== '') {
            $where[] = $this->cohortEligibleCondition('c', $termId);
        }

        $sql = "SELECT DISTINCT CAST(LEFT(c.class_id, 2) AS UNSIGNED) AS cohort
                FROM classes c
                WHERE " . implode(' AND ', $where) . "
                ORDER BY cohort ASC";
        $result = mysqli_query($this->con, $sql);
        return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    }

    public function getLopByNganh($id_nganh, $khoa = '', $termId = '') {
        $id_nganh = $this->esc($id_nganh);
        $termId = $this->esc($termId);
        $where = ["c.id_nganh = '$id_nganh'"];
        if ($khoa !== '') {
            $khoa = (int)$khoa;
            $where[] = "CAST(LEFT(c.class_id, 2) AS UNSIGNED) = $khoa";
        }
        if ($termId !== '') {
            $where[] = $this->cohortEligibleCondition('c', $termId);
        }

        $sql = "SELECT c.class_id, c.class_name
                FROM classes c
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.class_id ASC";
        $result = mysqli_query($this->con, $sql);
        return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    }

    public function getDanhSachHocLai($id_nganh, $khoa = '', $termId = '', $classId = '') {
        $id_nganh = $this->esc($id_nganh);
        $khoa = $this->esc($khoa);
        $termId = $this->esc($termId);
        $classId = $this->esc($classId);
        $failConditionOrigin = $this->getFailCondition('origin');
        $latestFailCondition = $this->getFailCondition('latest');

        $where = ["cls.id_nganh = '$id_nganh'"];
        if ($khoa !== '') {
            $where[] = "CAST(LEFT(cls.class_id, 2) AS UNSIGNED) = " . (int)$khoa;
        }
        if ($termId !== '') {
            $where[] = "at.term_id = '$termId'";
            $where[] = $this->cohortEligibleCondition('cls', $termId);
        }
        if ($classId !== '') {
            $where[] = "cls.class_id = '$classId'";
        }

        $sql = "SELECT
                    s.user_id,
                    s.student_code,
                    s.enroll_year,
                    up.name,
                    cls.class_id,
                    cls.class_name,
                    crs.course_id,
                    crs.course_name,
                    crs.credits,
                    at.term_id,
                    at.term,
                    at.year,
                    origin.total10 AS failed_total10,
                    origin.total4 AS failed_total4,
                    origin.letter_grade AS failed_letter_grade,
                    origin.attempt_no AS failed_attempt_no,
                    origin.exam_attempt_no AS failed_exam_attempt_no,
                    latest.attempt_no AS latest_attempt_no,
                    latest.exam_attempt_no AS latest_exam_attempt_no,
                    latest.total10 AS latest_total10,
                    latest.letter_grade AS latest_letter_grade,
                    latest.pass_status AS latest_pass_status,
                    CASE
                        WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) >= 75 THEN 'Học lại'
                        ELSE 'Thi lại'
                    END AS remediation_action,
                    CASE WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) >= 75 AND latest.attempt_no > 1 THEN 1 ELSE 0 END AS has_relearned,
                    CASE WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) < 75 AND latest.exam_attempt_no > 1 THEN 1 ELSE 0 END AS has_exam_retake,
                    CASE WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) >= 75 AND latest.attempt_no > 1 THEN latest.total10 ELSE NULL END AS relearn_score,
                    CASE WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) < 75 AND latest.exam_attempt_no > 1 THEN latest.total10 ELSE NULL END AS exam_retake_score,
                    COALESCE(sts.total_score, 0) AS drl,
                    CASE
                        WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) >= 75 AND latest.attempt_no > 1 AND NOT $latestFailCondition THEN 'Đã học lại - đạt'
                        WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) >= 75 AND latest.attempt_no > 1 THEN 'Đã học lại - chưa đạt'
                        WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) >= 75 THEN 'Chưa học lại'
                        WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) < 75 AND latest.exam_attempt_no > 1 AND NOT $latestFailCondition THEN 'Đã thi lại - đạt'
                        WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) < 75 AND latest.exam_attempt_no > 1 THEN 'Đã thi lại - chưa đạt'
                        ELSE 'Chưa thi lại'
                    END AS process_status,
                    CASE
                        WHEN CAST(LEFT(cls.class_id, 2) AS UNSIGNED) >= 75 THEN crs.credits * 520000
                        ELSE 0
                    END AS estimated_fee
                FROM (
                    SELECT
                        origin.grade_id,
                        origin.user_id,
                        co.course_id,
                        co.term_id,
                        origin.offering_id,
                        origin.attempt_no,
                        origin.exam_attempt_no,
                        origin.total10,
                        origin.total4,
                        origin.letter_grade,
                        origin.pass_status
                    FROM grades origin
                    JOIN course_offerings co ON co.offering_id = origin.offering_id
                    JOIN students s0 ON s0.user_id = origin.user_id
                    JOIN classes cls0 ON cls0.class_id = s0.class_id
                    WHERE cls0.id_nganh = '$id_nganh'
                      AND $failConditionOrigin
                      AND NOT EXISTS (
                          SELECT 1
                          FROM grades prev
                          JOIN course_offerings prev_co ON prev_co.offering_id = prev.offering_id
                          WHERE prev.user_id = origin.user_id
                            AND prev_co.course_id = co.course_id
                            AND " . $this->getFailCondition('prev') . "
                            AND (
                                prev.attempt_no < origin.attempt_no
                                OR (prev.attempt_no = origin.attempt_no AND prev.exam_attempt_no < origin.exam_attempt_no)
                                OR (prev.attempt_no = origin.attempt_no AND prev.exam_attempt_no = origin.exam_attempt_no AND prev.update_at < origin.update_at)
                                OR (prev.attempt_no = origin.attempt_no AND prev.exam_attempt_no = origin.exam_attempt_no AND prev.update_at = origin.update_at AND prev.grade_id < origin.grade_id)
                            )
                      )
                ) origin
                JOIN students s ON s.user_id = origin.user_id
                JOIN userprofiles up ON up.user_id = s.user_id
                JOIN classes cls ON cls.class_id = s.class_id
                JOIN courses crs ON crs.course_id = origin.course_id
                JOIN academic_terms at ON at.term_id = origin.term_id
                LEFT JOIN student_training_score sts
                       ON sts.user_id = s.user_id
                      AND sts.term_id = origin.term_id
                LEFT JOIN (
                    SELECT
                        latest.grade_id,
                        latest.user_id,
                        co.course_id,
                        latest.attempt_no,
                        latest.exam_attempt_no,
                        latest.total10,
                        latest.letter_grade,
                        latest.pass_status
                    FROM grades latest
                    JOIN course_offerings co ON co.offering_id = latest.offering_id
                    WHERE NOT EXISTS (
                        SELECT 1
                        FROM grades newer
                        JOIN course_offerings newer_co ON newer_co.offering_id = newer.offering_id
                        WHERE newer.user_id = latest.user_id
                          AND newer_co.course_id = co.course_id
                          AND (
                              newer.attempt_no > latest.attempt_no
                              OR (newer.attempt_no = latest.attempt_no AND newer.exam_attempt_no > latest.exam_attempt_no)
                              OR (newer.attempt_no = latest.attempt_no AND newer.exam_attempt_no = latest.exam_attempt_no AND newer.update_at > latest.update_at)
                              OR (newer.attempt_no = latest.attempt_no AND newer.exam_attempt_no = latest.exam_attempt_no AND newer.update_at = latest.update_at AND newer.grade_id > latest.grade_id)
                          )
                    )
                ) latest
                       ON latest.user_id = origin.user_id
                      AND latest.course_id = origin.course_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY cls.class_id ASC, s.user_id ASC, at.start_year ASC, crs.course_name ASC";

        $result = mysqli_query($this->con, $sql);
        return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    }
}
?>
