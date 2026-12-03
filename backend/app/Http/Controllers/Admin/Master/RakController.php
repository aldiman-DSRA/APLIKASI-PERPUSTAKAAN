<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\MasterDataController;
use App\Models\LokasiRak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class RakController extends MasterDataController
{
    protected string $layout = 'admin.layouts.app';

    protected string $routePrefix = 'admin.master.rak';

    protected string $masterPrefix = 'admin.master';

    protected string $eyebrow = 'Admin Panel';

    protected string $modelClass = LokasiRak::class;

    protected string $label = 'Rak';

    protected string $primaryKey = 'id_rak';

    protected string $idPrefix = 'RAK-';

    protected int $idLength = 3;

    protected array $searchColumns = ['id_rak', 'kode_rak', 'nama_ruangan', 'lantai', 'baris'];

    protected array $indexColumns = [
        ['key' => 'kode_rak', 'label' => 'Kode Rak', 'primary' => true],
        ['key' => 'nama_ruangan', 'label' => 'Ruangan'],
        ['key' => 'lantai', 'label' => 'Lantai'],
        ['key' => 'baris', 'label' => 'Baris'],
    ];

    protected array $formFields = [
        ['name' => 'kode_rak', 'label' => 'Kode Rak', 'type' => 'text', 'required' => true, 'max' => 20],
        ['name' => 'nama_ruangan', 'label' => 'Nama Ruangan', 'type' => 'text', 'max' => 50],
        ['name' => 'lantai', 'label' => 'Lantai', 'type' => 'text', 'max' => 20],
        ['name' => 'baris', 'label' => 'Baris', 'type' => 'text', 'max' => 20],
    ];

    protected function rules(?Model $record = null): array
    {
        return [
            'kode_rak' => [
                'required',
                'string',
                'max:20',
                Rule::unique('lokasi_rak', 'kode_rak')->ignore($record?->getKey(), 'id_rak'),
            ],
            'nama_ruangan' => ['nullable', 'string', 'max:50'],
            'lantai' => ['nullable', 'string', 'max:20'],
            'baris' => ['nullable', 'string', 'max:20'],
        ];
    }
}
