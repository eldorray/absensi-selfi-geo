<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Reprimand;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreReprimandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canSupervise() ?? false;
    }

    /**
     * The recipient is authorised only after validation, on the exact id the
     * rules accepted: checking the raw input first let `user_id: true` skip
     * the check and then pass the integer rule as 1.
     */
    protected function passedValidation(): void
    {
        $target = User::findOrFail((int) $this->validated('user_id'));

        if (! $this->user()?->can('create', [Reprimand::class, $target])) {
            $this->failedAuthorization();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'message' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Pilih pegawai yang ditegur.',
            'user_id.exists' => 'Pegawai tidak ditemukan.',
            'message.required' => 'Isi teguran wajib diisi.',
            'message.max' => 'Isi teguran maksimal 500 karakter.',
        ];
    }
}
