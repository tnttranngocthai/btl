<?php
require_once __DIR__ . '/BaseEntity.php';

class GradeReviewRequest extends BaseEntity
{
    public static function tableName()
    {
        return 'grade_review_requests';
    }

    public static function primaryKey()
    {
        return 'request_id';
    }

    public static function fields()
    {
        return ['request_id', 'student_id', 'offering_id', 'reason', 'status', 'teacher_note', 'admin_note', 'created_at', 'updated_at'];
    }

    public static function requiredFields()
    {
        return ['student_id', 'offering_id', 'reason'];
    }
}
