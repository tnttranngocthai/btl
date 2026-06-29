<?php
require_once __DIR__ . '/BaseEntity.php';

class Notification extends BaseEntity
{
    public static function tableName()
    {
        return 'notifications';
    }

    public static function primaryKey()
    {
        return 'notification_id';
    }

    public static function fields()
    {
        return ['notification_id', 'title', 'content', 'sender_id', 'receiver_role', 'receiver_id', 'is_read', 'created_at'];
    }

    public static function requiredFields()
    {
        return ['title', 'content'];
    }
}
