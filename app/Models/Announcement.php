<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tin nhắn của quản trị viên, hiện trong chuông thông báo của mọi người đọc */
class Announcement extends Model
{
    protected $fillable = ['body', 'link'];
}
