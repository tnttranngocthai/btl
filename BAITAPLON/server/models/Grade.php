<?php
require_once __DIR__ . '/BaseEntity.php';

class Grade extends BaseEntity
{
    public static function tableName()
    {
        return 'grades';
    }

    public static function primaryKey()
    {
        return 'grade_id';
    }

    public static function fields()
    {
        return ['grade_id', 'offering_id', 'student_id', 'attendance_score', 'midterm_score', 'final_score', 'total_score', 'letter_grade', 'status', 'updated_by', 'updated_at'];
    }

    public static function requiredFields()
    {
        return ['offering_id', 'student_id'];
    }
}
