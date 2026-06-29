<?php
require_once __DIR__ . '/BaseEntity.php';

class Student extends BaseEntity
{
    public static function tableName()
    {
        return 'students';
    }

    public static function primaryKey()
    {
        return 'student_id';
    }

    public static function fields()
    {
        return ['student_id', 'user_id', 'full_name', 'class_id', 'major_id', 'faculty_id', 'date_of_birth', 'gender', 'phone', 'email', 'address', 'status'];
    }

    public static function requiredFields()
    {
        return ['student_id', 'full_name'];
    }
}
