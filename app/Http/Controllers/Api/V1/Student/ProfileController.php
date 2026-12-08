<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        // admin_notes is deliberately never included
        return response()->json(['data' => [
            'uuid' => $student->uuid,
            'name' => $user->name,
            'student_code' => $student->student_code,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $student->address,
            'photo_url' => null,
        ]]);
    }
}
