<?php
class diemrenluyen_m extends connectDB {
    private function hashPassword($plainPassword) {
        return password_hash((string)$plainPassword, PASSWORD_DEFAULT);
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
        return 1949 + $cohort;
    }

    private function normalizeScore($value) {
        $score = (int)$value;
        if ($score < 0) {
            return 0;
        }
        if ($score > 20) {
            return 20;
        }
        return $score;
    }

    private function ensureSchema() {
        $trainingAuditCheck = mysqli_query($this->con, "SHOW COLUMNS FROM student_training_score LIKE 'updated_by'");
        if (!$trainingAuditCheck || mysqli_num_rows($trainingAuditCheck) === 0) {
            mysqli_query($this->con, "ALTER TABLE student_training_score ADD COLUMN updated_by VARCHAR(100) NULL AFTER result");
        }

        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS class_homeroom_assignments (
            class_id VARCHAR(100) NOT NULL,
            teacher_id VARCHAR(100) NOT NULL,
            assigned_by VARCHAR(100) NULL,
            assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (class_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $check = mysqli_query($this->con, "SHOW COLUMNS FROM classes LIKE 'homeroom_teacher_id'");
        if (!$check || mysqli_num_rows($check) === 0) {
            mysqli_query($this->con, "ALTER TABLE classes ADD COLUMN homeroom_teacher_id VARCHAR(100) NULL AFTER enroll_year");
        }

        $this->seedDemoHomeroomData();
    }

    private function getSeedClassContext() {
        $sql = "SELECT c.class_id, c.class_name, c.faculty_id, c.id_nganh, c.enroll_year
                FROM classes c
                WHERE c.class_id = '74DCAT21'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            return mysqli_fetch_assoc($rs);
        }

        $fallback = mysqli_query($this->con, "SELECT class_id, class_name, faculty_id, id_nganh, enroll_year
            FROM classes
            ORDER BY class_id ASC
            LIMIT 1");
        return ($fallback && mysqli_num_rows($fallback) > 0) ? mysqli_fetch_assoc($fallback) : null;
    }

    private function getAcademicYearLabel($classId) {
        $cohort = $this->getCohortFromClassId($classId);
        return $cohort > 0 ? ('K' . $cohort) : '';
    }

    private function ensureDemoClass($classId, $className, $facultyId, $majorId, $enrollYear) {
        $classIdEsc = mysqli_real_escape_string($this->con, $classId);
        $classNameEsc = mysqli_real_escape_string($this->con, $className);
        $facultyEsc = mysqli_real_escape_string($this->con, $facultyId);
        $majorEsc = mysqli_real_escape_string($this->con, $majorId);
        $enrollYear = (int)$enrollYear;

        mysqli_query($this->con, "INSERT IGNORE INTO classes (class_id, class_name, faculty_id, id_nganh, enroll_year)
            VALUES ('$classIdEsc', '$classNameEsc', '$facultyEsc', '$majorEsc', $enrollYear)");
    }

    private function ensureDemoStudentsForClass($classId, $facultyId, $enrollYear, $count = 5) {
        $classIdEsc = mysqli_real_escape_string($this->con, $classId);
        $facultyEsc = mysqli_real_escape_string($this->con, $facultyId);
        $existingRs = mysqli_query($this->con, "SELECT COUNT(*) AS total FROM students WHERE class_id = '$classIdEsc'");
        $existing = ($existingRs && mysqli_num_rows($existingRs) > 0) ? (int)(mysqli_fetch_assoc($existingRs)['total'] ?? 0) : 0;
        if ($existing >= $count) {
            return;
        }

        $academicYear = mysqli_real_escape_string($this->con, $this->getAcademicYearLabel($classId));
        for ($i = $existing + 1; $i <= $count; $i++) {
            $studentId = $classId . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            $studentIdEsc = mysqli_real_escape_string($this->con, $studentId);
            $emailEsc = mysqli_real_escape_string($this->con, strtolower($studentId) . '@student.utt.local');
            $passwordEsc = mysqli_real_escape_string($this->con, $this->hashPassword('123456'));
            $nameEsc = mysqli_real_escape_string($this->con, 'Sinh vien demo ' . $studentId);
            $birthday = '2005-01-' . str_pad((string)min(28, $i), 2, '0', STR_PAD_LEFT);
            $birthdayEsc = mysqli_real_escape_string($this->con, $birthday);

            mysqli_query($this->con, "INSERT IGNORE INTO users (user_id, email, password, role_id)
                VALUES ('$studentIdEsc', '$emailEsc', '$passwordEsc', 'student')");
            mysqli_query($this->con, "INSERT IGNORE INTO userprofiles (user_id, name, gender, birthday, phone, address, faculty_id, academic_year)
                VALUES ('$studentIdEsc', '$nameEsc', 'Nam', '$birthdayEsc', '', 'Du lieu demo', '$facultyEsc', '$academicYear')");
            mysqli_query($this->con, "INSERT IGNORE INTO students (user_id, student_code, class_id, status, enroll_year)
                VALUES ('$studentIdEsc', '$studentIdEsc', '$classIdEsc', 'Đang học', " . (int)$enrollYear . ")");
        }
    }

    private function seedDemoHomeroomData() {
        $context = $this->getSeedClassContext();
        if (!$context) {
            return;
        }

        $facultyId = (string)($context['faculty_id'] ?? '');
        $majorId = (string)($context['id_nganh'] ?? '');
        if ($facultyId === '' || $majorId === '') {
            return;
        }

        $demoClasses = [
            ['class_id' => '74DCAT21', 'enroll_year' => 2023],
            ['class_id' => '74DCAT22', 'enroll_year' => 2023],
            ['class_id' => '74DCAT23', 'enroll_year' => 2023],
            ['class_id' => '74DCAT24', 'enroll_year' => 2023],
            ['class_id' => '75DCAT21', 'enroll_year' => 2024],
            ['class_id' => '76DCAT21', 'enroll_year' => 2025]
        ];

        foreach ($demoClasses as $item) {
            $this->ensureDemoClass(
                $item['class_id'],
                $item['class_id'],
                $facultyId,
                $majorId,
                (int)$item['enroll_year']
            );
            $this->ensureDemoStudentsForClass($item['class_id'], $facultyId, (int)$item['enroll_year'], 5);
        }

        $teacherRs = mysqli_query($this->con, "SELECT t.user_id
            FROM teachers t
            JOIN userprofiles up ON up.user_id = t.user_id
            WHERE t.faculty_id = '" . mysqli_real_escape_string($this->con, $facultyId) . "'
            ORDER BY up.name ASC, t.user_id ASC
            LIMIT 6");
        $teachers = [];
        if ($teacherRs) {
            while ($row = mysqli_fetch_assoc($teacherRs)) {
                $teachers[] = $row['user_id'];
            }
        }
        if (empty($teachers)) {
            return;
        }

        $assignedRs = mysqli_query($this->con, "SELECT COUNT(*) AS total
            FROM classes
            WHERE class_id IN ('74DCAT21','74DCAT22','74DCAT23','74DCAT24','75DCAT21','76DCAT21')
              AND homeroom_teacher_id IS NOT NULL
              AND homeroom_teacher_id <> ''");
        $assignedCount = ($assignedRs && mysqli_num_rows($assignedRs) > 0) ? (int)(mysqli_fetch_assoc($assignedRs)['total'] ?? 0) : 0;
        if ($assignedCount > 1) {
            return;
        }

        foreach ($demoClasses as $index => $item) {
            $teacherId = $teachers[$index % count($teachers)];
            $classIdEsc = mysqli_real_escape_string($this->con, $item['class_id']);
            $teacherIdEsc = mysqli_real_escape_string($this->con, $teacherId);
            mysqli_query($this->con, "UPDATE classes SET homeroom_teacher_id = '$teacherIdEsc' WHERE class_id = '$classIdEsc'");
            mysqli_query($this->con, "INSERT INTO class_homeroom_assignments (class_id, teacher_id, assigned_by, assigned_at)
                VALUES ('$classIdEsc', '$teacherIdEsc', 'system_seed', NOW())
                ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), assigned_by = VALUES(assigned_by), assigned_at = VALUES(assigned_at)");
        }
    }

    public function getHomeroomClasses($teacherId) {
        $this->ensureSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $sql = "SELECT c.class_id, c.class_name
                FROM classes c
                WHERE c.homeroom_teacher_id = '$teacherId'
                ORDER BY c.class_id";
        return mysqli_query($this->con, $sql);
    }

    public function getTermsByClass($classId) {
        $cohort = $this->getCohortFromClassId($classId);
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

    public function getStudentsTrainingScore($classId, $termId) {
        $classId = mysqli_real_escape_string($this->con, $classId);
        $termId = mysqli_real_escape_string($this->con, $termId);
        $sql = "SELECT s.user_id, up.name,
                       COALESCE(ts.study_score, 0) AS s1,
                       COALESCE(ts.discipline_score, 0) AS s2,
                       COALESCE(ts.activity_score, 0) AS s3,
                       COALESCE(ts.civic_score, 0) AS s4,
                       COALESCE(ts.class_role_score, 0) AS s5,
                       COALESCE(ts.total_score, 0) AS total,
                       COALESCE(ts.rank, 'Chua co') AS rank
                FROM students s
                JOIN userprofiles up ON up.user_id = s.user_id
                LEFT JOIN student_training_score ts
                  ON ts.user_id = s.user_id
                 AND ts.term_id = '$termId'
                WHERE s.class_id = '$classId'
                ORDER BY up.name ASC";
        return mysqli_query($this->con, $sql);
    }

    public function updateTrainingScore($userId, $termId, $s1, $s2, $s3, $s4, $s5, $changedBy) {
        $userId = mysqli_real_escape_string($this->con, $userId);
        $termId = mysqli_real_escape_string($this->con, $termId);
        $changedBy = mysqli_real_escape_string($this->con, $changedBy);
        $s1 = $this->normalizeScore($s1);
        $s2 = $this->normalizeScore($s2);
        $s3 = $this->normalizeScore($s3);
        $s4 = $this->normalizeScore($s4);
        $s5 = $this->normalizeScore($s5);
        $total = (int)$s1 + (int)$s2 + (int)$s3 + (int)$s4 + (int)$s5;
        $rank = $this->rankFromTotal($total);

        $oldRs = mysqli_query($this->con, "SELECT total_score FROM student_training_score WHERE user_id = '$userId' AND term_id = '$termId' LIMIT 1");
        $oldRow = ($oldRs && mysqli_num_rows($oldRs) > 0) ? mysqli_fetch_assoc($oldRs) : null;
        $oldTotal = (int)($oldRow['total_score'] ?? 0);

        $this->ensureSchema();

        $sql = "INSERT INTO student_training_score (user_id, term_id, study_score, discipline_score, activity_score, civic_score, class_role_score, total_score, rank, updated_by)
                VALUES ('$userId', '$termId', $s1, $s2, $s3, $s4, $s5, $total, '$rank', '$changedBy')
                ON DUPLICATE KEY UPDATE
                    study_score = VALUES(study_score),
                    discipline_score = VALUES(discipline_score),
                    activity_score = VALUES(activity_score),
                    civic_score = VALUES(civic_score),
                    class_role_score = VALUES(class_role_score),
                    total_score = VALUES(total_score),
                    rank = VALUES(rank),
                    updated_by = VALUES(updated_by)";
        $ok = mysqli_query($this->con, $sql);

        if ($ok && $oldTotal !== $total) {
            $details = "S1:$s1, S2:$s2, S3:$s3, S4:$s4, S5:$s5";
            mysqli_query($this->con, "INSERT INTO training_score_history (user_id, term_id, old_total, new_total, changed_by, details)
                VALUES ('$userId', '$termId', $oldTotal, $total, '$changedBy', '$details')");
        }

        return $ok;
    }

    public function rankFromTotal($total) {
        if ($total <= 0) return "Chua co";
        if ($total >= 90) return "Xuat sac";
        if ($total >= 80) return "Tot";
        if ($total >= 65) return "Kha";
        if ($total >= 50) return "Trung binh";
        if ($total >= 35) return "Yeu";
        return "Kem";
    }
}
