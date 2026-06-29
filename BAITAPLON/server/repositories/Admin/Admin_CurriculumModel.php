<?php
class Admin_CurriculumModel extends connectDB {
    
    public function getFaculties() {
        return mysqli_query($this->con, "SELECT * FROM faculties");
    }

    public function getNganhByFaculty($faculty_id) {
        $sql = "SELECT * FROM nganh WHERE faculty_id = '$faculty_id'";
        return mysqli_query($this->con, $sql);
    }

    public function getCurriculumByNganh($id_nganh) {
        $sql = "SELECT * FROM courses 
                WHERE id_nganh = '$id_nganh' 
                ORDER BY suggested_year ASC, suggested_semester ASC";
        return mysqli_query($this->con, $sql);
    }

    public function updateCourseCurriculum($course_id, $year, $sem) {
        $sql = "UPDATE courses SET suggested_year = $year, suggested_semester = $sem WHERE course_id = '$course_id'";
        return mysqli_query($this->con, $sql);
    }

    public function getAllCourses() {
        return mysqli_query($this->con, "SELECT * FROM courses ORDER BY course_name ASC");
    }

    public function getCourseDetails($course_id) {
        $sql = "SELECT * FROM courses WHERE course_id = '$course_id' LIMIT 1";
        $res = mysqli_query($this->con, $sql);
        return mysqli_fetch_assoc($res);
    }
}
?>
