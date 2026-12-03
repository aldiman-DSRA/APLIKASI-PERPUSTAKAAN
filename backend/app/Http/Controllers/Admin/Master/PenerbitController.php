<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\MasterDataController;
use App\Models\Penerbit;
use Illuminate\Database\Eloquent\Model;

class PenerbitController extends MasterDataController
{
    protected string $layout = 'admin.layouts.app';

    protected string $routePrefix = 'admin.master.penerbit';

    protected string $masterPrefix = 'admin.master';

    protected string $eyebrow = 'Admin Panel';

    protected string $modelClass = Penerbit::class;

    protected string $label = 'Penerbit';

    protected string $primaryKey = 'id_penerbit';

    protected string $idPrefix = 'PUB-';

    protected int $idLength = 3;

    protected array $searchColumns = ['id_penerbit', 'nama_penerbit', 'kota', 'no_telepon'];

    protected array $indexColumns = [
        ['key' => 'nama_penerbit', 'label' => 'Nama Penerbit', 'primary' => true],
        ['key' => 'kota', 'label' => 'Kota'],
        ['key' => 'no_telepon', 'label' => 'No. Telepon'],
    ];

    protected array $formFields = [
        ['name' => 'nama_penerbit', 'label' => 'Nama Penerbit', 'type' => 'text', 'required' => true, 'max' => 100],
        ['name' => 'kota', 'label' => 'Kota', 'type' => 'text', 'max' => 50],
        ['name' => 'no_telepon', 'label' => 'No. Telepon', 'type' => 'text', 'max' => 20],
    ];

    protected function rules(?Model $record = null): array
    {
        return [
            'nama_penerbit' => ['required', 'string', 'max:100'],
            'kota' => ['nullable', 'string', 'max:50'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
        ];
    }
}
