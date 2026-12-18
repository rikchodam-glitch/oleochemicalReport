<?php

namespace App\Http\Controllers;

use App\Models\EquipmentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Bank Equipment Type: membuat Equipment Type baru tanpa duplikat.
 */
class EquipmentTypeController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $nama = trim((string) $request->input('name', ''));

        $validator = Validator::make(['name' => $nama], [
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $kunci = mb_strtolower(trim((string) $value));

                    if ($kunci !== '' && EquipmentType::query()->whereRaw('LOWER(name) = ?', [$kunci])->exists()) {
                        $fail('Equipment Type "' . trim((string) $value) . '" sudah ada di Bank Equipment Type.');
                    }
                },
            ],
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $validator->errors()->first('name'),
                    'errors'  => $validator->errors()->toArray(),
                ], 422);
            }

            throw new ValidationException($validator);
        }

        $tipe = EquipmentType::create(['name' => $nama]);

        if ($request->expectsJson()) {
            return response()->json([
                'id'      => $tipe->id,
                'name'    => $tipe->name,
                'message' => 'Equipment Type ' . $tipe->name . ' berhasil ditambahkan.',
            ], 201);
        }

        return redirect()->route('assets.index')
            ->with('success', 'Equipment Type ' . $tipe->name . ' berhasil ditambahkan.')
            ->with('buka_modal_bank_equipment_type', true);
    }
}
