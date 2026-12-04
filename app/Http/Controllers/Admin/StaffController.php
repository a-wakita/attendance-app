<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class StaffController extends Controller
{
    // スタッフ一覧を表示
    public function index()
    {
        $users = User::where('role', 'user')
            ->orderBy('id')
            ->get();

        return view('admin.staff-list', compact('users'));
    }
}