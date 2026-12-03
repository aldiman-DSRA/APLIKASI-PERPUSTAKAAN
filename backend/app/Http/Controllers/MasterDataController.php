<?php

namespace App\Http\Controllers;

use App\Support\IdGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

abstract class MasterDataController extends Controller
{
    protected string $layout;

    protected string $routePrefix;

    protected string $masterPrefix;

    protected string $eyebrow = 'Admin Panel';

    protected string $modelClass;

    protected string $label;

    protected string $primaryKey;

    protected string $idPrefix;

    protected int $idLength;

    protected array $searchColumns = [];

    protected array $indexColumns = [];

    protected array $formFields = [];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $modelClass = $this->modelClass;

        $items = $modelClass::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    foreach ($this->searchColumns as $column) {
                        $nested->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            })
            ->orderBy($this->primaryKey)
            ->paginate(12)
            ->withQueryString();

        return view('crud.master-index', [
            'items' => $items,
            'search' => $search,
            'layout' => $this->layout,
            'routePrefix' => $this->routePrefix,
            'indexRouteName' => $this->routePrefix.'.index',
            'pageTitle' => 'Master '.$this->label,
            'breadcrumb' => 'Master Data',
            'eyebrow' => $this->eyebrow,
            'label' => $this->label,
            'primaryKey' => $this->primaryKey,
            'indexColumns' => $this->indexColumns,
            'tabs' => $this->tabs(),
        ]);
    }

    public function create(): View
    {
        $modelClass = $this->modelClass;

        return $this->form(new $modelClass, 'Tambah '.$this->label, 'Lengkapi data master yang akan ditambahkan.', 'store', 'POST', 'Simpan '.$this->label);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $modelClass = $this->modelClass;

        $data = $this->prepareData($validated, null);
        $data[$this->primaryKey] = IdGenerator::next(
            (new $modelClass)->getTable(),
            $this->primaryKey,
            $this->idPrefix,
            $this->idLength
        );

        $modelClass::create($data);

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', $this->label.' berhasil ditambahkan.');
    }

    public function edit(string $record): View
    {
        $model = $this->findRecord($record);

        return $this->form($model, 'Ubah '.$this->label, 'Perbarui data master yang sudah ada.', 'update', 'PUT', 'Simpan Perubahan');
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $model = $this->findRecord($record);
        $validated = $request->validate($this->rules($model));

        $model->update($this->prepareData($validated, $model));

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', $this->label.' berhasil diperbarui.');
    }

    public function destroy(string $record): RedirectResponse
    {
        $model = $this->findRecord($record);

        if ($this->isUsed($model)) {
            return redirect()
                ->route($this->routePrefix.'.index')
                ->with('error', $this->label.' tidak dapat dihapus karena masih dipakai oleh buku.');
        }

        try {
            $model->delete();
        } catch (QueryException) {
            return redirect()
                ->route($this->routePrefix.'.index')
                ->with('error', $this->label.' tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', $this->label.' berhasil dihapus.');
    }

    abstract protected function rules(?Model $record = null): array;

    protected function prepareData(array $validated, ?Model $record): array
    {
        return $validated;
    }

    protected function isUsed(Model $record): bool
    {
        return method_exists($record, 'buku') && $record->buku()->exists();
    }

    private function findRecord(string $record): Model
    {
        $modelClass = $this->modelClass;

        return $modelClass::query()
            ->where($this->primaryKey, $record)
            ->firstOrFail();
    }

    private function form(Model $record, string $title, string $subtitle, string $action, string $method, string $submitLabel): View
    {
        return view('crud.master-form', [
            'record' => $record,
            'fields' => $this->formFields,
            'layout' => $this->layout,
            'routePrefix' => $this->routePrefix,
            'pageTitle' => $title,
            'breadcrumb' => 'Master Data',
            'eyebrow' => $this->eyebrow,
            'label' => $this->label,
            'title' => $title,
            'subtitle' => $subtitle,
            'action' => route($this->routePrefix.'.'.$action, $action === 'update' ? $record : []),
            'cancelUrl' => route($this->routePrefix.'.index'),
            'method' => $method,
            'submitLabel' => $submitLabel,
            'tabs' => $this->tabs(),
        ]);
    }

    private function tabs(): array
    {
        $labels = [
            'kategori' => 'Kategori',
            'penerbit' => 'Penerbit',
            'penulis' => 'Penulis',
            'rak' => 'Rak',
        ];

        $tabs = [];

        foreach ($labels as $key => $label) {
            $tabs[] = [
                'label' => $label,
                'url' => route($this->masterPrefix.'.'.$key.'.index'),
                'active' => $this->routePrefix === $this->masterPrefix.'.'.$key,
            ];
        }

        return $tabs;
    }
}
