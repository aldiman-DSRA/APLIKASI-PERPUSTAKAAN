<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\MasterDataController;
use App\Models\Kategori;
use Illuminate\Database\Eloquent\Model;

class KategoriController extends MasterDataController
{
    protected string $layout = 'admin.layouts.app';

    protected string $routePrefix = 'admin.master.kategori';

    protected string $masterPrefix = 'admin.master';

    protected string $eyebrow = 'Admin Panel';

    protected string $modelClass = Kategori::class;

    protected string $label = 'Kategori';

    protected string $primaryKey = 'id_kategori';

    protected string $idPrefix = 'KAT-';

    protected int $idLength = 3;

    protected array $searchColumns = ['id_kategori', 'nama_kategori', 'deskripsi'];

    protected array $indexColumns = [
        ['key' => 'nama_kategori', 'label' => 'Nama Kategori', 'primary' => true],
        ['key' => 'deskripsi', 'label' => 'Deskripsi'],
    ];

    protected array $formFields = [
        ['name' => 'nama_kategori', 'label' => 'Nama Kategori', 'type' => 'text', 'required' => true, 'max' => 50],
        ['name' => 'deskripsi', 'label' => 'Deskripsi', 'type' => 'textarea', 'max' => 1000, 'full' => true],
    ];

    protected function rules(?Model $record = null): array
    {
        return [
            'nama_kategori' => ['required', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
