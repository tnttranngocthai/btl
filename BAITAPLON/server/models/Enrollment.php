<?php
require_once __DIR__ . '/BaseEntity.php';

class Enrollment extends BaseEntity
{
    public static function tableName()
    {
        return 'enrollments';
    }

    public static function primaryKey()
    {
        return 'enrollment_id';
    }

    public static function fields()
    {
        return ['enrollment_id', 'offering_id', 'student_id', 'enrolled_at', 'status'];
    }

    public static function requiredFields()
    {
        return ['offering_id', 'student_id'];
    }
}
