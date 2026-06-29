<?php
require_once __DIR__ . '/BaseEntity.php';

class AdminAccount extends BaseEntity
{
    public static function tableName()
    {
        return 'admins';
    }

    public static function primaryKey()
    {
        return 'admin_id';
    }

    public static function fields()
    {
        return ['admin_id', 'user_id', 'full_name', 'department_id', 'email', 'phone', 'status'];
    }

    public static function requiredFields()
    {
        return ['admin_id', 'full_name'];
    }
}
