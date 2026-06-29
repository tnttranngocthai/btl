<?php
class Admin_HocBongModel extends connectDB {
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
    
    public function getPastTerms($cohort = '') {
        $sql = "SELECT * FROM academic_terms 
                WHERE end_date < CURRENT_DATE";
        $cohort = (int)$cohort;
        if ($cohort > 0) {
            $startYear = $this->getCohortStartYear($cohort);
            if ($startYear > 0) {
                $sql .= " AND start_year >= $startYear";
            }
        }
        $sql .= " ORDER BY start_year DESC, term_id DESC";
        return mysqli_query($this->con, $sql);
    }

    public function getLatestPastTerm() {
        $sql = "SELECT term_id, term, year
                FROM academic_terms
                WHERE end_date < CURRENT_DATE
                ORDER BY start_year DESC, term_id DESC
                LIMIT 1";
        $res = mysqli_query($this->con, $sql);
        if (!$res) {
            return null;
        }
        return mysqli_fetch_assoc($res) ?: null;
    }

    public function getFaculties() {
        return mysqli_query($this->con, "SELECT * FROM faculties");
    }

    public function getNganhByFaculty($faculty_id) {
        $sql = "SELECT id_nganh, ten_nganh FROM nganh WHERE faculty_id = ?";
        $stmt = $this->con->prepare($sql);
        $stmt->bind_param("s", $faculty_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getKhoaByNganh($id_nganh) {
        $sql = "SELECT DISTINCT CAST(LEFT(c.class_id, 2) AS UNSIGNED) AS cohort
                FROM classes c
                WHERE c.id_nganh = ?
                  AND LEFT(c.class_id, 2) REGEXP '^[0-9]{2}$'
                ORDER BY cohort ASC";
        $stmt = $this->con->prepare($sql);
        $stmt->bind_param("s", $id_nganh);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getTongSVNganh($id_nganh, $khoa = '') {
        $sql = "SELECT COUNT(*) as tong FROM students s 
                JOIN classes c ON s.class_id = c.class_id 
                WHERE c.id_nganh = ?";
        $types = "s";
        $params = [$id_nganh];

        if ($khoa !== '') {
            $sql .= " AND CAST(LEFT(c.class_id, 2) AS UNSIGNED) = ?";
            $types .= "s";
            $params[] = $khoa;
        }

        $stmt = $this->con->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['tong'] ?? 0;
    }

    private function getScholarshipCandidates($term_id, $id_nganh, $khoa = '') {
        $sql = "SELECT s.student_code,
                       up.name,
                       c.class_name,
                       s.user_id,
                       ROUND(SUM(g.total4 * crs.credits) / SUM(crs.credits), 2) as gpa_4,
                       ROUND(SUM(g.total10 * crs.credits) / SUM(crs.credits), 2) as gpa_10,
                       ts.total_score as drl,
                       SUM(crs.credits) as tong_tin,
                       MAX(CASE WHEN g.attempt_no > 1 OR g.exam_attempt_no > 1 THEN 1 ELSE 0 END) as has_retake_or_relearn,
                       SUM(CASE
                               WHEN g.pass_status = '0'
                                 OR g.pass_status = 0
                                 OR g.pass_status = 'FAIL'
                                 OR g.letter_grade = 'F'
                                 OR g.total10 < 4.0
                               THEN 1 ELSE 0
                           END) as failed_current_term
                FROM students s
                JOIN userprofiles up ON s.user_id = up.user_id
                JOIN classes c ON s.class_id = c.class_id
                JOIN grades g ON s.user_id = g.user_id
                JOIN course_offerings co ON g.offering_id = co.offering_id
                JOIN courses crs ON co.course_id = crs.course_id
                LEFT JOIN student_training_score ts
                  ON ts.user_id = s.user_id
                 AND ts.term_id = ?
                WHERE co.term_id = ?
                  AND c.id_nganh = ?";

        $types = "sss";
        $params = [$term_id, $term_id, $id_nganh];

        if ($khoa !== '') {
            $sql .= " AND CAST(LEFT(c.class_id, 2) AS UNSIGNED) = ?";
            $types .= "s";
            $params[] = $khoa;
        }

        $sql .= " GROUP BY s.user_id, s.student_code, up.name, c.class_name, ts.total_score
                  HAVING gpa_4 >= 2.5
                     AND failed_current_term = 0
                     AND has_retake_or_relearn = 0
                  ORDER BY gpa_4 DESC, gpa_10 DESC, s.student_code ASC";

        $stmt = $this->con->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getScholarshipList($term_id, $id_nganh, $khoa = '') {
        $tongSV = $this->getTongSVNganh($id_nganh, $khoa);
        $limit = (int)ceil($tongSV * 0.05);
        if ($limit <= 0) {
            return ["list" => [], "pending_training" => [], "limit" => 0, "tong_sv" => $tongSV];
        }

        $candidates = $this->getScholarshipCandidates($term_id, $id_nganh, $khoa);
        $official = [];
        $pendingTraining = [];

        foreach ($candidates as $index => &$row) {
            $row['overall_rank'] = $index + 1;
            $row['has_training_score'] = ($row['drl'] !== null && $row['drl'] !== '');
            if ($row['overall_rank'] <= $limit && !$row['has_training_score']) {
                $row['pending_reason'] = 'Chua co diem ren luyen cho hoc ky xet';
                $pendingTraining[] = $row;
            }
        }
        unset($row);

        foreach ($candidates as $row) {
            if (!$row['has_training_score']) {
                continue;
            }
            $row['selection_status'] = 'temporary_awarded';
            $official[] = $row;
            if (count($official) >= $limit) {
                break;
            }
        }

        foreach ($official as $index => &$row) {
            $row['provisional_rank'] = $index + 1;
        }
        unset($row);

        return [
            "list" => $official,
            "pending_training" => $pendingTraining,
            "limit" => $limit,
            "tong_sv" => $tongSV
        ];
    }
}
?>
