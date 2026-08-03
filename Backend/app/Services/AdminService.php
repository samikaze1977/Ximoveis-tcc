<?php

namespace App\Services;

use App\Models\Admin;

class AdminService {
    public static function prepareAdmin($id): Admin {
        $admin = new Admin();
        $admin->user_id = $id;
        $admin->granted_by = auth()->user()->id;
        return $admin;
    }
}