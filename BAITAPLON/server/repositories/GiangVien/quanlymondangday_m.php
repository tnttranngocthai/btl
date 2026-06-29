<?php
class quanlymondangday_m extends connectDB
{
    
    public function getAcademicTerms()
    {
        $sql = "SELECT * FROM academic_terms ORDER BY year DESC";
        return mysqli_query($this->con, $sql);
    }


    public function getcourse($teacherId,$code,$term)
    {
        $sql = "
            SELECT
    c.course_id        AS ma_mon,
    c.course_name      AS ten_mon,
    co.class_id    AS ma_lop_hp,
    c.credits          AS so_tc,
    co.offering_id,
    co.exam_mode,
    COUNT(DISTINCT e.user_id) AS si_so,

    

    CASE
        WHEN CURDATE() < a.start_date THEN 'Chờ giảng dạy'
        WHEN CURDATE() BETWEEN a.start_date AND a.end_date THEN 'Đang giảng dạy'
        ELSE 'Đã kết thúc'
    END AS trang_thai

FROM course_offerings co
JOIN courses c          ON co.course_id = c.course_id
JOIN academic_terms a ON a.term_id = co.term_id
LEFT JOIN enrollments e ON co.offering_id = e.offering_id

WHERE co.user_id = '$teacherId'
and co.term_id like '%$term%'
    

GROUP BY
    co.offering_id
    

HAVING
    
     ten_mon LIKE '%$code%'
    AND ma_lop_hp LIKE '%$code%';


        ";
         return mysqli_query($this->con, $sql);
    }
    
    function getsumcourse($teacherId, $term = '')
    {
        if (!empty($term)) {
            $sql = "SELECT
    COUNT(DISTINCT co.course_id, co.class_id) AS tong_mon_dang_day
FROM course_offerings co
WHERE co.user_id = '$teacherId'
  AND co.term_id = '$term';";
        } else {
            $sql = "SELECT
    COUNT(DISTINCT co.course_id, co.class_id) AS tong_mon_dang_day
FROM course_offerings co
JOIN academic_terms a ON a.term_id = co.term_id
WHERE co.user_id = '$teacherId'
  AND CURDATE() BETWEEN a.start_date AND a.end_date;";
        }
        return mysqli_query($this->con, $sql);
    }
   
    
    public function getstudentbyoffering($offeringId,$name)
    {
        $sql = "SELECT DISTINCT
                u.user_id                          AS ma_sv,
                up.name                            AS ho_ten,
                DATE_FORMAT(up.birthday,'%d/%m/%Y') AS ngay_sinh,
                up.gender                          AS gioi_tinh,
                e.offering_id                      ,
                u.email                            AS email,
                e.status                    AS trang_thai
            FROM enrollments e
            JOIN users u          ON e.user_id = u.user_id
            JOIN userprofiles up  ON u.user_id = up.user_id
            JOIN students st      ON u.user_id = st.user_id
            WHERE e.offering_id = '$offeringId'
            having ho_ten like '%$name%' ORDER BY up.name;

";

        return mysqli_query($this->con, $sql);
    }






    
}
    

?>
