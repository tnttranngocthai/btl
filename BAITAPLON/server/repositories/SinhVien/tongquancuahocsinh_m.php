<?php
class tongquancuahocsinh_m extends connectDB {

    public function getUserNameById($user_id) {
        $sql = "SELECT name FROM userprofiles WHERE user_id = '$user_id'";
        $result = mysqli_query($this->con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result); 
            return $row['name']; 
        }
        return null;
    }

    public function getRoleIdById($user_id) {
        $sql = "SELECT role_id FROM users WHERE user_id = '$user_id'";
        $result = mysqli_query($this->con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result); 
            return $row['role_id']; 
        }
        return null;
    }

    public function getRoleNameByRoleId($role_id) {
        $sql = "SELECT role_name FROM roles WHERE role_id = '$role_id'";
        $result = mysqli_query($this->con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result); 
            return $row['role_name']; 
        }
        return null;
    }

    public function getTermIdByCurrentDate($current_date) {
        $sql = "SELECT term_id 
                FROM academic_terms
                WHERE start_date <= '$current_date' AND (end_date >= '$current_date' OR end_date IS NULL)";
        
        $result = mysqli_query($this->con, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            return $row['term_id'];
        }
        return null;
    }

    public function getCoursesCountForUser($term_id, $user_id) {
        $sql = "SELECT COUNT(*) AS course_count
                FROM course_offerings co
                INNER JOIN enrollments e ON co.offering_id = e.offering_id
                WHERE co.term_id = '$term_id' AND e.user_id = '$user_id'";

        $result = mysqli_query($this->con, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result); 
            return $row['course_count'];
        }
        return 0; 
    }

    public function getTotalCreditsForUser($user_id){
        $sql = "SELECT sum(c.credits) as total_credit
                FROM grades g
                INNER JOIN course_offerings co ON g.offering_id = co.offering_id
                INNER JOIN courses c ON co.course_id = c.course_id
                WHERE g.user_id = '$user_id' and g.total4 > 0";
        $result = mysqli_query($this->con, $sql);

        if($result){
            $row = mysqli_fetch_assoc($result);
            return $row['total_credit'];
        }
        return 0;

    }

    public function getTotalGPAForUser($user_id) {
        $sql = "SELECT c.credits, g.total4
                FROM grades g
                INNER JOIN course_offerings co ON g.offering_id = co.offering_id
                INNER JOIN courses c ON co.course_id = c.course_id
                WHERE g.user_id = '$user_id' and g.total4 > 0";

        $result = mysqli_query($this->con, $sql);
        $total_gpa = 0;
        $total_credits = 0;

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $total_gpa += $row['total4'] * $row['credits'];
                $total_credits += $row['credits'];
            }
        }

        if ($total_credits > 0) {
            return $total_gpa / $total_credits;
        }
        return 0; 
    }

    public function getGPAByTermId($user_id, $term_id){
        $sql = "SELECT 
                    SUM(g.total4 * c.credits) / SUM(c.credits) AS gpa_term
                FROM grades g
                JOIN course_offerings co ON g.offering_id = co.offering_id
                JOIN courses c ON co.course_id = c.course_id
                WHERE co.term_id = '$term_id'
                AND g.user_id = '$user_id'";
        $result = mysqli_query($this->con, $sql);

        if($result){
            $row = mysqli_fetch_assoc($result);
            return $row['gpa_term'];
        }

        return 0;
        
    }

    public function getCourseDoneById($user_id, $term_id) {
        $sql = "SELECT 
                    COUNT(g.total4) AS course_done
                FROM grades g
                JOIN course_offerings co ON g.offering_id = co.offering_id
                WHERE co.term_id = '$term_id'
                AND g.total4 > 0
                AND g.user_id = '$user_id'";
        $result = mysqli_query($this->con, $sql);

        if($result){
            $row = mysqli_fetch_assoc($result);

            return $row['course_done'];
        }
        return 0;
    }

    public function getCourseByTermId($term_id) {
        $sql = "SELECT 
                    COUNT(DISTINCT co.offering_id) AS num_courses
                FROM enrollments e
                JOIN course_offerings co ON e.offering_id = co.offering_id
                WHERE co.term_id = '$term_id'";

        $result = mysqli_query($this->con, $sql);

        if($result){
            $row = mysqli_fetch_assoc($result);

            return $row['num_courses'];
        }
        return 0;
    }

    public function getCountGPAGoodById($user_id, $term_id)  {
        $sql = "SELECT 
                    COUNT(g.total4) AS gpa_good
                FROM grades g
                JOIN course_offerings co ON g.offering_id = co.offering_id
                WHERE co.term_id = '$term_id'
                AND g.total4 >= 3.2
                AND g.user_id = '$user_id';";    
                
        $result = mysqli_query($this->con, $sql);

        if($result){
            $row = mysqli_fetch_assoc($result);

            return $row['gpa_good'];
        }
        return 0;
    }

    public function getGPAResult($gpa) {
        if ($gpa >= 3.6) {
            return "Xuất sắc";
        } elseif ($gpa >= 3.2) {
            return "Giỏi";
        } elseif ($gpa >= 2.5) {
            return "Khá";
        } elseif ($gpa >= 2.0) {
            return "Trung bình";
        } else {
            return "Yếu";
        }
    }
}
?>
