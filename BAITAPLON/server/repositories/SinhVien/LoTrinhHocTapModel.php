<?php
class LoTrinhHocTapModel extends connectDB {
    private static $cohortCurriculumReady = false;

    private function escape($value) {
        return mysqli_real_escape_string($this->con, (string)$value);
    }

    private function extractCohortFromClassId($classId) {
        if (preg_match('/^(\d{2})/', (string)$classId, $matches)) {
            return (int)$matches[1];
        }
        return 0;
    }

    private function ensureCohortCurriculumSchema() {
        if (self::$cohortCurriculumReady) {
            return;
        }

        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS cohort_course_curriculum (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id VARCHAR(100) NOT NULL,
            id_nganh VARCHAR(100) NOT NULL,
            cohort INT NOT NULL,
            suggested_year INT NOT NULL,
            suggested_semester INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_course_cohort (course_id, cohort),
            INDEX idx_curriculum_lookup (id_nganh, cohort, suggested_year, suggested_semester)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        foreach ([74, 75, 76] as $cohort) {
            mysqli_query($this->con, "INSERT IGNORE INTO cohort_course_curriculum (course_id, id_nganh, cohort, suggested_year, suggested_semester)
                SELECT c.course_id, c.id_nganh, $cohort, COALESCE(c.suggested_year, 1), COALESCE(c.suggested_semester, 1)
                FROM courses c");
        }

        mysqli_query($this->con, "UPDATE cohort_course_curriculum
            SET suggested_year = 1, suggested_semester = 1
            WHERE cohort IN (74, 75, 76)
              AND id_nganh = 'NG_ATTT'
              AND course_id IN ('AT09','AT10','AT11','AT12')");
        mysqli_query($this->con, "UPDATE cohort_course_curriculum
            SET suggested_year = 1, suggested_semester = 2
            WHERE cohort IN (74, 75, 76)
              AND id_nganh = 'NG_ATTT'
              AND course_id IN ('AT13','AT14','AT15','AT16')");
        mysqli_query($this->con, "UPDATE cohort_course_curriculum
            SET suggested_year = 2, suggested_semester = 1
            WHERE cohort IN (74, 75, 76)
              AND id_nganh = 'NG_ATTT'
              AND course_id IN ('AT01','AT02','AT03','AT04','AT05','AT17','AT18','AT19','AT20')");
        mysqli_query($this->con, "UPDATE cohort_course_curriculum
            SET suggested_year = 2, suggested_semester = 2
            WHERE cohort IN (74, 75, 76)
              AND id_nganh = 'NG_ATTT'
              AND course_id IN ('AT06','AT07','AT08')");

        $standardPlans = [
            'NG_CNTT' => ['IT'],
            'NG_NNA' => ['EN'],
            'NG_NNT' => ['CN'],
            'NG_KETOAN' => ['KT'],
            'NG_QTKD' => ['BA'],
        ];
        foreach ($standardPlans as $majorId => $prefixes) {
            $prefix = $prefixes[0];
            $groups = [
                [1, 1, [$prefix . '01', $prefix . '02', $prefix . '03', $prefix . '04']],
                [1, 2, [$prefix . '05', $prefix . '06', $prefix . '07', $prefix . '08']],
                [2, 1, [$prefix . '09', $prefix . '10', $prefix . '11', $prefix . '12']],
                [2, 2, [$prefix . '13', $prefix . '14', $prefix . '15', $prefix . '16']],
                [3, 1, [$prefix . '17', $prefix . '18']],
                [3, 2, [$prefix . '19', $prefix . '20']],
            ];
            foreach ($groups as $group) {
                [$year, $semester, $courseIds] = $group;
                $courseIdList = "'" . implode("','", array_map([$this, 'escape'], $courseIds)) . "'";
                $majorIdEscaped = $this->escape($majorId);
                mysqli_query($this->con, "UPDATE cohort_course_curriculum
                    SET suggested_year = $year, suggested_semester = $semester
                    WHERE cohort IN (74, 75, 76)
                      AND id_nganh = '$majorIdEscaped'
                      AND course_id IN ($courseIdList)");
            }
        }

        self::$cohortCurriculumReady = true;
    }

    private function getScorePolicyByClassId($classId) {
        $cohort = $this->extractCohortFromClassId($classId);
        if ($cohort >= 75) {
            return [
                'cohort' => $cohort,
                'formula_label' => '20/30/50',
                'retake_action_label' => 'Học lại'
            ];
        }

        return [
            'cohort' => $cohort,
            'formula_label' => '10/30/60',
            'retake_action_label' => 'Thi lại'
        ];
    }

    public function getCurriculumWithStatus($user_id) {
        $user_id = mysqli_real_escape_string($this->con, $user_id);
        $sqlNganh = "SELECT c.id_nganh, c.class_id FROM students s JOIN classes c ON s.class_id = c.class_id WHERE s.user_id = '$user_id'";
        $resNganh = mysqli_query($this->con, $sqlNganh);
        if (!$resNganh) {
            return [];
        }
        $rowNganh = mysqli_fetch_assoc($resNganh);
        $id_nganh = $rowNganh['id_nganh'] ?? '';
        $cohort = $this->extractCohortFromClassId($rowNganh['class_id'] ?? '');
        $scorePolicy = $this->getScorePolicyByClassId($rowNganh['class_id'] ?? '');

        if (empty($id_nganh)) return [];
        $this->ensureCohortCurriculumSchema();

        $sql = "SELECT c.course_id, c.course_name, c.credits, c.id_nganh,
                cc.suggested_year, cc.suggested_semester,
                (
                    SELECT g.pass_status
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.user_id = '$user_id' AND co.course_id = c.course_id
                    ORDER BY g.update_at DESC, g.grade_id DESC
                    LIMIT 1
                ) AS pass_status,
                (
                    SELECT g.total10
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.user_id = '$user_id' AND co.course_id = c.course_id
                    ORDER BY g.update_at DESC, g.grade_id DESC
                    LIMIT 1
                ) AS score,
                (
                    SELECT g.letter_grade
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.user_id = '$user_id' AND co.course_id = c.course_id
                    ORDER BY g.update_at DESC, g.grade_id DESC
                    LIMIT 1
                ) AS letter_grade,
                (
                    SELECT MAX(g.attempt_no)
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.user_id = '$user_id' AND co.course_id = c.course_id
                ) AS max_attempt_no,
                (
                    SELECT MAX(g.exam_attempt_no)
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.user_id = '$user_id' AND co.course_id = c.course_id
                ) AS max_exam_attempt_no,
                (
                    SELECT g.total10
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.user_id = '$user_id' AND co.course_id = c.course_id AND g.attempt_no > 1
                    ORDER BY g.attempt_no DESC, g.exam_attempt_no DESC, g.update_at DESC, g.grade_id DESC
                    LIMIT 1
                ) AS relearn_score,
                (
                    SELECT g.total10
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.user_id = '$user_id' AND co.course_id = c.course_id AND g.exam_attempt_no > 1
                    ORDER BY g.attempt_no DESC, g.exam_attempt_no DESC, g.update_at DESC, g.grade_id DESC
                    LIMIT 1
                ) AS exam_retake_score,
                (
                    SELECT g.pass_status
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.user_id = '$user_id' AND co.course_id = c.course_id
                    ORDER BY g.attempt_no DESC, g.exam_attempt_no DESC, g.update_at DESC, g.grade_id DESC
                    LIMIT 1
                ) AS latest_pass_status
                FROM cohort_course_curriculum cc
                JOIN courses c ON c.course_id = cc.course_id
                WHERE cc.id_nganh = '$id_nganh'
                  AND cc.cohort = $cohort
                ORDER BY cc.suggested_year ASC, cc.suggested_semester ASC";
        
        $res = mysqli_query($this->con, $sql);
        if (!$res) {
            return [];
        }
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $status = 'not_started';
            if ($row['pass_status'] !== null) {
                $status = ((int)$row['pass_status'] === 1) ? 'passed' : 'failed';
            }
            $row['status'] = $status;
            $row['score_policy_formula'] = $scorePolicy['formula_label'];
            $row['retake_action_label'] = $scorePolicy['retake_action_label'];
            $row['cohort'] = $scorePolicy['cohort'];
            $data[$row['suggested_year']][$row['suggested_semester']][] = $row;
        }
        return $data;
    }

    public function getStudentInfo($user_id) {
        $user_id = mysqli_real_escape_string($this->con, $user_id);
        $sql = "SELECT up.name, c.class_name, n.ten_nganh, f.faculty_name
                FROM students s 
                JOIN userprofiles up ON s.user_id = up.user_id 
                JOIN classes c ON s.class_id = c.class_id 
                JOIN nganh n ON c.id_nganh = n.id_nganh 
                JOIN faculties f ON n.faculty_id = f.faculty_id
                WHERE s.user_id = '$user_id'";
        $res = mysqli_query($this->con, $sql);
        return $res ? mysqli_fetch_assoc($res) : null;
    }
}
?>
