<?php
class tracuumon_m extends connectDB
{
    private static $cohortCurriculumReady = false;

    private function escape($value)
    {
        return mysqli_real_escape_string($this->con, (string)$value);
    }

    private function ensureCohortPolicySchema()
    {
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

    private function ensureCohortCurriculumSchema()
    {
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

    private function extractCohortFromClassId($classId)
    {
        if (preg_match('/^(\d{2})/', (string)$classId, $matches)) {
            return (int)$matches[1];
        }
        return 0;
    }

    private function getCohortStartYear($cohort)
    {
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

    private function resolveStudentProgramMeta(array $info)
    {
        $this->ensureCohortCurriculumSchema();
        $classId = (string)($info['class_id'] ?? '');
        $cohort = $this->extractCohortFromClassId($classId);
        $startYear = $this->getCohortStartYear($cohort);
        if ($startYear <= 0) {
            $startYear = (int)($info['enroll_year'] ?? 0);
        }

        return [
            'cohort' => $cohort,
            'start_year' => $startYear
        ];
    }

    private function buildSchoolYearLabel($startYear, $suggestedYear)
    {
        $startYear = (int)$startYear;
        $suggestedYear = (int)$suggestedYear;
        if ($startYear <= 0 || $suggestedYear <= 0) {
            return '';
        }

        $fromYear = $startYear + $suggestedYear - 1;
        return $fromYear . '-' . ($fromYear + 1);
    }

    private function parseSemesterNumber($value)
    {
        if (preg_match('/HK\s*([0-9]+)/i', (string)$value, $matches)) {
            return (int)$matches[1];
        }
        if (preg_match('/Học kỳ\s*([0-9]+)/iu', (string)$value, $matches)) {
            return (int)$matches[1];
        }
        return 0;
    }

    private function getCurrentAcademicContext()
    {
        $sql = "SELECT term_id, term, start_year
                FROM academic_terms
                WHERE start_date <= CURDATE()
                ORDER BY
                    CASE WHEN end_date IS NOT NULL AND end_date >= CURDATE() THEN 0 ELSE 1 END ASC,
                    start_year DESC,
                    start_date DESC,
                    term_id DESC
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            $row = mysqli_fetch_assoc($rs);
            return [
                'start_year' => (int)($row['start_year'] ?? 0),
                'semester_number' => $this->parseSemesterNumber($row['term_id'] ?? '') ?: $this->parseSemesterNumber($row['term'] ?? '')
            ];
        }

        $year = (int)date('Y');
        $month = (int)date('n');
        return [
            'start_year' => $month < 9 ? ($year - 1) : $year,
            'semester_number' => $month < 8 ? 2 : 1
        ];
    }

    private function getCurrentAcademicStartYear()
    {
        $context = $this->getCurrentAcademicContext();
        return (int)($context['start_year'] ?? 0);
    }

    private function getMaxVisibleSuggestedYear(array $info)
    {
        $meta = $this->resolveStudentProgramMeta($info);
        $startYear = (int)($meta['start_year'] ?? 0);
        $currentAcademicStartYear = $this->getCurrentAcademicStartYear();
        if ($startYear <= 0 || $currentAcademicStartYear <= 0) {
            return 0;
        }

        $maxVisibleYear = ($currentAcademicStartYear - $startYear) + 1;
        return max(0, $maxVisibleYear);
    }

    private function getCurrentVisibleSemesterLimit(array $info, $suggestedYear)
    {
        $suggestedYear = (int)$suggestedYear;
        $maxVisibleYear = $this->getMaxVisibleSuggestedYear($info);
        if ($suggestedYear <= 0 || $maxVisibleYear <= 0) {
            return 0;
        }
        if ($suggestedYear < $maxVisibleYear) {
            return PHP_INT_MAX;
        }

        $context = $this->getCurrentAcademicContext();
        $semesterNumber = (int)($context['semester_number'] ?? 0);
        return max(0, $semesterNumber);
    }

    private function getProgramYearRowsByInfo(array $info)
    {
        if (empty($info['id_nganh'])) {
            return [];
        }

        $meta = $this->resolveStudentProgramMeta($info);
        $cohort = (int)($meta['cohort'] ?? 0);
        $maxVisibleYear = $this->getMaxVisibleSuggestedYear($info);
        if ($maxVisibleYear <= 0) {
            return [];
        }
        $id_nganh = $this->escape($info['id_nganh']);
        $sql = "SELECT DISTINCT cc.suggested_year
                FROM cohort_course_curriculum cc
                WHERE cc.id_nganh = '$id_nganh'
                  AND cc.cohort = $cohort
                  AND cc.suggested_year IS NOT NULL
                ORDER BY cc.suggested_year ASC";
        $rs = mysqli_query($this->con, $sql);
        $years = [];
        if ($rs) {
            while ($row = mysqli_fetch_assoc($rs)) {
                $suggestedYear = (int)($row['suggested_year'] ?? 0);
                if ($suggestedYear <= 0 || $suggestedYear > $maxVisibleYear) {
                    continue;
                }
                if ($this->getCurrentVisibleSemesterLimit($info, $suggestedYear) <= 0) {
                    continue;
                }
                $years[] = [
                    'value' => (string)$suggestedYear,
                    'suggested_year' => $suggestedYear,
                    'school_year_label' => $this->buildSchoolYearLabel($meta['start_year'], $suggestedYear)
                ];
            }
        }

        return $years;
    }

    private function getProgramSemesterRowsByInfo(array $info, $selectedYear = '')
    {
        if (empty($info['id_nganh'])) {
            return [];
        }

        $meta = $this->resolveStudentProgramMeta($info);
        $cohort = (int)($meta['cohort'] ?? 0);
        $maxVisibleYear = $this->getMaxVisibleSuggestedYear($info);
        if ($maxVisibleYear <= 0) {
            return [];
        }
        $id_nganh = $this->escape($info['id_nganh']);
        $selectedYear = trim((string)$selectedYear);
        $conditions = ["cc.id_nganh = '$id_nganh'", "cc.cohort = $cohort", "cc.suggested_semester IS NOT NULL"];
        if ($selectedYear !== '') {
            $conditions[] = "cc.suggested_year = '" . $this->escape($selectedYear) . "'";
        } else {
            $conditions[] = "cc.suggested_year <= " . (int)$maxVisibleYear;
        }

        $sql = "SELECT DISTINCT cc.suggested_year, cc.suggested_semester
                FROM cohort_course_curriculum cc
                WHERE " . implode(' AND ', $conditions) . "
                ORDER BY cc.suggested_year ASC, cc.suggested_semester ASC";
        $rs = mysqli_query($this->con, $sql);
        $semesters = [];
        $seen = [];
        if ($rs) {
            while ($row = mysqli_fetch_assoc($rs)) {
                $semester = (int)($row['suggested_semester'] ?? 0);
                $suggestedYear = (int)($row['suggested_year'] ?? 0);
                $semesterLimit = $this->getCurrentVisibleSemesterLimit($info, $suggestedYear);
                if ($semester <= 0 || $suggestedYear <= 0 || $suggestedYear > $maxVisibleYear || $semester > $semesterLimit) {
                    continue;
                }
                $key = $selectedYear === '' ? (string)$semester : ($suggestedYear . '-' . $semester);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $schoolYearLabel = $this->buildSchoolYearLabel($meta['start_year'], $suggestedYear);
                $label = 'Học kỳ ' . $semester;
                $semesters[] = [
                    'value' => (string)$semester,
                    'suggested_semester' => $semester,
                    'suggested_year' => $suggestedYear,
                    'school_year_label' => $schoolYearLabel,
                    'label' => $label
                ];
            }
        }

        return $semesters;
    }

    public function normalizeProgramFilters($user_id, $filters = [])
    {
        $info = $this->getStudentProgramInfo($user_id);
        $year = trim((string)($filters['year'] ?? ''));
        $semester = trim((string)($filters['semester'] ?? ''));
        $status = trim((string)($filters['status'] ?? ''));
        $keyword = trim((string)($filters['keyword'] ?? ''));

        $allowedYears = array_map(function ($row) {
            return (string)($row['value'] ?? '');
        }, $this->getProgramYearRowsByInfo($info ?: []));
        if ($year !== '' && !in_array($year, $allowedYears, true)) {
            $year = '';
        }

        $allowedSemesters = array_map(function ($row) {
            return (string)($row['value'] ?? '');
        }, $this->getProgramSemesterRowsByInfo($info ?: [], $year));
        if ($semester !== '' && !in_array($semester, $allowedSemesters, true)) {
            $semester = '';
        }

        if (!in_array($status, ['passed', 'failed', 'not_started'], true)) {
            $status = '';
        }

        return [
            'keyword' => $keyword,
            'year' => $year,
            'semester' => $semester,
            'status' => $status
        ];
    }

    private function getScorePolicyByClassId($classId)
    {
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

    public function getStudentProgramInfo($user_id)
    {
        $user_id = $this->escape($user_id);
        $sql = "SELECT up.user_id,
                       up.name,
                       c.class_id,
                       c.class_name,
                       c.enroll_year,
                       n.id_nganh,
                       n.ten_nganh,
                       f.faculty_name
                FROM students s
                JOIN userprofiles up ON up.user_id = s.user_id
                JOIN classes c ON c.class_id = s.class_id
                JOIN nganh n ON n.id_nganh = c.id_nganh
                JOIN faculties f ON f.faculty_id = n.faculty_id
                WHERE s.user_id = '$user_id'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function getSuggestedYearsByStudent($user_id)
    {
        $info = $this->getStudentProgramInfo($user_id);
        return $this->getProgramYearRowsByInfo($info ?: []);
    }

    public function getSuggestedSemestersByStudent($user_id, $selectedYear = '')
    {
        $info = $this->getStudentProgramInfo($user_id);
        return $this->getProgramSemesterRowsByInfo($info ?: [], $selectedYear);
    }

    public function getProgramSummary($user_id)
    {
        $courses = $this->getProgramCourses($user_id);
        $summary = [
            'total_courses' => 0,
            'total_credits' => 0,
            'completed_courses' => 0,
            'completed_credits' => 0,
            'failed_courses' => 0,
            'pending_courses' => 0
        ];

        foreach ($courses as $course) {
            $summary['total_courses']++;
            $summary['total_credits'] += (int)($course['credits'] ?? 0);

            if (($course['status'] ?? '') === 'passed') {
                $summary['completed_courses']++;
                $summary['completed_credits'] += (int)($course['credits'] ?? 0);
            } elseif (($course['status'] ?? '') === 'failed') {
                $summary['failed_courses']++;
            } else {
                $summary['pending_courses']++;
            }
        }

        return $summary;
    }

    public function getProgramCourses($user_id, $filters = [])
    {
        $info = $this->getStudentProgramInfo($user_id);
        if (empty($info['id_nganh'])) {
            return [];
        }
        $scorePolicy = $this->getScorePolicyByClassId($info['class_id'] ?? '');
        $programMeta = $this->resolveStudentProgramMeta($info);
        $cohort = (int)($programMeta['cohort'] ?? 0);
        $maxVisibleYear = $this->getMaxVisibleSuggestedYear($info);
        if ($maxVisibleYear <= 0) {
            return [];
        }

        $user_id = $this->escape($user_id);
        $id_nganh = $this->escape($info['id_nganh']);
        $keyword = trim((string)($filters['keyword'] ?? ''));
        $year = trim((string)($filters['year'] ?? ''));
        $semester = trim((string)($filters['semester'] ?? ''));
        $status = trim((string)($filters['status'] ?? ''));

        $currentSemesterLimit = $this->getCurrentVisibleSemesterLimit($info, $maxVisibleYear);
        $conditions = [
            "cc.id_nganh = '$id_nganh'",
            "cc.cohort = $cohort",
            "(cc.suggested_year < " . (int)$maxVisibleYear . " OR (cc.suggested_year = " . (int)$maxVisibleYear . " AND cc.suggested_semester <= " . (int)$currentSemesterLimit . "))"
        ];
        if ($keyword !== '') {
            $keywordEscaped = $this->escape($keyword);
            $conditions[] = "(c.course_id LIKE '%$keywordEscaped%' OR c.course_name LIKE '%$keywordEscaped%')";
        }
        if ($year !== '') {
            $yearEscaped = $this->escape($year);
            $conditions[] = "cc.suggested_year = '$yearEscaped'";
            $selectedYearInt = (int)$year;
            $selectedSemesterLimit = $this->getCurrentVisibleSemesterLimit($info, $selectedYearInt);
            if ($selectedYearInt === $maxVisibleYear) {
                $conditions[] = "cc.suggested_semester <= " . (int)$selectedSemesterLimit;
            }
        }
        if ($semester !== '') {
            $semesterEscaped = $this->escape($semester);
            $conditions[] = "cc.suggested_semester = '$semesterEscaped'";
        }

        $sql = "SELECT c.course_id,
                       c.course_name,
                       c.credits,
                       cc.suggested_year,
                       cc.suggested_semester,
                       (
                           SELECT g.pass_status
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS pass_status,
                       (
                           SELECT g.total10
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS total10,
                       (
                           SELECT g.letter_grade
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS letter_grade,
                       (
                           SELECT CONCAT(at.term, ' - Năm học ', at.year)
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           JOIN academic_terms at ON at.term_id = co.term_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS completed_term,
                       (
                           SELECT co.user_id
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS grade_teacher_id,
                       (
                           SELECT up_teacher.name
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           JOIN userprofiles up_teacher ON up_teacher.user_id = co.user_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS grade_teacher_name,
                       (
                           SELECT co.user_id
                           FROM enrollments e
                           JOIN course_offerings co ON co.offering_id = e.offering_id
                           JOIN academic_terms at ON at.term_id = co.term_id
                           WHERE e.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY at.start_date DESC, co.offering_id DESC
                           LIMIT 1
                       ) AS enrollment_teacher_id,
                       (
                           SELECT up_teacher.name
                           FROM enrollments e
                           JOIN course_offerings co ON co.offering_id = e.offering_id
                           JOIN academic_terms at ON at.term_id = co.term_id
                           JOIN userprofiles up_teacher ON up_teacher.user_id = co.user_id
                           WHERE e.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY at.start_date DESC, co.offering_id DESC
                           LIMIT 1
                       ) AS enrollment_teacher_name,
                       (
                           SELECT MAX(g.attempt_no)
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                       ) AS max_attempt_no,
                       (
                           SELECT MAX(g.exam_attempt_no)
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                       ) AS max_exam_attempt_no,
                       (
                           SELECT g.total10
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                             AND g.attempt_no > 1
                           ORDER BY g.attempt_no DESC, g.exam_attempt_no DESC, g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS relearn_score,
                       (
                           SELECT g.total10
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                             AND g.exam_attempt_no > 1
                           ORDER BY g.attempt_no DESC, g.exam_attempt_no DESC, g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS exam_retake_score,
                       (
                           SELECT g.pass_status
                           FROM grades g
                           JOIN course_offerings co ON co.offering_id = g.offering_id
                           WHERE g.user_id = '$user_id'
                             AND co.course_id = c.course_id
                           ORDER BY g.attempt_no DESC, g.exam_attempt_no DESC, g.update_at DESC, g.grade_id DESC
                           LIMIT 1
                       ) AS latest_pass_status
                FROM cohort_course_curriculum cc
                JOIN courses c ON c.course_id = cc.course_id
                WHERE " . implode(' AND ', $conditions) . "
                ORDER BY cc.suggested_year ASC, cc.suggested_semester ASC, c.course_id ASC";

        $rs = mysqli_query($this->con, $sql);
        $courses = [];
        if ($rs) {
            while ($row = mysqli_fetch_assoc($rs)) {
                $row['status'] = 'not_started';
                if ($row['pass_status'] !== null) {
                    $row['status'] = ((int)$row['pass_status'] === 1) ? 'passed' : 'failed';
                }

                if ($status !== '' && $row['status'] !== $status) {
                    continue;
                }

                $row['teacher_id'] = $row['grade_teacher_id'] ?: ($row['enrollment_teacher_id'] ?: null);
                $row['teacher_name'] = $row['grade_teacher_name'] ?: ($row['enrollment_teacher_name'] ?: null);
                $row['score_policy_formula'] = $scorePolicy['formula_label'];
                $row['retake_action_label'] = $scorePolicy['retake_action_label'];
                $row['cohort'] = $scorePolicy['cohort'];
                $row['school_year_label'] = $this->buildSchoolYearLabel($programMeta['start_year'], $row['suggested_year'] ?? 0);
                $row['curriculum_term_label'] = trim(($row['school_year_label'] !== '' ? ($row['school_year_label'] . ' - ') : '') . 'Học kỳ ' . ($row['suggested_semester'] ?? '--'));

                $courses[] = $row;
            }
        }

        return $courses;
    }
}
?>
