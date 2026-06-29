<?php
class Admin_DiemRenLuyenModel extends connectDB {
    private function ensureTrainingAuditSchema() {
        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS admin_department_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_id VARCHAR(100) NOT NULL,
            user_id VARCHAR(100) NOT NULL,
            display_name VARCHAR(255) NULL,
            title VARCHAR(100) NULL,
            responsibility VARCHAR(255) NULL,
            is_primary TINYINT(1) NOT NULL DEFAULT 0,
            assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_admin_department_room (department_id),
            INDEX idx_admin_department_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $check = mysqli_query($this->con, "SHOW COLUMNS FROM student_training_score LIKE 'updated_by'");
        if (!$check || mysqli_num_rows($check) === 0) {
            mysqli_query($this->con, "ALTER TABLE student_training_score ADD COLUMN updated_by VARCHAR(100) NULL AFTER result");
        }

        $historyCheck = mysqli_query($this->con, "SHOW COLUMNS FROM training_score_history LIKE 'changed_by'");
        if (!$historyCheck || mysqli_num_rows($historyCheck) === 0) {
            mysqli_query($this->con, "ALTER TABLE training_score_history ADD COLUMN changed_by VARCHAR(100) NULL DEFAULT 'Admin' AFTER new_total");
        }

        mysqli_query($this->con, "UPDATE student_training_score ts
            SET updated_by = COALESCE((
                SELECT h.changed_by
                FROM training_score_history h
                WHERE h.user_id = ts.user_id
                  AND h.term_id = ts.term_id
                ORDER BY h.changed_at DESC
                LIMIT 1
            ), 'system')
            WHERE ts.updated_by IS NULL OR ts.updated_by = ''");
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

    public function getRequiredTermsByClass($classId) {
        $cohort = $this->getCohortFromClassId($classId);
        $startYear = $this->getCohortStartYear($cohort);
        if ($startYear <= 0) {
            return [];
        }

        $sql = "SELECT term_id
                FROM academic_terms
                WHERE start_year >= $startYear
                  AND start_date <= CURDATE()
                ORDER BY start_date ASC";
        $rs = mysqli_query($this->con, $sql);
        $termIds = [];
        if ($rs) {
            while ($row = mysqli_fetch_assoc($rs)) {
                $termIds[] = $row['term_id'];
            }
        }
        return $termIds;
    }

    public function ensureRequiredTrainingScoreRows($classId) {
        $this->ensureTrainingAuditSchema();
        $classIdEsc = mysqli_real_escape_string($this->con, $classId);
        $requiredTerms = $this->getRequiredTermsByClass($classId);
        if (empty($requiredTerms)) {
            return ['inserted' => 0, 'required_terms' => []];
        }

        $inserted = 0;
        mysqli_begin_transaction($this->con);
        try {
            foreach ($requiredTerms as $termId) {
                $termIdEsc = mysqli_real_escape_string($this->con, $termId);
                $sql = "INSERT IGNORE INTO student_training_score
                        (user_id, term_id, study_score, discipline_score, activity_score, civic_score, class_role_score, total_score, rank, updated_by)
                        SELECT s.user_id, '$termIdEsc', 0, 0, 0, 0, 0, 0, 'Chua co', 'system'
                        FROM students s
                        WHERE s.class_id = '$classIdEsc'";
                if (!mysqli_query($this->con, $sql)) {
                    throw new Exception('insert failed');
                }
                $inserted += mysqli_affected_rows($this->con);
            }
            mysqli_commit($this->con);
            return ['inserted' => $inserted, 'required_terms' => $requiredTerms];
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return ['inserted' => 0, 'required_terms' => $requiredTerms];
        }
    }

    public function getMissingRequiredTrainingCounts($classId) {
        $classIdEsc = mysqli_real_escape_string($this->con, $classId);
        $requiredTerms = $this->getRequiredTermsByClass($classId);
        if (empty($requiredTerms)) {
            return [];
        }

        $missingByTerm = [];
        foreach ($requiredTerms as $termId) {
            $termIdEsc = mysqli_real_escape_string($this->con, $termId);
            $sql = "SELECT COUNT(*) AS missing_count
                    FROM students s
                    LEFT JOIN student_training_score ts
                      ON ts.user_id = s.user_id
                     AND ts.term_id = '$termIdEsc'
                    WHERE s.class_id = '$classIdEsc'
                      AND ts.training_id IS NULL";
            $rs = mysqli_query($this->con, $sql);
            $row = ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : ['missing_count' => 0];
            $missingByTerm[] = [
                'term_id' => $termId,
                'missing_count' => (int)($row['missing_count'] ?? 0)
            ];
        }
        return $missingByTerm;
    }

    public function getTermsByClass($class_id) {
        $cohort = $this->getCohortFromClassId($class_id);
        $startYear = $this->getCohortStartYear($cohort);
        if ($startYear <= 0) {
            $startYear = 9999;
        }

        $sql = "SELECT term_id, term, year,
                       CASE
                           WHEN year IS NOT NULL AND year <> '' THEN year
                           WHEN start_year IS NOT NULL AND start_year > 0 THEN CONCAT(start_year, '-', start_year + 1)
                           ELSE term_id
                       END AS school_year_label
                FROM academic_terms 
                WHERE start_year >= $startYear
                  AND start_date <= CURDATE()
                ORDER BY start_date DESC";
        return mysqli_query($this->con, $sql);
    }

    public function getDiemRL($class_id, $term_id) {
        $this->ensureTrainingAuditSchema();
        $sql = "SELECT s.user_id, up.name, c.class_name, 
                COALESCE(ts.study_score, 0) as s1, COALESCE(ts.discipline_score, 0) as s2, 
                COALESCE(ts.activity_score, 0) as s3, COALESCE(ts.civic_score, 0) as s4, 
                COALESCE(ts.class_role_score, 0) as s5, COALESCE(ts.total_score, 0) as total,
                ts.rank,
                ts.updated_by,
                COALESCE(input_handler.display_name, updater.name, ts.updated_by) AS updated_by_name,
                ts.updated_at
                FROM students s 
                JOIN userprofiles up ON s.user_id = up.user_id 
                JOIN classes c ON s.class_id = c.class_id 
                LEFT JOIN student_training_score ts ON s.user_id = ts.user_id AND ts.term_id = '$term_id'
                LEFT JOIN (
                    SELECT user_id, MAX(NULLIF(display_name, '')) AS display_name
                    FROM admin_department_assignments
                    WHERE department_id = 'phong_dao_tao'
                    GROUP BY user_id
                ) input_handler ON input_handler.user_id = ts.updated_by
                LEFT JOIN userprofiles updater ON updater.user_id = ts.updated_by
                WHERE s.class_id = '$class_id'";
        return mysqli_query($this->con, $sql);
    }

    public function updateDiemRL($user_id, $term_id, $s1, $s2, $s3, $s4, $s5, $total, $changedBy = 'Admin') {
        $this->ensureTrainingAuditSchema();
        $changedBy = mysqli_real_escape_string($this->con, $changedBy);
        // 1. Lấy điểm cũ trước khi cập nhật
        $sqlOld = "SELECT total_score FROM student_training_score WHERE user_id = '$user_id' AND term_id = '$term_id'";
        $oldData = mysqli_query($this->con, $sqlOld);
        $oldTotal = ($row = mysqli_fetch_array($oldData)) ? $row['total_score'] : 0;

        // 2. Tính toán xếp loại
        $rank = $this->tinhRank($total);

        // 3. Thực hiện cập nhật điểm hiện tại
        $sql = "INSERT INTO student_training_score (user_id, term_id, study_score, discipline_score, activity_score, civic_score, class_role_score, total_score, rank, updated_by) 
                VALUES ('$user_id', '$term_id', $s1, $s2, $s3, $s4, $s5, $total, '$rank', '$changedBy')
                ON DUPLICATE KEY UPDATE 
                study_score=$s1, discipline_score=$s2, activity_score=$s3, civic_score=$s4, class_role_score=$s5, total_score=$total, rank='$rank', updated_by='$changedBy'";
        
        $updateResult = mysqli_query($this->con, $sql);

        // 4. Ghi lịch sử nếu điểm có sự thay đổi
        if ($updateResult && $oldTotal != $total) {
            $details = "S1:$s1, S2:$s2, S3:$s3, S4:$s4, S5:$s5";
            
            // Chỉ chèn các cột cần thiết, changed_by và changed_at sẽ tự lấy mặc định
            $sqlHistory = "INSERT INTO training_score_history (user_id, term_id, old_total, new_total, changed_by, details) 
                        VALUES ('$user_id', '$term_id', $oldTotal, $total, '$changedBy', '$details')";
            mysqli_query($this->con, $sqlHistory);
        }

        return $updateResult;
    }

    public function tinhRank($total) {
        if ($total <= 0) return "Chưa có";
        if ($total >= 90) return "Xuất sắc";
        if ($total >= 80) return "Tốt";
        if ($total >= 65) return "Khá";
        if ($total >= 50) return "Trung bình";
        if ($total >= 35) return "Yếu";
        return "Kém";
    }

    public function getAllClassHistory($class_id, $term_id) {
        $c = mysqli_real_escape_string($this->con, $class_id);
        $t = mysqli_real_escape_string($this->con, $term_id);

        $sql = "SELECT h.*, up.name 
                FROM training_score_history h
                JOIN students s ON h.user_id = s.user_id
                JOIN userprofiles up ON s.user_id = up.user_id
                WHERE s.class_id = '$c' AND h.term_id LIKE '%$t%'
                ORDER BY h.changed_at DESC";
        return mysqli_query($this->con, $sql);
    }

    public function resetDiemRL($user_id, $term_id, $changedBy = 'Admin') {
        $this->ensureTrainingAuditSchema();
        $changedBy = mysqli_real_escape_string($this->con, $changedBy);
        $sqlOld = "SELECT total_score FROM student_training_score WHERE user_id = '$user_id' AND term_id = '$term_id'";
        $oldData = mysqli_query($this->con, $sqlOld);
        $oldTotal = ($row = mysqli_fetch_array($oldData)) ? $row['total_score'] : 0;

        $sql = "UPDATE student_training_score 
                SET study_score=0, discipline_score=0, activity_score=0, civic_score=0, class_role_score=0, total_score=0, rank='Kém', updated_by='$changedBy' 
                WHERE user_id = '$user_id' AND term_id = '$term_id'";
        $result = mysqli_query($this->con, $sql);

        if ($result && $oldTotal > 0) {
            $sqlHistory = "INSERT INTO training_score_history (user_id, term_id, old_total, new_total, changed_by, details) 
                        VALUES ('$user_id', '$term_id', $oldTotal, 0, '$changedBy', 'RESET_TO_ZERO')";
            mysqli_query($this->con, $sqlHistory);
        }
        return $result;
    }
}
