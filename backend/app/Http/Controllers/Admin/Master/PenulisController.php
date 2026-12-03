<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\MasterDataController;
use App\Models\Penulis;
use Illuminate\Database\Eloquent\Model;

class PenulisController extends MasterDataController
{
    protected string $layout = 'admin.layouts.app';

    protected string $routePrefix = 'admin.master.penulis';

    protected string $masterPrefix = 'admin.master';

    protected string $eyebrow = 'Admin Panel';

    protected string $modelClass = Penulis::class;

    protected string $label = 'Penulis';

    protected string $primaryKey = 'id_penulis';

    protected string $idPrefix = 'AUT-';

    protected int $idLength = 3;

    protected array $searchColumns = ['id_penulis', 'nama_penulis', 'biografi'];

    protected array $indexColumns = [
        ['key' => 'nama_penulis', 'label' => 'Nama Penulis', 'primary' => true],
        ['key' => 'biografi', 'label' => 'Biografi'],
    ];

    protected array $formFields = [
        ['name' => 'nama_penulis', 'label' => 'Nama Penulis', 'type' => 'text', 'required' => true, 'max' => 100],
        ['name' => 'biografi', 'label' => 'Biografi', 'type' => 'textarea', 'max' => 2000, 'full' => true],
    ];

    protected function rules(?Model $record = null): array
    {
        return [
            'nama_penulis' => ['required', 'string', 'max:100'],
            'biografi' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
