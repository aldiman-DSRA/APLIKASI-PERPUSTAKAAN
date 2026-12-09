<?php

namespace App\Http\Requests\Admin;

use App\Services\Spk\SawService;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HitungSpkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'periode' => ['required', Rule::in(['6', '12', '24', 'custom'])],
            'mulai' => ['nullable', 'required_if:periode,custom', 'date'],
            'selesai' => ['nullable', 'required_if:periode,custom', 'date', 'after_or_equal:mulai'],
            'bobot_c1' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_c2' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_c3' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_c4' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_c5' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode.required' => 'Periode perhitungan wajib dipilih.',
            'periode.in' => 'Periode perhitungan tidak dikenali.',
            'mulai.required_if' => 'Tanggal mulai wajib diisi untuk periode kustom.',
            'selesai.required_if' => 'Tanggal selesai wajib diisi untuk periode kustom.',
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'bobot_c1.required' => 'Bobot C1 wajib diisi.',
            'bobot_c2.required' => 'Bobot C2 wajib diisi.',
            'bobot_c3.required' => 'Bobot C3 wajib diisi.',
            'bobot_c4.required' => 'Bobot C4 wajib diisi.',
            'bobot_c5.required' => 'Bobot C5 wajib diisi.',
            'bobot_c1.numeric' => 'Bobot C1 harus berupa angka.',
            'bobot_c2.numeric' => 'Bobot C2 harus berupa angka.',
            'bobot_c3.numeric' => 'Bobot C3 harus berupa angka.',
            'bobot_c4.numeric' => 'Bobot C4 harus berupa angka.',
            'bobot_c5.numeric' => 'Bobot C5 harus berupa angka.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $total = array_sum($this->bobotPersen());

            if (abs($total - 100.0) > 0.01) {
                $validator->errors()->add(
                    'bobot',
                    'Total bobot harus tepat 100%. Nilai saat ini '.number_format($total, 2, ',', '.').'%.'
                );
            }
        });
    }

    /**
     * Bobot dalam persen (0-100).
     *
     * @return array<string, float>
     */
    public function bobotPersen(): array
    {
        $weights = [];
        foreach (array_keys(SawService::CRITERIA) as $key) {
            $weights[$key] = (float) $this->input('bobot_'.$key, 0);
        }

        return $weights;
    }

    /**
     * Bobot sebagai fraksi (0-1) untuk perhitungan SAW.
     *
     * @return array<string, float>
     */
    public function bobotFraksi(): array
    {
        return array_map(fn (float $value) => $value / 100.0, $this->bobotPersen());
    }

    /**
     * Rentang tanggal perhitungan.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function range(): array
    {
        if ($this->input('periode') === 'custom') {
            return [
                Carbon::parse((string) $this->input('mulai'))->startOfDay(),
                Carbon::parse((string) $this->input('selesai'))->endOfDay(),
            ];
        }

        $bulan = max(1, (int) $this->input('periode', 12));

        return [
            now()->subMonthsNoOverflow($bulan)->startOfDay(),
            now()->endOfDay(),
        ];
    }

    public function labelPeriode(): string
    {
        [$mulai, $selesai] = $this->range();

        return $mulai->translatedFormat('d M Y').' - '.$selesai->translatedFormat('d M Y');
    }
}
