<?php
require_once __DIR__ . '/BaseEntity.php';

class Major extends BaseEntity
{
    public static function tableName()
    {
        return 'nganh';
    }

    public static function primaryKey()
    {
        return 'major_id';
    }

    public static function fields()
    {
        return ['major_id', 'major_name', 'faculty_id', 'description', 'status'];
    }

    public static function requiredFields()
    {
        return ['major_id', 'major_name'];
    }
}
