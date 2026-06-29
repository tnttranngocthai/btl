<?php
    class tracuudiemrenluyen_m extends connectDB{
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

        private function getCohortFromClassId($classId) {
            if (!preg_match('/^(\d{2})/', (string)$classId, $matches)) {
                return 0;
            }
            return (int)$matches[1];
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

        public function getStudentClassId($user_id) {
            $user_id = mysqli_real_escape_string($this->con, $user_id);
            $sql = "SELECT class_id FROM students WHERE user_id = '$user_id' LIMIT 1";
            $rs = mysqli_query($this->con, $sql);
            if ($rs && mysqli_num_rows($rs) > 0) {
                $row = mysqli_fetch_assoc($rs);
                return $row['class_id'] ?? '';
            }
            return '';
        }

        function getStudentTrainingScore($user_id, $term_id){
            $user_id = mysqli_real_escape_string($this->con, $user_id);
            $term_id = mysqli_real_escape_string($this->con, $term_id);
            $sql = "SELECT * FROM student_training_score WHERE user_id = '$user_id' and term_id = '$term_id'";

            return mysqli_query($this->con, $sql);
        }

        public function getDistinctTerms($user_id) {
            $classId = $this->getStudentClassId($user_id);
            $cohort = $this->getCohortFromClassId($classId);
            $startYear = $this->getCohortStartYear($cohort);
            if ($startYear <= 0) {
                return false;
            }

            $user_id = mysqli_real_escape_string($this->con, $user_id);

            $sql = "SELECT term_id, term, year,
                           CASE
                               WHEN year IS NOT NULL AND year <> '' THEN year
                               WHEN start_year IS NOT NULL AND start_year > 0 THEN CONCAT(start_year, '-', start_year + 1)
                               ELSE term_id
                           END AS school_year_label
                    FROM academic_terms
                    WHERE start_year >= $startYear
                      AND start_date <= CURDATE()
                      AND term_id IN (
                          SELECT ts.term_id
                          FROM student_training_score ts
                          WHERE ts.user_id = '$user_id'
                      )
                    ORDER BY start_date DESC";
            return mysqli_query($this->con, $sql);
        }

        public function getLatestAllowedTermId($user_id) {
            $user_id = mysqli_real_escape_string($this->con, $user_id);
            $sql = "SELECT at.term_id
                    FROM student_training_score ts
                    JOIN academic_terms at ON at.term_id = ts.term_id
                    WHERE ts.user_id = '$user_id'
                      AND (
                        COALESCE(ts.total_score, 0) > 0
                        OR COALESCE(ts.study_score, 0) > 0
                        OR COALESCE(ts.discipline_score, 0) > 0
                        OR COALESCE(ts.activity_score, 0) > 0
                        OR COALESCE(ts.civic_score, 0) > 0
                        OR COALESCE(ts.class_role_score, 0) > 0
                      )
                    ORDER BY at.start_date DESC, at.term_id DESC
                    LIMIT 1";
            $terms = mysqli_query($this->con, $sql);
            if ($terms && mysqli_num_rows($terms) > 0) {
                $row = mysqli_fetch_assoc($terms);
                return $row['term_id'] ?? '';
            }

            $fallback = $this->getDistinctTerms($user_id);
            if ($fallback && mysqli_num_rows($fallback) > 0) {
                $row = mysqli_fetch_assoc($fallback);
                return $row['term_id'] ?? '';
            }
            return '';
        }
    }
?>
