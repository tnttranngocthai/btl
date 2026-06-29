<?php

require_once __DIR__ . '/../config/connectDB.php';
require_once __DIR__ . '/../repositories/GiangVien/nhapdiemsinhvien_m.php';

function runQuery(mysqli $con, $sql)
{
    $result = mysqli_query($con, $sql);
    if ($result === false) {
        throw new RuntimeException(mysqli_error($con) . ' | SQL: ' . $sql);
    }
    return $result;
}

function valueSql(mysqli $con, $value)
{
    if ($value === null) {
        return 'NULL';
    }
    return "'" . mysqli_real_escape_string($con, (string)$value) . "'";
}

function cohortFromClassId($classId)
{
    if (preg_match('/^(\d{2})/', (string)$classId, $matches)) {
        return (int)$matches[1];
    }
    return 0;
}

function enrollYearFromClassId($classId)
{
    $cohort = cohortFromClassId($classId);
    return $cohort > 0 ? (1949 + $cohort) : 0;
}

function academicYearLabelFromClassId($classId)
{
    $cohort = cohortFromClassId($classId);
    return $cohort > 0 ? ('K' . $cohort) : '';
}

function ensureDemoClass(mysqli $con, $classId)
{
    $classIdEsc = mysqli_real_escape_string($con, $classId);
    $enrollYear = enrollYearFromClassId($classId);
    runQuery(
        $con,
        "INSERT IGNORE INTO classes (class_id, faculty_id, class_name, id_nganh, enroll_year, homeroom_teacher_id)
         VALUES ('$classIdEsc', 'F001', '74DCTT22-Lop CNTT02-Khoa 74', 'NG_CNTT', $enrollYear, 'GV002')"
    );
}

function ensureDemoStudents(mysqli $con, $classId, $count = 5)
{
    $classIdEsc = mysqli_real_escape_string($con, $classId);
    $academicYear = academicYearLabelFromClassId($classId);
    $enrollYear = enrollYearFromClassId($classId);
    $academicYearEsc = mysqli_real_escape_string($con, $academicYear);
    for ($i = 1; $i <= $count; $i++) {
        $studentId = $classId . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
        $studentIdEsc = mysqli_real_escape_string($con, $studentId);
        $passwordEsc = mysqli_real_escape_string($con, password_hash('123456', PASSWORD_DEFAULT));
        $emailEsc = mysqli_real_escape_string($con, strtolower($studentId) . '@student.utt.local');
        $nameEsc = mysqli_real_escape_string($con, 'Sinh vien demo ' . $studentId);
        $birthdayEsc = mysqli_real_escape_string($con, '2005-01-' . str_pad((string)min(28, $i), 2, '0', STR_PAD_LEFT));

        runQuery(
            $con,
            "INSERT IGNORE INTO users (user_id, email, password, role_id)
             VALUES ('$studentIdEsc', '$emailEsc', '$passwordEsc', 'student')"
        );
        runQuery(
            $con,
              "INSERT IGNORE INTO userprofiles (user_id, name, gender, birthday, phone, address, faculty_id, academic_year)
               VALUES ('$studentIdEsc', '$nameEsc', 'Nam', '$birthdayEsc', '', 'Du lieu demo', 'F001', '$academicYearEsc')"
        );
        runQuery(
            $con,
            "INSERT IGNORE INTO students (user_id, student_code, class_id, status, enroll_year)
             VALUES ('$studentIdEsc', '$studentIdEsc', '$classIdEsc', 'Đang học', $enrollYear)"
        );
    }
}

function fetchColumnValues(mysqli $con, $sql, $column)
{
    $result = runQuery($con, $sql);
    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = (string)($row[$column] ?? '');
    }
    return array_values(array_filter($items, function ($value) {
        return $value !== '';
    }));
}

function ensureOpenGradeEntryWindow(mysqli $con)
{
    runQuery($con, "UPDATE grade_entry_windows SET is_open = 0, closed_by = 'admin', closed_at = NOW() WHERE is_open = 1");
    runQuery(
        $con,
        "INSERT INTO grade_entry_windows (is_open, deadline_at, opened_by, opened_at, note)
         VALUES (1, '2026-05-31 23:59:00', 'admin', NOW(), 'Mo dot nhap diem demo GV001 GV002')"
    );
}

try {
    $model = new nhapdiemsinhvien_m();
    $con = $model->con;
    $termId = '(2025-2026)-HK1';

    $termCheck = runQuery(
        $con,
        "SELECT term_id FROM academic_terms WHERE term_id = '" . mysqli_real_escape_string($con, $termId) . "' LIMIT 1"
    );
    if (mysqli_num_rows($termCheck) === 0) {
        throw new RuntimeException('Khong tim thay hoc ky ' . $termId);
    }

    ensureDemoClass($con, '74DCTT22');
    ensureDemoStudents($con, '74DCTT22', 5);
    ensureOpenGradeEntryWindow($con);

    runQuery(
        $con,
        "UPDATE teachers
         SET department_id = 'BM_CNTT',
             is_department_head = CASE WHEN user_id = 'GV001' THEN 1 ELSE 0 END
         WHERE user_id IN ('GV001', 'GV002')"
    );
    runQuery($con, "DELETE FROM teacher_department_assignments WHERE teacher_id IN ('GV001', 'GV002') AND department_id = 'BM_CNTT'");
    runQuery(
        $con,
        "INSERT INTO teacher_department_assignments (teacher_id, department_id, is_department_head, assigned_at) VALUES
         ('GV001', 'BM_CNTT', 1, NOW()),
         ('GV002', 'BM_CNTT', 0, NOW())"
    );
    runQuery(
        $con,
        "INSERT IGNORE INTO course_department_assignments (course_id, department_id, assigned_at) VALUES
         ('IT01', 'BM_CNTT', NOW()),
         ('IT02', 'BM_CNTT', NOW()),
         ('IT03', 'BM_CNTT', NOW())"
    );

    $offerings = [
        [
            'offering_id' => 'HP_MAY_IT01_74DCTT22_GV002_(2025-2026)-HK1',
            'course_id' => 'IT01',
            'class_id' => '74DCTT22',
            'teacher_id' => 'GV002',
            'workflow_status' => 'draft',
            'attendance_seed' => 7.2,
            'midterm_seed' => 7.0,
            'final_seed' => 7.4,
            'approved_count' => 2,
        ],
        [
            'offering_id' => 'HP_MAY_IT02_74DCTT22_GV002_(2025-2026)-HK1',
            'course_id' => 'IT02',
            'class_id' => '74DCTT22',
            'teacher_id' => 'GV002',
            'workflow_status' => 'pending',
            'attendance_seed' => 7.0,
            'midterm_seed' => 6.8,
            'final_seed' => 7.2,
            'approved_count' => 3,
        ],
        [
            'offering_id' => 'HP_MAY_IT03_74DCTT22_GV002_(2025-2026)-HK1',
            'course_id' => 'IT03',
            'class_id' => '74DCTT22',
            'teacher_id' => 'GV002',
            'workflow_status' => 'draft',
            'attendance_seed' => 7.4,
            'midterm_seed' => 7.3,
            'final_seed' => 7.8,
            'approved_count' => 2,
        ],
    ];

    $offeringIds = array_map(function ($item) {
        return "'" . addslashes($item['offering_id']) . "'";
    }, $offerings);
    $offeringListSql = implode(', ', $offeringIds);

    runQuery($con, "DELETE FROM grade_change_logs WHERE offering_id IN ($offeringListSql)");
    runQuery($con, "DELETE FROM grade_entry_workflow_logs WHERE offering_id IN ($offeringListSql)");
    runQuery($con, "DELETE FROM grade_entry_workflows WHERE offering_id IN ($offeringListSql)");
    runQuery($con, "DELETE FROM grades WHERE offering_id IN ($offeringListSql)");
    runQuery($con, "DELETE FROM enrollments WHERE offering_id IN ($offeringListSql)");
    runQuery($con, "DELETE FROM course_offerings WHERE offering_id IN ($offeringListSql)");

    $studentIds = fetchColumnValues(
        $con,
        "SELECT user_id FROM students WHERE class_id = '74DCTT22' ORDER BY user_id ASC LIMIT 5",
        'user_id'
    );
    if (count($studentIds) === 0) {
        throw new RuntimeException('Khong tim thay sinh vien demo cho lop 74DCTT22');
    }

    foreach ($offerings as $offeringIndex => $offering) {
        $offeringIdEsc = mysqli_real_escape_string($con, $offering['offering_id']);
        $courseIdEsc = mysqli_real_escape_string($con, $offering['course_id']);
        $classIdEsc = mysqli_real_escape_string($con, $offering['class_id']);
        $teacherIdEsc = mysqli_real_escape_string($con, $offering['teacher_id']);
        $termIdEsc = mysqli_real_escape_string($con, $termId);

        runQuery(
            $con,
            "INSERT INTO course_offerings (offering_id, course_id, class_id, user_id, term_id, exam_mode)
             VALUES ('$offeringIdEsc', '$courseIdEsc', '$classIdEsc', '$teacherIdEsc', '$termIdEsc', 'computer_exam')"
        );
        runQuery(
            $con,
            "INSERT INTO enrollments (offering_id, user_id, status)
             SELECT '$offeringIdEsc', user_id, 'Enrolled'
             FROM students
             WHERE class_id = '$classIdEsc'"
        );

        $model->ensureWorkflowExists($offering['offering_id'], 'GV002');
        if (($offering['workflow_status'] ?? 'draft') === 'pending') {
            $model->setWorkflowStatus($offering['offering_id'], 'pending', 'GV002', 'Seed gui duyet de admin test');
        }

        foreach ($studentIds as $studentIndex => $studentId) {
            $attendance = round(min(10, $offering['attendance_seed'] + ($studentIndex * 0.3)), 1);
            $midtermImport = round(min(10, $offering['midterm_seed'] + ($studentIndex * 0.4)), 1);
            $finalImport = round(min(10, $offering['final_seed'] + ($studentIndex * 0.35)), 1);

            $model->insertGrade(
                $offering['offering_id'],
                $studentId,
                $attendance,
                null,
                null,
                'GV002',
                1,
                1,
                'Seed demo mon thi may cho GV002'
            );
            $model->importExamScores(
                $offering['offering_id'],
                $studentId,
                $midtermImport,
                $finalImport,
                'exam_computer_demo',
                'gv002_seed_' . ($offeringIndex + 1) . '_' . ($studentIndex + 1),
                'GV002',
                'Lay diem tam tu he thong thi may'
            );
            if ($studentIndex < $offering['approved_count']) {
                $model->approveImportedExamScores(
                    $offering['offering_id'],
                    $studentId,
                    'GV001',
                    'GV001 duyet diem demo'
                );
            }
        }
    }

    echo "Seeded computer-exam offerings for GV002 in $termId\n";
    foreach ($offerings as $offering) {
        echo $offering['offering_id'] . "\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
