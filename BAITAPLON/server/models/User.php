<?php
require_once __DIR__ . '/BaseEntity.php';

class User extends BaseEntity
{
    public static function tableName()
    {
        return 'users';
    }

    public static function primaryKey()
    {
        return 'user_id';
    }

    public static function fields()
    {
        return ['user_id', 'username', 'email', 'role_id', 'status', 'created_at', 'updated_at'];
    }

    public static function requiredFields()
    {
        return ['user_id', 'username', 'role_id'];
    }
}
