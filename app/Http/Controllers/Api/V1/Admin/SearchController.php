<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public static function run(string $q): array
    {
        $like = '%'.addcslashes(trim($q), '%_\\').'%';
        if (trim($q) === '') {
            return ['students' => [], 'payments' => []];
        }

        $students = Student::with('user')->where(fn ($w) => $w->where('student_code', 'like', $like)
            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like)))
            ->limit(10)->get()->map(fn ($s) => [
                'uuid' => $s->uuid, 'student_code' => $s->student_code, 'name' => $s->user->name, 'phone' => $s->user->phone,
            ]);

        $payments = Payment::with('student.user')->where('reference', 'like', $like)->limit(10)->get()->map(fn ($p) => [
            'uuid' => $p->uuid, 'reference' => $p->reference, 'amount' => number_format((float) $p->amount, 2, '.', ''),
            'student' => ['uuid' => $p->student->uuid, 'name' => $p->student->user->name],
        ]);

        return ['students' => $students, 'payments' => $payments];
    }

    public function __invoke(Request $request)
    {
        return response()->json(['data' => self::run((string) $request->query('q', ''))]);
    }
}
