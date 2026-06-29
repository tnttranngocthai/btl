<?php
class Admin_DashboardModel extends connectDB {
    public function countData($table) {
        $check = mysqli_query($this->con, "SHOW TABLES LIKE '$table'");
        if(mysqli_num_rows($check) == 0) return 0; 
        $sql = "SELECT COUNT(*) as total FROM `$table`";
        $result = mysqli_query($this->con, $sql);
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ?? 0;
    }

    public function getStudentCountByFaculty() {
        $sql = "SELECT f.faculty_name, COUNT(s.student_code) as total 
                FROM faculties f 
                LEFT JOIN classes c ON f.faculty_id = c.faculty_id 
                LEFT JOIN students s ON c.class_id = s.class_id 
                GROUP BY f.faculty_id, f.faculty_name";
        
        $result = mysqli_query($this->con, $sql);
        $data = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $data[] = [
                    'tenkhoa' => $row['faculty_name'],
                    'total' => $row['total']
                ];
            }
        }
        return $data;
    }
}
?>