<?php
require_once __DIR__ . '/BaseEntity.php';

class CourseOffering extends BaseEntity
{
    public static function tableName()
    {
        return 'course_offerings';
    }

    public static function primaryKey()
    {
        return 'offering_id';
    }

    public static function fields()
    {
        return ['offering_id', 'course_id', 'teacher_id', 'class_id', 'term_id', 'room', 'schedule', 'status', 'grade_locked'];
    }

    public static function requiredFields()
    {
        return ['offering_id', 'course_id', 'teacher_id'];
    }
}
